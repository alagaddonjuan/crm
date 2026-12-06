<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Rexpay extends App_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('rexpay/rexpay_gateway');
    }

    /**
     * Customer redirect callback after completing payment on RexPay checkout.
     *
     * @param string $invoiceId
     * @param string $invoiceHash
     * @param string $attemptReference
     * @return void
     */
    public function verify($invoiceId = '', $invoiceHash = '', $attemptReference = '')
    {
        if (!$invoiceId || !$invoiceHash) {
            show_404();
            return;
        }

        check_invoice_restrictions($invoiceId, $invoiceHash);

        $reference = (string) (
            $this->input->get('reference')
            ?: $this->input->get('transactionReference')
            ?: $this->input->get('paymentReference')
            ?: $this->input->get('trxref')
        );

        if (trim($reference) === '') {
            set_alert('warning', _l('rexpay_missing_reference'));
            redirect(site_url('invoice/' . $invoiceId . '/' . $invoiceHash));
            return;
        }

        $result = $this->rexpay_gateway->verify_and_record_payment(
            $reference,
            (int) $invoiceId,
            $attemptReference !== '' ? $attemptReference : null
        );

        set_alert($result['ok'] ? 'success' : 'danger', $result['message']);
        redirect(site_url('invoice/' . $invoiceId . '/' . $invoiceHash));
    }

    /**
     * Optional server-to-server webhook endpoint for RexPay payment notifications.
     * Always re-verifies transaction status directly with RexPay before recording.
     *
     * @return void
     */
    public function webhook()
    {
        if (strtoupper($this->input->method(true)) !== 'POST') {
            $this->json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
            return;
        }

        $rawBody = file_get_contents('php://input');
        $payload = json_decode((string) $rawBody, true);
        if (!is_array($payload)) {
            $payload = $this->input->post() ?: [];
        }

        $reference = trim((string) (
            $payload['transactionReference']
            ?? $payload['paymentReference']
            ?? $payload['reference']
            ?? $payload['data']['reference']
            ?? ''
        ));

        if ($reference === '') {
            $this->json_response(['ok' => false, 'message' => 'Missing transaction reference'], 400);
            return;
        }

        $attempt = $this->rexpay_gateway->parse_attempt_from_reference($reference);
        if (!$attempt) {
            $this->load->model('payments_model');
            if ($this->payments_model->transaction_exists($reference)) {
                $this->json_response(['ok' => true, 'already_recorded' => true, 'message' => 'Payment already recorded'], 200);
                return;
            }

            $this->json_response(['ok' => false, 'message' => 'Unknown transaction reference'], 404);
            return;
        }

        $result = $this->rexpay_gateway->verify_and_record_payment(
            $reference,
            (int) $attempt->invoice_id,
            $attempt->reference
        );

        $this->json_response([
            'ok'      => $result['ok'],
            'message' => $result['message'],
        ], $result['ok'] ? 200 : 400);
    }

    /**
     * Emit a JSON response with HTTP status code.
     *
     * @param array $data
     * @param int $status
     * @return void
     */
    private function json_response(array $data, int $status = 200): void
    {
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data));
    }
}
