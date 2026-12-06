<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_beauty_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_beauty/q4i_beauty');
    }

    /* =========================================================================
     * SERVICES, STYLISTS, ROOMS, PACKAGES & RETAIL INVENTORY
     * ====================================================================== */

    public function get_services($activeOnly = true)
    {
        $t = db_prefix() . 'q4i_bty_services';
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('category', 'ASC')->order_by('name', 'ASC')->get($t)->result();
    }

    public function save_service($data)
    {
        $row = [
            'name'                   => trim((string) ($data['name'] ?? '')),
            'category'               => trim((string) ($data['category'] ?? 'Hair & Styling')),
            'duration_min'           => max(10, (int) ($data['duration_min'] ?? 60)),
            'price'                  => max(0.0, (float) ($data['price'] ?? 0)),
            'deposit_pct'            => min(100.0, max(0.0, (float) ($data['deposit_pct'] ?? 30))),
            'default_commission_pct' => min(100.0, max(0.0, (float) ($data['default_commission_pct'] ?? 40))),
            'is_active'              => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ];
        if ($row['name'] === '') {
            throw new \InvalidArgumentException('Service name is required.');
        }
        $t = db_prefix() . 'q4i_bty_services';
        if (!empty($data['id'])) {
            $this->db->where('id', (int) $data['id'])->update($t, $row);
            return (int) $data['id'];
        }
        $this->db->insert($t, $row);
        return (int) $this->db->insert_id();
    }

    public function get_stylists($activeOnly = true)
    {
        $t = db_prefix() . 'q4i_bty_stylists';
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('full_name', 'ASC')->get($t)->result();
    }

    public function save_stylist($data)
    {
        $row = [
            'full_name'      => trim((string) ($data['full_name'] ?? '')),
            'specialty'      => trim((string) ($data['specialty'] ?? 'Senior Stylist')),
            'chair_label'    => trim((string) ($data['chair_label'] ?? 'Chair 1')),
            'commission_pct' => min(100.0, max(0.0, (float) ($data['commission_pct'] ?? 40))),
            'is_active'      => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ];
        if ($row['full_name'] === '') {
            throw new \InvalidArgumentException('Stylist name is required.');
        }
        $t = db_prefix() . 'q4i_bty_stylists';
        if (!empty($data['id'])) {
            $this->db->where('id', (int) $data['id'])->update($t, $row);
            return (int) $data['id'];
        }
        $this->db->insert($t, $row);
        return (int) $this->db->insert_id();
    }

    public function get_rooms($activeOnly = true)
    {
        $t = db_prefix() . 'q4i_bty_rooms';
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('name', 'ASC')->get($t)->result();
    }

    public function save_room($data)
    {
        $row = [
            'name'      => trim((string) ($data['name'] ?? '')),
            'room_code' => strtoupper(trim((string) ($data['room_code'] ?? ''))),
            'room_type' => trim((string) ($data['room_type'] ?? 'Styling Chair')),
            'is_active' => 1,
        ];
        if ($row['name'] === '' || $row['room_code'] === '') {
            throw new \InvalidArgumentException('Room / chair name and code are required.');
        }
        $t = db_prefix() . 'q4i_bty_rooms';
        $this->db->insert($t, $row);
        return (int) $this->db->insert_id();
    }

    public function get_package_templates($activeOnly = true)
    {
        $t = db_prefix() . 'q4i_bty_packages';
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('visit_count', 'ASC')->get($t)->result();
    }

    public function save_package_template($data)
    {
        $row = [
            'name'          => trim((string) ($data['name'] ?? '')),
            'visit_count'   => max(1, (int) ($data['visit_count'] ?? 4)),
            'price'         => max(0.0, (float) ($data['price'] ?? 0)),
            'validity_days' => max(1, (int) ($data['validity_days'] ?? 90)),
            'description'   => trim((string) ($data['description'] ?? '')),
            'is_active'     => 1,
        ];
        if ($row['name'] === '') {
            throw new \InvalidArgumentException('Package name is required.');
        }
        $t = db_prefix() . 'q4i_bty_packages';
        $this->db->insert($t, $row);
        return (int) $this->db->insert_id();
    }

    public function get_retail_products()
    {
        if (!q4i_beauty_warehouse_available()) {
            return [];
        }
        return $this->db->select('id, description, commodity_code, rate')->order_by('description', 'ASC')->get(db_prefix() . 'items')->result();
    }

    /* =========================================================================
     * CLIENTS, FORMULAS, LOOK PHOTOS & VIP PASS PORTAL
     * ====================================================================== */

    public function get_clients($search = '')
    {
        $t = db_prefix() . 'q4i_bty_clients';
        if ($search !== '') {
            $s = $this->db->escape_like_str($search);
            $this->db->where("(full_name LIKE '%{$s}%' OR beauty_code LIKE '%{$s}%' OR phone LIKE '%{$s}%')");
        }
        return $this->db->order_by('id', 'DESC')->limit(200)->get($t)->result();
    }

    public function save_client($data)
    {
        $p = db_prefix();
        $fullName = trim((string) ($data['full_name'] ?? ''));
        if ($fullName === '') {
            throw new \InvalidArgumentException('Client full name is required.');
        }

        $row = [
            'full_name'               => $fullName,
            'phone'                   => trim((string) ($data['phone'] ?? '')),
            'email'                   => trim((string) ($data['email'] ?? '')),
            'skin_hair_type'          => trim((string) ($data['skin_hair_type'] ?? '')),
            'allergies_sensitivities' => trim((string) ($data['allergies_sensitivities'] ?? '')),
        ];

        if (!empty($data['id'])) {
            $id = (int) $data['id'];
            $this->db->where('id', $id)->update($p . 'q4i_bty_clients', $row);
            return $this->db->where('id', $id)->get($p . 'q4i_bty_clients')->row();
        }

        $row['beauty_code']  = 'BTY-' . date('Ym') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $row['portal_token'] = bin2hex(random_bytes(8));
        $row['created_at']   = date('Y-m-d H:i:s');
        $this->db->insert($p . 'q4i_bty_clients', $row);
        $id = (int) $this->db->insert_id();

        return $this->db->where('id', $id)->get($p . 'q4i_bty_clients')->row();
    }

    public function get_client_profile($clientId)
    {
        $p  = db_prefix();
        $cl = $this->db->where('id', (int) $clientId)->get($p . 'q4i_bty_clients')->row();
        if (!$cl) {
            return null;
        }

        $this->db->select('f.*, st.full_name AS stylist_name');
        $this->db->from($p . 'q4i_bty_formulas AS f');
        $this->db->join($p . 'q4i_bty_stylists AS st', 'st.id = f.stylist_id', 'left');
        $this->db->where('f.client_id', (int) $cl->id);
        $cl->formulas = $this->db->order_by('f.id', 'DESC')->get()->result();
        foreach ($cl->formulas as $f) {
            $f->look_photo_url = !empty($f->look_photo) ? q4i_beauty_upload_url($f->look_photo, 'looks') : '';
        }

        $cl->packages = $this->get_client_packages($cl->id);

        $this->db->select('a.*, sv.name AS service_name, st.full_name AS stylist_name, rm.name AS room_name, inv.hash AS deposit_invoice_hash');
        $this->db->from($p . 'q4i_bty_appointments AS a');
        $this->db->join($p . 'q4i_bty_services AS sv', 'sv.id = a.service_id', 'left');
        $this->db->join($p . 'q4i_bty_stylists AS st', 'st.id = a.stylist_id', 'left');
        $this->db->join($p . 'q4i_bty_rooms AS rm', 'rm.id = a.room_id', 'left');
        $this->db->join($p . 'invoices AS inv', 'inv.id = a.deposit_invoice_id', 'left');
        $this->db->where('a.client_id', (int) $cl->id);
        $cl->appointments = $this->db->order_by('a.appt_date', 'DESC')->order_by('a.id', 'DESC')->limit(20)->get()->result();

        $cl->tickets = $this->db->where('client_id', (int) $cl->id)->order_by('id', 'DESC')->limit(20)->get($p . 'q4i_bty_tickets')->result();

        return $cl;
    }

    public function get_client_by_portal_token($token)
    {
        $row = $this->db->select('id')->where('portal_token', trim((string) $token))->get(db_prefix() . 'q4i_bty_clients')->row();
        if (!$row) {
            return null;
        }
        return $this->get_client_profile((int) $row->id);
    }

    public function add_client_formula($data)
    {
        $clientId = (int) ($data['client_id'] ?? 0);
        $notes    = trim((string) ($data['formula_notes'] ?? ''));
        if ($clientId <= 0 || $notes === '') {
            throw new \InvalidArgumentException('Client and formula/shade details are required.');
        }
        $this->db->insert(db_prefix() . 'q4i_bty_formulas', [
            'client_id'     => $clientId,
            'stylist_id'    => (int) ($data['stylist_id'] ?? 0),
            'category'      => trim((string) ($data['category'] ?? 'Hair Color / Formulation')),
            'formula_notes' => $notes,
            'patch_test_ok' => isset($data['patch_test_ok']) ? (int) $data['patch_test_ok'] : 1,
            'look_photo'    => !empty($data['look_photo']) ? $data['look_photo'] : null,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    /* =========================================================================
     * BOOKINGS CALENDAR + CHAIR/ROOM GUARD + ANTI-NO-SHOW DEPOSIT INVOICES
     * ====================================================================== */

    public function get_appointments($date = null, $status = '')
    {
        $p = db_prefix();
        $this->db->select('a.*, cl.beauty_code, cl.full_name AS client_name, cl.phone AS client_phone, cl.portal_token, sv.name AS service_name, sv.duration_min, st.full_name AS stylist_name, rm.name AS room_name');
        $this->db->from($p . 'q4i_bty_appointments AS a');
        $this->db->join($p . 'q4i_bty_clients AS cl', 'cl.id = a.client_id', 'left');
        $this->db->join($p . 'q4i_bty_services AS sv', 'sv.id = a.service_id', 'left');
        $this->db->join($p . 'q4i_bty_stylists AS st', 'st.id = a.stylist_id', 'left');
        $this->db->join($p . 'q4i_bty_rooms AS rm', 'rm.id = a.room_id', 'left');
        if ($date) {
            $this->db->where('a.appt_date', $date);
        }
        if ($status !== '') {
            $this->db->where('a.status', $status);
        }
        return $this->db->order_by('a.appt_date', 'ASC')->order_by('a.appt_time', 'ASC')->order_by('a.id', 'ASC')->limit(150)->get()->result();
    }

    public function create_appointment($data)
    {
        $p = db_prefix();
        $clientId = (int) ($data['client_id'] ?? 0);
        if ($clientId <= 0) {
            $cl       = $this->save_client($data);
            $clientId = (int) $cl->id;
        }

        $serviceId = (int) ($data['service_id'] ?? 0);
        $stylistId = (int) ($data['stylist_id'] ?? 0);
        $roomId    = (int) ($data['room_id'] ?? 0);
        $apptDate  = !empty($data['appt_date']) ? $data['appt_date'] : date('Y-m-d');
        $apptTime  = trim((string) ($data['appt_time'] ?? '10:00'));

        if ($roomId > 0) {
            $conflictRoom = $this->db
                ->where('room_id', $roomId)
                ->where('appt_date', $apptDate)
                ->where('appt_time', $apptTime)
                ->where('status !=', 'cancelled')
                ->get($p . 'q4i_bty_appointments')
                ->row();
            if ($conflictRoom) {
                throw new \RuntimeException('Selected styling chair / spa room is already booked at ' . $apptTime . ' on ' . $apptDate . '.');
            }
        }

        if ($stylistId > 0) {
            $conflictSt = $this->db
                ->where('stylist_id', $stylistId)
                ->where('appt_date', $apptDate)
                ->where('appt_time', $apptTime)
                ->where('status !=', 'cancelled')
                ->get($p . 'q4i_bty_appointments')
                ->row();
            if ($conflictSt) {
                throw new \RuntimeException('Selected stylist is already booked at ' . $apptTime . ' on ' . $apptDate . '.');
            }
        }

        $servicePrice = 0.0;
        $depositPct   = 0.0;
        $serviceName  = 'Beauty Session';
        if ($serviceId > 0) {
            $sv = $this->db->where('id', $serviceId)->get($p . 'q4i_bty_services')->row();
            if ($sv) {
                $servicePrice = (float) $sv->price;
                $depositPct   = (float) $sv->deposit_pct;
                $serviceName  = $sv->name;
            }
        }
        $split = q4i_beauty_compute_deposit($servicePrice, $depositPct);
        $code  = 'GLAM-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        $this->db->insert($p . 'q4i_bty_appointments', [
            'appt_code'      => $code,
            'client_id'      => $clientId,
            'service_id'     => $serviceId,
            'stylist_id'     => $stylistId,
            'room_id'        => $roomId,
            'appt_date'      => $apptDate,
            'appt_time'      => $apptTime,
            'service_price'  => $split['service_price'],
            'deposit_due'    => $split['deposit_amount'],
            'deposit_paid'   => 0.00,
            'deposit_status' => $split['deposit_amount'] > 0 ? 'unpaid' : 'none',
            'status'         => 'booked',
            'notes'          => trim((string) ($data['notes'] ?? '')),
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        $apptId = (int) $this->db->insert_id();
        if ($split['deposit_amount'] > 0) {
            $this->sync_deposit_invoice($apptId, $serviceName);
        }

        return $this->db->where('id', $apptId)->get($p . 'q4i_bty_appointments')->row();
    }

    public function sync_deposit_invoice($apptId, $serviceName = 'Beauty Service')
    {
        $p    = db_prefix();
        $appt = $this->db->where('id', (int) $apptId)->get($p . 'q4i_bty_appointments')->row();
        if (!$appt || (float) $appt->deposit_due <= 0 || (int) $appt->deposit_invoice_id > 0) {
            return null;
        }
        $crmClientId = $this->resolve_beauty_client_id((int) $appt->client_id);
        if ($crmClientId <= 0) {
            return null;
        }

        $this->load->model('invoices_model');
        $activeModes = $this->get_active_payment_modes();
        $currency    = function_exists('get_base_currency') ? get_base_currency() : null;
        $currencyId  = $currency ? (int) $currency->id : 1;
        $nextNumber  = (int) (get_option('next_invoice_number') ?: 1);

        $invId = $this->invoices_model->add([
            'clientid'              => $crmClientId,
            'number'                => $nextNumber,
            'date'                  => date('Y-m-d'),
            'duedate'               => $appt->appt_date,
            'currency'              => $currencyId,
            'subtotal'              => (float) $appt->deposit_due,
            'discount_percent'      => 0,
            'discount_total'        => 0,
            'discount_type'         => '',
            'total'                 => (float) $appt->deposit_due,
            'adjustment'            => 0,
            'allowed_payment_modes' => $activeModes,
            'clientnote'            => 'Booking Deposit for #' . $appt->appt_code . ' (' . $appt->appt_date . ' ' . $appt->appt_time . ')',
            'newitems'              => [[
                'order'       => 1,
                'description' => 'Booking Deposit: ' . $serviceName . ' (#' . $appt->appt_code . ')',
                'qty'         => 1,
                'unit'        => 'Deposit',
                'rate'        => (float) $appt->deposit_due,
                'taxname'     => [],
            ]],
        ]);

        if ($invId) {
            $this->db->where('id', (int) $appt->id)->update($p . 'q4i_bty_appointments', [
                'deposit_invoice_id' => (int) $invId,
            ]);
            return $this->invoices_model->get((int) $invId);
        }
        return null;
    }

    public function update_appointment_status($apptId, $status)
    {
        $allowed = ['booked', 'checked_in', 'in_chair', 'completed', 'cancelled', 'no_show'];
        if (!in_array($status, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid booking status.');
        }
        $this->db->where('id', (int) $apptId)->update(db_prefix() . 'q4i_bty_appointments', ['status' => $status]);
    }

    /* =========================================================================
     * PREPAID BRIDAL / SPA PACKAGES
     * ====================================================================== */

    public function get_client_packages($clientId = 0)
    {
        $p = db_prefix();
        $this->db->select('cp.*, cl.full_name AS client_name, cl.beauty_code');
        $this->db->from($p . 'q4i_bty_client_packages AS cp');
        $this->db->join($p . 'q4i_bty_clients AS cl', 'cl.id = cp.client_id', 'left');
        if ($clientId > 0) {
            $this->db->where('cp.client_id', (int) $clientId);
        }
        $rows = $this->db->order_by('cp.id', 'DESC')->limit(150)->get()->result();
        foreach ($rows as $r) {
            $r->visits_remaining = max(0, (int) $r->visits_total - (int) $r->visits_used);
        }
        return $rows;
    }

    public function enroll_client_package($data)
    {
        $p         = db_prefix();
        $clientId  = (int) ($data['client_id'] ?? 0);
        $packageId = (int) ($data['package_id'] ?? 0);
        if ($clientId <= 0 || $packageId <= 0) {
            throw new \InvalidArgumentException('Client and package plan are required.');
        }

        $pkg = $this->db->where('id', $packageId)->get($p . 'q4i_bty_packages')->row();
        if (!$pkg) {
            throw new \RuntimeException('Package plan not found.');
        }

        $code    = 'BPK-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $expires = date('Y-m-d', strtotime('+' . max(1, (int) $pkg->validity_days) . ' days'));

        $this->db->insert($p . 'q4i_bty_client_packages', [
            'enrollment_code' => $code,
            'client_id'       => $clientId,
            'package_id'      => $packageId,
            'package_name'    => $pkg->name,
            'visits_total'    => (int) $pkg->visit_count,
            'visits_used'     => 0,
            'price'           => (float) $pkg->price,
            'paid_amount'     => 0.00,
            'payment_status'  => 'unpaid',
            'expires_at'      => $expires,
            'status'          => 'active',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        $enrollId = (int) $this->db->insert_id();
        $this->sync_client_package_invoice($enrollId);
        return $this->db->where('id', $enrollId)->get($p . 'q4i_bty_client_packages')->row();
    }

    protected function sync_client_package_invoice($enrollId)
    {
        $p   = db_prefix();
        $cp  = $this->db->where('id', (int) $enrollId)->get($p . 'q4i_bty_client_packages')->row();
        if (!$cp || (float) $cp->price <= 0 || (int) $cp->perfex_invoice_id > 0) {
            return null;
        }
        $crmClientId = $this->resolve_beauty_client_id((int) $cp->client_id);
        if ($crmClientId <= 0) {
            return null;
        }

        $this->load->model('invoices_model');
        $activeModes = $this->get_active_payment_modes();
        $currency    = function_exists('get_base_currency') ? get_base_currency() : null;
        $currencyId  = $currency ? (int) $currency->id : 1;
        $nextNumber  = (int) (get_option('next_invoice_number') ?: 1);

        $invId = $this->invoices_model->add([
            'clientid'              => $crmClientId,
            'number'                => $nextNumber,
            'date'                  => date('Y-m-d'),
            'duedate'               => date('Y-m-d'),
            'currency'              => $currencyId,
            'subtotal'              => (float) $cp->price,
            'discount_percent'      => 0,
            'discount_total'        => 0,
            'discount_type'         => '',
            'total'                 => (float) $cp->price,
            'adjustment'            => 0,
            'allowed_payment_modes' => $activeModes,
            'newitems'              => [[
                'order'       => 1,
                'description' => 'Salon / Bridal Package: ' . $cp->package_name . ' (#' . $cp->enrollment_code . ')',
                'qty'         => 1,
                'unit'        => 'Pack',
                'rate'        => (float) $cp->price,
                'taxname'     => [],
            ]],
        ]);

        if ($invId) {
            $this->db->where('id', (int) $cp->id)->update($p . 'q4i_bty_client_packages', ['perfex_invoice_id' => (int) $invId]);
            return $this->invoices_model->get((int) $invId);
        }
        return null;
    }

    /* =========================================================================
     * POS CHECKOUT TICKET + RETAIL WAREHOUSE STOCK + COMMISSIONS + LOYALTY
     * ====================================================================== */

    public function get_tickets()
    {
        $p = db_prefix();
        $this->db->select('t.*, cl.full_name AS client_name, cl.beauty_code, sv.name AS service_name, st.full_name AS stylist_name');
        $this->db->from($p . 'q4i_bty_tickets AS t');
        $this->db->join($p . 'q4i_bty_clients AS cl', 'cl.id = t.client_id', 'left');
        $this->db->join($p . 'q4i_bty_services AS sv', 'sv.id = t.service_id', 'left');
        $this->db->join($p . 'q4i_bty_stylists AS st', 'st.id = t.stylist_id', 'left');
        return $this->db->order_by('t.id', 'DESC')->limit(100)->get()->result();
    }

    public function record_checkout($data)
    {
        $p        = db_prefix();
        $settings = q4i_beauty_get_settings();
        $clientId = (int) ($data['client_id'] ?? 0);
        if ($clientId <= 0) {
            throw new \InvalidArgumentException('Client is required for checkout.');
        }

        $client = $this->db->where('id', $clientId)->get($p . 'q4i_bty_clients')->row();
        if (!$client) {
            throw new \RuntimeException('Beauty client not found.');
        }

        $apptId          = (int) ($data['appointment_id'] ?? 0);
        $serviceId       = (int) ($data['service_id'] ?? 0);
        $stylistId       = (int) ($data['stylist_id'] ?? 0);
        $clientPackageId = (int) ($data['client_package_id'] ?? 0);
        $tipAmount       = max(0.0, round((float) ($data['tip_amount'] ?? 0), 2));
        $redeemPoints    = max(0, (int) ($data['redeem_points'] ?? 0));

        $serviceAmount   = 0.0;
        $commissionPct   = 40.0;
        $depositApplied  = 0.0;
        $packageDeducted = 0;

        if ($stylistId > 0) {
            $st = $this->db->where('id', $stylistId)->get($p . 'q4i_bty_stylists')->row();
            if ($st) {
                $commissionPct = (float) $st->commission_pct;
            }
        }

        if ($serviceId > 0) {
            $sv = $this->db->where('id', $serviceId)->get($p . 'q4i_bty_services')->row();
            if ($sv) {
                $serviceAmount = (float) $sv->price;
            }
        }
        if (isset($data['service_amount']) && $data['service_amount'] !== '') {
            $serviceAmount = max(0.0, (float) $data['service_amount']);
        }

        if ($apptId > 0) {
            $appt = $this->db->where('id', $apptId)->get($p . 'q4i_bty_appointments')->row();
            if ($appt && $appt->deposit_status === 'paid') {
                $depositApplied = max(0.0, (float) $appt->deposit_paid);
            }
        }

        $this->db->trans_start();

        $commissionServiceBase = $serviceAmount;
        if ($clientPackageId > 0) {
            $pack = $this->db->where('id', $clientPackageId)->where('client_id', $clientId)->get($p . 'q4i_bty_client_packages')->row();
            if (!$pack || $pack->status !== 'active') {
                throw new \RuntimeException('Selected beauty package is not active.');
            }
            if ((int) $pack->visits_used >= (int) $pack->visits_total) {
                throw new \RuntimeException('Selected package #' . $pack->enrollment_code . ' has zero remaining visits.');
            }
            if (!empty($pack->expires_at) && $pack->expires_at < date('Y-m-d')) {
                throw new \RuntimeException('Selected package expired on ' . $pack->expires_at . '.');
            }
            $newUsed   = (int) $pack->visits_used + 1;
            $newStatus = ($newUsed >= (int) $pack->visits_total) ? 'exhausted' : 'active';
            $this->db->where('id', (int) $pack->id)->update($p . 'q4i_bty_client_packages', [
                'visits_used' => $newUsed,
                'status'      => $newStatus,
            ]);
            $packageDeducted       = 1;
            $commissionServiceBase = ($pack->visits_total > 0) ? round((float) $pack->price / (int) $pack->visits_total, 2) : 0.0;
            $serviceAmount         = 0.0; // prepaid visit covered by pack
        }

        // Retail items (optional warehouse inventory deduction)
        $retailTotal = 0.0;
        $retailLines = [];
        foreach ((array) ($data['retail_items'] ?? []) as $ri) {
            $qty = max(0, (int) ($ri['qty'] ?? 0));
            $itemId = (int) ($ri['warehouse_item_id'] ?? 0);
            if ($qty <= 0 || $itemId <= 0) {
                continue;
            }
            $item = q4i_beauty_warehouse_available()
                ? $this->db->where('id', $itemId)->get($p . 'items')->row()
                : null;
            $unitRate  = isset($ri['rate']) ? (float) $ri['rate'] : ($item ? (float) $item->rate : 0.0);
            $lineTotal = round($unitRate * $qty, 2);
            $retailTotal += $lineTotal;
            $retailLines[] = [
                'warehouse_item_id' => $itemId,
                'name'              => $item ? $item->description : ($ri['name'] ?? 'Retail Item'),
                'qty'               => $qty,
                'rate'              => $unitRate,
                'total'             => $lineTotal,
            ];
            if ($settings['enable_retail'] && q4i_beauty_warehouse_available()) {
                $this->deduct_warehouse_item($itemId, $qty);
            }
        }

        // Loyalty redemption: 1 point = NGN 10 discount, capped to client balance & gross due
        $grossBeforeLoyalty = max(0.0, round($serviceAmount + $retailTotal + $tipAmount - $depositApplied, 2));
        $actualRedeemed     = 0;
        $loyaltyDiscount    = 0.0;
        if ($settings['enable_loyalty'] && $redeemPoints > 0 && (int) $client->loyalty_points > 0) {
            $maxRedeemByBalance = min((int) $client->loyalty_points, $redeemPoints);
            $maxRedeemByTotal   = (int) floor($grossBeforeLoyalty / 10);
            $actualRedeemed     = min($maxRedeemByBalance, $maxRedeemByTotal);
            $loyaltyDiscount    = round($actualRedeemed * 10.0, 2);
        }

        $netPayable   = max(0.0, round($grossBeforeLoyalty - $loyaltyDiscount, 2));
        $pointsEarned = $settings['enable_loyalty'] ? (int) floor(($netPayable + $depositApplied) / 1000) : 0;
        $newPoints    = max(0, (int) $client->loyalty_points - $actualRedeemed + $pointsEarned);

        $this->db->where('id', $clientId)->update($p . 'q4i_bty_clients', [
            'loyalty_points' => $newPoints,
        ]);

        $ticketCode = 'CHK-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $now        = date('Y-m-d H:i:s');
        $paidNow    = !empty($data['mark_paid']) ? $netPayable : 0.00;
        $payStatus  = $netPayable <= 0 || $paidNow >= $netPayable ? 'paid' : 'unpaid';

        $this->db->insert($p . 'q4i_bty_tickets', [
            'ticket_code'       => $ticketCode,
            'client_id'         => $clientId,
            'appointment_id'    => $apptId,
            'service_id'        => $serviceId,
            'stylist_id'        => $stylistId,
            'client_package_id' => $clientPackageId,
            'package_deducted'  => $packageDeducted,
            'service_amount'    => round($serviceAmount, 2),
            'retail_amount'     => round($retailTotal, 2),
            'tip_amount'        => round($tipAmount, 2),
            'deposit_applied'   => round($depositApplied, 2),
            'loyalty_discount'  => round($loyaltyDiscount, 2),
            'net_payable'       => $netPayable,
            'paid_amount'       => $paidNow,
            'payment_status'    => $payStatus,
            'retail_items_json' => json_encode($retailLines),
            'points_earned'     => $pointsEarned,
            'points_redeemed'   => $actualRedeemed,
            'created_at'        => $now,
        ]);
        $ticketId = (int) $this->db->insert_id();

        if ($settings['enable_commissions'] && $stylistId > 0 && ($commissionServiceBase > 0 || $tipAmount > 0)) {
            $commCalc = q4i_beauty_compute_commission($commissionServiceBase, $commissionPct, $tipAmount);
            $this->db->insert($p . 'q4i_bty_commissions', [
                'ticket_id'         => $ticketId,
                'stylist_id'        => $stylistId,
                'service_revenue'   => $commCalc['service_revenue'],
                'commission_pct'    => $commCalc['commission_pct'],
                'commission_amount' => $commCalc['commission_amount'],
                'tip_amount'        => $commCalc['tip_amount'],
                'total_due'         => $commCalc['stylist_total_due'],
                'payout_status'     => 'pending',
                'created_at'        => $now,
            ]);
        }

        if ($apptId > 0) {
            $this->db->where('id', $apptId)->update($p . 'q4i_bty_appointments', ['status' => 'completed']);
        }

        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            throw new \RuntimeException('Failed to finalize salon POS checkout.');
        }

        if ($netPayable > 0 && $payStatus !== 'paid') {
            $this->sync_ticket_invoice($ticketId);
        }

        return $this->db->where('id', $ticketId)->get($p . 'q4i_bty_tickets')->row();
    }

    protected function sync_ticket_invoice($ticketId)
    {
        $p      = db_prefix();
        $ticket = $this->db->where('id', (int) $ticketId)->get($p . 'q4i_bty_tickets')->row();
        if (!$ticket || (float) $ticket->net_payable <= 0 || (int) $ticket->perfex_invoice_id > 0) {
            return null;
        }
        $crmClientId = $this->resolve_beauty_client_id((int) $ticket->client_id);
        if ($crmClientId <= 0) {
            return null;
        }

        $this->load->model('invoices_model');
        $activeModes = $this->get_active_payment_modes();
        $currency    = function_exists('get_base_currency') ? get_base_currency() : null;
        $currencyId  = $currency ? (int) $currency->id : 1;
        $nextNumber  = (int) (get_option('next_invoice_number') ?: 1);

        $invId = $this->invoices_model->add([
            'clientid'              => $crmClientId,
            'number'                => $nextNumber,
            'date'                  => date('Y-m-d'),
            'duedate'               => date('Y-m-d'),
            'currency'              => $currencyId,
            'subtotal'              => (float) $ticket->net_payable,
            'discount_percent'      => 0,
            'discount_total'        => 0,
            'discount_type'         => '',
            'total'                 => (float) $ticket->net_payable,
            'adjustment'            => 0,
            'allowed_payment_modes' => $activeModes,
            'newitems'              => [[
                'order'       => 1,
                'description' => 'Salon / Spa Checkout — #' . $ticket->ticket_code,
                'qty'         => 1,
                'unit'        => 'Ticket',
                'rate'        => (float) $ticket->net_payable,
                'taxname'     => [],
            ]],
        ]);

        if ($invId) {
            $this->db->where('id', (int) $ticket->id)->update($p . 'q4i_bty_tickets', ['perfex_invoice_id' => (int) $invId]);
            return $this->invoices_model->get((int) $invId);
        }
        return null;
    }

    public function handle_perfex_invoice_paid($invoiceId, $payment = null)
    {
        $p     = db_prefix();
        $invId = (int) $invoiceId;
        $amt   = $payment && isset($payment->amount) ? (float) $payment->amount : 0.0;

        $appt = $this->db->where('deposit_invoice_id', $invId)->get($p . 'q4i_bty_appointments')->row();
        if ($appt) {
            $newPaid = round((float) $appt->deposit_paid + $amt, 2);
            $status  = $newPaid >= ((float) $appt->deposit_due - 0.01) ? 'paid' : 'partial';
            $this->db->where('id', (int) $appt->id)->update($p . 'q4i_bty_appointments', [
                'deposit_paid'   => $newPaid,
                'deposit_status' => $status,
            ]);
        }

        $cp = $this->db->where('perfex_invoice_id', $invId)->get($p . 'q4i_bty_client_packages')->row();
        if ($cp) {
            $newPaid = round((float) $cp->paid_amount + $amt, 2);
            $status  = $newPaid >= ((float) $cp->price - 0.01) ? 'paid' : 'partial';
            $this->db->where('id', (int) $cp->id)->update($p . 'q4i_bty_client_packages', [
                'paid_amount'    => $newPaid,
                'payment_status' => $status,
            ]);
        }

        $ticket = $this->db->where('perfex_invoice_id', $invId)->get($p . 'q4i_bty_tickets')->row();
        if ($ticket) {
            $newPaid = round((float) $ticket->paid_amount + $amt, 2);
            $status  = $newPaid >= ((float) $ticket->net_payable - 0.01) ? 'paid' : 'partial';
            $this->db->where('id', (int) $ticket->id)->update($p . 'q4i_bty_tickets', [
                'paid_amount'    => $newPaid,
                'payment_status' => $status,
            ]);
        }
    }

    /* =========================================================================
     * STYLIST COMMISSION PAYOUTS & WAREHOUSE STOCK HELPER
     * ====================================================================== */

    public function get_commissions($status = '')
    {
        $p = db_prefix();
        $this->db->select('cm.*, st.full_name AS stylist_name, t.ticket_code, t.created_at AS ticket_date');
        $this->db->from($p . 'q4i_bty_commissions AS cm');
        $this->db->join($p . 'q4i_bty_stylists AS st', 'st.id = cm.stylist_id', 'left');
        $this->db->join($p . 'q4i_bty_tickets AS t', 't.id = cm.ticket_id', 'left');
        if ($status !== '') {
            $this->db->where('cm.payout_status', $status);
        }
        return $this->db->order_by('cm.id', 'DESC')->limit(150)->get()->result();
    }

    public function mark_commission_paid($commissionId)
    {
        $this->db->where('id', (int) $commissionId)->update(db_prefix() . 'q4i_bty_commissions', [
            'payout_status' => 'paid',
            'paid_at'       => date('Y-m-d H:i:s'),
        ]);
    }

    protected function deduct_warehouse_item($commodityId, $qtyToDeduct)
    {
        $p = db_prefix();
        if ($qtyToDeduct <= 0 || !$this->db->table_exists($p . 'inventory_manage')) {
            return;
        }
        $rows = $this->db->where('commodity_id', (int) $commodityId)->order_by('id', 'ASC')->get($p . 'inventory_manage')->result();
        $rem  = (float) $qtyToDeduct;
        foreach ($rows as $r) {
            $avail = (float) ($r->inventory_number ?? 0);
            if ($avail <= 0) {
                continue;
            }
            $take = min($avail, $rem);
            $this->db->where('id', (int) $r->id)->update($p . 'inventory_manage', [
                'inventory_number' => (string) max(0.0, round($avail - $take, 2)),
            ]);
            $rem = round($rem - $take, 2);
            if ($rem <= 0) {
                break;
            }
        }
    }

    protected function get_active_payment_modes()
    {
        $this->load->model('payment_modes_model');
        $activeModes = array_column($this->payment_modes_model->get(), 'id');
        foreach (['paystack', 'rexpay', 'rave', 'stripe'] as $gw) {
            if (!in_array($gw, $activeModes, true) && get_option('paymentmethod_' . $gw . '_active') == '1') {
                $activeModes[] = $gw;
            }
        }
        return $activeModes;
    }

    protected function resolve_beauty_client_id($beautyClientId)
    {
        $p  = db_prefix();
        $cl = $this->db->where('id', (int) $beautyClientId)->get($p . 'q4i_bty_clients')->row();
        if (!$cl) {
            return 0;
        }
        if ((int) $cl->clientid > 0) {
            return (int) $cl->clientid;
        }

        $this->db->insert($p . 'clients', [
            'company'     => $cl->full_name . ' (' . $cl->beauty_code . ')',
            'phonenumber' => $cl->phone,
            'datecreated' => date('Y-m-d H:i:s'),
            'active'      => 1,
        ]);
        $crmClientId = (int) $this->db->insert_id();
        if ($crmClientId > 0) {
            $this->db->where('id', (int) $cl->id)->update($p . 'q4i_bty_clients', ['clientid' => $crmClientId]);
        }
        return $crmClientId;
    }
}
