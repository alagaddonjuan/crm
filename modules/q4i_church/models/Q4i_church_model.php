<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_church_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_church/q4i_church');
    }

    /* =========================================================================
     * CAMPUSES, CELL FELLOWSHIPS & VOLUNTEER TEAMS
     * ====================================================================== */

    public function get_campuses($activeOnly = true)
    {
        $t = db_prefix() . 'q4i_chr_campuses';
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('id', 'ASC')->get($t)->result();
    }

    public function save_campus($data)
    {
        $row = [
            'name'         => trim((string) ($data['name'] ?? '')),
            'campus_code'  => strtoupper(trim((string) ($data['campus_code'] ?? ''))),
            'city_address' => trim((string) ($data['city_address'] ?? '')),
            'lead_pastor'  => trim((string) ($data['lead_pastor'] ?? '')),
            'is_active'    => 1,
        ];
        if ($row['name'] === '' || $row['campus_code'] === '') {
            throw new \InvalidArgumentException('Campus name and code are required.');
        }
        $this->db->insert(db_prefix() . 'q4i_chr_campuses', $row);
        return (int) $this->db->insert_id();
    }

    public function get_groups($activeOnly = true)
    {
        $p = db_prefix();
        $this->db->select('g.*, c.name AS campus_name');
        $this->db->from($p . 'q4i_chr_groups AS g');
        $this->db->join($p . 'q4i_chr_campuses AS c', 'c.id = g.campus_id', 'left');
        if ($activeOnly) {
            $this->db->where('g.is_active', 1);
        }
        return $this->db->order_by('g.name', 'ASC')->get()->result();
    }

    public function save_group($data)
    {
        $row = [
            'campus_id'        => max(1, (int) ($data['campus_id'] ?? 1)),
            'name'             => trim((string) ($data['name'] ?? '')),
            'group_type'       => trim((string) ($data['group_type'] ?? 'Cell Fellowship')),
            'leader_name'      => trim((string) ($data['leader_name'] ?? '')),
            'meeting_schedule' => trim((string) ($data['meeting_schedule'] ?? 'Wednesdays 6:00 PM')),
            'is_active'        => 1,
        ];
        if ($row['name'] === '') {
            throw new \InvalidArgumentException('Cell group or ministry team name is required.');
        }
        $this->db->insert(db_prefix() . 'q4i_chr_groups', $row);
        return (int) $this->db->insert_id();
    }

    /* =========================================================================
     * MEMBERS, FIRST-TIMERS & PASTORAL FOLLOW-UP
     * ====================================================================== */

    public function get_members($stage = '', $search = '')
    {
        $p = db_prefix();
        $this->db->select('m.*, c.name AS campus_name, g.name AS group_name');
        $this->db->from($p . 'q4i_chr_members AS m');
        $this->db->join($p . 'q4i_chr_campuses AS c', 'c.id = m.campus_id', 'left');
        $this->db->join($p . 'q4i_chr_groups AS g', 'g.id = m.group_id', 'left');
        if ($stage !== '') {
            $this->db->where('m.membership_stage', $stage);
        }
        if ($search !== '') {
            $s = $this->db->escape_like_str($search);
            $this->db->where("(m.full_name LIKE '%{$s}%' OR m.member_code LIKE '%{$s}%' OR m.phone LIKE '%{$s}%')");
        }
        return $this->db->order_by('m.id', 'DESC')->limit(250)->get()->result();
    }

    public function save_member($data)
    {
        $p    = db_prefix();
        $name = trim((string) ($data['full_name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Member full name is required.');
        }

        $row = [
            'campus_id'        => max(1, (int) ($data['campus_id'] ?? 1)),
            'group_id'         => (int) ($data['group_id'] ?? 0),
            'full_name'        => $name,
            'phone'            => trim((string) ($data['phone'] ?? '')),
            'email'            => trim((string) ($data['email'] ?? '')),
            'gender'           => trim((string) ($data['gender'] ?? 'unknown')),
            'membership_stage' => trim((string) ($data['membership_stage'] ?? 'member')),
            'family_head_name' => trim((string) ($data['family_head_name'] ?? '')),
            'prayer_request'   => trim((string) ($data['prayer_request'] ?? '')),
            'baptized'         => !empty($data['baptized']) ? 1 : 0,
            'joined_date'      => !empty($data['joined_date']) ? $data['joined_date'] : date('Y-m-d'),
        ];

        if (!empty($data['id'])) {
            $id = (int) $data['id'];
            $this->db->where('id', $id)->update($p . 'q4i_chr_members', $row);
            return $this->db->where('id', $id)->get($p . 'q4i_chr_members')->row();
        }

        $row['member_code']  = 'MEM-' . date('Ym') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $row['portal_token'] = bin2hex(random_bytes(8));
        $row['created_at']   = date('Y-m-d H:i:s');
        $this->db->insert($p . 'q4i_chr_members', $row);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get($p . 'q4i_chr_members')->row();
    }

    public function get_member_profile($memberId)
    {
        $p = db_prefix();
        $this->db->select('m.*, c.name AS campus_name, g.name AS group_name, g.meeting_schedule');
        $this->db->from($p . 'q4i_chr_members AS m');
        $this->db->join($p . 'q4i_chr_campuses AS c', 'c.id = m.campus_id', 'left');
        $this->db->join($p . 'q4i_chr_groups AS g', 'g.id = m.group_id', 'left');
        $this->db->where('m.id', (int) $memberId);
        $m = $this->db->get()->row();
        if (!$m) {
            return null;
        }

        $m->followups = $this->db->where('member_id', (int) $m->id)->order_by('id', 'DESC')->get($p . 'q4i_chr_followups')->result();
        $m->pledges   = $this->get_pledges((int) $m->id);

        $this->db->select('gv.*, inv.hash AS invoice_hash');
        $this->db->from($p . 'q4i_chr_giving AS gv');
        $this->db->join($p . 'invoices AS inv', 'inv.id = gv.perfex_invoice_id', 'left');
        $this->db->where('gv.member_id', (int) $m->id);
        $m->giving = $this->db->order_by('gv.id', 'DESC')->limit(50)->get()->result();

        $m->checkins = $this->db->where('member_id', (int) $m->id)->order_by('id', 'DESC')->limit(10)->get($p . 'q4i_chr_checkins')->result();

        return $m;
    }

    public function get_member_by_portal_token($token)
    {
        $row = $this->db->select('id')->where('portal_token', trim((string) $token))->get(db_prefix() . 'q4i_chr_members')->row();
        if (!$row) {
            return null;
        }
        return $this->get_member_profile((int) $row->id);
    }

    public function log_followup($memberId, $channel, $notes, $newStage = '')
    {
        $p = db_prefix();
        if (trim((string) $notes) === '') {
            throw new \InvalidArgumentException('Follow-up note cannot be empty.');
        }

        $this->db->insert($p . 'q4i_chr_followups', [
            'member_id' => (int) $memberId,
            'channel'   => trim((string) $channel) ?: 'Phone / WhatsApp',
            'notes'     => trim((string) $notes),
            'logged_by' => function_exists('get_staff_user_id') ? (int) get_staff_user_id() : 0,
            'created_at'=> date('Y-m-d H:i:s'),
        ]);

        if ($newStage !== '') {
            $this->db->where('id', (int) $memberId)->update($p . 'q4i_chr_members', ['membership_stage' => $newStage]);
        }
        return (int) $this->db->insert_id();
    }

    /* =========================================================================
     * WORSHIP SERVICES, ATTENDANCE & PIN-GUARDED CHILD QR CHECK-IN
     * ====================================================================== */

    public function get_services()
    {
        $p = db_prefix();
        $this->db->select('s.*, c.name AS campus_name');
        $this->db->from($p . 'q4i_chr_services AS s');
        $this->db->join($p . 'q4i_chr_campuses AS c', 'c.id = s.campus_id', 'left');
        return $this->db->order_by('s.service_date', 'DESC')->order_by('s.id', 'DESC')->limit(100)->get()->result();
    }

    public function log_service($data)
    {
        $name = trim((string) ($data['service_name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Service title is required.');
        }

        $men    = max(0, (int) ($data['men_count'] ?? 0));
        $women  = max(0, (int) ($data['women_count'] ?? 0));
        $kids   = max(0, (int) ($data['children_count'] ?? 0));
        $first  = max(0, (int) ($data['first_timers_count'] ?? 0));
        $total  = q4i_church_compute_attendance_total($men, $women, $kids, $first);
        $code   = 'SRV-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        $this->db->insert(db_prefix() . 'q4i_chr_services', [
            'service_code'        => $code,
            'campus_id'           => max(1, (int) ($data['campus_id'] ?? 1)),
            'service_name'        => $name,
            'service_date'        => !empty($data['service_date']) ? $data['service_date'] : date('Y-m-d'),
            'speaker_name'        => trim((string) ($data['speaker_name'] ?? '')),
            'sermon_title'        => trim((string) ($data['sermon_title'] ?? '')),
            'men_count'           => $men,
            'women_count'         => $women,
            'children_count'      => $kids,
            'first_timers_count'  => $first,
            'total_attendance'    => $total,
            'cash_offering_total' => max(0.0, (float) ($data['cash_offering_total'] ?? 0)),
            'created_at'          => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get(db_prefix() . 'q4i_chr_services')->row();
    }

    public function get_checkins($status = '')
    {
        $p = db_prefix();
        $this->db->select('ck.*, c.name AS campus_name');
        $this->db->from($p . 'q4i_chr_checkins AS ck');
        $this->db->join($p . 'q4i_chr_campuses AS c', 'c.id = ck.campus_id', 'left');
        if ($status !== '') {
            $this->db->where('ck.status', $status);
        }
        return $this->db->order_by('ck.id', 'DESC')->limit(150)->get()->result();
    }

    public function check_in_person($data)
    {
        $personName = trim((string) ($data['person_name'] ?? ''));
        if ($personName === '') {
            throw new \InvalidArgumentException('Person / child name is required.');
        }

        $isChild = !empty($data['is_child']) ? 1 : 0;
        $prefix  = $isChild ? 'KID-' : 'CHK-';
        $code    = $prefix . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $pin     = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);

        $this->db->insert(db_prefix() . 'q4i_chr_checkins', [
            'checkin_code'  => $code,
            'service_id'    => (int) ($data['service_id'] ?? 0),
            'campus_id'     => max(1, (int) ($data['campus_id'] ?? 1)),
            'member_id'     => (int) ($data['member_id'] ?? 0),
            'person_name'   => $personName,
            'guardian_name' => trim((string) ($data['guardian_name'] ?? '')),
            'guardian_phone'=> trim((string) ($data['guardian_phone'] ?? '')),
            'is_child'      => $isChild,
            'classroom'     => trim((string) ($data['classroom'] ?? ($isChild ? 'Kingdom Kids Room 1' : 'Main Sanctuary'))),
            'security_pin'  => $pin,
            'status'        => 'checked_in',
            'checked_in_at' => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get(db_prefix() . 'q4i_chr_checkins')->row();
    }

    public function check_out_person($checkinId, $providedPin = '')
    {
        $p  = db_prefix();
        $ck = $this->db->where('id', (int) $checkinId)->get($p . 'q4i_chr_checkins')->row();
        if (!$ck) {
            throw new \RuntimeException('Check-in badge not found.');
        }
        if ((int) $ck->is_child === 1 && trim((string) $providedPin) !== $ck->security_pin) {
            throw new \RuntimeException('Parent pickup Security PIN does not match child badge.');
        }
        $this->db->where('id', (int) $ck->id)->update($p . 'q4i_chr_checkins', [
            'status'         => 'picked_up',
            'checked_out_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->db->where('id', (int) $ck->id)->get($p . 'q4i_chr_checkins')->row();
    }

    /* =========================================================================
     * BUILDING FUND PLEDGES, TITHES & ONLINE PERFEX GIVING
     * ====================================================================== */

    public function get_pledges($memberId = 0)
    {
        $p = db_prefix();
        $this->db->select('pl.*, c.name AS campus_name');
        $this->db->from($p . 'q4i_chr_pledges AS pl');
        $this->db->join($p . 'q4i_chr_campuses AS c', 'c.id = pl.campus_id', 'left');
        if ($memberId > 0) {
            $this->db->where('pl.member_id', (int) $memberId);
        }
        $rows = $this->db->order_by('pl.id', 'DESC')->limit(150)->get()->result();
        foreach ($rows as $r) {
            $calc               = q4i_church_compute_pledge_progress($r->target_amount, $r->paid_amount);
            $r->remaining_amount= $calc['remaining_amount'];
            $r->progress_pct    = $calc['progress_pct'];
        }
        return $rows;
    }

    public function create_pledge($data)
    {
        $donor    = trim((string) ($data['donor_name'] ?? ''));
        $campaign = trim((string) ($data['campaign_name'] ?? ''));
        $target   = max(0.0, (float) ($data['target_amount'] ?? 0));
        if ($donor === '' || $campaign === '' || $target <= 0) {
            throw new \InvalidArgumentException('Donor name, pledge campaign, and target amount are required.');
        }

        $code = 'PLG-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $this->db->insert(db_prefix() . 'q4i_chr_pledges', [
            'pledge_code'   => $code,
            'campus_id'     => max(1, (int) ($data['campus_id'] ?? 1)),
            'member_id'     => (int) ($data['member_id'] ?? 0),
            'donor_name'    => $donor,
            'campaign_name' => $campaign,
            'target_amount' => round($target, 2),
            'paid_amount'   => 0.00,
            'status'        => 'active',
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get(db_prefix() . 'q4i_chr_pledges')->row();
    }

    public function get_giving()
    {
        $p = db_prefix();
        $this->db->select('gv.*, c.name AS campus_name, inv.hash AS invoice_hash');
        $this->db->from($p . 'q4i_chr_giving AS gv');
        $this->db->join($p . 'q4i_chr_campuses AS c', 'c.id = gv.campus_id', 'left');
        $this->db->join($p . 'invoices AS inv', 'inv.id = gv.perfex_invoice_id', 'left');
        return $this->db->order_by('gv.id', 'DESC')->limit(150)->get()->result();
    }

    public function record_giving($data)
    {
        $p         = db_prefix();
        $donorName = trim((string) ($data['donor_name'] ?? ''));
        $memberId  = (int) ($data['member_id'] ?? 0);
        if ($donorName === '' && $memberId > 0) {
            $m = $this->db->where('id', $memberId)->get($p . 'q4i_chr_members')->row();
            if ($m) {
                $donorName = $m->full_name;
            }
        }
        $amt = max(0.0, round((float) ($data['amount'] ?? 0), 2));
        if ($donorName === '' || $amt <= 0) {
            throw new \InvalidArgumentException('Donor name and giving amount are required.');
        }

        $pledgeId = (int) ($data['pledge_id'] ?? 0);
        $method   = trim((string) ($data['payment_method'] ?? 'online'));
        $isPaid   = !empty($data['mark_paid']) || in_array($method, ['cash', 'pos', 'bank_transfer'], true);
        $code     = 'TIT-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        $this->db->trans_start();
        $this->db->insert($p . 'q4i_chr_giving', [
            'receipt_code'    => $code,
            'campus_id'       => max(1, (int) ($data['campus_id'] ?? 1)),
            'member_id'       => $memberId,
            'pledge_id'       => $pledgeId,
            'donor_name'      => $donorName,
            'donor_phone'     => trim((string) ($data['donor_phone'] ?? '')),
            'giving_category' => trim((string) ($data['giving_category'] ?? 'Tithe')),
            'amount'          => $amt,
            'payment_method'  => $method,
            'payment_status'  => $isPaid ? 'paid' : 'pending',
            'given_date'      => !empty($data['given_date']) ? $data['given_date'] : date('Y-m-d'),
            'notes'           => trim((string) ($data['notes'] ?? '')),
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $givingId = (int) $this->db->insert_id();

        if ($isPaid && $pledgeId > 0) {
            $this->apply_pledge_payment($pledgeId, $amt);
        }
        $this->db->trans_complete();

        if (!$isPaid) {
            $this->sync_giving_invoice($givingId);
        }

        return $this->db->select('gv.*, inv.hash AS invoice_hash')
            ->from($p . 'q4i_chr_giving AS gv')
            ->join($p . 'invoices AS inv', 'inv.id = gv.perfex_invoice_id', 'left')
            ->where('gv.id', $givingId)
            ->get()
            ->row();
    }

    protected function apply_pledge_payment($pledgeId, $amount)
    {
        $p  = db_prefix();
        $pl = $this->db->where('id', (int) $pledgeId)->get($p . 'q4i_chr_pledges')->row();
        if (!$pl) {
            return;
        }
        $newPaid = round((float) $pl->paid_amount + (float) $amount, 2);
        $status  = $newPaid >= ((float) $pl->target_amount - 0.01) ? 'fulfilled' : 'active';
        $this->db->where('id', (int) $pl->id)->update($p . 'q4i_chr_pledges', [
            'paid_amount' => $newPaid,
            'status'      => $status,
        ]);
    }

    protected function sync_giving_invoice($givingId)
    {
        $p  = db_prefix();
        $gv = $this->db->where('id', (int) $givingId)->get($p . 'q4i_chr_giving')->row();
        if (!$gv || (float) $gv->amount <= 0 || (int) $gv->perfex_invoice_id > 0) {
            return null;
        }
        $crmClientId = $this->resolve_donor_crm_client($gv);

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

        $invId = (int) $this->invoices_model->add([
            'clientid'              => $crmClientId,
            'number'                => $nextNumber,
            'date'                  => date('Y-m-d'),
            'duedate'               => date('Y-m-d'),
            'currency'              => $currencyId,
            'subtotal'              => (float) $gv->amount,
            'discount_percent'      => 0,
            'discount_total'        => 0,
            'discount_type'         => '',
            'total'                 => (float) $gv->amount,
            'adjustment'            => 0,
            'allowed_payment_modes' => $activeModes,
            'newitems'              => [[
                'order'            => 1,
                'description'      => $gv->giving_category . ' — #' . $gv->receipt_code,
                'long_description' => 'Donor: ' . $gv->donor_name,
                'qty'              => 1,
                'unit'             => 'Gift',
                'rate'             => (float) $gv->amount,
                'taxname'          => [],
            ]],
        ]);

        if ($invId > 0) {
            $this->db->where('id', (int) $gv->id)->update($p . 'q4i_chr_giving', ['perfex_invoice_id' => $invId]);
        }
        return $invId;
    }

    public function handle_perfex_invoice_paid($invoiceId, $payment = null)
    {
        $p     = db_prefix();
        $invId = (int) $invoiceId;
        $gv    = $this->db->where('perfex_invoice_id', $invId)->get($p . 'q4i_chr_giving')->row();
        if ($gv && $gv->payment_status !== 'paid') {
            $this->db->trans_start();
            $this->db->where('id', (int) $gv->id)->update($p . 'q4i_chr_giving', ['payment_status' => 'paid']);
            if ((int) $gv->pledge_id > 0) {
                $this->apply_pledge_payment((int) $gv->pledge_id, (float) $gv->amount);
            }
            $this->db->trans_complete();
        }
    }

    protected function resolve_donor_crm_client($gv)
    {
        $p = db_prefix();
        if ((int) $gv->member_id > 0) {
            $m = $this->db->where('id', (int) $gv->member_id)->get($p . 'q4i_chr_members')->row();
            if ($m && (int) $m->clientid > 0) {
                return (int) $m->clientid;
            }
        }
        $this->db->insert($p . 'clients', [
            'company'     => $gv->donor_name,
            'phonenumber' => $gv->donor_phone,
            'datecreated' => date('Y-m-d H:i:s'),
            'active'      => 1,
        ]);
        $crmClientId = (int) $this->db->insert_id();
        if ($crmClientId > 0 && (int) $gv->member_id > 0) {
            $this->db->where('id', (int) $gv->member_id)->update($p . 'q4i_chr_members', ['clientid' => $crmClientId]);
        }
        return $crmClientId;
    }
}
