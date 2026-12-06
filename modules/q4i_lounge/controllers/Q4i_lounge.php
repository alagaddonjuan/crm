<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_lounge extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (staff_cant('view', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        $this->load->helper('q4i_lounge/q4i_lounge');
        $this->load->model('q4i_lounge/q4i_lounge_model', 'lng_model');
    }

    public function index()
    {
        return $this->tabs();
    }

    /* =========================================================================
     * VIP TABS & MINIMUM SPEND TRACKER
     * ====================================================================== */

    public function tabs()
    {
        $status = trim((string) $this->input->get('status', true));
        $data['title']          = _l('q4i_lng_tabs');
        $data['settings']       = q4i_lounge_get_settings();
        $data['tabs']           = $this->lng_model->get_tabs($status);
        $data['promoters']      = $this->lng_model->get_promoters(true);
        $data['filter_status']  = $status;
        $data['rest_available'] = q4i_lounge_restaurant_available();
        $this->load->view('q4i_lounge/tabs', $data);
    }

    public function open_tab()
    {
        if (staff_cant('create', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        try {
            $tab = $this->lng_model->open_tab($this->input->post(null, true));
            set_alert('success', 'VIP Tab #' . $tab->tab_code . ' opened.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_lounge/tabs'));
    }

    public function add_tab_spend($tabId)
    {
        if (staff_cant('edit', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);
            $this->lng_model->add_tab_spend((int) $tabId, (float) ($post['spend_amount'] ?? 0), (float) ($post['deposit_amount'] ?? 0));
            set_alert('success', _l('q4i_lng_saved'));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_lounge/tabs'));
    }

    public function close_tab($tabId)
    {
        if (staff_cant('edit', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        $this->lng_model->close_tab((int) $tabId);
        set_alert('success', 'Tab closed.');
        redirect(admin_url('q4i_lounge/tabs'));
    }

    /* =========================================================================
     * VIP BOTTLE CUSTODY VAULT
     * ====================================================================== */

    public function bottles()
    {
        $status = trim((string) $this->input->get('status', true));
        $data['title']         = _l('q4i_lng_bottles');
        $data['settings']      = q4i_lounge_get_settings();
        $data['bottles']       = $this->lng_model->get_bottles($status);
        $data['filter_status'] = $status;

        $selectedId = (int) $this->input->get('bottle_id');
        $data['selected_bottle'] = $selectedId > 0 ? $this->lng_model->get_bottle($selectedId) : null;
        $data['bottle_logs']     = $selectedId > 0 ? $this->lng_model->get_bottle_logs($selectedId) : [];

        $this->load->view('q4i_lounge/bottles', $data);
    }

    public function store_bottle()
    {
        if (staff_cant('create', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        try {
            $bottle = $this->lng_model->store_bottle($this->input->post(null, true));
            set_alert('success', 'Bottle stored! Claim Code: ' . $bottle->custody_code . ' | PIN: ' . $bottle->claim_pin);
            redirect(admin_url('q4i_lounge/bottles?bottle_id=' . (int) $bottle->id));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_lounge/bottles'));
        }
    }

    public function checkout_bottle($bottleId)
    {
        if (staff_cant('edit', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        try {
            $pin   = trim((string) $this->input->post('claim_pin', true));
            $table = trim((string) $this->input->post('table_label', true));
            $this->lng_model->checkout_bottle_to_table((int) $bottleId, $pin, $table);
            set_alert('success', 'PIN verified — bottle checked out to ' . ($table ?: 'table') . '.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_lounge/bottles?bottle_id=' . (int) $bottleId));
    }

    public function return_bottle($bottleId)
    {
        if (staff_cant('edit', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        try {
            $newMl = (int) $this->input->post('remaining_ml');
            $note  = trim((string) $this->input->post('note', true));
            $b = $this->lng_model->update_bottle_balance((int) $bottleId, $newMl, 'returned_to_vault', $note);
            set_alert('success', 'Bottle updated: ' . $b->percent_remaining . '% (' . $b->remaining_ml . 'ml) remaining.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_lounge/bottles?bottle_id=' . (int) $bottleId));
    }

    /* =========================================================================
     * BARTENDER SHIFT POUR-VARIANCE AUDIT
     * ====================================================================== */

    public function shifts()
    {
        $data['title']          = _l('q4i_lng_shifts');
        $data['settings']       = q4i_lounge_get_settings();
        $data['shifts']         = $this->lng_model->get_bar_shifts();
        $data['rest_available'] = q4i_lounge_restaurant_available();

        $activeId = (int) $this->input->get('shift_id');
        if ($activeId <= 0 && !empty($data['shifts'])) {
            $activeId = (int) $data['shifts'][0]->id;
        }
        $data['active_shift'] = $activeId > 0 ? $this->lng_model->get_bar_shift($activeId) : null;

        $this->load->view('q4i_lounge/shifts', $data);
    }

    public function open_shift()
    {
        if (staff_cant('create', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);
            $items = [];
            $names = (array) ($post['drink_name'] ?? []);
            $opens = (array) ($post['opening_qty'] ?? []);
            $prices= (array) ($post['unit_price'] ?? []);
            foreach ($names as $idx => $nm) {
                $items[] = [
                    'drink_name'  => $nm,
                    'opening_qty' => (float) ($opens[$idx] ?? 0),
                    'unit_price'  => (float) ($prices[$idx] ?? 0),
                ];
            }
            $sh = $this->lng_model->open_bar_shift([
                'bar_station'    => $post['bar_station'] ?? 'Main Bar',
                'bartender_name' => $post['bartender_name'] ?? '',
                'items'          => $items,
            ]);
            set_alert('success', 'Bar shift #' . $sh->shift_code . ' opened.');
            redirect(admin_url('q4i_lounge/shifts?shift_id=' . (int) $sh->id));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_lounge/shifts'));
        }
    }

    public function sync_shift_sales($shiftId)
    {
        if (staff_cant('edit', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        $this->lng_model->sync_shift_pos_sales((int) $shiftId);
        set_alert('success', 'POS bar sales synced into shift expectations.');
        redirect(admin_url('q4i_lounge/shifts?shift_id=' . (int) $shiftId));
    }

    public function close_shift($shiftId)
    {
        if (staff_cant('edit', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);
            $closingMap = [];
            foreach ((array) ($post['item_id'] ?? []) as $idx => $itemId) {
                $closingMap[(int) $itemId] = [
                    'opening_qty'    => (float) ($post['opening_qty'][$idx] ?? 0),
                    'added_qty'      => (float) ($post['added_qty'][$idx] ?? 0),
                    'pos_sold_qty'   => (float) ($post['pos_sold_qty'][$idx] ?? 0),
                    'actual_closing' => (float) ($post['actual_closing'][$idx] ?? 0),
                ];
            }
            $this->lng_model->close_bar_shift((int) $shiftId, $closingMap, (float) ($post['cash_counted'] ?? 0), (string) ($post['notes'] ?? ''));
            set_alert('success', 'Bar shift closed and pour-variance audit calculated.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_lounge/shifts?shift_id=' . (int) $shiftId));
    }

    /* =========================================================================
     * PROMOTERS & COMMISSIONS
     * ====================================================================== */

    public function promoters()
    {
        $data['title']     = _l('q4i_lng_promoters');
        $data['settings']  = q4i_lounge_get_settings();
        $data['promoters'] = $this->lng_model->get_promoters_with_stats();
        $data['tabs']      = $this->lng_model->get_tabs();
        $this->load->view('q4i_lounge/promoters', $data);
    }

    public function save_promoter()
    {
        if (staff_cant('edit', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        try {
            $this->lng_model->save_promoter($this->input->post(null, true));
            set_alert('success', _l('q4i_lng_saved'));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_lounge/promoters'));
    }

    public function mark_commission_paid($tabId)
    {
        if (staff_cant('edit', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        $this->lng_model->mark_promoter_commission_paid((int) $tabId);
        set_alert('success', 'Commission marked settled.');
        redirect(admin_url('q4i_lounge/promoters'));
    }

    /* =========================================================================
     * NIGHTCLUB EVENTS, PASSES & BOUNCER QR DOOR CHECK-IN
     * ====================================================================== */

    public function events()
    {
        $eventId = (int) $this->input->get('event_id');
        $data['title']     = _l('q4i_lng_events');
        $data['settings']  = q4i_lounge_get_settings();
        $data['events']    = $this->lng_model->get_events();
        $data['promoters'] = $this->lng_model->get_promoters(true);
        $data['passes']    = $this->lng_model->get_event_passes($eventId);
        $data['event_id']  = $eventId;
        $this->load->view('q4i_lounge/events', $data);
    }

    public function save_event()
    {
        if (staff_cant('edit', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        try {
            $banner = $this->handle_event_banner_upload();
            $this->lng_model->save_event($this->input->post(null, true), $banner);
            set_alert('success', _l('q4i_lng_saved'));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_lounge/events'));
    }

    public function issue_pass()
    {
        if (staff_cant('create', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        try {
            $post = $this->input->post(null, true);
            $pass = $this->lng_model->create_event_pass([
                'event_id'       => (int) ($post['event_id'] ?? 0),
                'tier'           => $post['tier'] ?? 'regular',
                'guest_name'     => $post['guest_name'] ?? '',
                'guest_phone'    => $post['guest_phone'] ?? '',
                'guest_email'    => $post['guest_email'] ?? '',
                'qty'            => (int) ($post['qty'] ?? 1),
                'promo_code'     => $post['promo_code'] ?? '',
                'is_comp'        => !empty($post['is_comp']),
                'mark_paid'      => !empty($post['mark_paid']),
                'create_invoice' => empty($post['is_comp']) && empty($post['mark_paid']),
            ]);
            set_alert('success', 'Issued Pass #' . $pass->pass_code . ' (' . strtoupper($pass->payment_status) . ').');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_lounge/events'));
    }

    public function checkin_pass()
    {
        if (staff_cant('edit', Q4I_LOUNGE_MODULE_NAME)) {
            return $this->json_response(['ok' => false, 'message' => _l('q4i_lng_permission_denied')], 403);
        }
        try {
            $raw = trim((string) $this->input->post('code', true));
            if (stripos($raw, 'lounge/pass/') !== false) {
                $parts = explode('/', rtrim(parse_url($raw, PHP_URL_PATH) ?: $raw, '/'));
                $raw = end($parts);
            }
            $pass = $this->lng_model->checkin_event_pass($raw);
            return $this->json_response([
                'ok'      => true,
                'message' => 'CHECKED IN: ' . $pass->guest_name . ' (' . strtoupper($pass->tier) . ' x' . (int) $pass->qty . ') — ' . $pass->pass_code,
                'pass'    => $pass,
            ]);
        } catch (\Throwable $e) {
            return $this->json_response(['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /* =========================================================================
     * SETTINGS & 3-MODE PRESETS
     * ====================================================================== */

    public function settings()
    {
        if (!is_admin() && staff_cant('edit', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        if ($this->input->post()) {
            $post = $this->input->post(null, true);
            $keys = [
                'q4i_lng_mode',
                'q4i_lng_enable_bottle_custody',
                'q4i_lng_enable_promoters',
                'q4i_lng_enable_events',
                'q4i_lng_enable_shift_variance',
                'q4i_lng_bottle_expiry_days',
                'q4i_lng_default_promoter_pct',
                'q4i_lng_walkin_client_id',
            ];
            foreach ($keys as $k) {
                update_option($k, isset($post[$k]) ? trim((string) $post[$k]) : '0');
            }
            update_option('q4i_lng_active_preset', 'custom');
            update_option('q4i_lng_onboarding_done', '1');
            set_alert('success', _l('q4i_lng_saved'));
            redirect(admin_url('q4i_lounge/settings'));
        }

        $data['title']    = _l('q4i_lng_settings');
        $data['settings'] = q4i_lounge_get_settings();
        $data['presets']  = q4i_lounge_presets();
        $data['clients']  = $this->db->select('userid, company')->where('active', 1)->order_by('company', 'ASC')->limit(200)->get(db_prefix() . 'clients')->result();
        $this->load->view('q4i_lounge/settings', $data);
    }

    public function apply_preset()
    {
        if (!is_admin() && staff_cant('edit', Q4I_LOUNGE_MODULE_NAME)) {
            access_denied(Q4I_LOUNGE_MODULE_NAME);
        }
        $preset = trim((string) $this->input->post('preset', true));
        $ok = q4i_lounge_apply_preset($preset);
        set_alert($ok ? 'success' : 'danger', $ok ? _l('q4i_lng_saved') : 'Unknown preset.');
        redirect(admin_url('q4i_lounge/tabs'));
    }

    private function handle_event_banner_upload()
    {
        if (empty($_FILES['banner_image']['name']) || (int) ($_FILES['banner_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $dir = q4i_lounge_upload_path('events');
        $ext = strtolower(pathinfo((string) $_FILES['banner_image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            throw new \RuntimeException('Allowed banner types: JPG, PNG, WEBP, GIF.');
        }
        $filename = 'event-' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($_FILES['banner_image']['tmp_name'], $dir . $filename)) {
            throw new \RuntimeException('Failed to upload banner image.');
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
