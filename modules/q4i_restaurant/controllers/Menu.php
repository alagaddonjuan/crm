<?php

defined('BASEPATH') or exit('No direct script access allowed');

defined('Q4I_RESTAURANT_MODULE_NAME') or define('Q4I_RESTAURANT_MODULE_NAME', 'q4i_restaurant');

class Menu extends ClientsController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_restaurant/q4i_restaurant');
        $this->load->model('q4i_restaurant/q4i_restaurant_model', 'rest_model');
        q4i_restaurant_ensure_schema($this);
    }

    /**
     * Public digital menu without a bound table (walk-in or wall QR).
     *
     * @return void
     */
    public function index()
    {
        return $this->render_menu(null);
    }

    /**
     * Table-specific public digital menu via QR token (/dine/{qr_token}).
     *
     * @param string $token
     * @return void
     */
    public function table($token = '')
    {
        $table = $this->rest_model->get_table_by_token($token);
        if (!$table || $table->status === 'disabled') {
            show_404();
        }
        return $this->render_menu($table);
    }

    private function render_menu($table = null)
    {
        $data['settings']     = q4i_restaurant_get_settings();
        $data['table']        = $table;
        $data['categories']   = $this->rest_model->get_categories(true);
        $data['items']        = $this->rest_model->get_menu_items(['available_only' => true, 'qr_only' => true]);
        $data['company_name'] = get_option('companyname') ?: 'Q4I Restaurant';
        $data['company_phone']= get_option('invoice_company_phonenumber');
        $data['company_addr'] = get_option('invoice_company_address');

        $this->load->view('q4i_restaurant/public/menu', $data);
    }

    /**
     * AJAX / Form submission for diner self-ordering (Pay Later or Pay Before Kitchen).
     *
     * @return void
     */
    public function submit_order()
    {
        $settings = q4i_restaurant_get_settings();
        if ($settings['qr_mode'] === 'view_only') {
            return $this->json_or_redirect(false, _l('q4i_rest_qr_disabled_ordering'), site_url('dine'), 403);
        }

        try {
            $post = $this->input->post(null, true);
            $items = is_string($post['items'] ?? null) ? json_decode($post['items'], true) : ($post['items'] ?? []);

            $tableId = 0;
            if (!empty($post['table_token'])) {
                $tbl = $this->rest_model->get_table_by_token($post['table_token']);
                if ($tbl && $tbl->status !== 'disabled') {
                    $tableId = (int) $tbl->id;
                }
            }

            $order = $this->rest_model->create_order([
                'source'           => 'qr_diner',
                'order_type'       => $tableId > 0 ? 'qr_table' : ($post['order_type'] ?? 'takeaway'),
                'table_id'         => $tableId,
                'customer_name'    => trim((string) ($post['customer_name'] ?? '')) ?: ($tableId > 0 ? 'Table Guest' : 'Diner Guest'),
                'customer_phone'   => trim((string) ($post['customer_phone'] ?? '')),
                'delivery_address' => trim((string) ($post['delivery_address'] ?? '')),
                'guest_count'      => max(1, (int) ($post['guest_count'] ?? 1)),
                'notes'            => trim((string) ($post['notes'] ?? '')),
                'items'            => (array) $items,
            ]);

            $statusUrl = site_url('dine/order/' . $order->order_hash);
            $nextUrl   = $statusUrl;

            // Pay-Before-Kitchen directs guest straight to Perfex payment page (Paystack/RexPay/Rave/Stripe)
            if ($order->status === 'awaiting_payment' && (int) $order->perfex_invoice_id > 0 && !empty($order->invoice_hash)) {
                $nextUrl = site_url('invoice/' . (int) $order->perfex_invoice_id . '/' . $order->invoice_hash);
            }

            return $this->json_or_redirect(true, 'Order #' . $order->order_number . ' submitted!', $nextUrl, 200, [
                'order_number' => $order->order_number,
                'order_hash'   => $order->order_hash,
                'status'       => $order->status,
                'status_url'   => $statusUrl,
                'redirect_url' => $nextUrl,
            ]);
        } catch (\Throwable $e) {
            return $this->json_or_redirect(false, $e->getMessage(), site_url('dine'), 400);
        }
    }

    /**
     * Live QR diner order status tracker (/dine/order/{order_hash}).
     *
     * @param string $hash
     * @return void
     */
    public function status($hash = '')
    {
        $order = $this->rest_model->get_order_by_hash($hash);
        if (!$order) {
            show_404();
        }

        if ($this->input->get('json') == '1') {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'ok'             => true,
                    'status'         => $order->status,
                    'payment_status' => $order->payment_status,
                    'token_number'   => (int) $order->token_number,
                    'ready_at'       => $order->ready_at,
                ]));
            return;
        }

        $data['order']        = $order;
        $data['settings']     = q4i_restaurant_get_settings();
        $data['company_name'] = get_option('companyname') ?: 'Q4I Restaurant';
        $data['feedback']     = $this->db->where('order_id', (int) $order->id)->get(db_prefix() . 'q4i_rest_feedback')->row();
        $this->load->view('q4i_restaurant/public/order_status', $data);
    }

    public function submit_feedback($hash = '')
    {
        try {
            $post = $this->input->post(null, true);
            $fb   = $this->rest_model->feedback_ai()->submitGuestFeedback($hash, (array) $post);
            $msg  = ($fb->reward_coupon_code)
                ? "Thank you — a Manager has been alerted & coupon {$fb->reward_coupon_code} issued for your next visit."
                : 'Thank you for rating your experience!';
            return $this->json_or_redirect(true, $msg, site_url('dine/order/' . $hash), 200, ['feedback' => $fb]);
        } catch (\Throwable $e) {
            return $this->json_or_redirect(false, $e->getMessage(), site_url('dine/order/' . $hash), 400);
        }
    }

    private function json_or_redirect($ok, $message, $url, $statusCode = 200, array $extra = [])
    {
        if ($this->input->is_ajax_request() || $this->input->post('ajax') == '1') {
            $payload = array_merge(['ok' => $ok, 'message' => $message, 'redirect_url' => $url], $extra);
            $this->output
                ->set_status_header($statusCode)
                ->set_content_type('application/json')
                ->set_output(json_encode($payload));
            return;
        }

        redirect($url);
    }
}
