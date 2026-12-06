<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Perfex_saas_growth_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
        if (function_exists('perfex_saas_growth_ensure_tables') && !perfex_saas_is_tenant()) {
            perfex_saas_growth_ensure_tables();
        }
    }

    // =========================================================================
    // COUPON CODES (ONE-TIME & RECURRING)
    // =========================================================================

    public function get_coupons(): array
    {
        return $this->db
            ->order_by('id', 'DESC')
            ->get(perfex_saas_table('coupons'))
            ->result();
    }

    public function get_coupon(int $id)
    {
        return $this->db
            ->where('id', $id)
            ->get(perfex_saas_table('coupons'))
            ->row();
    }

    public function get_coupon_by_code(string $code)
    {
        return $this->db
            ->where('UPPER(code)', strtoupper(trim($code)))
            ->get(perfex_saas_table('coupons'))
            ->row();
    }

    public function save_coupon(array $data, int $id = 0)
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($data['code'] ?? '')));
        if ($code === '') {
            return false;
        }

        $packageIds = isset($data['package_ids']) && is_array($data['package_ids'])
            ? array_values(array_filter(array_map('intval', $data['package_ids'])))
            : [];

        $record = [
            'code'           => $code,
            'discount_type'  => ($data['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent',
            'discount_value' => max(0, round((float) ($data['discount_value'] ?? 0), 2)),
            'duration'       => ($data['duration'] ?? 'once') === 'recurring' ? 'recurring' : 'once',
            'max_uses'       => max(0, (int) ($data['max_uses'] ?? 0)),
            'package_ids'    => json_encode($packageIds),
            'expires_at'     => !empty($data['expires_at']) ? date('Y-m-d', strtotime($data['expires_at'])) : null,
            'status'         => isset($data['status']) ? (int) (bool) $data['status'] : 1,
        ];

        $table = perfex_saas_table('coupons');
        if ($id > 0) {
            $this->db->where('id', $id)->update($table, $record);
            return $id;
        }

        $this->db->insert($table, $record);
        return $this->db->insert_id();
    }

    public function delete_coupon(int $id): bool
    {
        return (bool) $this->db->where('id', $id)->delete(perfex_saas_table('coupons'));
    }

    /**
     * Validate a coupon against expiry, usage cap, package eligibility, and prior single-use redemption.
     *
     * @param string $code
     * @param int|null $packageId
     * @param int|null $clientId
     * @return array{valid:bool,coupon?:object,error?:string}
     */
    public function validate_coupon(string $code, ?int $packageId = null, ?int $clientId = null): array
    {
        $coupon = $this->get_coupon_by_code($code);
        if (!$coupon) {
            return ['valid' => false, 'error' => _l('perfex_saas_q4i_coupon_invalid')];
        }

        if ((int) $coupon->status !== 1) {
            return ['valid' => false, 'error' => _l('perfex_saas_q4i_coupon_inactive')];
        }

        if (!empty($coupon->expires_at) && $coupon->expires_at < date('Y-m-d')) {
            return ['valid' => false, 'error' => _l('perfex_saas_q4i_coupon_expired')];
        }

        if ((int) $coupon->max_uses > 0 && (int) $coupon->used_count >= (int) $coupon->max_uses) {
            return ['valid' => false, 'error' => _l('perfex_saas_q4i_coupon_limit_reached')];
        }

        $allowedPackages = json_decode((string) $coupon->package_ids, true);
        if (!empty($allowedPackages) && $packageId !== null && !in_array((int) $packageId, $allowedPackages, true)) {
            return ['valid' => false, 'error' => _l('perfex_saas_q4i_coupon_wrong_package')];
        }

        if ($clientId !== null && $coupon->duration === 'once') {
            $alreadyUsed = $this->db
                ->where('coupon_id', (int) $coupon->id)
                ->where('clientid', (int) $clientId)
                ->count_all_results(perfex_saas_table('coupon_redemptions'));
            if ($alreadyUsed > 0) {
                return ['valid' => false, 'error' => _l('perfex_saas_q4i_coupon_already_used')];
            }
        }

        return ['valid' => true, 'coupon' => $coupon];
    }

    /**
     * Compute discount amount capped at subtotal.
     *
     * @param object $coupon
     * @param float $subtotal
     * @return float
     */
    public function calculate_coupon_discount($coupon, float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }

        if ($coupon->discount_type === 'percent') {
            $pct = min(100.0, max(0.0, (float) $coupon->discount_value));
            return round(($subtotal * $pct) / 100, 2);
        }

        return round(min($subtotal, max(0.0, (float) $coupon->discount_value)), 2);
    }

    /**
     * Record a coupon redemption idempotently per invoice and increment used_count.
     *
     * @return bool
     */
    public function record_coupon_redemption(int $couponId, int $clientId, int $invoiceId, float $discountAmount, int $isRecurring = 0): bool
    {
        $table  = perfex_saas_table('coupon_redemptions');
        $exists = $this->db
            ->where('coupon_id', $couponId)
            ->where('invoice_id', $invoiceId)
            ->count_all_results($table);

        if ($exists > 0) {
            return false;
        }

        $this->db->insert($table, [
            'coupon_id'       => $couponId,
            'clientid'        => $clientId,
            'invoice_id'      => $invoiceId,
            'discount_amount' => round($discountAmount, 2),
            'is_recurring'    => $isRecurring,
        ]);

        if ($this->db->affected_rows() > 0) {
            $this->db->set('used_count', 'used_count + 1', false)
                ->where('id', $couponId)
                ->update(perfex_saas_table('coupons'));
            return true;
        }

        return false;
    }

    /**
     * Find coupon redemption linked to a given invoice.
     */
    public function get_invoice_redemption(int $invoiceId)
    {
        $rTable = perfex_saas_table('coupon_redemptions');
        $cTable = perfex_saas_table('coupons');

        return $this->db
            ->select("$rTable.*, $cTable.code, $cTable.duration, $cTable.discount_type, $cTable.discount_value")
            ->from($rTable)
            ->join($cTable, "$cTable.id = $rTable.coupon_id", 'inner')
            ->where("$rTable.invoice_id", $invoiceId)
            ->get()
            ->row();
    }

    /**
     * Apply a coupon code to an existing unpaid SaaS invoice.
     *
     * @param int $invoiceId
     * @param string $code
     * @param int $clientId
     * @return array{ok:bool,message:string}
     */
    public function apply_coupon_to_invoice(int $invoiceId, string $code, int $clientId): array
    {
        $this->load->model('invoices_model');
        $invoice = $this->invoices_model->get($invoiceId);

        if (!$invoice || (int) $invoice->clientid !== $clientId) {
            return ['ok' => false, 'message' => _l('perfex_saas_q4i_coupon_invalid')];
        }

        if (in_array((int) $invoice->status, [Invoices_model::STATUS_PAID, Invoices_model::STATUS_CANCELLED], true)) {
            return ['ok' => false, 'message' => _l('perfex_saas_q4i_coupon_invoice_ineligible')];
        }

        if ($this->get_invoice_redemption($invoiceId)) {
            return ['ok' => false, 'message' => _l('perfex_saas_q4i_coupon_already_applied')];
        }

        $pkgCol    = perfex_saas_column('packageid');
        $packageId = !empty($invoice->{$pkgCol}) ? (int) $invoice->{$pkgCol} : null;
        $check     = $this->validate_coupon($code, $packageId, $clientId);

        if (!$check['valid']) {
            return ['ok' => false, 'message' => $check['error']];
        }

        $coupon   = $check['coupon'];
        $subtotal = (float) $invoice->subtotal;
        $discount = $this->calculate_coupon_discount($coupon, $subtotal);

        if ($discount <= 0) {
            return ['ok' => false, 'message' => _l('perfex_saas_q4i_coupon_invalid')];
        }

        $discountPercent = $coupon->discount_type === 'percent' ? (float) $coupon->discount_value : 0;

        $this->db->where('id', $invoiceId)->update(db_prefix() . 'invoices', [
            'discount_percent' => $discountPercent,
            'discount_total'   => $discount,
            'discount_type'    => 'before_tax',
        ]);

        update_sales_total_tax_column($invoiceId, 'invoice', db_prefix() . 'invoices');

        $updated = $this->db->select('subtotal, total_tax, adjustment')
            ->where('id', $invoiceId)
            ->get(db_prefix() . 'invoices')
            ->row();

        $newTotal = max(0, round(((float) $updated->subtotal - $discount) + (float) $updated->total_tax + (float) $updated->adjustment, 2));
        $updatePayload = ['total' => $newTotal];
        if ($newTotal <= 0) {
            $updatePayload['status'] = Invoices_model::STATUS_PAID;
        }
        $this->db->where('id', $invoiceId)->update(db_prefix() . 'invoices', $updatePayload);

        if ($newTotal > 0) {
            update_invoice_status($invoiceId, false);
        }

        $this->record_coupon_redemption(
            (int) $coupon->id,
            $clientId,
            $invoiceId,
            $discount,
            $coupon->duration === 'recurring' ? 1 : 0
        );

        perfex_saas_get_or_save_client_metadata($clientId, ['active_coupon_code' => '']);

        return ['ok' => true, 'message' => _l('perfex_saas_q4i_coupon_applied_success', $coupon->code)];
    }

    // =========================================================================
    // AFFILIATE & REFERRAL SYSTEM
    // =========================================================================

    public function get_or_create_affiliate(int $clientId)
    {
        $table = perfex_saas_table('affiliates');
        $row   = $this->db->where('clientid', $clientId)->get($table)->row();
        if ($row) {
            return $row;
        }

        $code = 'Q4I' . strtoupper(substr(md5($clientId . '|' . uniqid('', true)), 0, 7));
        $rate = (float) (get_option('q4i_saas_affiliate_commission_rate') ?: 20);
        $type = get_option('q4i_saas_affiliate_commission_type') === 'fixed' ? 'fixed' : 'percent';

        $this->db->insert($table, [
            'clientid'        => $clientId,
            'referral_code'   => $code,
            'commission_type' => $type,
            'commission_rate' => $rate,
            'balance'         => 0,
            'total_earned'    => 0,
            'total_withdrawn' => 0,
            'status'          => 1,
        ]);

        return $this->db->where('clientid', $clientId)->get($table)->row();
    }

    public function get_affiliate_by_code(string $code)
    {
        return $this->db
            ->where('UPPER(referral_code)', strtoupper(trim($code)))
            ->where('status', 1)
            ->get(perfex_saas_table('affiliates'))
            ->row();
    }

    public function get_affiliates(): array
    {
        $aTable = perfex_saas_table('affiliates');
        $cTable = db_prefix() . 'clients';

        return $this->db
            ->select("$aTable.*, $cTable.company")
            ->from($aTable)
            ->join($cTable, "$cTable.userid = $aTable.clientid", 'left')
            ->order_by("$aTable.total_earned", 'DESC')
            ->get()
            ->result();
    }

    public function attribute_referral(int $referredClientId, string $referralCode): bool
    {
        if (get_option('q4i_saas_affiliate_enabled') == '0' || $referredClientId <= 0 || trim($referralCode) === '') {
            return false;
        }

        $affiliate = $this->get_affiliate_by_code($referralCode);
        if (!$affiliate || (int) $affiliate->clientid === $referredClientId) {
            return false;
        }

        $table  = perfex_saas_table('affiliate_referrals');
        $exists = $this->db->where('referred_clientid', $referredClientId)->count_all_results($table);
        if ($exists > 0) {
            return false;
        }

        $this->db->insert($table, [
            'affiliate_id'      => (int) $affiliate->id,
            'referred_clientid' => $referredClientId,
            'referral_code'     => $affiliate->referral_code,
            'status'            => 'pending',
        ]);

        return $this->db->affected_rows() > 0;
    }

    /**
     * Credit affiliate commission when a referred client's SaaS invoice is paid.
     *
     * @param int $invoiceId
     * @param int|null $paymentId
     * @return bool
     */
    public function process_invoice_commission(int $invoiceId, ?int $paymentId = null): bool
    {
        if (get_option('q4i_saas_affiliate_enabled') == '0' || $invoiceId <= 0) {
            return false;
        }

        if ($paymentId !== null) {
            $payment = $this->db->where('id', $paymentId)->get(db_prefix() . 'invoicepaymentrecords')->row();
            if ($payment && $payment->paymentmode === 'referral_credit') {
                return false;
            }
        }

        $this->load->model('invoices_model');
        $invoice = $this->invoices_model->get($invoiceId);
        if (!$invoice || !perfex_saas_growth_is_saas_invoice($invoice)) {
            return false;
        }

        if ((int) $invoice->status !== Invoices_model::STATUS_PAID) {
            return false;
        }

        // Skip recurring renewals if recurring affiliate commission is turned off
        if (!empty($invoice->is_recurring_from) && get_option('q4i_saas_affiliate_recurring') != '1') {
            return false;
        }

        $referral = $this->db
            ->where('referred_clientid', (int) $invoice->clientid)
            ->get(perfex_saas_table('affiliate_referrals'))
            ->row();

        if (!$referral) {
            return false;
        }

        $affiliate = $this->db
            ->where('id', (int) $referral->affiliate_id)
            ->where('status', 1)
            ->get(perfex_saas_table('affiliates'))
            ->row();

        if (!$affiliate) {
            return false;
        }

        $commTable = perfex_saas_table('affiliate_commissions');
        $already   = $this->db
            ->where('affiliate_id', (int) $affiliate->id)
            ->where('invoice_id', $invoiceId)
            ->count_all_results($commTable);

        if ($already > 0) {
            return false;
        }

        $baseAmount = max(0.0, (float) $invoice->subtotal - (float) $invoice->discount_total);
        if ($baseAmount <= 0) {
            return false;
        }

        $commission = $affiliate->commission_type === 'fixed'
            ? min($baseAmount, (float) $affiliate->commission_rate)
            : round(($baseAmount * (float) $affiliate->commission_rate) / 100, 2);

        if ($commission <= 0) {
            return false;
        }

        $this->db->trans_start();
        $this->db->insert($commTable, [
            'affiliate_id'      => (int) $affiliate->id,
            'referred_clientid' => (int) $invoice->clientid,
            'invoice_id'        => $invoiceId,
            'invoice_amount'    => $baseAmount,
            'commission_amount' => $commission,
            'status'            => 'approved',
        ]);

        $this->db->set('balance', 'balance + ' . (float) $commission, false)
            ->set('total_earned', 'total_earned + ' . (float) $commission, false)
            ->where('id', (int) $affiliate->id)
            ->update(perfex_saas_table('affiliates'));

        $this->db->where('id', (int) $referral->id)
            ->update(perfex_saas_table('affiliate_referrals'), ['status' => 'converted']);
        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    /**
     * Atomically apply affiliate wallet credit toward an unpaid SaaS invoice.
     *
     * @return array{ok:bool,applied:float,message:string}
     */
    public function apply_credit_to_invoice(int $clientId, int $invoiceId): array
    {
        $affiliate = $this->get_or_create_affiliate($clientId);
        $balance   = (float) $affiliate->balance;

        if ($balance <= 0) {
            return ['ok' => false, 'applied' => 0.0, 'message' => _l('perfex_saas_q4i_aff_no_balance')];
        }

        $this->load->model(['invoices_model', 'payments_model']);
        $invoice = $this->invoices_model->get($invoiceId);
        if (!$invoice || (int) $invoice->clientid !== $clientId) {
            return ['ok' => false, 'applied' => 0.0, 'message' => _l('perfex_saas_q4i_coupon_invoice_ineligible')];
        }

        $amountDue = (float) get_invoice_total_left_to_pay($invoiceId, $invoice->total);
        if ($amountDue <= 0) {
            return ['ok' => false, 'applied' => 0.0, 'message' => _l('perfex_saas_q4i_coupon_invoice_ineligible')];
        }

        $toApply = round(min($balance, $amountDue), 2);
        $affTable = perfex_saas_table('affiliates');

        // Atomic balance debit to prevent double-spend under concurrent requests
        $this->db->set('balance', 'balance - ' . $toApply, false)
            ->set('total_withdrawn', 'total_withdrawn + ' . $toApply, false)
            ->where('id', (int) $affiliate->id)
            ->where('balance >=', $toApply)
            ->update($affTable);

        if ($this->db->affected_rows() <= 0) {
            return ['ok' => false, 'applied' => 0.0, 'message' => _l('perfex_saas_q4i_aff_no_balance')];
        }

        $recorded = $this->payments_model->add([
            'invoiceid'     => $invoiceId,
            'amount'        => $toApply,
            'paymentmode'   => 'referral_credit',
            'paymentmethod' => 'Q4I Referral Credit',
            'transactionid' => 'Q4I-CREDIT-' . $affiliate->id . '-' . time(),
            'note'          => 'Applied Q4I referral wallet credit',
        ]);

        if (!$recorded) {
            // Rollback balance debit if payment failed to record
            $this->db->set('balance', 'balance + ' . $toApply, false)
                ->set('total_withdrawn', 'total_withdrawn - ' . $toApply, false)
                ->where('id', (int) $affiliate->id)
                ->update($affTable);
            return ['ok' => false, 'applied' => 0.0, 'message' => _l('online_payment_recorded_success_fail_database')];
        }

        $this->db->insert(perfex_saas_table('affiliate_payouts'), [
            'affiliate_id'  => (int) $affiliate->id,
            'amount'        => $toApply,
            'payout_method' => 'invoice_credit',
            'bank_details'  => 'Invoice #' . format_invoice_number($invoiceId),
            'status'        => 'approved',
            'processed_at'  => date('Y-m-d H:i:s'),
        ]);

        return ['ok' => true, 'applied' => $toApply, 'message' => _l('perfex_saas_q4i_aff_credit_applied')];
    }

    public function update_affiliate_bank(int $clientId, array $bank): bool
    {
        $affiliate = $this->get_or_create_affiliate($clientId);
        return (bool) $this->db->where('id', (int) $affiliate->id)->update(perfex_saas_table('affiliates'), [
            'bank_name'      => trim((string) ($bank['bank_name'] ?? '')),
            'account_number' => trim((string) ($bank['account_number'] ?? '')),
            'account_name'   => trim((string) ($bank['account_name'] ?? '')),
        ]);
    }

    /**
     * Request a bank transfer payout (atomically reserves balance on submission).
     */
    public function request_payout(int $clientId, float $amount): array
    {
        $affiliate = $this->get_or_create_affiliate($clientId);
        $minPayout = max(0, (float) (get_option('q4i_saas_affiliate_min_payout') ?: 5000));
        $amount    = round($amount, 2);

        if (empty($affiliate->bank_name) || empty($affiliate->account_number) || empty($affiliate->account_name)) {
            return ['ok' => false, 'message' => _l('perfex_saas_q4i_aff_bank_required')];
        }

        if ($amount < $minPayout) {
            return ['ok' => false, 'message' => _l('perfex_saas_q4i_aff_min_payout_error', $minPayout)];
        }

        $affTable = perfex_saas_table('affiliates');
        $this->db->set('balance', 'balance - ' . $amount, false)
            ->where('id', (int) $affiliate->id)
            ->where('balance >=', $amount)
            ->update($affTable);

        if ($this->db->affected_rows() <= 0) {
            return ['ok' => false, 'message' => _l('perfex_saas_q4i_aff_no_balance')];
        }

        $bankSummary = $affiliate->bank_name . ' | ' . $affiliate->account_number . ' | ' . $affiliate->account_name;
        $this->db->insert(perfex_saas_table('affiliate_payouts'), [
            'affiliate_id'  => (int) $affiliate->id,
            'amount'        => $amount,
            'payout_method' => 'bank_transfer',
            'bank_details'  => $bankSummary,
            'status'        => 'pending',
        ]);

        return ['ok' => true, 'message' => _l('perfex_saas_q4i_aff_payout_requested')];
    }

    public function process_payout(int $payoutId, string $action, string $adminNote = ''): bool
    {
        $payoutTable = perfex_saas_table('affiliate_payouts');
        $affTable    = perfex_saas_table('affiliates');
        $payout      = $this->db->where('id', $payoutId)->where('status', 'pending')->get($payoutTable)->row();

        if (!$payout) {
            return false;
        }

        $this->db->trans_start();
        if ($action === 'approve') {
            $this->db->where('id', $payoutId)->update($payoutTable, [
                'status'       => 'approved',
                'admin_note'   => $adminNote,
                'processed_at' => date('Y-m-d H:i:s'),
            ]);
            $this->db->set('total_withdrawn', 'total_withdrawn + ' . (float) $payout->amount, false)
                ->where('id', (int) $payout->affiliate_id)
                ->update($affTable);
        } elseif ($action === 'decline') {
            $this->db->where('id', $payoutId)->update($payoutTable, [
                'status'       => 'declined',
                'admin_note'   => $adminNote,
                'processed_at' => date('Y-m-d H:i:s'),
            ]);
            $this->db->set('balance', 'balance + ' . (float) $payout->amount, false)
                ->where('id', (int) $payout->affiliate_id)
                ->update($affTable);
        }
        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    public function get_client_affiliate_details(int $clientId): array
    {
        $affiliate = $this->get_or_create_affiliate($clientId);
        $affId     = (int) $affiliate->id;

        $rTable = perfex_saas_table('affiliate_referrals');
        $cTable = db_prefix() . 'clients';

        $referrals = $this->db
            ->select("$rTable.*, $cTable.company")
            ->from($rTable)
            ->join($cTable, "$cTable.userid = $rTable.referred_clientid", 'left')
            ->where("$rTable.affiliate_id", $affId)
            ->order_by("$rTable.id", 'DESC')
            ->get()
            ->result();

        $commissions = $this->db
            ->where('affiliate_id', $affId)
            ->order_by('id', 'DESC')
            ->get(perfex_saas_table('affiliate_commissions'))
            ->result();

        $payouts = $this->db
            ->where('affiliate_id', $affId)
            ->order_by('id', 'DESC')
            ->get(perfex_saas_table('affiliate_payouts'))
            ->result();

        return [
            'affiliate'   => $affiliate,
            'referrals'   => $referrals,
            'commissions' => $commissions,
            'payouts'     => $payouts,
        ];
    }

    public function get_all_payouts(): array
    {
        $pTable = perfex_saas_table('affiliate_payouts');
        $aTable = perfex_saas_table('affiliates');
        $cTable = db_prefix() . 'clients';

        return $this->db
            ->select("$pTable.*, $aTable.referral_code, $aTable.clientid, $cTable.company")
            ->from($pTable)
            ->join($aTable, "$aTable.id = $pTable.affiliate_id", 'inner')
            ->join($cTable, "$cTable.userid = $aTable.clientid", 'left')
            ->order_by("FIELD($pTable.status, 'pending', 'approved', 'declined'), $pTable.id DESC", '', false)
            ->get()
            ->result();
    }

    // =========================================================================
    // SUPERADMIN MRR, ARR & CHURN ANALYTICS
    // =========================================================================

    public function get_analytics_summary(): array
    {
        $pkgTable      = perfex_saas_table('packages');
        $compTable     = perfex_saas_table('companies');
        $metaTable     = perfex_saas_table('client_metadata');
        $invTable      = db_prefix() . 'invoices';
        $payTable      = db_prefix() . 'invoicepaymentrecords';
        $pkgCol        = perfex_saas_column('packageid');

        $packages = [];
        foreach ($this->perfex_saas_model->packages() as $pkg) {
            $packages[(int) $pkg->id] = $pkg;
        }

        // Tenant counts by status
        $companies = $this->db->select('id, clientid, status, created_at')->get($compTable)->result();
        $totalTenants   = count($companies);
        $activeTenants  = 0;
        $inactiveOrChurned = 0;

        foreach ($companies as $c) {
            if ($c->status === 'active') {
                $activeTenants++;
            } elseif (in_array($c->status, ['inactive', 'disabled', 'banned', 'pending-delete'], true)) {
                $inactiveOrChurned++;
            }
        }

        // Active trial count from client_metadata
        $today   = date('Y-m-d');
        $metas   = $this->db->get($metaTable)->result();
        $onTrial = 0;
        $totalTrialsEver = 0;

        foreach ($metas as $mRow) {
            $meta = json_decode((string) $mRow->metadata);
            if (!empty($meta->trial_package_id)) {
                $totalTrialsEver++;
                if (empty($meta->trial_cancelled) && !empty($meta->trial_period_ends) && $meta->trial_period_ends >= $today) {
                    $onTrial++;
                }
            }
        }

        // Active SaaS subscription invoices (non-cancelled, parent recurring or latest paid/unpaid)
        $saasInvoices = $this->db
            ->where("`$pkgCol` >", 0)
            ->where('is_recurring_from IS NULL', null, false)
            ->get($invTable)
            ->result();

        $mrr           = 0.0;
        $activePaying  = 0;
        $cancelledSubs = 0;
        $overdueSubs   = 0;
        $planStats     = [];

        foreach ($packages as $pid => $pkg) {
            $planStats[$pid] = [
                'id'           => $pid,
                'name'         => $pkg->name,
                'price'        => (float) $pkg->price,
                'subscribers'  => 0,
                'mrr'          => 0.0,
                'collected'    => 0.0,
            ];
        }

        foreach ($saasInvoices as $inv) {
            $pid    = (int) $inv->{$pkgCol};
            $status = (int) $inv->status;
            $pkg    = $packages[$pid] ?? null;

            if ($status === 5) { // Cancelled
                $cancelledSubs++;
                continue;
            }
            if ($status === 4) { // Overdue
                $overdueSubs++;
            }

            if (in_array($status, [2, 3], true)) { // Paid or Partially Paid
                $activePaying++;
                if ($pkg) {
                    $netPrice = max(0.0, (float) $inv->subtotal - (float) $inv->discount_total);
                    $isLifetime = !empty($pkg->metadata->is_liftetime_deal);
                    $monthly    = perfex_saas_growth_normalize_monthly_amount(
                        $netPrice,
                        $pkg->metadata->invoice->recurring ?? 1,
                        $pkg->metadata->invoice->repeat_type_custom ?? 'month',
                        $pkg->metadata->invoice->repeat_every_custom ?? 1,
                        $isLifetime
                    );
                    $mrr += $monthly;

                    if (isset($planStats[$pid])) {
                        $planStats[$pid]['subscribers']++;
                        $planStats[$pid]['mrr'] += $monthly;
                    }
                }
            }
        }

        // Total collected SaaS revenue (all SaaS invoices including recurring renewals)
        $collectedQuery = $this->db->query(
            "SELECT COALESCE(i.`$pkgCol`, parent.`$pkgCol`) AS pkg_id, COALESCE(SUM(p.amount), 0) AS paid_total
             FROM `$invTable` i
             LEFT JOIN `$invTable` parent ON parent.id = i.is_recurring_from
             INNER JOIN `$payTable` p ON p.invoiceid = i.id
             WHERE COALESCE(i.`$pkgCol`, parent.`$pkgCol`) > 0
             GROUP BY COALESCE(i.`$pkgCol`, parent.`$pkgCol`)"
        );
        $totalCollected = 0.0;
        if ($collectedQuery) {
            foreach ($collectedQuery->result() as $row) {
                $amt = (float) $row->paid_total;
                $totalCollected += $amt;
                $pid = (int) $row->pkg_id;
                if (isset($planStats[$pid])) {
                    $planStats[$pid]['collected'] += $amt;
                }
            }
        }

        // 6-month revenue & tenant signup series
        $months      = [];
        $revSeries   = [];
        $signupSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $ym           = date('Y-m', strtotime("-$i months"));
            $months[$ym]  = date('M Y', strtotime($ym . '-01'));
            $revSeries[$ym]    = 0.0;
            $signupSeries[$ym] = 0;
        }

        $startDate = date('Y-m-01', strtotime('-5 months'));
        $revRows   = $this->db->query(
            "SELECT DATE_FORMAT(p.date, '%Y-%m') AS ym, COALESCE(SUM(p.amount), 0) AS total_amt
             FROM `$payTable` p
             INNER JOIN `$invTable` i ON i.id = p.invoiceid
             LEFT JOIN `$invTable` parent ON parent.id = i.is_recurring_from
             WHERE COALESCE(i.`$pkgCol`, parent.`$pkgCol`) > 0 AND p.date >= ?
             GROUP BY ym",
            [$startDate]
        );
        if ($revRows) {
            foreach ($revRows->result() as $r) {
                if (isset($revSeries[$r->ym])) {
                    $revSeries[$r->ym] = round((float) $r->total_amt, 2);
                }
            }
        }

        foreach ($companies as $c) {
            if (!empty($c->created_at)) {
                $ym = date('Y-m', strtotime($c->created_at));
                if (isset($signupSeries[$ym])) {
                    $signupSeries[$ym]++;
                }
            }
        }

        // Growth metrics (coupons & affiliates)
        $discountSumRow = $this->db
            ->select('COALESCE(SUM(discount_amount), 0) AS total_disc, COUNT(*) AS redemptions')
            ->get(perfex_saas_table('coupon_redemptions'))
            ->row();

        $commSumRow = $this->db
            ->select('COALESCE(SUM(commission_amount), 0) AS total_comm')
            ->where('status', 'approved')
            ->get(perfex_saas_table('affiliate_commissions'))
            ->row();

        $pendingPayoutRow = $this->db
            ->select('COALESCE(SUM(amount), 0) AS total_pending')
            ->where('status', 'pending')
            ->get(perfex_saas_table('affiliate_payouts'))
            ->row();

        $churnDenominator    = $activePaying + $cancelledSubs;
        $churnRate           = $churnDenominator > 0 ? round(($cancelledSubs / $churnDenominator) * 100, 1) : 0.0;
        $trialConversionRate = $totalTrialsEver > 0 ? round(($activePaying / $totalTrialsEver) * 100, 1) : 0.0;
        $arpu                = $activePaying > 0 ? round($mrr / $activePaying, 2) : 0.0;

        return [
            'mrr'                   => round($mrr, 2),
            'arr'                   => round($mrr * 12, 2),
            'arpu'                  => $arpu,
            'total_collected'       => round($totalCollected, 2),
            'total_tenants'         => $totalTenants,
            'active_tenants'        => $activeTenants,
            'active_paying'         => $activePaying,
            'on_trial'              => $onTrial,
            'overdue_subs'          => $overdueSubs,
            'cancelled_subs'        => $cancelledSubs,
            'inactive_or_churned'   => $inactiveOrChurned,
            'churn_rate'            => $churnRate,
            'trial_conversion_rate' => $trialConversionRate,
            'total_discounts_given' => round((float) ($discountSumRow->total_disc ?? 0), 2),
            'total_redemptions'     => (int) ($discountSumRow->redemptions ?? 0),
            'total_commissions'     => round((float) ($commSumRow->total_comm ?? 0), 2),
            'pending_payouts'       => round((float) ($pendingPayoutRow->total_pending ?? 0), 2),
            'plan_breakdown'        => array_values($planStats),
            'chart'                 => [
                'labels'   => array_values($months),
                'revenue'  => array_values($revSeries),
                'signups'  => array_values($signupSeries),
            ],
        ];
    }
}
