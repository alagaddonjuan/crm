<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Rexpay_gateway extends App_gateway
{
    public bool $processingFees = true;

    private const DEFAULT_LIVE_BASE_URL    = 'https://pgs.globalaccelerex.com';
    private const DEFAULT_SANDBOX_BASE_URL = 'https://pgs-sandbox.globalaccelerex.com';

    public function __construct()
    {
        parent::__construct();

        $this->setId('rexpay');
        $this->setName('RexPay (Global Accelerex)');

        $this->setSettings([
            [
                'name'      => 'username',
                'encrypted' => true,
                'label'     => 'rexpay_username',
            ],
            [
                'name'      => 'secret_key',
                'encrypted' => true,
                'label'     => 'rexpay_secret_key',
            ],
            [
                'name'      => 'test_username',
                'encrypted' => true,
                'label'     => 'rexpay_test_username',
            ],
            [
                'name'      => 'test_secret_key',
                'encrypted' => true,
                'label'     => 'rexpay_test_secret_key',
            ],
            [
                'name'          => 'live_base_url',
                'label'         => 'rexpay_live_base_url',
                'default_value' => self::DEFAULT_LIVE_BASE_URL,
            ],
            [
                'name'          => 'sandbox_base_url',
                'label'         => 'rexpay_sandbox_base_url',
                'default_value' => self::DEFAULT_SANDBOX_BASE_URL,
            ],
            [
                'name'          => 'amount_in_kobo',
                'type'          => 'yes_no',
                'default_value' => 0,
                'label'         => 'rexpay_amount_in_kobo',
            ],
            [
                'name'          => 'description_dashboard',
                'label'         => 'rexpay_description_dashboard',
                'type'          => 'textarea',
                'default_value' => 'Payment for Invoice {invoice_number}',
            ],
            [
                'name'          => 'currencies',
                'label'         => 'settings_paymentmethod_currencies',
                'default_value' => 'NGN,USD',
            ],
            [
                'name'          => 'test_mode_enabled',
                'type'          => 'yes_no',
                'default_value' => 1,
                'label'         => 'settings_paymentmethod_testing_mode',
            ],
        ]);
    }

    /**
     * Initiate RexPay payment session and redirect customer to RexPay checkout.
     *
     * @param array $data
     * @return void
     */
    public function process_payment($data)
    {
        $invoice         = $data['invoice'];
        $invoiceUrl      = site_url('invoice/' . $data['invoiceid'] . '/' . $invoice->hash);
        $username        = $this->get_username();
        $secretKey       = $this->get_secret_key();

        if ($username === '' || $secretKey === '') {
            set_alert('danger', _l('rexpay_missing_credentials'));
            redirect($invoiceUrl);
            return;
        }

        $attempt         = $data['payment_attempt'];
        $reference       = $this->build_reference((int) $data['invoiceid'], $attempt);
        $customer        = $this->resolve_customer_info($invoice);
        $currency        = strtoupper((string) ($invoice->currency_name ?: 'NGN'));
        $amountDecimal   = round((float) $data['amount'], 2);
        $payloadAmount   = $this->use_minor_units()
            ? (string) (int) round($amountDecimal * 100)
            : number_format($amountDecimal, 2, '.', '');

        $callbackUrl = site_url(
            'rexpay/verify/' . $data['invoiceid'] . '/' . $invoice->hash . '/' . $attempt->reference
            . '?reference=' . rawurlencode($reference)
        );

        $invoiceNumber = format_invoice_number($invoice->id);
        $payload       = [
            'reference'   => $reference,
            'userId'      => $customer['email'],
            'amount'      => $payloadAmount,
            'currency'    => $currency,
            'callbackUrl' => $callbackUrl,
            'isV2'        => true,
            'metadata'    => [
                'email'         => $customer['email'],
                'customerName'  => $customer['name'],
                'invoiceId'     => (int) $data['invoiceid'],
                'invoiceNumber' => $invoiceNumber,
                'description'   => str_replace('{invoice_number}', $invoiceNumber, (string) $this->getSetting('description_dashboard')),
            ],
        ];

        $response = $this->request('/api/pgs/payment/v2/createPayment', $payload);

        if (!$response['ok']) {
            log_activity('RexPay Init Error [Invoice: ' . $invoiceNumber . ']: ' . $response['error']);
            set_alert('danger', _l('rexpay_init_failed') . ($response['error'] ? ' (' . html_escape($response['error']) . ')' : ''));
            redirect($invoiceUrl);
            return;
        }

        $body        = $response['data'];
        $checkoutUrl = $body['paymentUrl'] ?? $body['paymentURL'] ?? '';

        if ($checkoutUrl === '' || !filter_var($checkoutUrl, FILTER_VALIDATE_URL)) {
            $detail = $body['responseDescription'] ?? $body['message'] ?? 'Missing checkout URL in response';
            log_activity('RexPay Init Invalid Response [Invoice: ' . $invoiceNumber . ']: ' . $detail);
            set_alert('danger', _l('rexpay_init_failed'));
            redirect($invoiceUrl);
            return;
        }

        $this->ci->session->set_userdata('rexpay_tx_' . $reference, [
            'invoice_id'        => (int) $data['invoiceid'],
            'attempt_reference' => $attempt->reference,
            'expected_amount'   => $amountDecimal,
            'currency'          => $currency,
        ]);

        redirect($checkoutUrl);
    }

    /**
     * Build a compact, deterministic transaction reference linked to the payment attempt.
     *
     * @param int $invoiceId
     * @param object $attempt
     * @return string
     */
    public function build_reference(int $invoiceId, $attempt): string
    {
        if (isset($attempt->id, $attempt->reference)) {
            return 'Q4I-' . (int) $attempt->id . '-' . substr((string) $attempt->reference, 0, 12);
        }

        return 'Q4I-' . $invoiceId . '-' . time();
    }

    /**
     * Look up a payment attempt encoded inside a Q4I RexPay transaction reference.
     *
     * @param string $reference
     * @return object|null
     */
    public function parse_attempt_from_reference(string $reference)
    {
        if (!preg_match('/^Q4I-(\d+)-([a-f0-9]{12})$/i', trim($reference), $matches)) {
            return null;
        }

        $this->ci->load->model('payment_attempts_model');
        $attempt = $this->ci->payment_attempts_model->get((int) $matches[1], $this->getId());

        if (!$attempt || !hash_equals(strtolower(substr((string) $attempt->reference, 0, 12)), strtolower($matches[2]))) {
            return null;
        }

        return $attempt;
    }

    /**
     * Query RexPay transaction status and record the invoice payment when verified.
     *
     * @param string $reference
     * @param int $invoiceId
     * @param string|null $attemptReference
     * @return array{ok:bool,already_recorded?:bool,message:string}
     */
    public function verify_and_record_payment(string $reference, int $invoiceId, ?string $attemptReference = null): array
    {
        $reference = trim($reference);
        if ($reference === '' || $invoiceId <= 0) {
            return ['ok' => false, 'message' => _l('rexpay_missing_reference')];
        }

        $this->ci->load->model('payments_model');
        if ($this->ci->payments_model->transaction_exists($reference, $invoiceId)) {
            return ['ok' => true, 'already_recorded' => true, 'message' => _l('online_payment_recorded_success')];
        }

        $this->ci->load->model('invoices_model');
        $invoice = $this->ci->invoices_model->get($invoiceId);
        if (!$invoice) {
            return ['ok' => false, 'message' => _l('rexpay_verification_failed')];
        }

        $statusRes = $this->get_transaction_status($reference);
        if (!$statusRes['ok']) {
            log_activity('RexPay Verify HTTP Error [Ref: ' . $reference . ']: ' . $statusRes['error']);
            return ['ok' => false, 'message' => _l('rexpay_verification_failed')];
        }

        $tx           = $statusRes['data'];
        $responseCode = (string) ($tx['responseCode'] ?? '');
        if ($responseCode !== '00') {
            $desc = (string) ($tx['responseDescription'] ?? 'Transaction unsuccessful');
            log_activity('RexPay Verify Failed [Ref: ' . $reference . ', Code: ' . $responseCode . ']: ' . $desc);
            return ['ok' => false, 'message' => _l('invoice_payment_record_failed') . ' (' . html_escape($desc) . ')'];
        }

        $expectedCurrency = strtoupper((string) ($invoice->currency_name ?: 'NGN'));
        $paidCurrency     = strtoupper((string) ($tx['currency'] ?? $expectedCurrency));
        if ($paidCurrency !== $expectedCurrency) {
            log_activity('RexPay Currency Mismatch [Ref: ' . $reference . ']: expected ' . $expectedCurrency . ', got ' . $paidCurrency);
            return ['ok' => false, 'message' => _l('rexpay_amount_currency_mismatch')];
        }

        $paidAmount = (float) ($tx['amount'] ?? 0);
        if ($this->use_minor_units()) {
            $paidAmount = round($paidAmount / 100, 2);
        }

        $attempt        = $this->resolve_attempt($reference, $attemptReference);
        $expectedAmount = $this->resolve_expected_amount($reference, $invoice, $attempt);

        if ($paidAmount <= 0 || ($expectedAmount > 0 && ($paidAmount + 0.01) < $expectedAmount)) {
            log_activity('RexPay Amount Mismatch [Ref: ' . $reference . ']: expected ' . $expectedAmount . ', paid ' . $paidAmount);
            return ['ok' => false, 'message' => _l('rexpay_amount_currency_mismatch')];
        }

        $channel = trim((string) ($tx['channel'] ?? 'Online'));
        $success = $this->addPayment([
            'amount'                    => $paidAmount,
            'invoiceid'                 => $invoiceId,
            'paymentmethod'             => 'RexPay (' . $channel . ')',
            'transactionid'             => $reference,
            'payment_attempt_reference' => $attempt ? $attempt->reference : $attemptReference,
        ]);

        $this->ci->session->unset_userdata('rexpay_tx_' . $reference);

        if ($success) {
            return ['ok' => true, 'message' => _l('online_payment_recorded_success')];
        }

        return ['ok' => false, 'message' => _l('online_payment_recorded_success_fail_database')];
    }

    /**
     * Call RexPay transaction status endpoint.
     *
     * @param string $transactionReference
     * @return array{ok:bool,data?:array,error?:string}
     */
    public function get_transaction_status(string $transactionReference): array
    {
        return $this->request('/api/cps/v1/getTransactionStatus', [
            'transactionReference' => $transactionReference,
        ]);
    }

    /**
     * Resolve active API base URL according to test/live mode.
     *
     * @return string
     */
    public function get_base_url(): string
    {
        $configured = $this->is_test_mode()
            ? (string) $this->getSetting('sandbox_base_url')
            : (string) $this->getSetting('live_base_url');

        $configured = rtrim(trim($configured), '/');
        if ($configured !== '') {
            return $configured;
        }

        return $this->is_test_mode() ? self::DEFAULT_SANDBOX_BASE_URL : self::DEFAULT_LIVE_BASE_URL;
    }

    /**
     * @return bool
     */
    public function is_test_mode(): bool
    {
        return $this->getSetting('test_mode_enabled') == '1';
    }

    /**
     * @return bool
     */
    private function use_minor_units(): bool
    {
        return $this->getSetting('amount_in_kobo') == '1';
    }

    /**
     * @return string
     */
    private function get_username(): string
    {
        return $this->is_test_mode()
            ? $this->decryptSetting('test_username')
            : $this->decryptSetting('username');
    }

    /**
     * @return string
     */
    private function get_secret_key(): string
    {
        return $this->is_test_mode()
            ? $this->decryptSetting('test_secret_key')
            : $this->decryptSetting('secret_key');
    }

    /**
     * Execute an authenticated JSON POST request against the RexPay API.
     *
     * @param string $path
     * @param array $payload
     * @return array{ok:bool,data?:array,error?:string}
     */
    private function request(string $path, array $payload): array
    {
        $username  = $this->get_username();
        $secretKey = $this->get_secret_key();

        if ($username === '' || $secretKey === '') {
            return ['ok' => false, 'error' => 'Missing RexPay credentials'];
        }

        $url = $this->get_base_url() . '/' . ltrim($path, '/');
        $ch  = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Basic ' . base64_encode($username . ':' . $secretKey),
            ],
        ]);

        $rawResponse = curl_exec($ch);
        $curlError   = curl_error($ch);
        $httpCode    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawResponse === false || $curlError !== '') {
            return ['ok' => false, 'error' => $curlError ?: 'Network error connecting to RexPay'];
        }

        $decoded = json_decode($rawResponse, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'error' => 'Invalid JSON response (HTTP ' . $httpCode . ')'];
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $apiMsg = $decoded['responseDescription'] ?? $decoded['message'] ?? $decoded['error'] ?? ('HTTP ' . $httpCode);
            return ['ok' => false, 'error' => (string) $apiMsg, 'data' => $decoded];
        }

        return ['ok' => true, 'data' => $decoded];
    }

    /**
     * Resolve customer email and display name from logged-in contact or client records.
     *
     * @param object $invoice
     * @return array{email:string,name:string}
     */
    private function resolve_customer_info($invoice): array
    {
        $this->ci->load->model('clients_model');
        $email = '';
        $name  = '';

        if (is_client_logged_in()) {
            $contact = $this->ci->clients_model->get_contact(get_contact_user_id());
            if ($contact) {
                $email = (string) ($contact->email ?? '');
                $name  = trim(($contact->firstname ?? '') . ' ' . ($contact->lastname ?? ''));
            }
        }

        if ($email === '') {
            $primaryId = get_primary_contact_user_id($invoice->clientid);
            if ($primaryId) {
                $contact = $this->ci->clients_model->get_contact($primaryId);
                if ($contact) {
                    $email = (string) ($contact->email ?? '');
                    $name  = trim(($contact->firstname ?? '') . ' ' . ($contact->lastname ?? ''));
                }
            }
        }

        if ($email === '') {
            $contacts = $this->ci->clients_model->get_contacts($invoice->clientid);
            if (!empty($contacts[0])) {
                $email = (string) ($contacts[0]['email'] ?? '');
                $name  = trim(($contacts[0]['firstname'] ?? '') . ' ' . ($contacts[0]['lastname'] ?? ''));
            }
        }

        if ($email === '') {
            $email = 'client-' . (int) $invoice->clientid . '@q4iltd.com';
        }
        if ($name === '') {
            $name = (string) ($invoice->client->company ?? ('Client #' . (int) $invoice->clientid));
        }

        return ['email' => $email, 'name' => $name];
    }

    /**
     * Resolve the payment attempt object from attempt reference or encoded transaction reference.
     *
     * @param string $reference
     * @param string|null $attemptReference
     * @return object|null
     */
    private function resolve_attempt(string $reference, ?string $attemptReference)
    {
        if ($attemptReference) {
            $this->ci->load->model('payment_attempts_model');
            $attempt = $this->ci->payment_attempts_model->getByReference($attemptReference, $this->getId());
            if ($attempt) {
                return $attempt;
            }
        }

        return $this->parse_attempt_from_reference($reference);
    }

    /**
     * Resolve expected payment total (invoice amount + gateway fee) for verification.
     *
     * @param string $reference
     * @param object $invoice
     * @param object|null $attempt
     * @return float
     */
    private function resolve_expected_amount(string $reference, $invoice, $attempt): float
    {
        if ($attempt) {
            return round((float) $attempt->amount + (float) $attempt->fee, 2);
        }

        $sessionData = $this->ci->session->userdata('rexpay_tx_' . $reference);
        if (is_array($sessionData) && isset($sessionData['expected_amount'])) {
            return round((float) $sessionData['expected_amount'], 2);
        }

        return round((float) get_invoice_total_left_to_pay($invoice->id, $invoice->total), 2);
    }
}
