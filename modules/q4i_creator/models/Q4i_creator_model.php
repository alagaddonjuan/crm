<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_creator_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_creator/q4i_creator');
    }

    /* =========================================================================
     * CREATORS ROSTER, MEDIA KITS & RATE CARDS
     * ====================================================================== */

    public function get_creators($activeOnly = true)
    {
        $t = db_prefix() . 'q4i_crt_creators';
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        $rows = $this->db->order_by('display_name', 'ASC')->get($t)->result();
        foreach ($rows as $r) {
            $r->total_reach = (int) $r->youtube_subs + (int) $r->instagram_followers + (int) $r->tiktok_followers;
        }
        return $rows;
    }

    public function save_creator($data)
    {
        $p    = db_prefix();
        $name = trim((string) ($data['display_name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Creator or studio name is required.');
        }

        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', trim((string) ($data['kit_slug'] ?? $name))));
        $slug = trim($slug, '-') ?: ('creator-' . substr(bin2hex(random_bytes(2)), 0, 4));

        $row = [
            'kit_slug'            => $slug,
            'display_name'        => $name,
            'handle'              => trim((string) ($data['handle'] ?? '@' . $slug)),
            'niche'               => trim((string) ($data['niche'] ?? 'Digital Media & Reviews')),
            'bio'                 => trim((string) ($data['bio'] ?? '')),
            'youtube_subs'        => max(0, (int) ($data['youtube_subs'] ?? 0)),
            'instagram_followers' => max(0, (int) ($data['instagram_followers'] ?? 0)),
            'tiktok_followers'    => max(0, (int) ($data['tiktok_followers'] ?? 0)),
            'avg_engagement_pct'  => max(0.0, (float) ($data['avg_engagement_pct'] ?? 4.0)),
            'agency_split_pct'    => min(100.0, max(0.0, (float) ($data['agency_split_pct'] ?? 20.0))),
            'email'               => trim((string) ($data['email'] ?? '')),
            'phone'               => trim((string) ($data['phone'] ?? '')),
            'is_active'           => 1,
        ];

        if (!empty($data['id'])) {
            $id = (int) $data['id'];
            $this->db->where('id', $id)->update($p . 'q4i_crt_creators', $row);
            return $this->db->where('id', $id)->get($p . 'q4i_crt_creators')->row();
        }

        $row['creator_code'] = 'CRT-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $this->db->insert($p . 'q4i_crt_creators', $row);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get($p . 'q4i_crt_creators')->row();
    }

    public function get_creator_by_slug($slug = '')
    {
        $p = db_prefix();
        if ($slug !== '') {
            $this->db->where('kit_slug', trim((string) $slug));
        }
        $cr = $this->db->order_by('id', 'ASC')->limit(1)->get($p . 'q4i_crt_creators')->row();
        if (!$cr) {
            return null;
        }
        $cr->total_reach = (int) $cr->youtube_subs + (int) $cr->instagram_followers + (int) $cr->tiktok_followers;
        $cr->ratecards   = $this->get_ratecards((int) $cr->id);
        return $cr;
    }

    public function get_ratecards($creatorId = 0)
    {
        $p = db_prefix();
        $this->db->select('rc.*, c.display_name AS creator_name');
        $this->db->from($p . 'q4i_crt_ratecards AS rc');
        $this->db->join($p . 'q4i_crt_creators AS c', 'c.id = rc.creator_id', 'left');
        $this->db->where('rc.is_active', 1);
        if ($creatorId > 0) {
            $this->db->where('rc.creator_id', (int) $creatorId);
        }
        return $this->db->order_by('rc.rate', 'ASC')->get()->result();
    }

    public function save_ratecard($data)
    {
        $row = [
            'creator_id'        => (int) ($data['creator_id'] ?? 1),
            'package_name'      => trim((string) ($data['package_name'] ?? '')),
            'platform'          => trim((string) ($data['platform'] ?? 'Instagram')),
            'deliverables_desc' => trim((string) ($data['deliverables_desc'] ?? '')),
            'rate'              => max(0.0, (float) ($data['rate'] ?? 0)),
            'usage_rights_days' => max(0, (int) ($data['usage_rights_days'] ?? 30)),
            'is_active'         => 1,
        ];
        if ($row['package_name'] === '') {
            throw new \InvalidArgumentException('Rate card package name is required.');
        }
        $this->db->insert(db_prefix() . 'q4i_crt_ratecards', $row);
        return (int) $this->db->insert_id();
    }

    /* =========================================================================
     * BRAND SPONSORSHIP DEALS, DELIVERABLES & CUT-REVIEW PORTAL
     * ====================================================================== */

    public function get_deals($stage = '')
    {
        $p = db_prefix();
        $this->db->select('d.*, c.display_name AS creator_name, c.handle AS creator_handle');
        $this->db->from($p . 'q4i_crt_deals AS d');
        $this->db->join($p . 'q4i_crt_creators AS c', 'c.id = d.creator_id', 'left');
        if ($stage !== '') {
            $this->db->where('d.stage', $stage);
        }
        return $this->db->order_by('d.id', 'DESC')->limit(150)->get()->result();
    }

    public function create_deal($data)
    {
        $p         = db_prefix();
        $settings  = q4i_creator_get_settings();
        $brandName = trim((string) ($data['brand_name'] ?? ''));
        $title     = trim((string) ($data['campaign_title'] ?? ''));
        if ($brandName === '' || $title === '') {
            throw new \InvalidArgumentException('Brand sponsor name and campaign title are required.');
        }

        $creatorId = (int) ($data['creator_id'] ?? 0);
        if ($creatorId <= 0) {
            $first     = $this->db->order_by('id', 'ASC')->limit(1)->get($p . 'q4i_crt_creators')->row();
            $creatorId = $first ? (int) $first->id : 1;
        }
        $creator = $this->db->where('id', $creatorId)->get($p . 'q4i_crt_creators')->row();

        $agencyPct = $settings['enable_talent_split']
            ? (isset($data['agency_pct']) && $data['agency_pct'] !== '' ? (float) $data['agency_pct'] : ($creator ? (float) $creator->agency_split_pct : 20.0))
            : 0.0;

        $dealTotal  = max(0.0, (float) ($data['deal_total'] ?? 0));
        $depositPct = isset($data['deposit_pct']) && $data['deposit_pct'] !== '' ? (float) $data['deposit_pct'] : 50.0;
        $calc       = q4i_creator_compute_deal_split($dealTotal, $depositPct, $agencyPct);

        $code  = 'DEAL-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $token = bin2hex(random_bytes(8));

        $this->db->insert($p . 'q4i_crt_deals', [
            'deal_code'             => $code,
            'review_token'          => $token,
            'creator_id'            => $creatorId,
            'brand_name'            => $brandName,
            'contact_email'         => trim((string) ($data['contact_email'] ?? '')),
            'contact_phone'         => trim((string) ($data['contact_phone'] ?? '')),
            'campaign_title'        => $title,
            'stage'                 => trim((string) ($data['stage'] ?? 'contracted')),
            'deal_total'            => $calc['deal_total'],
            'deposit_pct'           => $calc['deposit_pct'],
            'deposit_amount'        => $calc['deposit_amount'],
            'balance_amount'        => $calc['balance_amount'],
            'agency_pct'            => $calc['agency_pct'],
            'agency_fee_amount'     => $calc['agency_fee_amount'],
            'creator_net_amount'    => $calc['creator_net_amount'],
            'paid_amount'           => 0.00,
            'payment_status'        => 'unpaid',
            'creator_payout_status' => 'pending',
            'usage_rights_type'     => trim((string) ($data['usage_rights_type'] ?? '30_days_whitelisting')),
            'go_live_date'          => !empty($data['go_live_date']) ? $data['go_live_date'] : date('Y-m-d', strtotime('+14 days')),
            'brief_notes'           => trim((string) ($data['brief_notes'] ?? '')),
            'created_at'            => date('Y-m-d H:i:s'),
        ]);

        $dealId = (int) $this->db->insert_id();
        return $this->get_deal($dealId);
    }

    public function get_deal($dealId)
    {
        $p = db_prefix();
        $this->db->select('d.*, c.display_name AS creator_name, c.handle AS creator_handle, dep.hash AS deposit_invoice_hash, bal.hash AS balance_invoice_hash');
        $this->db->from($p . 'q4i_crt_deals AS d');
        $this->db->join($p . 'q4i_crt_creators AS c', 'c.id = d.creator_id', 'left');
        $this->db->join($p . 'invoices AS dep', 'dep.id = d.deposit_invoice_id', 'left');
        $this->db->join($p . 'invoices AS bal', 'bal.id = d.balance_invoice_id', 'left');
        $this->db->where('d.id', (int) $dealId);
        $deal = $this->db->get()->row();
        if (!$deal) {
            return null;
        }

        $deal->deliverables = $this->db->where('deal_id', (int) $deal->id)->order_by('id', 'ASC')->get($p . 'q4i_crt_deliverables')->result();
        foreach ($deal->deliverables as $del) {
            $del->preview_file_url = !empty($del->preview_file) ? q4i_creator_upload_url($del->preview_file, 'previews') : '';
            $del->revisions        = $this->db->where('deliverable_id', (int) $del->id)->order_by('id', 'DESC')->get($p . 'q4i_crt_revisions')->result();
        }
        return $deal;
    }

    public function get_deal_by_review_token($token)
    {
        $row = $this->db->select('id')->where('review_token', trim((string) $token))->get(db_prefix() . 'q4i_crt_deals')->row();
        if (!$row) {
            return null;
        }
        return $this->get_deal((int) $row->id);
    }

    public function issue_deal_invoice($dealId, $type = 'deposit')
    {
        $p    = db_prefix();
        $deal = $this->get_deal((int) $dealId);
        if (!$deal) {
            throw new \RuntimeException('Brand deal not found.');
        }

        $isDep = ($type === 'deposit');
        $col   = $isDep ? 'deposit_invoice_id' : 'balance_invoice_id';
        $amt   = $isDep ? (float) $deal->deposit_amount : (float) $deal->balance_amount;

        if ((int) $deal->{$col} > 0) {
            return (int) $deal->{$col};
        }
        if ($amt <= 0) {
            return 0;
        }

        $crmClientId = $this->resolve_brand_crm_client($deal);
        $label       = $isDep ? 'Sponsorship Deposit (' . (float) $deal->deposit_pct . '%)' : 'Final Campaign Balance';
        $invId       = $this->create_perfex_invoice(
            $crmClientId,
            $amt,
            $label . ' — ' . $deal->campaign_title . ' (' . $deal->deal_code . ')',
            'Brand: ' . $deal->brand_name . ' | Rights: ' . $deal->usage_rights_type
        );

        if ($invId > 0) {
            $this->db->where('id', (int) $deal->id)->update($p . 'q4i_crt_deals', [$col => $invId]);
        }
        return $invId;
    }

    public function add_deliverable($data)
    {
        $dealId = (int) ($data['deal_id'] ?? 0);
        $title  = trim((string) ($data['title'] ?? ''));
        if ($dealId <= 0 || $title === '') {
            throw new \InvalidArgumentException('Deal and Deliverable title are required.');
        }

        $this->db->insert(db_prefix() . 'q4i_crt_deliverables', [
            'deal_id'       => $dealId,
            'title'         => $title,
            'platform'      => trim((string) ($data['platform'] ?? 'YouTube')),
            'due_date'      => !empty($data['due_date']) ? $data['due_date'] : date('Y-m-d', strtotime('+7 days')),
            'preview_url'   => trim((string) ($data['preview_url'] ?? '')),
            'preview_file'  => !empty($data['preview_file']) ? $data['preview_file'] : null,
            'revision_count'=> 0,
            'max_revisions' => max(1, (int) ($data['max_revisions'] ?? 2)),
            'client_status' => (!empty($data['preview_url']) || !empty($data['preview_file'])) ? 'pending_review' : 'in_production',
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    public function add_revision($deliverableId, $timecode, $commentText, $authorName = 'Brand Sponsor')
    {
        $p   = db_prefix();
        $del = $this->db->where('id', (int) $deliverableId)->get($p . 'q4i_crt_deliverables')->row();
        if (!$del) {
            throw new \RuntimeException('Deliverable not found.');
        }
        if (trim((string) $commentText) === '') {
            throw new \InvalidArgumentException('Revision comment cannot be empty.');
        }

        $this->db->trans_start();
        $this->db->insert($p . 'q4i_crt_revisions', [
            'deliverable_id' => (int) $del->id,
            'deal_id'        => (int) $del->deal_id,
            'timecode'       => trim((string) $timecode) ?: '00:00',
            'comment_text'   => trim((string) $commentText),
            'author_name'    => trim((string) $authorName) ?: 'Brand Sponsor',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $this->db->where('id', (int) $del->id)->update($p . 'q4i_crt_deliverables', [
            'revision_count' => (int) $del->revision_count + 1,
            'client_status'  => 'revisions_requested',
        ]);
        $this->db->trans_complete();

        return (int) $this->db->insert_id();
    }

    public function approve_deliverable($deliverableId)
    {
        $p   = db_prefix();
        $del = $this->db->where('id', (int) $deliverableId)->get($p . 'q4i_crt_deliverables')->row();
        if (!$del) {
            throw new \RuntimeException('Deliverable not found.');
        }
        if ($del->client_status === 'approved') {
            return $del; // idempotent
        }

        $this->db->where('id', (int) $del->id)->update($p . 'q4i_crt_deliverables', [
            'client_status' => 'approved',
            'approved_at'   => date('Y-m-d H:i:s'),
        ]);

        // If all deliverables for the deal are approved, advance deal & unlock Balance Invoice!
        $remaining = $this->db
            ->where('deal_id', (int) $del->deal_id)
            ->where('client_status !=', 'approved')
            ->count_all_results($p . 'q4i_crt_deliverables');

        if ($remaining === 0) {
            $this->db->where('id', (int) $del->deal_id)->update($p . 'q4i_crt_deals', ['stage' => 'delivered']);
            $this->issue_deal_invoice((int) $del->deal_id, 'balance');
        }

        return $this->db->where('id', (int) $del->id)->get($p . 'q4i_crt_deliverables')->row();
    }

    /* =========================================================================
     * STUDIO ROOM & CAMERA GEAR RENTAL BOOKINGS (TIME-RANGE OVERLAP GUARD)
     * ====================================================================== */

    public function get_resources($activeOnly = true)
    {
        $t = db_prefix() . 'q4i_crt_resources';
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('name', 'ASC')->get($t)->result();
    }

    public function save_resource($data)
    {
        $row = [
            'name'          => trim((string) ($data['name'] ?? '')),
            'resource_code' => strtoupper(trim((string) ($data['resource_code'] ?? ''))),
            'resource_type' => trim((string) ($data['resource_type'] ?? 'Podcast Studio')),
            'hourly_rate'   => max(0.0, (float) ($data['hourly_rate'] ?? 25000)),
            'is_active'     => 1,
        ];
        if ($row['name'] === '' || $row['resource_code'] === '') {
            throw new \InvalidArgumentException('Studio room / gear name and code are required.');
        }
        $this->db->insert(db_prefix() . 'q4i_crt_resources', $row);
        return (int) $this->db->insert_id();
    }

    public function get_studio_bookings($date = null)
    {
        $p = db_prefix();
        $this->db->select('b.*, r.name AS resource_name, r.resource_code');
        $this->db->from($p . 'q4i_crt_bookings AS b');
        $this->db->join($p . 'q4i_crt_resources AS r', 'r.id = b.resource_id', 'left');
        if ($date) {
            $this->db->where('b.booking_date', $date);
        }
        return $this->db->order_by('b.booking_date', 'ASC')->order_by('b.start_time', 'ASC')->limit(150)->get()->result();
    }

    public function create_studio_booking($data)
    {
        $p          = db_prefix();
        $resourceId = (int) ($data['resource_id'] ?? 0);
        $clientName = trim((string) ($data['client_name'] ?? ''));
        $date       = !empty($data['booking_date']) ? $data['booking_date'] : date('Y-m-d');
        $startTime  = trim((string) ($data['start_time'] ?? '10:00'));
        $endTime    = trim((string) ($data['end_time'] ?? '12:00'));

        if ($resourceId <= 0 || $clientName === '') {
            throw new \InvalidArgumentException('Studio resource and renter client name are required.');
        }
        if ($endTime <= $startTime) {
            throw new \InvalidArgumentException('End time must be after start time.');
        }

        $res = $this->db->where('id', $resourceId)->get($p . 'q4i_crt_resources')->row();
        if (!$res) {
            throw new \RuntimeException('Studio room or gear kit not found.');
        }

        $existingRows = $this->db
            ->where('resource_id', $resourceId)
            ->where('booking_date', $date)
            ->where('status !=', 'cancelled')
            ->get($p . 'q4i_crt_bookings')
            ->result();

        foreach ($existingRows as $ex) {
            if (q4i_creator_intervals_overlap($startTime, $endTime, $ex->start_time, $ex->end_time)) {
                throw new \RuntimeException($res->name . ' is already booked from ' . $ex->start_time . ' to ' . $ex->end_time . ' on ' . $date . '.');
            }
        }

        $hours    = round((strtotime('2000-01-01 ' . $endTime) - strtotime('2000-01-01 ' . $startTime)) / 3600, 2);
        $totalFee = round($hours * (float) $res->hourly_rate, 2);
        $code     = 'STU-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        $this->db->insert($p . 'q4i_crt_bookings', [
            'booking_code' => $code,
            'resource_id'  => $resourceId,
            'client_name'  => $clientName,
            'client_phone' => trim((string) ($data['client_phone'] ?? '')),
            'booking_date' => $date,
            'start_time'   => $startTime,
            'end_time'     => $endTime,
            'hours_count'  => $hours,
            'total_fee'    => $totalFee,
            'paid_amount'  => 0.00,
            'payment_status'=> $totalFee <= 0 ? 'paid' : 'unpaid',
            'status'       => 'confirmed',
            'notes'        => trim((string) ($data['notes'] ?? '')),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        $bookingId = (int) $this->db->insert_id();

        if ($totalFee > 0) {
            $crmClientId = $this->resolve_walkin_client($clientName, trim((string) ($data['client_phone'] ?? '')));
            $invId = $this->create_perfex_invoice($crmClientId, $totalFee, 'Studio Rental #' . $code . ': ' . $res->name, $date . ' (' . $startTime . ' - ' . $endTime . ')');
            if ($invId > 0) {
                $this->db->where('id', $bookingId)->update($p . 'q4i_crt_bookings', ['perfex_invoice_id' => $invId]);
            }
        }

        return $this->db->where('id', $bookingId)->get($p . 'q4i_crt_bookings')->row();
    }

    public function mark_creator_payout_paid($dealId)
    {
        $this->db->where('id', (int) $dealId)->update(db_prefix() . 'q4i_crt_deals', [
            'creator_payout_status' => 'paid',
        ]);
    }

    public function handle_perfex_invoice_paid($invoiceId, $payment = null)
    {
        $p     = db_prefix();
        $invId = (int) $invoiceId;
        $amt   = $payment && isset($payment->amount) ? (float) $payment->amount : 0.0;

        $deal = $this->db->where('deposit_invoice_id', $invId)->get($p . 'q4i_crt_deals')->row();
        $isBalance = false;
        if (!$deal) {
            $deal      = $this->db->where('balance_invoice_id', $invId)->get($p . 'q4i_crt_deals')->row();
            $isBalance = true;
        }
        if ($deal) {
            $addAmt    = $amt > 0 ? $amt : ($isBalance ? (float) $deal->balance_amount : (float) $deal->deposit_amount);
            $newPaid   = round((float) $deal->paid_amount + $addAmt, 2);
            $fullyPaid = $newPaid >= ((float) $deal->deal_total - 0.01);
            $upd = [
                'paid_amount'    => $newPaid,
                'payment_status' => $fullyPaid ? 'paid' : 'partial',
            ];
            if ($fullyPaid) {
                $upd['stage'] = 'settled';
            }
            $this->db->where('id', (int) $deal->id)->update($p . 'q4i_crt_deals', $upd);
        }

        $bk = $this->db->where('perfex_invoice_id', $invId)->get($p . 'q4i_crt_bookings')->row();
        if ($bk) {
            $newPaid = round((float) $bk->paid_amount + ($amt > 0 ? $amt : (float) $bk->total_fee), 2);
            $this->db->where('id', (int) $bk->id)->update($p . 'q4i_crt_bookings', [
                'paid_amount'    => $newPaid,
                'payment_status' => $newPaid >= ((float) $bk->total_fee - 0.01) ? 'paid' : 'partial',
            ]);
        }
    }

    /* =========================================================================
     * INTERNAL CLIENT & PERFEX INVOICE HELPERS
     * ====================================================================== */

    protected function create_perfex_invoice($crmClientId, $total, $title, $longDesc = '')
    {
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

        return (int) $this->invoices_model->add([
            'clientid'              => (int) $crmClientId,
            'number'                => $nextNumber,
            'date'                  => date('Y-m-d'),
            'duedate'               => date('Y-m-d', strtotime('+7 days')),
            'currency'              => $currencyId,
            'subtotal'              => round((float) $total, 2),
            'discount_percent'      => 0,
            'discount_total'        => 0,
            'discount_type'         => '',
            'total'                 => round((float) $total, 2),
            'adjustment'            => 0,
            'allowed_payment_modes' => $activeModes,
            'newitems'              => [[
                'order'            => 1,
                'description'      => $title,
                'long_description' => $longDesc,
                'qty'              => 1,
                'unit'             => 'Campaign',
                'rate'             => round((float) $total, 2),
                'taxname'          => [],
            ]],
        ]);
    }

    protected function resolve_brand_crm_client($deal)
    {
        $p = db_prefix();
        if ((int) $deal->clientid > 0) {
            return (int) $deal->clientid;
        }
        $crmClientId = $this->resolve_walkin_client($deal->brand_name, $deal->contact_phone);
        if ($crmClientId > 0) {
            $this->db->where('id', (int) $deal->id)->update($p . 'q4i_crt_deals', ['clientid' => $crmClientId]);
        }
        return $crmClientId;
    }

    protected function resolve_walkin_client($name, $phone = '')
    {
        $p = db_prefix();
        $this->db->insert($p . 'clients', [
            'company'     => trim((string) $name),
            'phonenumber' => trim((string) $phone),
            'datecreated' => date('Y-m-d H:i:s'),
            'active'      => 1,
        ]);
        return (int) $this->db->insert_id();
    }
}
