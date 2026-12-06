<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_restaurant extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (staff_cant('view', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        $this->load->helper('q4i_restaurant/q4i_restaurant');
        $this->load->model('q4i_restaurant/q4i_restaurant_model', 'rest_model');
    }

    public function index()
    {
        return $this->pos();
    }

    /**
     * Unified Touchscreen Counter / Table / VIP Tab POS Terminal.
     *
     * @return void
     */
    public function pos()
    {
        $settings = q4i_restaurant_get_settings();
        $data['title']       = _l('q4i_rest_pos') . ' — ' . _l('q4i_restaurant');
        $data['settings']    = $settings;
        $data['presets']     = q4i_restaurant_presets();
        $data['categories']  = $this->rest_model->get_categories(true);
        $data['items']       = $this->rest_model->get_menu_items(['available_only' => true]);
        $data['tables']      = $this->rest_model->get_tables();
        $data['open_orders'] = $this->rest_model->get_orders(['open_only' => true], 40);

        $tableId = (int) $this->input->get('table_id');
        $orderId = (int) $this->input->get('order_id');
        $data['preselect_table_id'] = $tableId;
        $data['active_order']       = $orderId > 0 ? $this->rest_model->get_order($orderId) : null;

        $this->load->model('clients_model');
        $data['clients'] = $this->db->select('userid, company')->where('active', 1)->order_by('company', 'ASC')->limit(200)->get(db_prefix() . 'clients')->result();

        $this->load->view('q4i_restaurant/pos', $data);
    }

    /**
     * AJAX: Create a new POS / Dine-in / VIP Tab order and optionally settle payment immediately.
     *
     * @return void
     */
    public function create_order()
    {
        if (staff_cant('create', Q4I_RESTAURANT_MODULE_NAME)) {
            return $this->json_response(['ok' => false, 'message' => _l('q4i_rest_permission_denied')], 403);
        }

        try {
            $raw = $this->input->post(null, true);
            $items = is_string($raw['items'] ?? null) ? json_decode($raw['items'], true) : ($raw['items'] ?? []);

            $order = $this->rest_model->create_order([
                'source'           => ($raw['order_type'] ?? '') === 'vip_tab' ? 'vip_tab' : 'pos',
                'order_type'       => $raw['order_type'] ?? 'counter',
                'table_id'         => (int) ($raw['table_id'] ?? 0),
                'tab_label'        => $raw['tab_label'] ?? '',
                'clientid'         => (int) ($raw['clientid'] ?? 0),
                'customer_name'    => $raw['customer_name'] ?? 'Walk-in Guest',
                'customer_phone'   => $raw['customer_phone'] ?? '',
                'delivery_address' => $raw['delivery_address'] ?? '',
                'guest_count'      => (int) ($raw['guest_count'] ?? 1),
                'discount_amount'  => (float) ($raw['discount_amount'] ?? 0),
                'notes'            => $raw['notes'] ?? '',
                'items'            => (array) $items,
            ]);

            if (!empty($raw['settle_now']) && (float) ($raw['pay_amount'] ?? 0) > 0) {
                $settled = $this->rest_model->record_payment((int) $order->id, [
                    'amount'         => (float) $raw['pay_amount'],
                    'payment_method' => $raw['payment_method'] ?? 'cash',
                    'reference'      => $raw['payment_reference'] ?? '',
                    'split_label'    => $raw['split_label'] ?? 'Full Bill',
                    'close_on_paid'  => !empty($raw['close_on_paid']),
                ]);
                $order = $settled['order'];
            }

            return $this->json_response([
                'ok'          => true,
                'message'     => sprintf(_l('q4i_rest_order_created'), $order->order_number),
                'order'       => $order,
                'receipt_url' => admin_url('q4i_restaurant/receipt/' . $order->id),
            ]);
        } catch (\Throwable $e) {
            return $this->json_response(['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * AJAX: Append extra round of items onto an active Dine-In or VIP Tab order.
     *
     * @param int $orderId
     * @return void
     */
    public function add_to_order($orderId)
    {
        if (staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME)) {
            return $this->json_response(['ok' => false, 'message' => _l('q4i_rest_permission_denied')], 403);
        }

        try {
            $raw   = $this->input->post(null, true);
            $items = is_string($raw['items'] ?? null) ? json_decode($raw['items'], true) : ($raw['items'] ?? []);
            $order = $this->rest_model->add_items_to_order((int) $orderId, (array) $items);

            return $this->json_response([
                'ok'      => true,
                'message' => 'Items added to order #' . $order->order_number,
                'order'   => $order,
            ]);
        } catch (\Throwable $e) {
            return $this->json_response(['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * AJAX: Record full, partial, or split-bill payment on an order.
     *
     * @param int $orderId
     * @return void
     */
    public function record_payment($orderId)
    {
        if (staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME)) {
            return $this->json_response(['ok' => false, 'message' => _l('q4i_rest_permission_denied')], 403);
        }

        try {
            $raw = $this->input->post(null, true);
            $splitItems = [];
            if (!empty($raw['split_item_ids'])) {
                $splitItems = is_string($raw['split_item_ids'])
                    ? (json_decode($raw['split_item_ids'], true) ?: [])
                    : (array) $raw['split_item_ids'];
            }

            $res = $this->rest_model->record_payment((int) $orderId, [
                'amount'         => (float) ($raw['amount'] ?? 0),
                'payment_method' => $raw['payment_method'] ?? 'cash',
                'split_label'    => $raw['split_label'] ?? 'Full Bill',
                'reference'      => $raw['reference'] ?? '',
                'note'           => $raw['note'] ?? '',
                'split_item_ids' => $splitItems,
                'close_on_paid'  => !isset($raw['close_on_paid']) || !empty($raw['close_on_paid']),
            ]);

            return $this->json_response([
                'ok'      => true,
                'message' => _l('q4i_rest_payment_recorded'),
                'order'   => $res['order'],
            ]);
        } catch (\Throwable $e) {
            return $this->json_response(['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function get_order_json($orderId)
    {
        $order = $this->rest_model->get_order((int) $orderId);
        if (!$order) {
            return $this->json_response(['ok' => false, 'message' => 'Order not found'], 404);
        }
        return $this->json_response(['ok' => true, 'order' => $order]);
    }

    /* =========================================================================
     * FLOOR MAP, TABLES & QR TENTS
     * ====================================================================== */

    public function tables()
    {
        $data['title']    = _l('q4i_rest_tables');
        $data['settings'] = q4i_restaurant_get_settings();
        $data['zones']    = $this->rest_model->get_zones();
        $data['tables']   = $this->rest_model->get_tables();
        $this->load->view('q4i_restaurant/tables', $data);
    }

    public function save_zone()
    {
        if (staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        try {
            $this->rest_model->save_zone($this->input->post(null, true));
            set_alert('success', _l('q4i_rest_saved'));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/tables'));
    }

    public function save_table()
    {
        if (staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        try {
            $this->rest_model->save_table($this->input->post(null, true));
            set_alert('success', _l('q4i_rest_saved'));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/tables'));
    }

    public function delete_table($id)
    {
        if (staff_cant('delete', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        $this->rest_model->delete_table((int) $id);
        set_alert('success', _l('deleted', 'Table'));
        redirect(admin_url('q4i_restaurant/tables'));
    }

    public function print_qr($tableId = 0)
    {
        $data['settings'] = q4i_restaurant_get_settings();
        $tables = $this->rest_model->get_tables();
        if ((int) $tableId > 0) {
            $tables = array_values(array_filter($tables, static function ($t) use ($tableId) {
                return (int) $t->id === (int) $tableId;
            }));
        }
        $data['tables'] = $tables;
        $data['company_name'] = get_option('companyname') ?: 'Q4I Restaurant';
        $this->load->view('q4i_restaurant/print_qr', $data);
    }

    /* =========================================================================
     * KITCHEN DISPLAY SYSTEM (KDS)
     * ====================================================================== */

    public function kitchen()
    {
        $station = trim((string) $this->input->get('station', true));
        $data['title']    = _l('q4i_rest_kitchen');
        $data['settings'] = q4i_restaurant_get_settings();
        $data['station']  = $station ?: 'all';
        $data['tickets']  = $this->rest_model->get_kds_tickets($data['station']);
        $this->load->view('q4i_restaurant/kitchen', $data);
    }

    public function kds_tickets_json()
    {
        $station = trim((string) $this->input->get('station', true)) ?: 'all';
        $tickets = $this->rest_model->get_kds_tickets($station);
        return $this->json_response(['ok' => true, 'tickets' => $tickets, 'server_time' => date('H:i:s')]);
    }

    public function kds_update()
    {
        if (staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME)) {
            return $this->json_response(['ok' => false, 'message' => _l('q4i_rest_permission_denied')], 403);
        }

        $orderId = (int) $this->input->post('order_id');
        $action  = trim((string) $this->input->post('status', true));
        $station = trim((string) $this->input->post('station', true));

        if ($action === 'approve_fire') {
            $ok = $this->rest_model->fire_order_to_kitchen($orderId);
        } else {
            $ok = $this->rest_model->update_kds_status($orderId, $action, $station);
        }

        return $this->json_response([
            'ok'      => (bool) $ok,
            'message' => $ok ? _l('q4i_rest_kds_updated') : 'Failed to update kitchen ticket',
        ]);
    }

    /* =========================================================================
     * ORDERS, RECEIPTS & INVOICE SYNC
     * ====================================================================== */

    public function orders()
    {
        $status = trim((string) $this->input->get('status', true));
        $from   = trim((string) $this->input->get('date_from', true)) ?: date('Y-m-d', strtotime('-7 days'));
        $to     = trim((string) $this->input->get('date_to', true)) ?: date('Y-m-d');

        $filters = ['date_from' => $from, 'date_to' => $to];
        if ($status !== '') {
            $filters['status'] = $status;
        }

        $data['title']     = _l('q4i_rest_orders');
        $data['settings']  = q4i_restaurant_get_settings();
        $data['orders']    = $this->rest_model->get_orders($filters, 200);
        $data['filter_status'] = $status;
        $data['date_from'] = $from;
        $data['date_to']   = $to;
        $this->load->view('q4i_restaurant/orders', $data);
    }

    public function receipt($orderId)
    {
        $order = $this->rest_model->get_order((int) $orderId);
        if (!$order) {
            show_404();
        }
        $data['order']        = $order;
        $data['settings']     = q4i_restaurant_get_settings();
        $data['company_name'] = get_option('companyname') ?: 'Q4I Restaurant';
        $data['company_addr'] = get_option('invoice_company_address');
        $data['company_phone']= get_option('invoice_company_phonenumber');
        $this->load->view('q4i_restaurant/receipt', $data);
    }

    public function sync_invoice($orderId)
    {
        if (staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        $invoice = $this->rest_model->sync_perfex_invoice((int) $orderId);
        if ($invoice) {
            set_alert('success', 'Linked to Perfex Invoice ' . format_invoice_number($invoice->id));
        } else {
            set_alert('danger', 'Could not create Perfex Invoice.');
        }
        redirect(admin_url('q4i_restaurant/orders'));
    }

    /* =========================================================================
     * MENU ITEMS, CATEGORIES & WAREHOUSE RECIPE BOM
     * ====================================================================== */

    public function menu()
    {
        $data['title']              = _l('q4i_rest_menu');
        $data['settings']           = q4i_restaurant_get_settings();
        $data['categories']         = $this->rest_model->get_categories();
        $data['items']              = $this->rest_model->get_menu_items();
        $data['warehouse_ready']    = q4i_restaurant_warehouse_available();
        $data['warehouse_items']    = $this->rest_model->get_warehouse_commodities();
        $data['warehouses']         = $this->rest_model->get_warehouses();

        $allRecipes = $this->rest_model->get_recipes();
        $recipesByItem = [];
        foreach ($allRecipes as $rec) {
            $recipesByItem[(int) $rec->menu_item_id][] = $rec;
        }
        $data['recipes_by_item'] = $recipesByItem;

        $this->load->view('q4i_restaurant/menu_manage', $data);
    }

    public function save_category()
    {
        if (staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        try {
            $this->rest_model->save_category($this->input->post(null, true));
            set_alert('success', _l('q4i_rest_saved'));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/menu'));
    }

    public function save_item()
    {
        if (staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);
            $uploadedImage = $this->handle_menu_image_upload();
            $this->rest_model->save_menu_item($post, $uploadedImage);
            set_alert('success', _l('q4i_rest_saved'));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/menu'));
    }

    public function delete_item($id)
    {
        if (staff_cant('delete', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        $this->rest_model->delete_menu_item((int) $id);
        set_alert('success', _l('deleted', 'Menu item'));
        redirect(admin_url('q4i_restaurant/menu'));
    }

    public function toggle_availability($id)
    {
        if (staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME)) {
            return $this->json_response(['ok' => false, 'message' => _l('q4i_rest_permission_denied')], 403);
        }
        $item = $this->rest_model->get_menu_item((int) $id);
        if (!$item) {
            return $this->json_response(['ok' => false], 404);
        }
        $next = (int) $item->is_available === 1 ? 0 : 1;
        $this->db->where('id', (int) $id)->update(db_prefix() . 'q4i_rest_menu_items', ['is_available' => $next]);
        return $this->json_response(['ok' => true, 'is_available' => $next]);
    }

    public function save_recipe()
    {
        if (staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        $menuItemId = (int) $this->input->post('menu_item_id');
        $whIds      = (array) $this->input->post('warehouse_item_id');
        $qtys       = (array) $this->input->post('qty_per_portion');
        $whLocs     = (array) $this->input->post('warehouse_id');
        $units      = (array) $this->input->post('unit_label', true);

        $rows = [];
        foreach ($whIds as $idx => $whId) {
            $rows[] = [
                'warehouse_item_id' => (int) $whId,
                'qty_per_portion'   => (float) ($qtys[$idx] ?? 0),
                'warehouse_id'      => (int) ($whLocs[$idx] ?? 0),
                'unit_label'        => (string) ($units[$idx] ?? ''),
            ];
        }
        $this->rest_model->save_recipes($menuItemId, $rows);
        set_alert('success', _l('q4i_rest_saved'));
        redirect(admin_url('q4i_restaurant/menu'));
    }

    /* =========================================================================
     * SHIFT Z-REPORT & ANALYTICS
     * ====================================================================== */

    public function reports()
    {
        $from = trim((string) $this->input->get('date_from', true)) ?: date('Y-m-d');
        $to   = trim((string) $this->input->get('date_to', true)) ?: date('Y-m-d');

        $data['title']   = _l('q4i_rest_reports');
        $data['report']  = $this->rest_model->get_shift_report($from, $to);
        $data['settings']= q4i_restaurant_get_settings();
        $this->load->view('q4i_restaurant/reports', $data);
    }

    /* =========================================================================
     * SETTINGS & 3-MODE ONBOARDING CONFIGURATOR
     * ====================================================================== */

    public function settings()
    {
        if (!is_admin() && staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }

        if ($this->input->post()) {
            $post = $this->input->post(null, true);
            $allowedKeys = [
                'q4i_rest_venue_mode',
                'q4i_rest_qr_mode',
                'q4i_rest_billing_mode',
                'q4i_rest_stock_mode',
                'q4i_rest_qr_require_approval',
                'q4i_rest_enable_takeaway',
                'q4i_rest_enable_split_bill',
                'q4i_rest_service_charge_pct',
                'q4i_rest_vat_pct',
                'q4i_rest_kds_refresh_seconds',
                'q4i_rest_walkin_client_id',
                'q4i_rest_receipt_footer',
            ];

            foreach ($allowedKeys as $key) {
                $val = isset($post[$key]) ? trim((string) $post[$key]) : '0';
                update_option($key, $val);
            }
            update_option('q4i_rest_active_preset', 'custom');
            update_option('q4i_rest_onboarding_done', '1');

            set_alert('success', _l('q4i_rest_saved'));
            redirect(admin_url('q4i_restaurant/settings'));
        }

        $data['title']    = _l('q4i_rest_settings');
        $data['settings'] = q4i_restaurant_get_settings();
        $data['presets']  = q4i_restaurant_presets();
        $data['warehouse_ready'] = q4i_restaurant_warehouse_available();
        $data['clients']  = $this->db->select('userid, company')->where('active', 1)->order_by('company', 'ASC')->limit(200)->get(db_prefix() . 'clients')->result();
        $this->load->view('q4i_restaurant/settings', $data);
    }

    public function apply_preset()
    {
        if (!is_admin() && staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME)) {
            return $this->json_response(['ok' => false, 'message' => _l('q4i_rest_permission_denied')], 403);
        }
        $preset = trim((string) $this->input->post('preset', true));
        $ok = q4i_restaurant_apply_preset($preset);

        if ($this->input->is_ajax_request()) {
            return $this->json_response([
                'ok'       => $ok,
                'message'  => $ok ? _l('q4i_rest_preset_applied') : 'Unknown preset.',
                'settings' => q4i_restaurant_get_settings(),
            ], $ok ? 200 : 400);
        }

        set_alert($ok ? 'success' : 'danger', $ok ? _l('q4i_rest_preset_applied') : 'Unknown preset.');
        redirect(admin_url('q4i_restaurant/pos'));
    }

    private function handle_menu_image_upload()
    {
        if (empty($_FILES['image']['name']) || (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }

        $uploadDir = q4i_restaurant_upload_path('menu');
        $ext = strtolower(pathinfo((string) $_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            throw new \RuntimeException('Allowed dish image types: JPG, PNG, WEBP, GIF.');
        }

        $filename = 'dish-' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
            throw new \RuntimeException('Failed to save uploaded dish image.');
        }

        return $filename;
    }

    private function json_response(array $payload, $status = 200)
    {
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json')
            ->set_output(json_encode($payload));
    }
}
