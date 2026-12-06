<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_lounge_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_lounge/q4i_lounge');
        $this->ensure_schema();
    }

    public function ensure_schema()
    {
        $p = db_prefix();
        if (
            get_option('q4i_lounge_db_version') === Q4I_LOUNGE_DB_VERSION &&
            $this->db->table_exists($p . 'q4i_lng_tabs')
        ) {
            return;
        }
        q4i_lounge_install_schema($this);
        q4i_lounge_seed_defaults($this);
    }

    /* =========================================================================
     * PROMOTERS & VIP HOSTS
     * ====================================================================== */

    public function get_promoters($activeOnly = false)
    {
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        $this->db->order_by('id', 'ASC');
        return $this->db->get(db_prefix() . 'q4i_lng_promoters')->result();
    }

    public function get_promoters_with_stats()
    {
        $p = db_prefix();
        $promoters = $this->get_promoters();
        foreach ($promoters as $pr) {
            $tabStats = $this->db
                ->select("COUNT(id) AS total_tabs, SUM(current_spend) AS total_tab_sales, SUM(commission_amount) AS total_tab_comm, SUM(CASE WHEN commission_paid = 0 AND status != 'cancelled' THEN commission_amount ELSE 0 END) AS unpaid_comm")
                ->where('promoter_id', (int) $pr->id)
                ->where('status !=', 'cancelled')
                ->get($p . 'q4i_lng_tabs')
                ->row();

            $checkedInCount = (int) $this->db
                ->where('promoter_id', (int) $pr->id)
                ->where('checkin_status', 'checked_in')
                ->count_all_results($p . 'q4i_lng_event_passes');

            $pr->total_tabs       = (int) ($tabStats->total_tabs ?? 0);
            $pr->total_tab_sales  = round((float) ($tabStats->total_tab_sales ?? 0), 2);
            $pr->total_tab_comm   = round((float) ($tabStats->total_tab_comm ?? 0), 2);
            $pr->unpaid_comm      = round((float) ($tabStats->unpaid_comm ?? 0), 2);
            $pr->door_checkins    = $checkedInCount;
            $pr->door_payout      = round($checkedInCount * (float) $pr->per_checkin_fee, 2);
        }
        return $promoters;
    }

    public function save_promoter($data)
    {
        $id = (int) ($data['id'] ?? 0);
        $name = trim((string) ($data['name'] ?? ''));
        $code = strtoupper(preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($data['promo_code'] ?? '')));
        if ($name === '' || $code === '') {
            throw new \InvalidArgumentException('Promoter name and promo code are required.');
        }

        $payload = [
            'name'               => $name,
            'phone'              => trim((string) ($data['phone'] ?? '')),
            'email'              => trim((string) ($data['email'] ?? '')),
            'promo_code'         => $code,
            'commission_percent' => max(0.0, round((float) ($data['commission_percent'] ?? 10), 2)),
            'per_checkin_fee'    => max(0.0, round((float) ($data['per_checkin_fee'] ?? 0), 2)),
            'is_active'          => isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
        ];

        $tbl = db_prefix() . 'q4i_lng_promoters';
        if ($id > 0) {
            $this->db->where('id', $id)->update($tbl, $payload);
            return $id;
        }
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert($tbl, $payload);
        return (int) $this->db->insert_id();
    }

    public function get_promoter_by_code($promoCode)
    {
        $code = strtoupper(trim((string) $promoCode));
        if ($code === '') {
            return null;
        }
        return $this->db
            ->where('promo_code', $code)
            ->where('is_active', 1)
            ->get(db_prefix() . 'q4i_lng_promoters')
            ->row();
    }

    /* =========================================================================
     * VIP TABS, MINIMUM SPEND & RESTAURANT BRIDGE
     * ====================================================================== */

    public function get_tabs($status = '')
    {
        $p = db_prefix();
        $this->db->select('t.*, pr.name AS promoter_name, pr.promo_code');
        $this->db->from($p . 'q4i_lng_tabs AS t');
        $this->db->join($p . 'q4i_lng_promoters AS pr', 'pr.id = t.promoter_id', 'left');
        if ($status !== '') {
            $this->db->where('t.status', $status);
        }
        $this->db->order_by('t.id', 'DESC');
        $tabs = $this->db->get()->result();

        foreach ($tabs as $tab) {
            $min = (float) $tab->min_spend;
            $cur = (float) $tab->current_spend;
            $tab->min_spend_shortfall = $min > 0 ? max(0.0, round($min - $cur, 2)) : 0.0;
            $tab->min_spend_pct       = $min > 0 ? min(100, (int) round(($cur / $min) * 100)) : 100;
        }

        return $tabs;
    }

    public function get_tab($id)
    {
        $p = db_prefix();
        $tab = $this->db
            ->select('t.*, pr.name AS promoter_name, pr.promo_code')
            ->from($p . 'q4i_lng_tabs AS t')
            ->join($p . 'q4i_lng_promoters AS pr', 'pr.id = t.promoter_id', 'left')
            ->where('t.id', (int) $id)
            ->get()
            ->row();

        if ($tab) {
            $min = (float) $tab->min_spend;
            $cur = (float) $tab->current_spend;
            $tab->min_spend_shortfall = $min > 0 ? max(0.0, round($min - $cur, 2)) : 0.0;
            $tab->min_spend_pct       = $min > 0 ? min(100, (int) round(($cur / $min) * 100)) : 100;
        }
        return $tab;
    }

    public function open_tab(array $data)
    {
        $guest = trim((string) ($data['guest_name'] ?? ''));
        if ($guest === '') {
            throw new \InvalidArgumentException('Guest or VIP group name is required.');
        }

        $p = db_prefix();
        $promoterId = (int) ($data['promoter_id'] ?? 0);
        $commPct = 0.0;
        if ($promoterId > 0) {
            $pr = $this->db->where('id', $promoterId)->get($p . 'q4i_lng_promoters')->row();
            $commPct = $pr ? (float) $pr->commission_percent : 0.0;
        }

        $spend   = max(0.0, round((float) ($data['current_spend'] ?? 0), 2));
        $commAmt = round($spend * ($commPct / 100), 2);
        $now     = date('Y-m-d H:i:s');
        $code    = 'LNG-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

        $this->db->insert($p . 'q4i_lng_tabs', [
            'tab_code'           => $code,
            'rest_order_id'      => (int) ($data['rest_order_id'] ?? 0),
            'rest_table_id'      => (int) ($data['rest_table_id'] ?? 0),
            'promoter_id'        => $promoterId,
            'guest_name'         => $guest,
            'guest_phone'        => trim((string) ($data['guest_phone'] ?? '')),
            'booth_label'        => trim((string) ($data['booth_label'] ?? '')),
            'min_spend'          => max(0.0, round((float) ($data['min_spend'] ?? 0), 2)),
            'current_spend'      => $spend,
            'deposit_paid'       => max(0.0, round((float) ($data['deposit_paid'] ?? 0), 2)),
            'card_hold_ref'      => trim((string) ($data['card_hold_ref'] ?? '')),
            'commission_percent' => $commPct,
            'commission_amount'  => $commAmt,
            'status'             => 'open',
            'notes'              => trim((string) ($data['notes'] ?? '')),
            'opened_at'          => $now,
        ]);

        return $this->get_tab((int) $this->db->insert_id());
    }

    public function add_tab_spend($tabId, $deltaAmount, $depositDelta = 0.0)
    {
        $tab = $this->get_tab((int) $tabId);
        if (!$tab || $tab->status !== 'open') {
            throw new \RuntimeException('VIP tab is not open.');
        }

        $newSpend   = max(0.0, round((float) $tab->current_spend + (float) $deltaAmount, 2));
        $newDeposit = max(0.0, round((float) $tab->deposit_paid + (float) $depositDelta, 2));
        $commAmt    = round($newSpend * ((float) $tab->commission_percent / 100), 2);

        $this->db->where('id', (int) $tabId)->update(db_prefix() . 'q4i_lng_tabs', [
            'current_spend'     => $newSpend,
            'deposit_paid'      => $newDeposit,
            'commission_amount' => $commAmt,
        ]);

        return $this->get_tab((int) $tabId);
    }

    public function close_tab($tabId)
    {
        $this->db->where('id', (int) $tabId)->update(db_prefix() . 'q4i_lng_tabs', [
            'status'    => 'closed',
            'closed_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->get_tab((int) $tabId);
    }

    public function mark_promoter_commission_paid($tabId)
    {
        $this->db->where('id', (int) $tabId)->update(db_prefix() . 'q4i_lng_tabs', ['commission_paid' => 1]);
    }

    /**
     * Automatically sync VIP/Bar Restaurant orders into Lounge VIP Tabs.
     *
     * @param int $restOrderId
     * @return void
     */
    public function sync_from_restaurant_order($restOrderId)
    {
        if (!q4i_lounge_restaurant_available()) {
            return;
        }
        $p = db_prefix();
        $order = $this->db
            ->select('o.*, t.name AS table_name, t.min_spend AS tbl_min_spend, z.zone_type')
            ->from($p . 'q4i_rest_orders AS o')
            ->join($p . 'q4i_rest_tables AS t', 't.id = o.table_id', 'left')
            ->join($p . 'q4i_rest_zones AS z', 'z.id = t.zone_id', 'left')
            ->where('o.id', (int) $restOrderId)
            ->get()
            ->row();

        if (!$order) {
            return;
        }

        $isVipOrBar = ($order->order_type === 'vip_tab')
            || ((float) $order->min_spend > 0)
            || ((float) ($order->tbl_min_spend ?? 0) > 0)
            || in_array(($order->zone_type ?? ''), ['vip_lounge', 'bar'], true);

        if (!$isVipOrBar) {
            return;
        }

        $existing = $this->db->where('rest_order_id', (int) $restOrderId)->get($p . 'q4i_lng_tabs')->row();
        $tabStatus = $order->status === 'closed' ? 'closed' : ($order->status === 'cancelled' ? 'cancelled' : 'open');

        if ($existing) {
            $commAmt = round((float) $order->total * ((float) $existing->commission_percent / 100), 2);
            $upd = [
                'current_spend'     => (float) $order->total,
                'deposit_paid'      => (float) $order->paid_amount,
                'commission_amount' => $commAmt,
                'status'            => $tabStatus,
            ];
            if ($tabStatus === 'closed' && empty($existing->closed_at)) {
                $upd['closed_at'] = date('Y-m-d H:i:s');
            }
            $this->db->where('id', (int) $existing->id)->update($p . 'q4i_lng_tabs', $upd);
        } else {
            $this->open_tab([
                'rest_order_id' => (int) $order->id,
                'rest_table_id' => (int) $order->table_id,
                'guest_name'    => $order->tab_label ?: ($order->customer_name ?: 'VIP Guest'),
                'guest_phone'   => $order->customer_phone,
                'booth_label'   => $order->table_name ?: 'VIP Booth',
                'min_spend'     => max((float) $order->min_spend, (float) ($order->tbl_min_spend ?? 0)),
                'current_spend' => (float) $order->total,
                'deposit_paid'  => (float) $order->paid_amount,
            ]);
        }
    }

    /* =========================================================================
     * VIP BOTTLE CUSTODY VAULT ("BUY & KEEP REMAINING BOTTLE")
     * ====================================================================== */

    public function get_bottles($status = '')
    {
        $this->db->order_by('id', 'DESC');
        if ($status !== '') {
            $this->db->where('status', $status);
        }
        return $this->db->get(db_prefix() . 'q4i_lng_bottles')->result();
    }

    public function get_bottle($id)
    {
        return $this->db->where('id', (int) $id)->get(db_prefix() . 'q4i_lng_bottles')->row();
    }

    public function get_bottle_by_token($token)
    {
        return $this->db->where('claim_token', trim((string) $token))->get(db_prefix() . 'q4i_lng_bottles')->row();
    }

    public function get_bottle_logs($bottleId)
    {
        return $this->db
            ->where('bottle_id', (int) $bottleId)
            ->order_by('id', 'DESC')
            ->get(db_prefix() . 'q4i_lng_bottle_logs')
            ->result();
    }

    public function store_bottle(array $data)
    {
        $bottleName = trim((string) ($data['bottle_name'] ?? ''));
        $ownerName  = trim((string) ($data['owner_name'] ?? ''));
        if ($bottleName === '' || $ownerName === '') {
            throw new \InvalidArgumentException('Bottle name and VIP owner name are required.');
        }

        $settings    = q4i_lounge_get_settings();
        $volumeMl    = max(50, (int) ($data['volume_ml'] ?? 750));
        $remainingMl = min($volumeMl, max(10, (int) ($data['remaining_ml'] ?? $volumeMl)));
        $pct         = (int) round(($remainingMl / $volumeMl) * 100);
        $pin         = trim((string) ($data['claim_pin'] ?? '')) ?: (string) random_int(1000, 9999);
        $expiresAt   = !empty($data['expires_at'])
            ? $data['expires_at']
            : date('Y-m-d', strtotime('+' . $settings['bottle_expiry_days'] . ' days'));

        $p       = db_prefix();
        $now     = date('Y-m-d H:i:s');
        $staffId = function_exists('get_staff_user_id') ? (int) get_staff_user_id() : 0;
        $code    = 'BTL-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        $this->db->insert($p . 'q4i_lng_bottles', [
            'custody_code'      => $code,
            'claim_token'       => bin2hex(random_bytes(12)),
            'claim_pin'         => $pin,
            'bottle_name'       => $bottleName,
            'rest_menu_item_id' => (int) ($data['rest_menu_item_id'] ?? 0),
            'rest_order_id'     => (int) ($data['rest_order_id'] ?? 0),
            'owner_name'        => $ownerName,
            'owner_phone'       => trim((string) ($data['owner_phone'] ?? '')),
            'locker_slot'       => trim((string) ($data['locker_slot'] ?? '')),
            'volume_ml'         => $volumeMl,
            'remaining_ml'      => $remainingMl,
            'percent_remaining' => $pct,
            'status'            => 'stored',
            'expires_at'        => $expiresAt,
            'stored_by'         => $staffId,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        $bottleId = (int) $this->db->insert_id();
        $this->log_bottle_event($bottleId, 'stored', $remainingMl, $remainingMl, '', 'Checked into locker ' . ($data['locker_slot'] ?? ''));

        return $this->get_bottle($bottleId);
    }

    public function checkout_bottle_to_table($bottleId, $pin, $tableLabel = '')
    {
        $bottle = $this->get_bottle((int) $bottleId);
        if (!$bottle) {
            throw new \RuntimeException('Stored bottle not found.');
        }
        if ($bottle->status !== 'stored') {
            throw new \RuntimeException('Bottle is not currently stored in vault (' . $bottle->status . ').');
        }
        if (!empty($bottle->expires_at) && $bottle->expires_at < date('Y-m-d')) {
            $this->db->where('id', (int) $bottle->id)->update(db_prefix() . 'q4i_lng_bottles', ['status' => 'expired']);
            throw new \RuntimeException('Bottle custody has expired on ' . $bottle->expires_at . '.');
        }
        if ((string) $pin !== (string) $bottle->claim_pin) {
            throw new \InvalidArgumentException('Invalid VIP claim PIN.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->where('id', (int) $bottle->id)->update(db_prefix() . 'q4i_lng_bottles', [
            'status'         => 'checked_out_table',
            'last_served_at' => $now,
            'updated_at'     => $now,
        ]);
        $this->log_bottle_event((int) $bottle->id, 'checked_out', 0, (int) $bottle->remaining_ml, $tableLabel, 'Verified PIN and delivered to ' . ($tableLabel ?: 'VIP table'));

        return $this->get_bottle((int) $bottle->id);
    }

    public function update_bottle_balance($bottleId, $newRemainingMl, $action = 'returned_to_vault', $note = '')
    {
        $bottle = $this->get_bottle((int) $bottleId);
        if (!$bottle) {
            throw new \RuntimeException('Bottle not found.');
        }

        $newMl  = max(0, min((int) $bottle->volume_ml, (int) $newRemainingMl));
        $delta  = $newMl - (int) $bottle->remaining_ml;
        $pct    = (int) round(($newMl / max(1, (int) $bottle->volume_ml)) * 100);
        $status = $newMl === 0 ? 'empty' : 'stored';
        $finalAction = $newMl === 0 ? 'finished' : $action;

        $this->db->where('id', (int) $bottle->id)->update(db_prefix() . 'q4i_lng_bottles', [
            'remaining_ml'      => $newMl,
            'percent_remaining' => $pct,
            'status'            => $status,
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);
        $this->log_bottle_event((int) $bottle->id, $finalAction, $delta, $newMl, '', $note ?: 'Updated remaining volume');

        return $this->get_bottle((int) $bottle->id);
    }

    private function log_bottle_event($bottleId, $action, $mlDelta, $remainingAfter, $tableLabel, $note)
    {
        $staffId = function_exists('get_staff_user_id') ? (int) get_staff_user_id() : 0;
        $this->db->insert(db_prefix() . 'q4i_lng_bottle_logs', [
            'bottle_id'          => (int) $bottleId,
            'action'             => $action,
            'ml_delta'           => (int) $mlDelta,
            'remaining_ml_after' => (int) $remainingAfter,
            'table_label'        => trim((string) $tableLabel),
            'staff_id'           => $staffId,
            'note'               => trim((string) $note),
            'created_at'         => date('Y-m-d H:i:s'),
        ]);
    }

    /* =========================================================================
     * BARTENDER SHIFT POUR-VARIANCE AUDIT
     * ====================================================================== */

    public function get_bar_shifts($limit = 30)
    {
        $p = db_prefix();
        $shifts = $this->db->order_by('id', 'DESC')->limit((int) $limit)->get($p . 'q4i_lng_bar_shifts')->result();
        foreach ($shifts as $sh) {
            $sh->items = $this->db->where('shift_id', (int) $sh->id)->order_by('id', 'ASC')->get($p . 'q4i_lng_bar_shift_items')->result();
        }
        return $shifts;
    }

    public function get_bar_shift($id)
    {
        $p = db_prefix();
        $sh = $this->db->where('id', (int) $id)->get($p . 'q4i_lng_bar_shifts')->row();
        if ($sh) {
            $sh->items = $this->db->where('shift_id', (int) $sh->id)->order_by('id', 'ASC')->get($p . 'q4i_lng_bar_shift_items')->result();
        }
        return $sh;
    }

    public function open_bar_shift(array $data)
    {
        $bartender = trim((string) ($data['bartender_name'] ?? ''));
        if ($bartender === '') {
            throw new \InvalidArgumentException('Bartender name is required.');
        }

        $p   = db_prefix();
        $now = date('Y-m-d H:i:s');
        $this->db->insert($p . 'q4i_lng_bar_shifts', [
            'shift_code'         => 'BAR-' . date('Ymd-His'),
            'bar_station'        => trim((string) ($data['bar_station'] ?? 'Main Bar')) ?: 'Main Bar',
            'bartender_staff_id' => (int) ($data['bartender_staff_id'] ?? 0),
            'bartender_name'     => $bartender,
            'shift_date'         => date('Y-m-d'),
            'status'             => 'open',
            'notes'              => trim((string) ($data['notes'] ?? '')),
            'opened_at'          => $now,
        ]);
        $shiftId = (int) $this->db->insert_id();

        $rows = (array) ($data['items'] ?? []);
        if (empty($rows) && q4i_lounge_restaurant_available()) {
            $barMenu = $this->db->where('station', 'bar')->where('is_available', 1)->get($p . 'q4i_rest_menu_items')->result();
            foreach ($barMenu as $bm) {
                $rows[] = [
                    'drink_name'        => $bm->name,
                    'rest_menu_item_id' => (int) $bm->id,
                    'unit_price'        => (float) $bm->price,
                    'opening_qty'       => 0,
                ];
            }
        }

        foreach ($rows as $r) {
            $name = trim((string) ($r['drink_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $openQty = max(0.0, (float) ($r['opening_qty'] ?? 0));
            $this->db->insert($p . 'q4i_lng_bar_shift_items', [
                'shift_id'          => $shiftId,
                'drink_name'        => $name,
                'rest_menu_item_id' => (int) ($r['rest_menu_item_id'] ?? 0),
                'unit_price'        => max(0.0, (float) ($r['unit_price'] ?? 0)),
                'opening_qty'       => $openQty,
                'expected_closing'  => $openQty,
            ]);
        }

        return $this->get_bar_shift($shiftId);
    }

    /**
     * Pull real bar POS sold quantities from Q4I Restaurant orders since shift start.
     *
     * @param int $shiftId
     * @return void
     */
    public function sync_shift_pos_sales($shiftId)
    {
        if (!q4i_lounge_restaurant_available()) {
            return;
        }
        $shift = $this->get_bar_shift((int) $shiftId);
        if (!$shift || $shift->status !== 'open') {
            return;
        }

        $p = db_prefix();
        $soldRows = $this->db
            ->select('oi.menu_item_id, SUM(oi.qty) AS qty_sold')
            ->from($p . 'q4i_rest_order_items AS oi')
            ->join($p . 'q4i_rest_orders AS o', 'o.id = oi.order_id', 'inner')
            ->where('oi.created_at >=', $shift->opened_at)
            ->where('oi.kds_status !=', 'cancelled')
            ->where('o.status !=', 'cancelled')
            ->group_by('oi.menu_item_id')
            ->get()
            ->result();

        $soldMap = [];
        foreach ($soldRows as $sr) {
            $soldMap[(int) $sr->menu_item_id] = (float) $sr->qty_sold;
        }

        foreach ($shift->items as $it) {
            if ((int) $it->rest_menu_item_id > 0 && isset($soldMap[(int) $it->rest_menu_item_id])) {
                $sold = $soldMap[(int) $it->rest_menu_item_id];
                $expected = max(0.0, round((float) $it->opening_qty + (float) $it->added_qty - $sold, 2));
                $this->db->where('id', (int) $it->id)->update($p . 'q4i_lng_bar_shift_items', [
                    'pos_sold_qty'     => $sold,
                    'expected_closing' => $expected,
                ]);
            }
        }
    }

    public function close_bar_shift($shiftId, array $closingRows, $cashCounted = 0.0, $notes = '')
    {
        $shift = $this->get_bar_shift((int) $shiftId);
        if (!$shift) {
            throw new \RuntimeException('Bar shift not found.');
        }

        $p = db_prefix();
        $totalVarVal = 0.0;
        $cashExpected = 0.0;

        foreach ($shift->items as $it) {
            $rowData = $closingRows[(int) $it->id] ?? [];
            $open    = isset($rowData['opening_qty']) ? (float) $rowData['opening_qty'] : (float) $it->opening_qty;
            $added   = isset($rowData['added_qty']) ? (float) $rowData['added_qty'] : (float) $it->added_qty;
            $sold    = isset($rowData['pos_sold_qty']) ? (float) $rowData['pos_sold_qty'] : (float) $it->pos_sold_qty;
            $actual  = isset($rowData['actual_closing']) ? (float) $rowData['actual_closing'] : (float) $it->actual_closing;

            $calc = q4i_lounge_compute_pour_variance($open, $added, $sold, $actual, (float) $it->unit_price);
            $totalVarVal += $calc['variance_value'];
            $cashExpected += ($sold * (float) $it->unit_price);

            $this->db->where('id', (int) $it->id)->update($p . 'q4i_lng_bar_shift_items', [
                'opening_qty'      => $open,
                'added_qty'        => $added,
                'pos_sold_qty'     => $sold,
                'expected_closing' => $calc['expected_closing'],
                'actual_closing'   => $actual,
                'variance_qty'     => $calc['variance_qty'],
                'variance_value'   => $calc['variance_value'],
            ]);
        }

        $this->db->where('id', (int) $shiftId)->update($p . 'q4i_lng_bar_shifts', [
            'status'         => 'closed',
            'cash_expected'  => round($cashExpected, 2),
            'cash_counted'   => round((float) $cashCounted, 2),
            'variance_value' => round($totalVarVal, 2),
            'notes'          => trim((string) $notes) ?: $shift->notes,
            'closed_at'      => date('Y-m-d H:i:s'),
        ]);

        return $this->get_bar_shift((int) $shiftId);
    }

    /* =========================================================================
     * NIGHTCLUB EVENTS, QR GATE PASSES & BOUNCER CHECK-IN
     * ====================================================================== */

    public function get_events($activeOnly = false)
    {
        $p = db_prefix();
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        $this->db->order_by('event_date', 'ASC');
        $events = $this->db->get($p . 'q4i_lng_events')->result();

        foreach ($events as $ev) {
            $ev->banner_url = !empty($ev->banner_image) ? q4i_lounge_upload_url($ev->banner_image, 'events') : '';
            $ev->passes_issued = (int) $this->db->where('event_id', (int) $ev->id)->where('checkin_status !=', 'cancelled')->count_all_results($p . 'q4i_lng_event_passes');
            $ev->checked_in    = (int) $this->db->where('event_id', (int) $ev->id)->where('checkin_status', 'checked_in')->count_all_results($p . 'q4i_lng_event_passes');
        }
        return $events;
    }

    public function get_event_by_slug($slug)
    {
        $ev = $this->db->where('slug', trim((string) $slug))->get(db_prefix() . 'q4i_lng_events')->row();
        if ($ev) {
            $ev->banner_url = !empty($ev->banner_image) ? q4i_lounge_upload_url($ev->banner_image, 'events') : '';
        }
        return $ev;
    }

    public function save_event(array $data, $bannerImg = null)
    {
        $id = (int) ($data['id'] ?? 0);
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            throw new \InvalidArgumentException('Event title is required.');
        }

        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $title), '-')) . ($id === 0 ? '-' . substr(bin2hex(random_bytes(2)), 0, 4) : '');
        $payload = [
            'title'               => $title,
            'event_date'          => date('Y-m-d H:i:s', strtotime($data['event_date'] ?: 'next friday 22:00')),
            'venue_area'          => trim((string) ($data['venue_area'] ?? '')),
            'description'         => trim((string) ($data['description'] ?? '')),
            'ticket_price'        => max(0.0, (float) ($data['ticket_price'] ?? 0)),
            'vip_price'           => max(0.0, (float) ($data['vip_price'] ?? 0)),
            'table_package_price' => max(0.0, (float) ($data['table_package_price'] ?? 0)),
            'capacity'            => max(1, (int) ($data['capacity'] ?? 200)),
            'is_active'           => isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
        ];
        if ($bannerImg) {
            $payload['banner_image'] = $bannerImg;
        }

        $tbl = db_prefix() . 'q4i_lng_events';
        if ($id > 0) {
            $this->db->where('id', $id)->update($tbl, $payload);
            return $id;
        }
        $payload['slug']       = $slug;
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert($tbl, $payload);
        return (int) $this->db->insert_id();
    }

    public function get_event_passes($eventId = 0)
    {
        $p = db_prefix();
        $this->db->select('ep.*, e.title AS event_title, pr.name AS promoter_name, pr.promo_code');
        $this->db->from($p . 'q4i_lng_event_passes AS ep');
        $this->db->join($p . 'q4i_lng_events AS e', 'e.id = ep.event_id', 'left');
        $this->db->join($p . 'q4i_lng_promoters AS pr', 'pr.id = ep.promoter_id', 'left');
        if ($eventId > 0) {
            $this->db->where('ep.event_id', (int) $eventId);
        }
        $this->db->order_by('ep.id', 'DESC');
        return $this->db->get()->result();
    }

    public function get_pass_by_token($token)
    {
        $p = db_prefix();
        $pass = $this->db
            ->select('ep.*, e.title AS event_title, e.event_date, e.venue_area')
            ->from($p . 'q4i_lng_event_passes AS ep')
            ->join($p . 'q4i_lng_events AS e', 'e.id = ep.event_id', 'left')
            ->where('ep.pass_token', trim((string) $token))
            ->get()
            ->row();

        if ($pass && (int) $pass->perfex_invoice_id > 0) {
            $inv = $this->db->select('hash')->where('id', (int) $pass->perfex_invoice_id)->get($p . 'invoices')->row();
            $pass->invoice_hash = $inv ? $inv->hash : '';
        }
        return $pass;
    }

    public function create_event_pass(array $data)
    {
        $p = db_prefix();
        $event = $this->db->where('id', (int) ($data['event_id'] ?? 0))->get($p . 'q4i_lng_events')->row();
        if (!$event) {
            throw new \RuntimeException('Selected event does not exist.');
        }

        $guestName = trim((string) ($data['guest_name'] ?? ''));
        if ($guestName === '') {
            throw new \InvalidArgumentException('Guest name is required.');
        }

        $rawTier = (string) ($data['tier'] ?? 'regular');
        $tier    = in_array($rawTier, ['regular', 'vip', 'table'], true) ? $rawTier : 'regular';
        $qty     = max(1, (int) ($data['qty'] ?? 1));

        $unitPrice = (float) $event->ticket_price;
        if ($tier === 'vip') {
            $unitPrice = (float) $event->vip_price;
        } elseif ($tier === 'table') {
            $unitPrice = (float) $event->table_package_price;
        }

        $isComp = !empty($data['is_comp']);
        $total  = $isComp ? 0.00 : round($unitPrice * $qty, 2);

        $promoterId = (int) ($data['promoter_id'] ?? 0);
        if ($promoterId === 0 && !empty($data['promo_code'])) {
            $pr = $this->get_promoter_by_code($data['promo_code']);
            $promoterId = $pr ? (int) $pr->id : 0;
        }

        $passCode  = 'Q4P-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $passToken = bin2hex(random_bytes(14));
        $payStatus = $isComp ? 'comp' : ($total <= 0 ? 'paid' : (!empty($data['mark_paid']) ? 'paid' : 'unpaid'));

        $this->db->insert($p . 'q4i_lng_event_passes', [
            'event_id'       => (int) $event->id,
            'pass_code'      => $passCode,
            'pass_token'     => $passToken,
            'tier'           => $tier,
            'guest_name'     => $guestName,
            'guest_phone'    => trim((string) ($data['guest_phone'] ?? '')),
            'guest_email'    => trim((string) ($data['guest_email'] ?? '')),
            'qty'            => $qty,
            'unit_price'     => $unitPrice,
            'total_amount'   => $total,
            'promoter_id'    => $promoterId,
            'payment_status' => $payStatus,
            'checkin_status' => 'not_checked_in',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $passId = (int) $this->db->insert_id();

        if ($payStatus === 'unpaid' && $total > 0 && !empty($data['create_invoice'])) {
            $this->create_invoice_for_pass($passId);
        }

        return $this->get_pass_by_token($passToken);
    }

    private function create_invoice_for_pass($passId)
    {
        $p = db_prefix();
        $pass = $this->db->where('id', (int) $passId)->get($p . 'q4i_lng_event_passes')->row();
        $ev   = $pass ? $this->db->where('id', (int) $pass->event_id)->get($p . 'q4i_lng_events')->row() : null;
        if (!$pass || !$ev) {
            return;
        }

        $clientId = $this->resolve_lounge_client_id();
        if ($clientId <= 0) {
            return;
        }

        $this->load->model('invoices_model');
        $this->load->model('payment_modes_model');
        $activeModes = array_column($this->payment_modes_model->get(), 'id');
        foreach (['paystack', 'rexpay', 'rave', 'stripe'] as $gw) {
            if (!in_array($gw, $activeModes, true) && get_option('paymentmethod_' . $gw . '_active') == '1') {
                $activeModes[] = $gw;
            }
        }

        $currency   = function_exists('get_base_currency') ? get_base_currency() : null;
        $currencyId = $currency ? (int) $currency->id : 1;
        $nextNumber = (int) (get_option('next_invoice_number') ?: 1);

        $invId = $this->invoices_model->add([
            'clientid'              => $clientId,
            'number'                => $nextNumber,
            'date'                  => date('Y-m-d'),
            'duedate'               => date('Y-m-d'),
            'currency'              => $currencyId,
            'subtotal'              => (float) $pass->total_amount,
            'discount_percent'      => 0,
            'discount_total'        => 0,
            'discount_type'         => '',
            'total'                 => (float) $pass->total_amount,
            'adjustment'            => 0,
            'billing_street'        => 'Lounge Event Pass #' . $pass->pass_code,
            'allowed_payment_modes' => $activeModes,
            'clientnote'            => $ev->title . ' (' . strtoupper($pass->tier) . ' x' . (int) $pass->qty . ') — Guest: ' . $pass->guest_name,
            'newitems'              => [[
                'order'            => 1,
                'description'      => $ev->title . ' — ' . strtoupper($pass->tier) . ' Pass',
                'long_description' => 'Pass Code: ' . $pass->pass_code . ' | Guest: ' . $pass->guest_name,
                'qty'              => (int) $pass->qty,
                'unit'             => 'Pass',
                'rate'             => (float) $pass->unit_price,
                'taxname'          => [],
            ]],
        ]);

        if ($invId) {
            $this->db->where('id', (int) $passId)->update($p . 'q4i_lng_event_passes', ['perfex_invoice_id' => (int) $invId]);
        }
    }

    private function resolve_lounge_client_id()
    {
        $configured = (int) get_option('q4i_lng_walkin_client_id');
        $clientsTbl = db_prefix() . 'clients';
        if ($configured > 0 && $this->db->where('userid', $configured)->count_all_results($clientsTbl) > 0) {
            return $configured;
        }
        $existing = $this->db->where('company', 'Lounge VIP & Event Guest')->get($clientsTbl)->row();
        if ($existing) {
            update_option('q4i_lng_walkin_client_id', (string) $existing->userid);
            return (int) $existing->userid;
        }
        $this->db->insert($clientsTbl, [
            'company'     => 'Lounge VIP & Event Guest',
            'phonenumber' => '',
            'datecreated' => date('Y-m-d H:i:s'),
            'active'      => 1,
        ]);
        $newId = (int) $this->db->insert_id();
        if ($newId > 0) {
            update_option('q4i_lng_walkin_client_id', (string) $newId);
        }
        return $newId;
    }

    public function handle_perfex_invoice_paid($invoiceId, $payment)
    {
        $p = db_prefix();
        if (!$this->db->table_exists($p . 'q4i_lng_event_passes')) {
            return;
        }
        $pass = $this->db->where('perfex_invoice_id', (int) $invoiceId)->get($p . 'q4i_lng_event_passes')->row();
        if ($pass && $pass->payment_status === 'unpaid') {
            $this->db->where('id', (int) $pass->id)->update($p . 'q4i_lng_event_passes', ['payment_status' => 'paid']);
        }
    }

    /**
     * Bouncer Door QR Check-In validator (rejects unpaid and duplicate scans).
     *
     * @param string $codeOrToken
     * @return object
     */
    public function checkin_event_pass($codeOrToken)
    {
        $p   = db_prefix();
        $val = trim((string) $codeOrToken);
        if ($val === '') {
            throw new \InvalidArgumentException('Enter a Pass Code or scan the guest QR code.');
        }

        $pass = $this->db
            ->group_start()
                ->where('pass_token', $val)
                ->or_where('pass_code', strtoupper($val))
            ->group_end()
            ->get($p . 'q4i_lng_event_passes')
            ->row();

        if (!$pass) {
            throw new \RuntimeException('Pass not found — invalid ticket.');
        }
        if ($pass->checkin_status === 'cancelled') {
            throw new \RuntimeException('This pass has been cancelled.');
        }
        if ($pass->payment_status === 'unpaid') {
            throw new \RuntimeException('Ticket #' . $pass->pass_code . ' is UNPAID. Guest must settle payment before entry.');
        }
        if ($pass->checkin_status === 'checked_in') {
            throw new \RuntimeException('DUPLICATE SCAN: Pass #' . $pass->pass_code . ' already checked in at ' . $pass->checked_in_at . '.');
        }

        $now     = date('Y-m-d H:i:s');
        $staffId = function_exists('get_staff_user_id') ? (int) get_staff_user_id() : 0;

        $this->db->where('id', (int) $pass->id)->update($p . 'q4i_lng_event_passes', [
            'checkin_status' => 'checked_in',
            'checked_in_at'  => $now,
            'checked_in_by'  => $staffId,
        ]);

        return $this->get_pass_by_token($pass->pass_token);
    }
}
