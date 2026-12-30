<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_restaurant_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_restaurant/q4i_restaurant');
        $this->ensure_schema();
    }

    /**
     * Guarantee schema & defaults exist even if enabled on a SaaS tenant without manual activation.
     *
     * @return void
     */
    public function ensure_schema()
    {
        q4i_restaurant_ensure_schema($this);
    }

    /* =========================================================================
     * ZONES & TABLES
     * ====================================================================== */

    public function get_zones($activeOnly = false)
    {
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        $this->db->order_by('sort_order', 'ASC')->order_by('id', 'ASC');
        return $this->db->get(db_prefix() . 'q4i_rest_zones')->result();
    }

    public function save_zone($data)
    {
        $id = (int) ($data['id'] ?? 0);
        $payload = [
            'name'        => trim((string) ($data['name'] ?? '')),
            'description' => trim((string) ($data['description'] ?? '')),
            'zone_type'   => in_array(($data['zone_type'] ?? ''), ['dining', 'patio', 'vip_lounge', 'bar'], true)
                ? $data['zone_type'] : 'dining',
            'sort_order'  => (int) ($data['sort_order'] ?? 0),
            'is_active'   => isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
        ];

        if ($payload['name'] === '') {
            throw new \InvalidArgumentException('Zone name is required.');
        }

        $table = db_prefix() . 'q4i_rest_zones';
        if ($id > 0) {
            $this->db->where('id', $id)->update($table, $payload);
            return $id;
        }

        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert($table, $payload);
        return (int) $this->db->insert_id();
    }

    public function get_tables($zoneId = 0)
    {
        $p = db_prefix();
        $this->db->select('t.*, z.name AS zone_name, z.zone_type');
        $this->db->from($p . 'q4i_rest_tables AS t');
        $this->db->join($p . 'q4i_rest_zones AS z', 'z.id = t.zone_id', 'left');
        if ($zoneId > 0) {
            $this->db->where('t.zone_id', (int) $zoneId);
        }
        $this->db->order_by('t.sort_order', 'ASC')->order_by('t.id', 'ASC');
        $tables = $this->db->get()->result();

        // Attach active open order summary per table without N+1 queries
        $openOrders = $this->db
            ->select('id, order_number, table_id, status, payment_status, total, paid_amount, guest_count, tab_label, created_at')
            ->where('table_id >', 0)
            ->where_not_in('status', ['closed', 'cancelled'])
            ->order_by('id', 'DESC')
            ->get($p . 'q4i_rest_orders')
            ->result();

        $byTable = [];
        foreach ($openOrders as $o) {
            $tid = (int) $o->table_id;
            if (!isset($byTable[$tid])) {
                $byTable[$tid] = $o;
            }
        }

        foreach ($tables as $t) {
            $t->active_order = $byTable[(int) $t->id] ?? null;
        }

        return $tables;
    }

    public function get_table_by_token($token)
    {
        return $this->db
            ->where('qr_token', trim((string) $token))
            ->get(db_prefix() . 'q4i_rest_tables')
            ->row();
    }

    public function save_table($data)
    {
        $id = (int) ($data['id'] ?? 0);
        $code = strtoupper(trim((string) ($data['table_code'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));

        if ($code === '' || $name === '') {
            throw new \InvalidArgumentException('Table code and name are required.');
        }

        $payload = [
            'zone_id'    => (int) ($data['zone_id'] ?? 0),
            'table_code' => $code,
            'name'       => $name,
            'seats'      => max(1, (int) ($data['seats'] ?? 4)),
            'min_spend'  => max(0.0, (float) ($data['min_spend'] ?? 0)),
            'status'     => in_array(($data['status'] ?? ''), ['available', 'occupied', 'reserved', 'disabled'], true)
                ? $data['status'] : 'available',
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];

        $tbl = db_prefix() . 'q4i_rest_tables';
        if ($id > 0) {
            $this->db->where('id', $id)->update($tbl, $payload);
            return $id;
        }

        $payload['qr_token']   = strtolower(preg_replace('/[^a-z0-9]/i', '', $code) ?: 't') . '-' . bin2hex(random_bytes(4));
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert($tbl, $payload);
        return (int) $this->db->insert_id();
    }

    public function delete_table($id)
    {
        $this->db->where('id', (int) $id)->delete(db_prefix() . 'q4i_rest_tables');
        return $this->db->affected_rows() > 0;
    }

    public function sync_table_status($tableId)
    {
        $tableId = (int) $tableId;
        if ($tableId <= 0) {
            return;
        }

        $p = db_prefix();
        $openCount = (int) $this->db
            ->where('table_id', $tableId)
            ->where_not_in('status', ['closed', 'cancelled'])
            ->count_all_results($p . 'q4i_rest_orders');

        $current = $this->db->select('status')->where('id', $tableId)->get($p . 'q4i_rest_tables')->row();
        if (!$current || $current->status === 'disabled') {
            return;
        }

        $nextStatus = $openCount > 0 ? 'occupied' : ($current->status === 'reserved' ? 'reserved' : 'available');
        $this->db->where('id', $tableId)->update($p . 'q4i_rest_tables', ['status' => $nextStatus]);
    }

    /* =========================================================================
     * MENU CATEGORIES, ITEMS & WAREHOUSE RECIPE BOM
     * ====================================================================== */

    public function get_categories($activeOnly = false)
    {
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        $this->db->order_by('sort_order', 'ASC')->order_by('id', 'ASC');
        return $this->db->get(db_prefix() . 'q4i_rest_categories')->result();
    }

    public function save_category($data)
    {
        $id = (int) ($data['id'] ?? 0);
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Category name is required.');
        }

        $station = in_array(($data['default_station'] ?? ''), ['kitchen', 'bar', 'grill', 'bakery'], true)
            ? $data['default_station'] : 'kitchen';

        $payload = [
            'name'            => $name,
            'slug'            => strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-')),
            'description'     => trim((string) ($data['description'] ?? '')),
            'default_station' => $station,
            'icon'            => trim((string) ($data['icon'] ?? 'fa-utensils')) ?: 'fa-utensils',
            'sort_order'      => (int) ($data['sort_order'] ?? 0),
            'is_active'       => isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
        ];

        $table = db_prefix() . 'q4i_rest_categories';
        if ($id > 0) {
            $this->db->where('id', $id)->update($table, $payload);
            return $id;
        }

        $this->db->insert($table, $payload);
        return (int) $this->db->insert_id();
    }

    public function get_menu_items($filters = [])
    {
        $p = db_prefix();
        $this->db->select('m.*, c.name AS category_name');
        $this->db->from($p . 'q4i_rest_menu_items AS m');
        $this->db->join($p . 'q4i_rest_categories AS c', 'c.id = m.category_id', 'left');

        if (!empty($filters['category_id'])) {
            $this->db->where('m.category_id', (int) $filters['category_id']);
        }
        if (!empty($filters['available_only'])) {
            $this->db->where('m.is_available', 1);
            $this->db->group_start();
            $this->db->where('m.track_portion_stock', 0);
            $this->db->or_where('m.portion_stock >', 0);
            $this->db->group_end();
        }
        if (!empty($filters['qr_only'])) {
            $this->db->where('m.show_on_qr', 1);
        }
        if (!empty($filters['station'])) {
            $this->db->where('m.station', $filters['station']);
        }

        $this->db->order_by('m.sort_order', 'ASC')->order_by('m.id', 'ASC');
        $items = $this->db->get()->result();

        foreach ($items as $item) {
            $item->image_url = !empty($item->image) ? q4i_restaurant_upload_url($item->image, 'menu') : '';
            $item->modifiers = !empty($item->modifiers_json) ? (json_decode($item->modifiers_json, true) ?: []) : [];
        }

        return $items;
    }

    public function get_menu_item($id)
    {
        $row = $this->db
            ->where('id', (int) $id)
            ->get(db_prefix() . 'q4i_rest_menu_items')
            ->row();

        if ($row) {
            $row->image_url = !empty($row->image) ? q4i_restaurant_upload_url($row->image, 'menu') : '';
            $row->modifiers = !empty($row->modifiers_json) ? (json_decode($row->modifiers_json, true) ?: []) : [];
        }

        return $row;
    }

    public function save_menu_item($data, $uploadedImage = null)
    {
        $id = (int) ($data['id'] ?? 0);
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Dish/item name is required.');
        }

        $station = in_array(($data['station'] ?? ''), ['kitchen', 'bar', 'grill', 'bakery'], true)
            ? $data['station'] : 'kitchen';

        $modifiersJson = null;
        if (!empty($data['modifiers_json'])) {
            $decoded = is_string($data['modifiers_json'])
                ? json_decode($data['modifiers_json'], true)
                : $data['modifiers_json'];
            if (is_array($decoded)) {
                $modifiersJson = json_encode(array_values($decoded));
            }
        }

        $payload = [
            'category_id'         => (int) ($data['category_id'] ?? 0),
            'name'                => $name,
            'sku'                 => trim((string) ($data['sku'] ?? '')),
            'description'         => trim((string) ($data['description'] ?? '')),
            'price'               => max(0.0, round((float) ($data['price'] ?? 0), 2)),
            'cost_price'          => max(0.0, round((float) ($data['cost_price'] ?? 0), 2)),
            'station'             => $station,
            'prep_minutes'        => max(1, (int) ($data['prep_minutes'] ?? 15)),
            'track_portion_stock' => !empty($data['track_portion_stock']) ? 1 : 0,
            'portion_stock'       => max(0, (int) ($data['portion_stock'] ?? 0)),
            'low_stock_threshold' => max(0, (int) ($data['low_stock_threshold'] ?? 5)),
            'is_available'        => isset($data['is_available']) ? (int) (bool) $data['is_available'] : 1,
            'show_on_qr'          => isset($data['show_on_qr']) ? (int) (bool) $data['show_on_qr'] : 1,
            'is_bottle_eligible'  => !empty($data['is_bottle_eligible']) ? 1 : 0,
            'dietary_tags'        => trim((string) ($data['dietary_tags'] ?? '')),
            'modifiers_json'      => $modifiersJson,
            'sort_order'          => (int) ($data['sort_order'] ?? 0),
        ];

        if ($uploadedImage) {
            $payload['image'] = $uploadedImage;
        }

        $table = db_prefix() . 'q4i_rest_menu_items';
        if ($id > 0) {
            $this->db->where('id', $id)->update($table, $payload);
            return $id;
        }

        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert($table, $payload);
        return (int) $this->db->insert_id();
    }

    public function delete_menu_item($id)
    {
        $p = db_prefix();
        $id = (int) $id;
        $this->db->where('menu_item_id', $id)->delete($p . 'q4i_rest_recipes');
        $this->db->where('id', $id)->delete($p . 'q4i_rest_menu_items');
        return $this->db->affected_rows() > 0;
    }

    public function get_recipes($menuItemId = 0)
    {
        $p = db_prefix();
        $this->db->select('r.*');
        $this->db->from($p . 'q4i_rest_recipes AS r');
        if (q4i_restaurant_warehouse_available()) {
            $this->db->select('i.description AS item_name, i.commodity_code, i.rate AS unit_cost');
            $this->db->join($p . 'items AS i', 'i.id = r.warehouse_item_id', 'left');
        }
        if ($menuItemId > 0) {
            $this->db->where('r.menu_item_id', (int) $menuItemId);
        }
        return $this->db->get()->result();
    }

    public function save_recipes($menuItemId, array $rows)
    {
        $menuItemId = (int) $menuItemId;
        $table = db_prefix() . 'q4i_rest_recipes';
        $this->db->where('menu_item_id', $menuItemId)->delete($table);

        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            $whItemId = (int) ($row['warehouse_item_id'] ?? 0);
            $qty = (float) ($row['qty_per_portion'] ?? 0);
            if ($whItemId <= 0 || $qty <= 0) {
                continue;
            }
            $this->db->insert($table, [
                'menu_item_id'      => $menuItemId,
                'warehouse_item_id' => $whItemId,
                'warehouse_id'      => (int) ($row['warehouse_id'] ?? 0),
                'qty_per_portion'   => round($qty, 4),
                'unit_label'        => trim((string) ($row['unit_label'] ?? '')),
                'created_at'        => $now,
            ]);
        }
    }

    public function get_warehouse_commodities()
    {
        if (!q4i_restaurant_warehouse_available()) {
            return [];
        }
        $p = db_prefix();
        return $this->db
            ->select('id, description, commodity_code, unit_id, rate')
            ->order_by('description', 'ASC')
            ->get($p . 'items')
            ->result();
    }

    public function get_warehouses()
    {
        $p = db_prefix();
        if (!$this->db->table_exists($p . 'warehouse')) {
            return [];
        }
        return $this->db
            ->select('warehouse_id, warehouse_name, warehouse_code')
            ->order_by('warehouse_name', 'ASC')
            ->get($p . 'warehouse')
            ->result();
    }

    /* =========================================================================
     * ORDERS, TABS, KDS & STOCK DEDUCTION
     * ====================================================================== */

    /**
     * Build canonical order line items from DB prices + validated modifier options.
     *
     * @param array $rawItems
     * @return array
     */
    private function normalize_cart_items(array $rawItems)
    {
        $menuRows = [];
        $ids = array_values(array_unique(array_filter(array_map(static function ($r) {
            return (int) ($r['menu_item_id'] ?? 0);
        }, $rawItems))));

        if (!empty($ids)) {
            $rows = $this->db->where_in('id', $ids)->get(db_prefix() . 'q4i_rest_menu_items')->result();
            foreach ($rows as $row) {
                $menuRows[(int) $row->id] = $row;
            }
        }

        $normalized = [];
        foreach ($rawItems as $raw) {
            $itemId = (int) ($raw['menu_item_id'] ?? 0);
            $qty    = max(1, (int) ($raw['qty'] ?? 1));
            $item   = $menuRows[$itemId] ?? null;
            if (!$item) {
                continue;
            }

            if ((int) $item->track_portion_stock === 1 && (int) $item->portion_stock < $qty) {
                throw new \RuntimeException(sprintf('Insufficient portion stock for "%s" (remaining: %d).', $item->name, (int) $item->portion_stock));
            }

            $basePrice = (float) $item->price;
            $modifierExtra = 0.0;
            $selectedModifiers = [];
            $modifierLabels = [];

            $allowedGroups = !empty($item->modifiers_json) ? (json_decode($item->modifiers_json, true) ?: []) : [];
            $chosenRaw = $raw['modifiers'] ?? [];
            if (is_string($chosenRaw)) {
                $chosenRaw = json_decode($chosenRaw, true) ?: [];
            }

            if (is_array($chosenRaw) && !empty($allowedGroups)) {
                $lookup = [];
                foreach ($allowedGroups as $g) {
                    $gName = (string) ($g['name'] ?? '');
                    foreach ((array) ($g['options'] ?? []) as $opt) {
                        $lookup[$gName . '::' . (string) ($opt['label'] ?? '')] = (float) ($opt['price'] ?? 0);
                    }
                }
                foreach ($chosenRaw as $chosen) {
                    $gName = (string) ($chosen['group'] ?? '');
                    $label = (string) ($chosen['label'] ?? '');
                    $key = $gName . '::' . $label;
                    if (isset($lookup[$key])) {
                        $optPrice = $lookup[$key];
                        $modifierExtra += $optPrice;
                        $selectedModifiers[] = ['group' => $gName, 'label' => $label, 'price' => $optPrice];
                        $modifierLabels[] = $label . ($optPrice > 0 ? ' (+' . number_format($optPrice, 0) . ')' : '');
                    }
                }
            }

            $unitPrice = round($basePrice + $modifierExtra, 2);
            $normalized[] = [
                'menu_item_id'   => (int) $item->id,
                'item_name'      => $item->name,
                'station'        => $item->station ?: 'kitchen',
                'unit_price'     => $unitPrice,
                'qty'            => $qty,
                'line_total'     => round($unitPrice * $qty, 2),
                'modifiers_json' => !empty($selectedModifiers) ? json_encode($selectedModifiers) : null,
                'modifiers_text' => implode(', ', $modifierLabels),
                'kitchen_note'   => trim((string) ($raw['kitchen_note'] ?? '')),
                'split_group'    => max(1, (int) ($raw['split_group'] ?? 1)),
            ];
        }

        if (empty($normalized)) {
            throw new \InvalidArgumentException(_l('q4i_rest_empty_cart'));
        }

        return $normalized;
    }

    /**
     * Create a new Restaurant Order across Counter POS, Dine-In Table, VIP Tab, or QR Table Menu.
     *
     * @param array $payload
     * @return object Created order object
     */
    public function create_order(array $payload)
    {
        $clientUuid = trim((string) ($payload['client_order_uuid'] ?? ''));
        if ($clientUuid !== '' && $this->db->field_exists('client_order_uuid', db_prefix() . 'q4i_rest_orders')) {
            $dup = $this->db->select('id')
                ->where('client_order_uuid', substr($clientUuid, 0, 64))
                ->get(db_prefix() . 'q4i_rest_orders')
                ->row();
            if ($dup) {
                return $this->get_order((int) $dup->id);
            }
        }

        $settings = q4i_restaurant_get_settings();
        $lines = $this->normalize_cart_items((array) ($payload['items'] ?? []));

        $rawSource = (string) ($payload['source'] ?? 'pos');
        $source = in_array($rawSource, ['pos', 'qr_diner', 'vip_tab'], true)
            ? $rawSource : 'pos';

        $allowedTypes = ['counter', 'dine_in', 'takeaway', 'delivery', 'qr_table', 'vip_tab'];
        $orderType = in_array(($payload['order_type'] ?? ''), $allowedTypes, true)
            ? $payload['order_type']
            : ($settings['venue_mode'] === 'counter' ? 'counter' : 'dine_in');

        $tableId = (int) ($payload['table_id'] ?? 0);
        $minSpend = 0.0;
        if ($tableId > 0) {
            $tableRow = $this->db->where('id', $tableId)->get(db_prefix() . 'q4i_rest_tables')->row();
            if ($tableRow) {
                $minSpend = (float) $tableRow->min_spend;
            } else {
                $tableId = 0;
            }
        }

        $branchId = (int) ($payload['branch_id'] ?? q4i_restaurant_resolve_active_branch_id());
        if ($branchId <= 0) {
            $firstBr = $this->db->where('is_active', 1)->order_by('is_hub_strong_room', 'ASC')->order_by('id', 'ASC')->get(db_prefix() . 'q4i_rest_branches')->row();
            $branchId = $firstBr ? (int) $firstBr->id : 1;
        }
        $consPct = isset($payload['consumption_tax_percent']) ? (float) $payload['consumption_tax_percent'] : 0.0;
        if (!isset($payload['consumption_tax_percent']) && $branchId > 0) {
            $brRow = $this->db->select('consumption_tax_pct')->where('id', $branchId)->get(db_prefix() . 'q4i_rest_branches')->row();
            if ($brRow) {
                $consPct = (float) $brRow->consumption_tax_pct;
            }
        }

        $discount = max(0.0, (float) ($payload['discount_amount'] ?? 0));
        $scPct    = isset($payload['service_charge_percent'])
            ? (float) $payload['service_charge_percent']
            : ($orderType === 'takeaway' || $orderType === 'counter' ? 0.0 : $settings['service_charge_pct']);
        $vatPct   = isset($payload['vat_percent']) ? (float) $payload['vat_percent'] : $settings['vat_pct'];

        $totals = q4i_restaurant_calculate_totals($lines, $discount, $scPct, $vatPct, $consPct);

        // Determine initial status based on configurable onboarding modes
        $initialStatus = 'queued';
        $shouldFireKitchen = true;
        $needsOnlineInvoiceNow = false;

        if ($source === 'qr_diner') {
            if ($settings['qr_mode'] === 'pay_before_kitchen') {
                $initialStatus = 'awaiting_payment';
                $shouldFireKitchen = false;
                $needsOnlineInvoiceNow = true;
            } elseif ($settings['qr_require_approval']) {
                $initialStatus = 'pending_approval';
                $shouldFireKitchen = false;
            }
        }

        $p = db_prefix();
        $todayStart = date('Y-m-d 00:00:00');
        $tokenRow = $this->db
            ->select_max('token_number')
            ->where('created_at >=', $todayStart)
            ->get($p . 'q4i_rest_orders')
            ->row();
        $nextToken = ((int) ($tokenRow->token_number ?? 0)) + 1;

        $orderNumber = 'Q4R-' . date('Ymd') . '-' . str_pad((string) $nextToken, 4, '0', STR_PAD_LEFT);
        // Guard against race collision
        if ($this->db->where('order_number', $orderNumber)->count_all_results($p . 'q4i_rest_orders') > 0) {
            $orderNumber .= '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        }

        $now = date('Y-m-d H:i:s');
        $orderRow = [
            'branch_id'              => $branchId,
            'order_number'           => $orderNumber,
            'order_hash'             => bin2hex(random_bytes(16)),
            'client_order_uuid'      => !empty($payload['client_order_uuid']) ? substr((string) $payload['client_order_uuid'], 0, 64) : null,
            'token_number'           => $nextToken,
            'order_type'             => $orderType,
            'source'                 => $source,
            'is_b2c_retail'          => !empty($payload['is_b2c_retail']) ? 1 : 0,
            'table_id'               => $tableId,
            'tab_label'              => trim((string) ($payload['tab_label'] ?? '')),
            'min_spend'              => $minSpend,
            'clientid'               => (int) ($payload['clientid'] ?? 0),
            'staff_id'               => (int) ($payload['staff_id'] ?? (function_exists('get_staff_user_id') ? get_staff_user_id() : 0)),
            'customer_name'          => trim((string) ($payload['customer_name'] ?? 'Walk-in Guest')),
            'customer_phone'         => trim((string) ($payload['customer_phone'] ?? '')),
            'delivery_address'       => trim((string) ($payload['delivery_address'] ?? '')),
            'guest_count'            => max(1, (int) ($payload['guest_count'] ?? 1)),
            'status'                 => $initialStatus,
            'payment_status'         => 'unpaid',
            'subtotal'               => $totals['subtotal'],
            'discount_amount'        => $totals['discount_amount'],
            'service_charge_percent' => $totals['service_charge_percent'],
            'service_charge_amount'  => $totals['service_charge_amount'],
            'vat_percent'            => $totals['vat_percent'],
            'vat_amount'             => $totals['vat_amount'],
            'consumption_tax_amt'    => $totals['consumption_tax_amt'],
            'total'                  => $totals['total'],
            'paid_amount'            => 0.00,
            'notes'                  => trim((string) ($payload['notes'] ?? '')),
            'kitchen_fired_at'       => $shouldFireKitchen ? $now : null,
            'created_at'             => $now,
            'updated_at'             => $now,
        ];

        $this->db->insert($p . 'q4i_rest_orders', $orderRow);
        $orderId = (int) $this->db->insert_id();

        foreach ($lines as $line) {
            $line['order_id']   = $orderId;
            $line['kds_status'] = $initialStatus;
            $line['created_at'] = $now;
            $this->db->insert($p . 'q4i_rest_order_items', $line);
        }

        if ($shouldFireKitchen) {
            $this->deduct_order_stock($orderId);
        }

        if ($tableId > 0) {
            $this->sync_table_status($tableId);
        }

        if ($needsOnlineInvoiceNow || ($settings['billing_mode'] === 'invoice_sync' && !empty($payload['create_invoice_immediately']))) {
            $this->sync_perfex_invoice($orderId);
        }

        hooks()->do_action('q4i_restaurant_order_created', $orderId);

        return $this->get_order($orderId);
    }

    /**
     * Append additional round of items onto an existing open Dine-In or VIP Tab order.
     *
     * @param int $orderId
     * @param array $rawItems
     * @return object
     */
    public function add_items_to_order($orderId, array $rawItems)
    {
        $orderId = (int) $orderId;
        $order = $this->get_order($orderId);
        if (!$order || in_array($order->status, ['closed', 'cancelled'], true)) {
            throw new \RuntimeException('Order is not open for additions.');
        }

        $lines = $this->normalize_cart_items($rawItems);
        $now = date('Y-m-d H:i:s');
        $targetKds = in_array($order->status, ['pending_approval', 'awaiting_payment'], true) ? $order->status : 'queued';

        foreach ($lines as $line) {
            $line['order_id']   = $orderId;
            $line['kds_status'] = $targetKds;
            $line['created_at'] = $now;
            $this->db->insert(db_prefix() . 'q4i_rest_order_items', $line);
        }

        $this->recalculate_order($orderId);

        if ($targetKds === 'queued') {
            $this->deduct_order_stock($orderId);
        }

        return $this->get_order($orderId);
    }

    public function recalculate_order($orderId)
    {
        $orderId = (int) $orderId;
        $p = db_prefix();
        $order = $this->db->where('id', $orderId)->get($p . 'q4i_rest_orders')->row();
        if (!$order) {
            return null;
        }

        $items = $this->db
            ->where('order_id', $orderId)
            ->where('kds_status !=', 'cancelled')
            ->get($p . 'q4i_rest_order_items')
            ->result_array();

        $consPct = 0.0;
        if (!empty($order->branch_id)) {
            $brRow = $this->db->select('consumption_tax_pct')->where('id', (int) $order->branch_id)->get($p . 'q4i_rest_branches')->row();
            if ($brRow) {
                $consPct = (float) $brRow->consumption_tax_pct;
            }
        }

        $totals = q4i_restaurant_calculate_totals(
            $items,
            (float) $order->discount_amount,
            (float) $order->service_charge_percent,
            (float) $order->vat_percent,
            $consPct
        );

        $paidRow = $this->db
            ->select_sum('amount')
            ->where('order_id', $orderId)
            ->get($p . 'q4i_rest_order_payments')
            ->row();
        $paidAmount = round((float) ($paidRow->amount ?? 0), 2);

        $paymentStatus = 'unpaid';
        if ($paidAmount >= $totals['total'] && $totals['total'] > 0) {
            $paymentStatus = 'paid';
        } elseif ($paidAmount > 0) {
            $paymentStatus = 'partial';
        }

        $this->db->where('id', $orderId)->update($p . 'q4i_rest_orders', [
            'subtotal'              => $totals['subtotal'],
            'discount_amount'       => $totals['discount_amount'],
            'service_charge_amount' => $totals['service_charge_amount'],
            'vat_amount'            => $totals['vat_amount'],
            'consumption_tax_amt'   => $totals['consumption_tax_amt'],
            'total'                 => $totals['total'],
            'paid_amount'           => $paidAmount,
            'payment_status'        => $paymentStatus,
            'updated_at'            => date('Y-m-d H:i:s'),
        ]);

        return $this->get_order($orderId);
    }

    /**
     * Move a pending_approval or awaiting_payment order into active kitchen queue & deduct stock.
     *
     * @param int $orderId
     * @return bool
     */
    public function fire_order_to_kitchen($orderId)
    {
        $orderId = (int) $orderId;
        $p = db_prefix();
        $order = $this->db->where('id', $orderId)->get($p . 'q4i_rest_orders')->row();
        if (!$order) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->where('id', $orderId)->update($p . 'q4i_rest_orders', [
            'status'           => 'queued',
            'kitchen_fired_at' => $order->kitchen_fired_at ?: $now,
            'updated_at'       => $now,
        ]);

        $this->db->where('order_id', $orderId)
            ->where_in('kds_status', ['pending_approval', 'awaiting_payment'])
            ->update($p . 'q4i_rest_order_items', ['kds_status' => 'queued']);

        $this->deduct_order_stock($orderId);

        if ((int) $order->table_id > 0) {
            $this->sync_table_status((int) $order->table_id);
        }

        return true;
    }

    /**
     * Advance KDS ticket status (whole order or specific kitchen/bar/grill station).
     *
     * @param int $orderId
     * @param string $newStatus
     * @param string $station
     * @return bool
     */
    public function update_kds_status($orderId, $newStatus, $station = '')
    {
        $allowed = ['queued', 'preparing', 'ready', 'served', 'closed', 'cancelled'];
        if (!in_array($newStatus, $allowed, true)) {
            return false;
        }

        $orderId = (int) $orderId;
        $p = db_prefix();
        $order = $this->db->where('id', $orderId)->get($p . 'q4i_rest_orders')->row();
        if (!$order) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        if ($station !== '' && $newStatus !== 'closed' && $newStatus !== 'cancelled') {
            $this->db->where('order_id', $orderId)
                ->where('station', $station)
                ->where('kds_status !=', 'cancelled')
                ->update($p . 'q4i_rest_order_items', ['kds_status' => $newStatus]);

            // Promote overall order status conservatively to the earliest active item stage
            $itemStatuses = $this->db->select('kds_status')
                ->where('order_id', $orderId)
                ->where('kds_status !=', 'cancelled')
                ->get($p . 'q4i_rest_order_items')
                ->result_array();
            $priority = ['queued' => 1, 'preparing' => 2, 'ready' => 3, 'served' => 4];
            $minStage = 'served';
            $minWeight = 99;
            foreach ($itemStatuses as $row) {
                $w = $priority[$row['kds_status']] ?? 1;
                if ($w < $minWeight) {
                    $minWeight = $w;
                    $minStage = $row['kds_status'];
                }
            }
            $orderUpdate = ['status' => $minStage, 'updated_at' => $now];
            if ($minStage === 'ready' && empty($order->ready_at)) {
                $orderUpdate['ready_at'] = $now;
            }
            $this->db->where('id', $orderId)->update($p . 'q4i_rest_orders', $orderUpdate);
        } else {
            $orderUpdate = ['status' => $newStatus, 'updated_at' => $now];
            if ($newStatus === 'ready' && empty($order->ready_at)) {
                $orderUpdate['ready_at'] = $now;
            }
            if ($newStatus === 'closed') {
                $orderUpdate['closed_at'] = $now;
            }
            $this->db->where('id', $orderId)->update($p . 'q4i_rest_orders', $orderUpdate);

            $itemTarget = ($newStatus === 'closed') ? 'served' : $newStatus;
            $this->db->where('order_id', $orderId)
                ->where('kds_status !=', 'cancelled')
                ->update($p . 'q4i_rest_order_items', ['kds_status' => $itemTarget]);
        }

        if ($newStatus === 'closed' || $newStatus === 'cancelled') {
            $this->sync_table_status((int) $order->table_id);
            if ($newStatus === 'closed') {
                hooks()->do_action('q4i_restaurant_order_closed', $orderId);
            }
        }

        return true;
    }

    /**
     * Idempotent stock deduction supporting both simple Portion Count and Warehouse Recipe BOM.
     *
     * @param int $orderId
     * @return void
     */
    public function deduct_order_stock($orderId)
    {
        $orderId = (int) $orderId;
        $p = db_prefix();
        $settings = q4i_restaurant_get_settings();
        $useWarehouseBom = ($settings['stock_mode'] === 'warehouse_bom') && q4i_restaurant_warehouse_available();

        $pendingItems = $this->db
            ->where('order_id', $orderId)
            ->where('stock_deducted', 0)
            ->where('kds_status !=', 'cancelled')
            ->get($p . 'q4i_rest_order_items')
            ->result();

        $now = date('Y-m-d H:i:s');
        foreach ($pendingItems as $oi) {
            $menuItem = $this->db->where('id', (int) $oi->menu_item_id)->get($p . 'q4i_rest_menu_items')->row();
            if ($menuItem && (int) $menuItem->track_portion_stock === 1) {
                $newQty = max(0, (int) $menuItem->portion_stock - (int) $oi->qty);
                $upd = ['portion_stock' => $newQty];
                if ($newQty === 0) {
                    $upd['is_available'] = 0;
                }
                $this->db->where('id', (int) $menuItem->id)->update($p . 'q4i_rest_menu_items', $upd);

                $this->db->insert($p . 'q4i_rest_stock_logs', [
                    'order_id'       => $orderId,
                    'order_item_id'  => (int) $oi->id,
                    'menu_item_id'   => (int) $oi->menu_item_id,
                    'deduction_type' => 'portion',
                    'qty_deducted'   => (float) $oi->qty,
                    'notes'          => sprintf('Portion count deducted for %s (%d remaining)', $oi->item_name, $newQty),
                    'created_at'     => $now,
                ]);
            }

            if ($useWarehouseBom) {
                $orderRow      = $this->db->select('branch_id')->where('id', $orderId)->get($p . 'q4i_rest_orders')->row();
                $branchWipWhId = 0;
                if ($orderRow && !empty($orderRow->branch_id) && $this->db->table_exists($p . 'q4i_rest_branches')) {
                    $brRow = $this->db->select('warehouse_id, wip_warehouse_id')
                        ->where('id', (int) $orderRow->branch_id)
                        ->get($p . 'q4i_rest_branches')
                        ->row();
                    if ($brRow) {
                        $branchWipWhId = (int) ($brRow->wip_warehouse_id ?: $brRow->warehouse_id);
                    }
                }

                $recipes = $this->db
                    ->where('menu_item_id', (int) $oi->menu_item_id)
                    ->get($p . 'q4i_rest_recipes')
                    ->result();

                $procSvc = $this->procurement();
                foreach ($recipes as $rec) {
                    $recipeQtyNeeded = round((float) $rec->qty_per_portion * (int) $oi->qty, 4);
                    $stockToDeduct   = $procSvc->convertRecipeToStockUnits((int) $rec->warehouse_item_id, $recipeQtyNeeded);
                    $targetWhId      = (int) ($rec->warehouse_id > 0 ? $rec->warehouse_id : $branchWipWhId);
                    $this->deduct_warehouse_inventory_row((int) $rec->warehouse_item_id, $targetWhId, $stockToDeduct);

                    $this->db->insert($p . 'q4i_rest_stock_logs', [
                        'order_id'          => $orderId,
                        'order_item_id'     => (int) $oi->id,
                        'menu_item_id'      => (int) $oi->menu_item_id,
                        'deduction_type'    => 'warehouse_bom',
                        'warehouse_item_id' => (int) $rec->warehouse_item_id,
                        'warehouse_id'      => $targetWhId,
                        'qty_deducted'      => $stockToDeduct,
                        'notes'             => sprintf('Recipe BOM deducted (%s recipe qty -> %s stock units) for %s', $recipeQtyNeeded, $stockToDeduct, $oi->item_name),
                        'created_at'        => $now,
                    ]);
                }
            }

            $this->db->where('id', (int) $oi->id)->update($p . 'q4i_rest_order_items', ['stock_deducted' => 1]);
        }
    }

    /**
     * Multi-tenant safe warehouse deduction using db_prefix() rather than hardcoded tbl* names.
     *
     * @param int $commodityId
     * @param int $warehouseId
     * @param float $qtyToDeduct
     * @return void
     */
    private function deduct_warehouse_inventory_row($commodityId, $warehouseId, $qtyToDeduct)
    {
        $p = db_prefix();
        if ($qtyToDeduct <= 0 || !$this->db->table_exists($p . 'inventory_manage')) {
            return;
        }

        $this->db->where('commodity_id', (int) $commodityId);
        if ((int) $warehouseId > 0) {
            $this->db->where('warehouse_id', (int) $warehouseId);
        }
        $this->db->order_by('id', 'ASC');
        $rows = $this->db->get($p . 'inventory_manage')->result();

        $remaining = $qtyToDeduct;
        foreach ($rows as $row) {
            $avail = (float) ($row->inventory_number ?? 0);
            if ($avail <= 0) {
                continue;
            }
            $take = min($avail, $remaining);
            $newBalance = max(0.0, round($avail - $take, 4));
            $this->db->where('id', (int) $row->id)->update($p . 'inventory_manage', [
                'inventory_number' => (string) $newBalance,
            ]);
            $remaining = round($remaining - $take, 4);
            if ($remaining <= 0) {
                break;
            }
        }
    }

    /* =========================================================================
     * PAYMENTS, SPLIT BILLS & PERFEX INVOICE SYNC
     * ====================================================================== */

    /**
     * Record a partial, split-bill, or full payment against an order.
     *
     * @param int $orderId
     * @param array $data
     * @return array ['order' => object, 'payment_id' => int]
     */
    public function record_payment($orderId, array $data)
    {
        $orderId = (int) $orderId;
        $order = $this->get_order($orderId);
        if (!$order) {
            throw new \RuntimeException('Order not found.');
        }

        $amount = round((float) ($data['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Payment amount must be greater than zero.');
        }

        $method = trim((string) ($data['payment_method'] ?? 'cash')) ?: 'cash';
        $splitLabel = trim((string) ($data['split_label'] ?? 'Full Bill')) ?: 'Full Bill';
        $reference = trim((string) ($data['reference'] ?? ''));

        $p = db_prefix();
        $now = date('Y-m-d H:i:s');
        $staffId = function_exists('get_staff_user_id') ? (int) get_staff_user_id() : 0;

        $perfexPaymentId = (int) ($data['perfex_payment_id'] ?? 0);
        $settings = q4i_restaurant_get_settings();

        if ($perfexPaymentId === 0 && empty($data['skip_perfex_invoice']) && $method !== 'room_folio' && $settings['billing_mode'] === 'invoice_sync') {
            $invoice = $this->sync_perfex_invoice($orderId);
            if ($invoice && !empty($invoice->id)) {
                $this->load->model('payments_model');
                $pmId = $this->payments_model->add([
                    'invoiceid'     => (int) $invoice->id,
                    'amount'        => $amount,
                    'paymentmode'   => $this->map_perfex_payment_mode($method),
                    'transactionid' => $reference,
                    'note'          => 'Q4I Restaurant (' . $splitLabel . ') - Order #' . $order->order_number,
                    'do_not_redirect'            => true,
                    'do_not_send_email_template' => true,
                ]);
                if ($pmId) {
                    $perfexPaymentId = (int) $pmId;
                }
            }
        }

        // Guard against double recording if after_payment_added hook fired during payments_model->add()
        $existing = null;
        if ($perfexPaymentId > 0) {
            $existing = $this->db->where('order_id', $orderId)->where('perfex_payment_id', $perfexPaymentId)->get($p . 'q4i_rest_order_payments')->row();
        }

        if ($existing) {
            $paymentRowId = (int) $existing->id;
        } else {
            $this->db->insert($p . 'q4i_rest_order_payments', [
                'order_id'          => $orderId,
                'split_label'       => $splitLabel,
                'payment_method'    => $method,
                'amount'            => $amount,
                'reference'         => $reference,
                'perfex_payment_id' => $perfexPaymentId,
                'recorded_by'       => $staffId,
                'note'              => trim((string) ($data['note'] ?? '')),
                'paid_at'           => $now,
            ]);
            $paymentRowId = (int) $this->db->insert_id();
        }

        if (!empty($data['split_item_ids']) && is_array($data['split_item_ids'])) {
            $itemIds = array_map('intval', $data['split_item_ids']);
            if (!empty($itemIds)) {
                $this->db->where('order_id', $orderId)
                    ->where_in('id', $itemIds)
                    ->update($p . 'q4i_rest_order_items', ['split_group' => 2]);
            }
        }

        $updatedOrder = $this->recalculate_order($orderId);

        if (
            $updatedOrder &&
            $updatedOrder->payment_status === 'paid' &&
            !empty($data['close_on_paid']) &&
            $updatedOrder->status !== 'closed'
        ) {
            $this->update_kds_status($orderId, 'closed');
            $updatedOrder = $this->get_order($orderId);
        }

        return ['order' => $updatedOrder, 'payment_id' => $paymentRowId];
    }

    /**
     * Create or return linked Perfex CRM Invoice for online QR checkout or Invoice-Sync mode.
     *
     * @param int $orderId
     * @return object|null
     */
    public function sync_perfex_invoice($orderId)
    {
        $order = $this->get_order($orderId);
        if (!$order) {
            return null;
        }

        $this->load->model('invoices_model');
        if ((int) $order->perfex_invoice_id > 0) {
            $existing = $this->invoices_model->get((int) $order->perfex_invoice_id);
            if ($existing) {
                return $existing;
            }
        }

        $clientId = $this->resolve_perfex_client_id($order);
        if ($clientId <= 0) {
            return null;
        }

        $currency = function_exists('get_base_currency') ? get_base_currency() : null;
        $currencyId = $currency ? (int) $currency->id : 1;

        $this->load->model('payment_modes_model');
        $activeModes = array_column($this->payment_modes_model->get(), 'id');
        foreach (['paystack', 'rexpay', 'rave', 'stripe'] as $gw) {
            if (!in_array($gw, $activeModes, true) && get_option('paymentmethod_' . $gw . '_active') == '1') {
                $activeModes[] = $gw;
            }
        }

        $newItems = [];
        $idx = 1;
        foreach ($order->items as $oi) {
            if ($oi->kds_status === 'cancelled') {
                continue;
            }
            $newItems[] = [
                'order'            => $idx++,
                'description'      => $oi->item_name,
                'long_description' => trim(($oi->modifiers_text ? 'Options: ' . $oi->modifiers_text . "\n" : '') . ($oi->kitchen_note ?: '')),
                'qty'              => (int) $oi->qty,
                'unit'             => 'Plate',
                'rate'             => (float) $oi->unit_price,
                'taxname'          => [],
            ];
        }

        if ((float) $order->service_charge_amount > 0) {
            $newItems[] = [
                'order'            => $idx++,
                'description'      => 'Service Charge (' . (float) $order->service_charge_percent . '%)',
                'long_description' => 'Hospitality / Table Service Charge',
                'qty'              => 1,
                'unit'             => '',
                'rate'             => (float) $order->service_charge_amount,
                'taxname'          => [],
            ];
        }

        if ((float) $order->vat_amount > 0) {
            $newItems[] = [
                'order'            => $idx++,
                'description'      => 'VAT (' . (float) $order->vat_percent . '%)',
                'long_description' => 'Value Added Tax',
                'qty'              => 1,
                'unit'             => '',
                'rate'             => (float) $order->vat_amount,
                'taxname'          => [],
            ];
        }

        $nextNumber = (int) (get_option('next_invoice_number') ?: 1);
        $invoicePayload = [
            'clientid'              => $clientId,
            'number'                => $nextNumber,
            'date'                  => date('Y-m-d'),
            'duedate'               => date('Y-m-d'),
            'currency'              => $currencyId,
            'subtotal'              => (float) $order->total,
            'discount_percent'      => 0,
            'discount_total'        => (float) $order->discount_amount,
            'discount_type'         => (float) $order->discount_amount > 0 ? 'before_tax' : '',
            'total'                 => max(0.0, (float) $order->total),
            'adjustment'            => 0,
            'billing_street'        => 'Restaurant Order #' . $order->order_number,
            'allowed_payment_modes' => $activeModes,
            'clientnote'            => 'Q4I Restaurant Order #' . $order->order_number . ($order->table_name ? ' (' . $order->table_name . ')' : ''),
            'newitems'              => $newItems,
        ];

        $invoiceId = $this->invoices_model->add($invoicePayload);
        if ($invoiceId) {
            $this->db->where('id', (int) $orderId)->update(db_prefix() . 'q4i_rest_orders', [
                'perfex_invoice_id' => (int) $invoiceId,
                'clientid'          => $clientId,
            ]);
            return $this->invoices_model->get((int) $invoiceId);
        }

        return null;
    }

    /**
     * Resolve or auto-provision a Walk-in Restaurant Guest customer in Perfex CRM.
     *
     * @param object $order
     * @return int
     */
    private function resolve_perfex_client_id($order)
    {
        if ((int) $order->clientid > 0) {
            return (int) $order->clientid;
        }

        $configured = (int) get_option('q4i_rest_walkin_client_id');
        $clientsTable = db_prefix() . 'clients';
        if ($configured > 0 && $this->db->where('userid', $configured)->count_all_results($clientsTable) > 0) {
            return $configured;
        }

        $existing = $this->db->where('company', 'Walk-in Restaurant Guest')->get($clientsTable)->row();
        if ($existing) {
            update_option('q4i_rest_walkin_client_id', (string) $existing->userid);
            return (int) $existing->userid;
        }

        $this->db->insert($clientsTable, [
            'company'     => 'Walk-in Restaurant Guest',
            'phonenumber' => '',
            'datecreated' => date('Y-m-d H:i:s'),
            'active'      => 1,
        ]);
        $newId = (int) $this->db->insert_id();
        if ($newId > 0) {
            update_option('q4i_rest_walkin_client_id', (string) $newId);
        }

        return $newId;
    }

    private function map_perfex_payment_mode($method)
    {
        $map = [
            'cash'          => '1',
            'bank_transfer' => 'bank',
            'pos_card'      => '1',
            'paystack'      => 'paystack',
            'rexpay'        => 'rexpay',
            'rave'          => 'rave',
            'stripe'        => 'stripe',
        ];
        return $map[$method] ?? $method;
    }

    /**
     * Invoked via after_payment_added hook when a Perfex invoice linked to a Restaurant order is paid.
     *
     * @param int $invoiceId
     * @param object $payment
     * @return void
     */
    public function handle_perfex_invoice_paid($invoiceId, $payment)
    {
        $p = db_prefix();
        if (!$this->db->table_exists($p . 'q4i_rest_orders')) {
            return;
        }

        $order = $this->db->where('perfex_invoice_id', (int) $invoiceId)->get($p . 'q4i_rest_orders')->row();
        if (!$order) {
            return;
        }

        $perfexPaymentId = (int) ($payment->paymentid ?? $payment->id ?? 0);
        $alreadyRecorded = $perfexPaymentId > 0 && $this->db
            ->where('order_id', (int) $order->id)
            ->where('perfex_payment_id', $perfexPaymentId)
            ->count_all_results($p . 'q4i_rest_order_payments') > 0;

        if (!$alreadyRecorded) {
            $this->db->insert($p . 'q4i_rest_order_payments', [
                'order_id'          => (int) $order->id,
                'split_label'       => 'Online Gateway',
                'payment_method'    => (string) ($payment->paymentmode ?: 'online_invoice'),
                'amount'            => (float) $payment->amount,
                'reference'         => (string) ($payment->transactionid ?? ''),
                'perfex_payment_id' => $perfexPaymentId,
                'recorded_by'       => 0,
                'note'              => 'Synced from Perfex Invoice #' . $invoiceId,
                'paid_at'           => date('Y-m-d H:i:s'),
            ]);
        }

        $refreshed = $this->recalculate_order((int) $order->id);
        if ($refreshed && $refreshed->payment_status === 'paid' && $refreshed->status === 'awaiting_payment') {
            $this->fire_order_to_kitchen((int) $order->id);
        }
    }

    /* =========================================================================
     * QUERIES: SINGLE ORDER, ACTIVE QUEUES, KDS & SHIFT Z-REPORT
     * ====================================================================== */

    public function get_order($id)
    {
        return $this->fetch_order_by_field('o.id', (int) $id);
    }

    public function get_order_by_hash($hash)
    {
        return $this->fetch_order_by_field('o.order_hash', trim((string) $hash));
    }

    private function fetch_order_by_field($column, $value)
    {
        $p = db_prefix();
        $this->db->select('o.*, t.table_code, t.name AS table_name, t.qr_token AS table_qr_token, z.name AS zone_name');
        $this->db->from($p . 'q4i_rest_orders AS o');
        $this->db->join($p . 'q4i_rest_tables AS t', 't.id = o.table_id', 'left');
        $this->db->join($p . 'q4i_rest_zones AS z', 'z.id = t.zone_id', 'left');
        $this->db->where($column, $value);
        $order = $this->db->get()->row();

        if (!$order) {
            return null;
        }

        $order->items = $this->db
            ->where('order_id', (int) $order->id)
            ->order_by('id', 'ASC')
            ->get($p . 'q4i_rest_order_items')
            ->result();

        $order->payments = $this->db
            ->where('order_id', (int) $order->id)
            ->order_by('id', 'ASC')
            ->get($p . 'q4i_rest_order_payments')
            ->result();

        $order->balance_due = max(0.0, round((float) $order->total - (float) $order->paid_amount, 2));

        if ((int) $order->perfex_invoice_id > 0) {
            $inv = $this->db->select('id, hash, status')->where('id', (int) $order->perfex_invoice_id)->get($p . 'invoices')->row();
            $order->invoice_hash = $inv ? $inv->hash : '';
        } else {
            $order->invoice_hash = '';
        }

        return $order;
    }

    public function get_orders($filters = [], $limit = 100)
    {
        $p = db_prefix();
        $this->db->select('o.*, t.table_code, t.name AS table_name');
        $this->db->from($p . 'q4i_rest_orders AS o');
        $this->db->join($p . 'q4i_rest_tables AS t', 't.id = o.table_id', 'left');

        if (!empty($filters['status'])) {
            if (is_array($filters['status'])) {
                $this->db->where_in('o.status', $filters['status']);
            } else {
                $this->db->where('o.status', $filters['status']);
            }
        }
        if (!empty($filters['open_only'])) {
            $this->db->where_not_in('o.status', ['closed', 'cancelled']);
        }
        if (!empty($filters['date_from'])) {
            $this->db->where('o.created_at >=', $filters['date_from'] . ' 00:00:00');
        }
        if (!empty($filters['date_to'])) {
            $this->db->where('o.created_at <=', $filters['date_to'] . ' 23:59:59');
        }

        $this->db->order_by('o.id', 'DESC')->limit((int) $limit);
        return $this->db->get()->result();
    }

    /**
     * Return active kitchen tickets with station-filtered line items.
     *
     * @param string $station
     * @return array
     */
    public function get_kds_tickets($station = '')
    {
        $p = db_prefix();
        $orders = $this->db
            ->select('o.*, t.table_code, t.name AS table_name')
            ->from($p . 'q4i_rest_orders AS o')
            ->join($p . 'q4i_rest_tables AS t', 't.id = o.table_id', 'left')
            ->where_in('o.status', ['pending_approval', 'awaiting_payment', 'queued', 'preparing', 'ready'])
            ->order_by('o.created_at', 'ASC')
            ->get()
            ->result();

        if (empty($orders)) {
            return [];
        }

        $orderIds = array_map(static function ($o) { return (int) $o->id; }, $orders);
        $this->db->where_in('order_id', $orderIds)->where('kds_status !=', 'cancelled');
        if ($station !== '' && $station !== 'all') {
            $this->db->where('station', $station);
        }
        $items = $this->db->order_by('id', 'ASC')->get($p . 'q4i_rest_order_items')->result();

        $byOrder = [];
        foreach ($items as $item) {
            $byOrder[(int) $item->order_id][] = $item;
        }

        $tickets = [];
        foreach ($orders as $order) {
            $order->items = $byOrder[(int) $order->id] ?? [];
            if (!empty($order->items)) {
                $tickets[] = $order;
            }
        }

        return $tickets;
    }

    /**
     * Shift / Z-Report metrics over a date window.
     *
     * @param string $dateFrom Y-m-d
     * @param string $dateTo Y-m-d
     * @return array
     */
    public function get_shift_report($dateFrom, $dateTo)
    {
        $p = db_prefix();
        $fromDt = $dateFrom . ' 00:00:00';
        $toDt   = $dateTo . ' 23:59:59';

        $orders = $this->db
            ->where('created_at >=', $fromDt)
            ->where('created_at <=', $toDt)
            ->where('status !=', 'cancelled')
            ->get($p . 'q4i_rest_orders')
            ->result();

        $totalOrders = count($orders);
        $grossSales = 0.0;
        $totalCollected = 0.0;
        $totalVat = 0.0;
        $totalServiceCharge = 0.0;
        $openTabsAmount = 0.0;
        $byChannel = [];

        foreach ($orders as $o) {
            $grossSales += (float) $o->total;
            $totalCollected += (float) $o->paid_amount;
            $totalVat += (float) $o->vat_amount;
            $totalServiceCharge += (float) $o->service_charge_amount;
            if ($o->payment_status !== 'paid') {
                $openTabsAmount += max(0.0, (float) $o->total - (float) $o->paid_amount);
            }
            $ch = $o->order_type ?: 'counter';
            if (!isset($byChannel[$ch])) {
                $byChannel[$ch] = ['count' => 0, 'total' => 0.0];
            }
            $byChannel[$ch]['count']++;
            $byChannel[$ch]['total'] += (float) $o->total;
        }

        $payments = $this->db
            ->select('payment_method, COUNT(id) AS tx_count, SUM(amount) AS total_amount')
            ->where('paid_at >=', $fromDt)
            ->where('paid_at <=', $toDt)
            ->group_by('payment_method')
            ->get($p . 'q4i_rest_order_payments')
            ->result();

        $topDishes = $this->db
            ->select('oi.menu_item_id, oi.item_name, SUM(oi.qty) AS qty_sold, SUM(oi.line_total) AS revenue')
            ->from($p . 'q4i_rest_order_items AS oi')
            ->join($p . 'q4i_rest_orders AS o', 'o.id = oi.order_id', 'inner')
            ->where('o.created_at >=', $fromDt)
            ->where('o.created_at <=', $toDt)
            ->where('o.status !=', 'cancelled')
            ->where('oi.kds_status !=', 'cancelled')
            ->group_by('oi.menu_item_id, oi.item_name')
            ->order_by('qty_sold', 'DESC')
            ->limit(10)
            ->get()
            ->result();

        $lowStockItems = $this->db
            ->where('track_portion_stock', 1)
            ->where('portion_stock <= low_stock_threshold', null, false)
            ->order_by('portion_stock', 'ASC')
            ->get($p . 'q4i_rest_menu_items')
            ->result();

        return [
            'date_from'           => $dateFrom,
            'date_to'             => $dateTo,
            'total_orders'        => $totalOrders,
            'gross_sales'         => round($grossSales, 2),
            'total_collected'     => round($totalCollected, 2),
            'open_tabs_amount'    => round($openTabsAmount, 2),
            'avg_ticket'          => $totalOrders > 0 ? round($grossSales / $totalOrders, 2) : 0.0,
            'total_vat'           => round($totalVat, 2),
            'total_service_charge'=> round($totalServiceCharge, 2),
            'by_channel'          => $byChannel,
            'by_payment_method'   => $payments,
            'top_dishes'          => $topDishes,
            'low_stock_items'     => $lowStockItems,
        ];
    }

    /**
     * Lazy service factories for Multi-Branch Finance, Petty Cash, and Loan Amortization.
     */
    public function branch_finance()
    {
        require_once dirname(__DIR__) . '/services/BranchFinanceService.php';
        return new BranchFinanceService($this);
    }

    public function petty_cash()
    {
        require_once dirname(__DIR__) . '/services/PettyCashService.php';
        return new PettyCashService($this);
    }

    public function loans()
    {
        require_once dirname(__DIR__) . '/services/LoanAmortizationService.php';
        return new LoanAmortizationService($this);
    }

    public function procurement()
    {
        require_once dirname(__DIR__) . '/services/StrongRoomProcurementService.php';
        return new StrongRoomProcurementService($this);
    }

    public function transfers()
    {
        require_once dirname(__DIR__) . '/services/InterBranchTransferService.php';
        return new InterBranchTransferService($this);
    }

    public function hr_fleet()
    {
        require_once dirname(__DIR__) . '/services/AttendanceFleetHrService.php';
        return new AttendanceFleetHrService($this);
    }

    public function feedback_ai()
    {
        require_once dirname(__DIR__) . '/services/FeedbackAiNrsService.php';
        return new FeedbackAiNrsService($this);
    }

    public function demo_702()
    {
        require_once dirname(__DIR__) . '/services/Demo702SeederService.php';
        return new Demo702SeederService($this);
    }
}
