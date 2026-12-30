<?php

defined('BASEPATH') or exit('No direct script access allowed');

defined('Q4I_RESTAURANT_MODULE_NAME') or define('Q4I_RESTAURANT_MODULE_NAME', 'q4i_restaurant');

class Q4i_restaurant extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (!is_admin() && staff_cant('view', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        if (_l('q4i_restaurant') === 'q4i_restaurant' && isset($this->lang)) {
            $langFile = dirname(__DIR__) . '/language/english/q4i_restaurant_lang.php';
            if (is_file($langFile)) {
                $lang = [];
                include $langFile;
                if (!empty($lang) && is_array($lang)) {
                    $this->lang->language = array_merge($this->lang->language, $lang);
                }
            }
        }
        $this->load->helper('q4i_restaurant/q4i_restaurant');
        $this->load->model('q4i_restaurant/q4i_restaurant_model', 'rest_model');
        q4i_restaurant_ensure_schema($this);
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
        $data['branches']    = $this->rest_model->branch_finance()->getBranches(true, false);
        $data['active_branch_id'] = q4i_restaurant_resolve_active_branch_id($data['branches']);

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
                'branch_id'         => (int) ($raw['branch_id'] ?? q4i_restaurant_resolve_active_branch_id()),
                'client_order_uuid' => $raw['client_order_uuid'] ?? '',
                'source'            => ($raw['order_type'] ?? '') === 'vip_tab' ? 'vip_tab' : 'pos',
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
            if (!empty($post['q4i_rest_void_pin'])) {
                update_option('q4i_rest_void_pin', trim((string) $post['q4i_rest_void_pin']));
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

    /* =========================================================================
     * SLICE R1: UNLIMITED MULTI-BRANCHES, PETTY CASH, NIGHT AUDIT & LOANS
     * ====================================================================== */

    public function switch_branch($branchId = 0)
    {
        $branchId = (int) ($branchId ?: $this->input->get('branch_id'));
        if ($branchId > 0 && isset($this->session)) {
            $this->session->set_userdata('q4i_rest_active_branch_id', $branchId);
        }
        $ref = $_SERVER['HTTP_REFERER'] ?? admin_url('q4i_restaurant/pos');
        redirect($ref);
    }

    public function branches()
    {
        if (!is_admin() && staff_cant('branch_manager', Q4I_RESTAURANT_MODULE_NAME)
            && staff_cant('ops_approver', Q4I_RESTAURANT_MODULE_NAME)
            && staff_cant('md_owner', Q4I_RESTAURANT_MODULE_NAME)
            && staff_cant('accountant', Q4I_RESTAURANT_MODULE_NAME)
            && staff_cant('view', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }

        $fin        = $this->rest_model->branch_finance();
        $dateFrom   = trim((string) ($this->input->get('date_from', true) ?: date('Y-m-01')));
        $dateTo     = trim((string) ($this->input->get('date_to', true) ?: date('Y-m-d')));

        $data['title']             = _l('q4i_rest_branches');
        $data['settings']          = q4i_restaurant_get_settings();
        $data['branches']          = $fin->getBranches(false, true);
        $data['comparison']        = $fin->getGroupBranchComparison($dateFrom, $dateTo);
        $data['date_from']         = $dateFrom;
        $data['date_to']           = $dateTo;
        $data['acc_clients']       = $this->db->table_exists(db_prefix() . 'q4i_acc_clients')
            ? $this->db->order_by('id', 'ASC')->get(db_prefix() . 'q4i_acc_clients')->result() : [];
        $data['warehouses']        = $this->db->table_exists(db_prefix() . 'warehouse')
            ? $this->db->order_by('warehouse_id', 'ASC')->get(db_prefix() . 'warehouse')->result() : [];

        $this->load->view('q4i_restaurant/branches', $data);
    }

    public function save_branch()
    {
        if (!is_admin() && staff_cant('md_owner', Q4I_RESTAURANT_MODULE_NAME) && staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);
            $br   = $this->rest_model->branch_finance()->saveBranch($post);
            set_alert('success', "Branch '{$br->name}' ({$br->branch_code}) saved and Imprest Wallet ready.");
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/branches'));
    }

    public function petty_cash()
    {
        $fin      = $this->rest_model->branch_finance();
        $pc       = $this->rest_model->petty_cash();
        $branches = $fin->getBranches(true, true);
        $branchId = q4i_restaurant_resolve_active_branch_id($branches);

        $data['title']            = _l('q4i_rest_petty_cash');
        $data['settings']         = q4i_restaurant_get_settings();
        $data['branches']         = $branches;
        $data['active_branch_id'] = $branchId;
        $data['wallet']           = $branchId > 0 ? $pc->getWallet($branchId) : null;
        $data['requisitions']     = $pc->getRequisitions(0, '', 80);
        $data['staff_list']       = $this->db->select('staffid, firstname, lastname')->where('active', 1)->order_by('firstname', 'ASC')->get(db_prefix() . 'staff')->result();

        $this->load->view('q4i_restaurant/petty_cash', $data);
    }

    public function submit_petty_req()
    {
        try {
            $post     = $this->input->post(null, true);
            $branchId = (int) ($post['branch_id'] ?? q4i_restaurant_resolve_active_branch_id());
            $req      = $this->rest_model->petty_cash()->submitRequisition($branchId, $post, get_staff_user_id());
            $msg      = "Requisition {$req->req_code} submitted (Tier {$req->required_tier} approval required).";
            if (!empty($req->anomaly_note)) {
                $msg .= ' ' . $req->anomaly_note;
            }
            set_alert(!empty($req->anomaly_note) ? 'warning' : 'success', $msg);
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/petty_cash'));
    }

    public function approve_petty_req($reqId)
    {
        try {
            $tier = 1;
            if (is_admin() || staff_can('md_owner', Q4I_RESTAURANT_MODULE_NAME)) {
                $tier = 3;
            } elseif (staff_can('ops_approver', Q4I_RESTAURANT_MODULE_NAME)) {
                $tier = 2;
            } elseif (staff_cant('branch_manager', Q4I_RESTAURANT_MODULE_NAME) && staff_cant('approve_qr', Q4I_RESTAURANT_MODULE_NAME)) {
                access_denied(Q4I_RESTAURANT_MODULE_NAME);
            }
            $req = $this->rest_model->petty_cash()->approveRequisition((int) $reqId, get_staff_user_id(), $tier);
            set_alert('success', "Requisition {$req->req_code} approved for disbursement.");
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/petty_cash'));
    }

    public function disburse_petty_req($reqId)
    {
        try {
            $req = $this->rest_model->petty_cash()->disburseCash((int) $reqId, get_staff_user_id());
            set_alert('success', "Cash disbursed for {$req->req_code}. Branch imprest wallet updated.");
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/petty_cash'));
    }

    public function settle_petty_evidence($reqId)
    {
        try {
            $post       = $this->input->post(null, true);
            $actual     = (float) ($post['actual_spent'] ?? 0);
            $waiverFlag = !empty($post['manager_waiver']) && (is_admin() || staff_can('branch_manager', Q4I_RESTAURANT_MODULE_NAME) || staff_can('ops_approver', Q4I_RESTAURANT_MODULE_NAME) || staff_can('md_owner', Q4I_RESTAURANT_MODULE_NAME));
            $waiverId   = $waiverFlag ? get_staff_user_id() : 0;

            $savedRel = '';
            if (!empty($_FILES['evidence_file']['name']) && (int) ($_FILES['evidence_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $dir = q4i_restaurant_upload_path('petty_cash');
                $ext = strtolower(pathinfo((string) $_FILES['evidence_file']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'mp4', 'mov'], true)) {
                    throw new \RuntimeException('Allowed evidence files: JPG, PNG, PDF, MP4.');
                }
                $fname = 'pc-' . (int) $reqId . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (!move_uploaded_file($_FILES['evidence_file']['tmp_name'], $dir . $fname)) {
                    throw new \RuntimeException('Could not save uploaded receipt/video file.');
                }
                $savedRel = str_ireplace(str_replace('\\', '/', FCPATH), '', $dir . $fname);
            }

            $req = $this->rest_model->petty_cash()->submitActualSpendAndEvidence((int) $reqId, $actual, $savedRel, $waiverId);
            set_alert('success', "Retirement logged for {$req->req_code}. Change due: NGN " . number_format((float) $req->change_returned, 2));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/petty_cash'));
    }

    public function close_petty_req($reqId)
    {
        if (!is_admin() && staff_cant('accountant', Q4I_RESTAURANT_MODULE_NAME) && staff_cant('branch_manager', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        try {
            $req = $this->rest_model->petty_cash()->closeRequisitionAndPost((int) $reqId, get_staff_user_id());
            set_alert('success', "Voucher {$req->req_code} closed & posted to GL (#{$req->gl_journal_id}). Requester unlocked.");
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/petty_cash'));
    }

    public function replenish_petty_wallet()
    {
        if (!is_admin() && staff_cant('md_owner', Q4I_RESTAURANT_MODULE_NAME) && staff_cant('accountant', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        try {
            $post     = $this->input->post(null, true);
            $branchId = (int) ($post['branch_id'] ?? 0);
            $topUp    = (float) ($post['topup_amount'] ?? 0);
            $limit    = isset($post['float_limit']) && $post['float_limit'] !== '' ? (float) $post['float_limit'] : null;
            $w        = $this->rest_model->petty_cash()->replenishWallet($branchId, $topUp, $limit);
            set_alert('success', 'Imprest wallet replenished. Current balance: NGN ' . number_format((float) $w->current_balance, 2));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/petty_cash'));
    }

    public function night_audit()
    {
        $fin      = $this->rest_model->branch_finance();
        $loansSvc = $this->rest_model->loans();
        $branches = $fin->getBranches(true, false);
        $branchId = q4i_restaurant_resolve_active_branch_id($branches);
        $auditDt  = trim((string) ($this->input->get('audit_date', true) ?: date('Y-m-d')));

        $data['title']            = _l('q4i_rest_night_audit');
        $data['settings']         = q4i_restaurant_get_settings();
        $data['branches']         = $branches;
        $data['active_branch_id'] = $branchId;
        $data['audit_date']       = $auditDt;
        $data['expected']         = $branchId > 0 ? $fin->getExpectedShiftTotals($branchId, $auditDt) : [];
        $data['recent_audits']    = $fin->getRecentNightAudits(0, 30);
        $data['loans']            = $loansSvc->getLoans(-1, '');
        $data['loan_summary']     = $loansSvc->getPortfolioSummary(-1);
        $data['staff_list']       = $this->db->select('staffid, firstname, lastname')->where('active', 1)->order_by('firstname', 'ASC')->get(db_prefix() . 'staff')->result();
        $data['morning_brief']    = $fin->dispatchMorningBrief(date('Y-m-d', strtotime('-1 day')), false);

        $this->load->view('q4i_restaurant/night_audit', $data);
    }

    public function close_night_audit()
    {
        try {
            $post     = $this->input->post(null, true);
            $branchId = (int) ($post['branch_id'] ?? q4i_restaurant_resolve_active_branch_id());
            $na       = $this->rest_model->branch_finance()->closeNightAudit($branchId, $post, get_staff_user_id());
            $msg      = "Night Audit closed for {$na->audit_date}. GL Journal #{$na->gl_journal_id}.";
            if ((float) $na->cash_variance < -0.01) {
                $msg .= " Cash shortage of NGN " . number_format(abs((float) $na->cash_variance), 2) . " logged to cashier IOU (#{$na->hrp_iou_id}).";
            }
            set_alert((float) $na->cash_variance < -0.01 ? 'warning' : 'success', $msg);
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/night_audit'));
    }

    public function create_loan()
    {
        if (!is_admin() && staff_cant('md_owner', Q4I_RESTAURANT_MODULE_NAME) && staff_cant('accountant', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        try {
            $post     = $this->input->post(null, true);
            $branchId = (int) ($post['branch_id'] ?? 0);
            $loan     = $this->rest_model->loans()->createLoan($branchId, $post);
            set_alert('success', "Facility '{$loan->lender_or_staff}' created. Monthly payment: NGN " . number_format((float) $loan->monthly_payment, 2));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/night_audit'));
    }

    public function accrue_loan_month($loanId)
    {
        if (!is_admin() && staff_cant('accountant', Q4I_RESTAURANT_MODULE_NAME) && staff_cant('md_owner', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        try {
            $loan = $this->rest_model->loans()->postMonthlyAccrual((int) $loanId, 0, get_staff_user_id());
            set_alert('success', "Accrued installment #{$loan->accrued_months} for '{$loan->lender_or_staff}'. Outstanding: NGN " . number_format((float) $loan->outstanding_principal, 2));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/night_audit'));
    }

    public function run_depreciation()
    {
        if (!is_admin() && staff_cant('accountant', Q4I_RESTAURANT_MODULE_NAME) && staff_cant('md_owner', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        try {
            $month = trim((string) ($this->input->post('month_code', true) ?: date('Y-m')));
            $res   = $this->rest_model->branch_finance()->runMonthlyAssetDepreciation($month, get_staff_user_id());
            set_alert($res['status'] === 'posted' ? 'success' : 'info', "Depreciation ({$month}): {$res['status']} — NGN " . number_format((float) $res['amount'], 2));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/night_audit'));
    }

    /* =========================================================================
     * SLICE R2: STRONG ROOM PROCUREMENT, YIELD/UOM & INTER-BRANCH WAYBILLS
     * ====================================================================== */

    public function supply_chain()
    {
        $fin      = $this->rest_model->branch_finance();
        $procSvc  = $this->rest_model->procurement();
        $xferSvc  = $this->rest_model->transfers();
        $branches = $fin->getBranches(true, true);

        $isStorekeeperBlind = staff_can('storekeeper', Q4I_RESTAURANT_MODULE_NAME)
            && !is_admin()
            && !staff_can('md_owner', Q4I_RESTAURANT_MODULE_NAME)
            && !staff_can('ops_approver', Q4I_RESTAURANT_MODULE_NAME)
            && !staff_can('accountant', Q4I_RESTAURANT_MODULE_NAME);

        $data['title']             = _l('q4i_rest_supply_chain');
        $data['settings']          = q4i_restaurant_get_settings();
        $data['branches']          = $branches;
        $data['active_branch_id']  = q4i_restaurant_resolve_active_branch_id($branches);
        $data['warehouse_items']   = $this->rest_model->get_warehouse_commodities();
        $data['unit_mappings']     = $procSvc->getAllUnitMappings();
        $data['procurements']      = $procSvc->getProcurements(0, 60);
        $data['expiring_batches']  = $procSvc->getExpiringBatches(7);
        $data['transfers']         = $xferSvc->getTransfers(50);
        $data['hide_cost_blind']   = $isStorekeeperBlind;

        $this->load->view('q4i_restaurant/supply_chain', $data);
    }

    public function save_uom_rule()
    {
        if (!is_admin() && staff_cant('md_owner', Q4I_RESTAURANT_MODULE_NAME) && staff_cant('ops_approver', Q4I_RESTAURANT_MODULE_NAME) && staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);
            $this->rest_model->procurement()->saveUnitMapping((int) ($post['commodity_id'] ?? 0), $post);
            set_alert('success', 'Multi-UOM conversion rule & agreed vendor price saved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/supply_chain'));
    }

    public function create_procure()
    {
        try {
            $post  = $this->input->post(null, true);
            $batch = $this->rest_model->procurement()->createProcurementOrder((int) ($post['branch_id'] ?? 0), $post, get_staff_user_id());
            $msg   = "Purchase request {$batch->batch_code} logged.";
            if (!empty($batch->price_alert)) {
                $msg .= ' ' . $batch->price_alert;
            }
            set_alert(!empty($batch->price_alert) ? 'warning' : 'success', $msg);
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/supply_chain'));
    }

    public function approve_procure($procId)
    {
        if (!is_admin() && staff_cant('md_owner', Q4I_RESTAURANT_MODULE_NAME) && staff_cant('ops_approver', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        try {
            $batch = $this->rest_model->procurement()->approveProcurement((int) $procId, get_staff_user_id());
            set_alert('success', "Batch {$batch->batch_code} approved for Strong Room blind receiving.");
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/supply_chain'));
    }

    public function receive_blind_procure($procId)
    {
        try {
            $post    = $this->input->post(null, true);
            $counted = (float) ($post['blind_received_qty'] ?? 0);
            $expiry  = $post['expiry_date'] ?? null;
            $batch   = $this->rest_model->procurement()->receiveBlindCount((int) $procId, $counted, $expiry, get_staff_user_id());
            set_alert('success', "Blind receipt confirmed for {$batch->batch_code} (Counted: {$batch->blind_received_qty}).");
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/supply_chain'));
    }

    public function record_kitchen_yield($procId)
    {
        try {
            $post  = $this->input->post(null, true);
            $batch = $this->rest_model->procurement()->recordKitchenYield(
                (int) $procId,
                (float) ($post['raw_weight_kg'] ?? 0),
                (float) ($post['usable_yield_kg'] ?? 0)
            );
            $msg = "Kitchen yield logged for {$batch->batch_code}: {$batch->yield_pct}% usable (Waste: {$batch->waste_loss_kg} kg).";
            set_alert(!empty($batch->high_shrinkage_alert) ? 'warning' : 'success', $msg);
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/supply_chain'));
    }

    public function create_waybill()
    {
        try {
            $post = $this->input->post(null, true);
            $xfer = $this->rest_model->transfers()->createTransferRequest(
                (int) ($post['from_branch_id'] ?? 0),
                (int) ($post['to_branch_id'] ?? 0),
                [[
                    'commodity_id'  => (int) ($post['commodity_id'] ?? 0),
                    'qty_requested' => (float) ($post['qty_requested'] ?? 0),
                ]],
                get_staff_user_id()
            );
            set_alert('success', "Inter-branch Waybill {$xfer->waybill_no} created.");
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/supply_chain'));
    }

    public function approve_waybill($transferId)
    {
        if (!is_admin() && staff_cant('md_owner', Q4I_RESTAURANT_MODULE_NAME) && staff_cant('ops_approver', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        try {
            $xfer = $this->rest_model->transfers()->approveTransfer((int) $transferId, get_staff_user_id());
            set_alert('success', "Waybill {$xfer->waybill_no} approved for dispatch.");
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/supply_chain'));
    }

    public function issue_waybill($transferId)
    {
        try {
            $xfer = $this->rest_model->transfers()->issueTransfer((int) $transferId, get_staff_user_id());
            set_alert('success', "Waybill {$xfer->waybill_no} issued — stock deducted from {$xfer->from_code} and in transit.");
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/supply_chain'));
    }

    public function receive_waybill($transferId)
    {
        try {
            $post = $this->input->post(null, true);
            $recMap = [];
            if (!empty($post['received_qty']) && is_array($post['received_qty'])) {
                foreach ($post['received_qty'] as $xiId => $val) {
                    $recMap[(int) $xiId] = (float) $val;
                }
            }
            $xfer = $this->rest_model->transfers()->receiveTransfer((int) $transferId, $recMap, get_staff_user_id());
            $msg  = "Waybill {$xfer->waybill_no} settled ({$xfer->status}). GL Journal #{$xfer->gl_journal_id}.";
            set_alert($xfer->status === 'disputed' ? 'warning' : 'success', $msg);
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/supply_chain'));
    }

    public function issue_to_wip()
    {
        try {
            $post = $this->input->post(null, true);
            $this->rest_model->transfers()->issueToKitchenWip(
                (int) ($post['branch_id'] ?? 0),
                (int) ($post['commodity_id'] ?? 0),
                (float) ($post['qty'] ?? 0),
                get_staff_user_id()
            );
            set_alert('success', 'Daily ingredients issued from Branch Main Store to Kitchen WIP.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/supply_chain'));
    }

    /* =========================================================================
     * SLICE R3: PWA MANIFEST, VOID PIN, ANTI-BUDDY CLOCK-IN, FLEET COD & HR
     * ====================================================================== */

    public function manifest()
    {
        $company = get_option('companyname') ?: 'Q4I Restaurant POS';
        $manifest = [
            'name'             => $company . ' — POS Terminal',
            'short_name'       => 'Q4I POS',
            'start_url'        => admin_url('q4i_restaurant/pos'),
            'display'          => 'standalone',
            'background_color' => '#ffffff',
            'theme_color'      => '#0B3A75',
        ];
        $this->output
            ->set_content_type('application/manifest+json')
            ->set_output(json_encode($manifest));
    }

    public function void_order()
    {
        try {
            $post = $this->input->post(null, true);
            $ord  = $this->rest_model->hr_fleet()->voidOrderWithPin(
                (int) ($post['order_id'] ?? 0),
                (string) ($post['void_pin'] ?? ''),
                (string) ($post['void_reason'] ?? ''),
                get_staff_user_id()
            );
            set_alert('success', "Order {$ord->order_number} voided with Manager PIN approval.");
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/orders'));
    }

    public function operations_hr()
    {
        $fin      = $this->rest_model->branch_finance();
        $hrFleet  = $this->rest_model->hr_fleet();
        $branches = $fin->getBranches(true, false);
        $branchId = q4i_restaurant_resolve_active_branch_id($branches);
        $staffId  = get_staff_user_id();

        $data['title']            = _l('q4i_rest_operations_hr');
        $data['settings']         = q4i_restaurant_get_settings();
        $data['branches']         = $branches;
        $data['active_branch_id'] = $branchId;
        $data['clocks']           = $hrFleet->getRecentClocks(0, 30);
        $data['vehicles']         = $hrFleet->getVehicles(0);
        $data['dispatches']       = $hrFleet->getDispatches(50);
        $data['pending_cod']      = $hrFleet->getPendingRiderCod($staffId);
        $data['hr_records']       = $hrFleet->getHrRecords(0, 50);
        $data['open_orders']      = $this->rest_model->get_orders(['open_only' => true], 50);
        $data['staff_list']       = $this->db->select('staffid, firstname, lastname')->where('active', 1)->order_by('firstname', 'ASC')->get(db_prefix() . 'staff')->result();

        $this->load->view('q4i_restaurant/operations_hr', $data);
    }

    public function clock_in()
    {
        try {
            $post     = $this->input->post(null, true);
            $branchId = (int) ($post['branch_id'] ?? q4i_restaurant_resolve_active_branch_id());
            $post['ip_address'] = $this->input->ip_address();
            $this->rest_model->hr_fleet()->clockIn(get_staff_user_id(), $branchId, $post);
            set_alert('success', 'Shift Clock-In verified (Camera & Location logged).');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/operations_hr'));
    }

    public function clock_out()
    {
        try {
            $res = $this->rest_model->hr_fleet()->clockOut(get_staff_user_id(), q4i_restaurant_resolve_active_branch_id());
            set_alert('success', "Shift Clock-Out recorded cleanly ({$res['total_hours']} hrs).");
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/operations_hr'));
    }

    public function save_vehicle()
    {
        try {
            $post = $this->input->post(null, true);
            $v    = $this->rest_model->hr_fleet()->saveVehicle($post);
            set_alert('success', "Vehicle '{$v->plate_or_code}' saved to fleet.");
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/operations_hr'));
    }

    public function dispatch_order()
    {
        try {
            $post = $this->input->post(null, true);
            $this->rest_model->hr_fleet()->dispatchOrder((int) ($post['order_id'] ?? 0), $post);
            set_alert('success', 'Order assigned to rider for dispatch.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/operations_hr'));
    }

    public function settle_rider_cod($dispatchId)
    {
        try {
            $remitted = (float) $this->input->post('cod_remitted');
            $trip     = $this->rest_model->hr_fleet()->settleRiderCod((int) $dispatchId, $remitted, get_staff_user_id());
            $msg      = "Rider COD settled ({$trip->cod_status}).";
            set_alert($trip->cod_status === 'shortage' ? 'warning' : 'success', $msg);
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/operations_hr'));
    }

    public function issue_hr_record()
    {
        if (!is_admin() && staff_cant('branch_manager', Q4I_RESTAURANT_MODULE_NAME) && staff_cant('ops_approver', Q4I_RESTAURANT_MODULE_NAME) && staff_cant('md_owner', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);
            $rec  = $this->rest_model->hr_fleet()->issueHrRecord((int) ($post['staff_id'] ?? 0), (int) ($post['branch_id'] ?? 0), $post);
            $msg  = 'HR Query / Strike recorded.';
            if (!empty($rec->escalation_alert)) {
                $msg .= ' ALERT: Employee reached 3+ cumulative Strike Points!';
            }
            set_alert(!empty($rec->escalation_alert) ? 'warning' : 'success', $msg);
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/operations_hr'));
    }

    public function reply_hr_record($recordId)
    {
        try {
            $reply = (string) $this->input->post('staff_reply', true);
            $this->rest_model->hr_fleet()->submitStaffReply((int) $recordId, get_staff_user_id(), $reply);
            set_alert('success', 'Your explanation reply has been logged.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/operations_hr'));
    }

    /* =========================================================================
     * SLICE R4: EXECUTIVE COMMAND HUB, AI COPILOT, FEEDBACK LOOP & NRS
     * ====================================================================== */

    public function executive()
    {
        $fin      = $this->rest_model->branch_finance();
        $loansSvc = $this->rest_model->loans();
        $fbAi     = $this->rest_model->feedback_ai();
        $branchId = (int) ($this->input->get('branch_id') ?: 0);
        $targetDt = trim((string) ($this->input->get('nrs_date', true) ?: date('Y-m-d')));

        $safe = static function ($label, callable $fn, $fallback) {
            try {
                return $fn();
            } catch (\Throwable $e) {
                if (function_exists('log_message')) {
                    log_message('error', 'q4i_restaurant executive [' . $label . ']: ' . $e->getMessage());
                }
                return $fallback;
            }
        };

        $data['title']            = _l('q4i_rest_executive');
        $data['settings']         = q4i_restaurant_get_settings();
        $data['branches']         = $safe('branches', static function () use ($fin) { return $fin->getBranches(true, false); }, []);
        $data['filter_branch_id'] = $branchId;
        $data['nrs_date']         = $targetDt;
        $data['comparison']       = $safe('comparison', static function () use ($fin) { return $fin->getGroupBranchComparison(date('Y-m-01'), date('Y-m-d')); }, []);
        $data['loan_summary']     = $safe('loan_summary', static function () use ($loansSvc) { return $loansSvc->getPortfolioSummary(-1); }, [
            'active_count' => 0, 'total_outstanding' => 0.0, 'next_30d_repayment_due' => 0.0, 'weighted_avg_interest_pct' => 0.0,
        ]);
        $data['leaderboard']      = $safe('leaderboard', static function () use ($fbAi, $branchId) { return $fbAi->getWaiterLeaderboard($branchId, date('Y-m-01'), date('Y-m-d')); }, []);
        $data['feedback_rows']    = $safe('feedback_rows', static function () use ($fbAi, $branchId) { return $fbAi->getRecentFeedback($branchId, 40); }, []);
        $data['nrs_summary']      = $safe('nrs_summary', static function () use ($fbAi, $targetDt, $branchId) { return $fbAi->getNrsComplianceSummary($targetDt, $branchId); }, [
            'date' => $targetDt, 'b2c_summaries' => [], 'b2b_invoices' => [],
        ]);
        $data['ai_wallet']        = $safe('ai_wallet', static function () use ($fbAi) { return $fbAi->getAiWalletSnapshot(); }, null);
        $data['ai_reply']         = isset($this->session) ? $this->session->flashdata('q4i_rest_ai_reply') : null;
        $data['has_acc_module']   = file_exists(FCPATH . 'modules/q4i_accounting/services/AiWalletService.php');

        $this->load->view('q4i_restaurant/executive', $data);
    }

    public function ask_ai_advisor()
    {
        try {
            $question = trim((string) $this->input->post('question', true));
            $branchId = (int) $this->input->post('branch_id');
            $res      = $this->rest_model->feedback_ai()->askAiAdvisor($question, $branchId, get_staff_user_id());
            if ($this->input->is_ajax_request()) {
                return $this->json_response(['ok' => true, 'result' => $res]);
            }
            if (isset($this->session)) {
                $this->session->set_flashdata('q4i_rest_ai_reply', $res);
            }
        } catch (\Throwable $e) {
            if ($this->input->is_ajax_request()) {
                return $this->json_response(['ok' => false, 'message' => $e->getMessage()], 400);
            }
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/executive'));
    }

    public function resolve_feedback($feedbackId)
    {
        try {
            $this->rest_model->feedback_ai()->resolveFeedbackTicket((int) $feedbackId);
            set_alert('success', 'Guest recovery case marked as resolved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/executive'));
    }

    public function sync_nrs_b2b_invoice($orderId)
    {
        try {
            $inv = $this->rest_model->sync_perfex_invoice((int) $orderId);
            set_alert($inv ? 'success' : 'warning', $inv ? 'Perfex B2B Invoice created cleanly for NRS E-Invoicing.' : 'Could not link invoice client.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/executive'));
    }

    /* =========================================================================
     * 702 RESTAURANT & LOUNGE DEMO HUB, 1-CLICK SEEDER & GUIDED TOUR BAR
     * ====================================================================== */

    public function demo_hub()
    {
        $demoSvc = $this->rest_model->demo_702();
        $payload = $demoSvc->getShowcasePayload();

        $data['title']            = _l('q4i_rest_demo_hub');
        $data['settings']         = q4i_restaurant_get_settings();
        $data['is_seeded']        = $demoSvc->is702DemoSeeded();
        $data['tour_steps']       = $demoSvc->getDemoTourSteps();
        $data['public_demo_url']  = site_url('demo/702');
        $data['public_dine_url']  = $payload['brand']['live_qr_url'] ?? site_url('dine');
        $data['public_vip_url']   = $payload['brand']['live_vip_url'] ?? site_url('dine');
        $data['tour_active']      = isset($this->session) && (int) $this->session->userdata('q4i_702_tour_active') === 1;
        $data['can_manage_seed']  = is_admin() || staff_can('edit', Q4I_RESTAURANT_MODULE_NAME) || staff_can('md_owner', Q4I_RESTAURANT_MODULE_NAME);

        $this->load->view('q4i_restaurant/demo_hub', $data);
    }

    public function seed_702_demo()
    {
        if (!is_admin() && staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME) && staff_cant('md_owner', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect(admin_url('q4i_restaurant/demo_hub'));
            return;
        }
        try {
            $res = $this->rest_model->demo_702()->seed702DemoData(get_staff_user_id());
            set_alert('success', $res['summary']);
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/demo_hub'));
    }

    public function reset_702_demo()
    {
        if (!is_admin() && staff_cant('edit', Q4I_RESTAURANT_MODULE_NAME) && staff_cant('md_owner', Q4I_RESTAURANT_MODULE_NAME)) {
            access_denied(Q4I_RESTAURANT_MODULE_NAME);
        }
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect(admin_url('q4i_restaurant/demo_hub'));
            return;
        }
        try {
            $res = $this->rest_model->demo_702()->clear702DemoData();
            set_alert('info', $res['summary']);
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_restaurant/demo_hub'));
    }

    public function toggle_702_tour($state = 1)
    {
        $on = ((int) $state === 1);
        if (isset($this->session)) {
            $this->session->set_userdata('q4i_702_tour_active', $on ? 1 : 0);
        }

        $next = trim((string) $this->input->get('next', true));
        if ($on) {
            $allowed = [];
            foreach ($this->rest_model->demo_702()->getDemoTourSteps() as $st) {
                $allowed[$st['key']] = $st['url'];
            }
            if ($next !== '' && isset($allowed[$next])) {
                redirect($allowed[$next]);
                return;
            }
            redirect(admin_url('q4i_restaurant/executive'));
            return;
        }

        redirect(admin_url('q4i_restaurant/demo_hub'));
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
