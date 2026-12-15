<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Shared Hybrid AI Token Wallet & BYOK ("Bring Your Own Key") Service.
 * Works seamlessly across Accounting OCR/Statement AI and Restaurant AI modules.
 * Supports Master DB centralized metering inside Perfex SaaS as well as standalone installs.
 */
class AiWalletService
{
    /** @var object */
    protected $CI;

    /** @var bool */
    protected $isSaaSTenant;

    /** @var string */
    protected $prefix;

    public function __construct($CI = null)
    {
        $this->CI = $CI ?: get_instance();
        if (!function_exists('q4i_ai_wallet_install_schema')) {
            $this->CI->load->helper('q4i_accounting/q4i_accounting');
        }
        $this->isSaaSTenant = function_exists('perfex_saas_is_tenant') && perfex_saas_is_tenant();
        $this->prefix = ($this->isSaaSTenant && function_exists('perfex_saas_master_db_prefix'))
            ? perfex_saas_master_db_prefix()
            : db_prefix();
    }

    /**
     * Credit packs available for self-service purchase.
     *
     * @return array
     */
    public static function creditPacks()
    {
        return [
            'pack_1k' => [
                'key'         => 'pack_1k',
                'label'       => 'Starter AI Pack — 1,000 Credits',
                'credits'     => 1000.00,
                'price_ngn'   => 15000.00,
                'description' => 'Approx. 1,000 receipt OCR scans or 500 multi-page bank statement extractions.',
            ],
            'pack_5k' => [
                'key'         => 'pack_5k',
                'label'       => 'Practice AI Pack — 5,000 Credits',
                'credits'     => 5000.00,
                'price_ngn'   => 65000.00,
                'description' => 'Best value for active accounting/hospitality teams (~₦13 per credit).',
            ],
            'pack_25k' => [
                'key'         => 'pack_25k',
                'label'       => 'Enterprise AI Pack — 25,000 Credits',
                'credits'     => 25000.00,
                'price_ngn'   => 275000.00,
                'description' => 'High-volume batch OCR, statement extraction, and AI advisory automation.',
            ],
        ];
    }

    /**
     * Resolve active tenant slug or standalone workspace key.
     *
     * @param string|null $overrideSlug
     * @return string
     */
    public function resolveTenantSlug($overrideSlug = null)
    {
        if ($overrideSlug !== null && trim($overrideSlug) !== '') {
            return substr(trim($overrideSlug), 0, 64);
        }
        if ($this->isSaaSTenant && function_exists('perfex_saas_tenant_slug')) {
            $slug = (string) perfex_saas_tenant_slug();
            if ($slug !== '') {
                return substr($slug, 0, 64);
            }
        }
        return 'default';
    }

    /**
     * Execute a query on the Master DB (when SaaS tenant) or local CI DB (standalone/tests).
     *
     * @param string $sql
     * @param array  $params
     * @param bool   $returnRows
     * @return array|bool
     */
    protected function runDb($sql, array $params = [], $returnRows = true)
    {
        if ($this->isSaaSTenant && function_exists('perfex_saas_raw_query') && function_exists('perfex_saas_master_dsn')) {
            $res = perfex_saas_raw_query($sql, perfex_saas_master_dsn(), $returnRows, false, null, false, true, $params);
            return is_array($res) ? $res : ($returnRows ? [] : (bool) $res);
        }
        $q = $this->CI->db->query($sql, $params);
        if (!$returnRows) {
            return (bool) $q;
        }
        return is_object($q) && method_exists($q, 'result') ? $q->result() : [];
    }

    /**
     * Fetch or lazily provision the AI Wallet for the current tenant/firm.
     *
     * @param string|null $tenantSlug
     * @return object
     */
    public function getWallet($tenantSlug = null)
    {
        $slug  = $this->resolveTenantSlug($tenantSlug);
        $wTbl  = $this->prefix . 'q4i_ai_wallets';
        $rows  = $this->runDb("SELECT * FROM `{$wTbl}` WHERE `tenant_slug` = ? LIMIT 1", [$slug], true);
        if (!empty($rows[0])) {
            return $rows[0];
        }

        $clientId = 0;
        if ($this->isSaaSTenant && function_exists('perfex_saas_tenant')) {
            $t = perfex_saas_tenant();
            $clientId = $t && !empty($t->clientid) ? (int) $t->clientid : 0;
        }

        $now = date('Y-m-d H:i:s');
        $this->runDb(
            "INSERT INTO `{$wTbl}` (`tenant_slug`, `clientid`, `ai_mode`, `credit_balance`, `lifetime_purchased`, `lifetime_used`, `low_alert_threshold`, `updated_at`) VALUES (?, ?, 'managed_credits', 100.00, 0.00, 0.00, 20.00, ?)",
            [$slug, $clientId, $now],
            false
        );

        $rows = $this->runDb("SELECT * FROM `{$wTbl}` WHERE `tenant_slug` = ? LIMIT 1", [$slug], true);
        if (!empty($rows[0])) {
            $wallet = $rows[0];
            $tTbl   = $this->prefix . 'q4i_ai_txns';
            $this->runDb(
                "INSERT INTO `{$tTbl}` (`wallet_id`, `module_name`, `action_type`, `staff_id`, `credits_delta`, `reference`, `created_at`) VALUES (?, 'q4i_accounting', 'plan_grant', 0, 100.00, 'Starter AI OCR/Advisory Credits', ?)",
                [(int) $wallet->id, $now],
                false
            );
            return $wallet;
        }

        throw new \RuntimeException('Unable to initialize AI Token Wallet.');
    }

    /**
     * Update tenant AI mode (managed_credits | byok_gemini | byok_openai) and optional encrypted key.
     *
     * @param string      $aiMode
     * @param string      $plainKey
     * @param string|null $tenantSlug
     * @return object
     */
    public function updateAiMode($aiMode, $plainKey = '', $tenantSlug = null)
    {
        $allowed = ['managed_credits', 'byok_gemini', 'byok_openai'];
        if (!in_array($aiMode, $allowed, true)) {
            throw new \InvalidArgumentException('Unsupported AI mode specified.');
        }
        $wallet = $this->getWallet($tenantSlug);
        $wTbl   = $this->prefix . 'q4i_ai_wallets';
        $plainKey = trim((string) $plainKey);

        if ($plainKey !== '') {
            $enc = q4i_acc_encrypt_secret($plainKey);
            $this->runDb(
                "UPDATE `{$wTbl}` SET `ai_mode` = ?, `byok_encrypted_key` = ?, `updated_at` = ? WHERE `id` = ?",
                [$aiMode, $enc, date('Y-m-d H:i:s'), (int) $wallet->id],
                false
            );
        } else {
            if ($aiMode !== 'managed_credits' && empty($wallet->byok_encrypted_key)) {
                throw new \InvalidArgumentException('Please provide your API key when switching to Own Key (BYOK) mode.');
            }
            $this->runDb(
                "UPDATE `{$wTbl}` SET `ai_mode` = ?, `updated_at` = ? WHERE `id` = ?",
                [$aiMode, date('Y-m-d H:i:s'), (int) $wallet->id],
                false
            );
        }

        return $this->getWallet($tenantSlug);
    }

    /**
     * Resolve effective provider credentials before running an AI/OCR job.
     *
     * @param float       $requiredCredits
     * @param string|null $tenantSlug
     * @return array ['mode', 'provider', 'api_key', 'billable', 'wallet']
     */
    public function resolveExecutionConfig($requiredCredits = 1.00, $tenantSlug = null)
    {
        $wallet = $this->getWallet($tenantSlug);
        $mode   = (string) $wallet->ai_mode;

        if ($mode === 'byok_gemini' || $mode === 'byok_openai') {
            $decrypted = q4i_acc_decrypt_secret((string) ($wallet->byok_encrypted_key ?? ''));
            if ($decrypted === '') {
                throw new \RuntimeException('BYOK AI mode is selected, but no valid client API key is stored.');
            }
            return [
                'mode'     => $mode,
                'provider' => $mode === 'byok_gemini' ? 'gemini' : 'openai',
                'api_key'  => $decrypted,
                'billable' => false,
                'wallet'   => $wallet,
            ];
        }

        $balance = (float) $wallet->credit_balance;
        if ($balance < (float) $requiredCredits) {
            throw new \RuntimeException(
                sprintf('Insufficient AI credits (Balance: %.2f, Required: %.2f). Top up credits or enter your own API key.', $balance, $requiredCredits)
            );
        }

        $masterKey = $this->resolveMasterApiKey();
        return [
            'mode'     => 'managed_credits',
            'provider' => $masterKey['provider'],
            'api_key'  => $masterKey['key'],
            'billable' => true,
            'wallet'   => $wallet,
        ];
    }

    /**
     * Resolve Q4I server-side master API key (never exposed in tenant settings views).
     *
     * @return array
     */
    protected function resolveMasterApiKey()
    {
        $gemini = '';
        $openai = '';
        if ($this->isSaaSTenant && function_exists('perfex_saas_get_options')) {
            $opts = perfex_saas_get_options(['q4i_master_gemini_api_key', 'q4i_master_openai_api_key', 'openai_api_key'], false);
            foreach ((array) $opts as $row) {
                if (($row->name ?? '') === 'q4i_master_gemini_api_key') {
                    $gemini = trim((string) ($row->value ?? ''));
                } elseif (in_array(($row->name ?? ''), ['q4i_master_openai_api_key', 'openai_api_key'], true) && $openai === '') {
                    $openai = trim((string) ($row->value ?? ''));
                }
            }
        } else {
            $gemini = trim((string) (get_option('q4i_master_gemini_api_key') ?: get_option('sa_gemini_api_key') ?: ''));
            $openai = trim((string) (get_option('q4i_master_openai_api_key') ?: get_option('openai_api_key') ?: ''));
        }

        if ($gemini !== '') {
            return ['provider' => 'gemini', 'key' => $gemini];
        }
        return ['provider' => 'openai', 'key' => $openai];
    }

    /**
     * Atomically debit credits after an AI/OCR operation (skips debit if client is using BYOK).
     *
     * @param string      $moduleName
     * @param string      $actionType
     * @param float       $credits
     * @param int         $tokensIn
     * @param int         $tokensOut
     * @param string      $reference
     * @param int         $staffId
     * @param string|null $tenantSlug
     * @return array ['debited' => bool, 'wallet' => object]
     */
    public function debitCredits(
        $moduleName,
        $actionType,
        $credits,
        $tokensIn = 0,
        $tokensOut = 0,
        $reference = '',
        $staffId = 0,
        $tenantSlug = null
    ) {
        $wallet  = $this->getWallet($tenantSlug);
        $credits = max(0.0, round((float) $credits, 2));
        $tTbl    = $this->prefix . 'q4i_ai_txns';
        $wTbl    = $this->prefix . 'q4i_ai_wallets';
        $now     = date('Y-m-d H:i:s');

        if ($staffId <= 0 && function_exists('get_staff_user_id')) {
            $staffId = (int) get_staff_user_id();
        }

        if ($wallet->ai_mode !== 'managed_credits') {
            $this->runDb(
                "INSERT INTO `{$tTbl}` (`wallet_id`, `module_name`, `action_type`, `staff_id`, `credits_delta`, `provider_tokens_in`, `provider_tokens_out`, `reference`, `created_at`) VALUES (?, ?, ?, ?, 0.00, ?, ?, ?, ?)",
                [(int) $wallet->id, $moduleName, $actionType, (int) $staffId, (int) $tokensIn, (int) $tokensOut, $reference . ' [BYOK]', $now],
                false
            );
            return ['debited' => false, 'wallet' => $wallet];
        }

        // Atomic balance check & decrement inside UPDATE to prevent negative race conditions
        if ($this->isSaaSTenant && function_exists('perfex_saas_get_pdo_conn') && function_exists('perfex_saas_master_dsn')) {
            $pdo = perfex_saas_get_pdo_conn(perfex_saas_master_dsn(), true);
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE `{$wTbl}` SET `credit_balance` = `credit_balance` - ?, `lifetime_used` = `lifetime_used` + ?, `updated_at` = ? WHERE `id` = ? AND `credit_balance` >= ?");
            $stmt->execute([$credits, $credits, $now, (int) $wallet->id, $credits]);
            if ($stmt->rowCount() < 1) {
                $pdo->rollBack();
                throw new \RuntimeException('Insufficient AI credit balance for this operation.');
            }
            $logStmt = $pdo->prepare("INSERT INTO `{$tTbl}` (`wallet_id`, `module_name`, `action_type`, `staff_id`, `credits_delta`, `provider_tokens_in`, `provider_tokens_out`, `reference`, `created_at`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $logStmt->execute([(int) $wallet->id, $moduleName, $actionType, (int) $staffId, -$credits, (int) $tokensIn, (int) $tokensOut, $reference, $now]);
            $pdo->commit();
        } else {
            $this->CI->db->trans_start();
            $this->CI->db->query(
                "UPDATE `{$wTbl}` SET `credit_balance` = `credit_balance` - ?, `lifetime_used` = `lifetime_used` + ?, `updated_at` = ? WHERE `id` = ? AND `credit_balance` >= ?",
                [$credits, $credits, $now, (int) $wallet->id, $credits]
            );
            if ($this->CI->db->affected_rows() < 1) {
                $this->CI->db->trans_rollback();
                throw new \RuntimeException('Insufficient AI credit balance for this operation.');
            }
            $this->CI->db->insert($tTbl, [
                'wallet_id'           => (int) $wallet->id,
                'module_name'         => $moduleName,
                'action_type'         => $actionType,
                'staff_id'            => (int) $staffId,
                'credits_delta'       => -$credits,
                'provider_tokens_in'  => (int) $tokensIn,
                'provider_tokens_out' => (int) $tokensOut,
                'reference'           => $reference,
                'created_at'          => $now,
            ]);
            $this->CI->db->trans_complete();
        }

        return ['debited' => true, 'wallet' => $this->getWallet($tenantSlug)];
    }

    /**
     * Credit AI tokens into a wallet (from paid invoice or admin grant), idempotently if invoiceId > 0.
     *
     * @param int         $walletId
     * @param float       $credits
     * @param string      $actionType
     * @param string      $reference
     * @param int         $invoiceId
     * @param int         $staffId
     * @return bool
     */
    public function grantCredits($walletId, $credits, $actionType = 'topup_purchase', $reference = '', $invoiceId = 0, $staffId = 0)
    {
        $walletId  = (int) $walletId;
        $invoiceId = (int) $invoiceId;
        $credits   = max(0.0, round((float) $credits, 2));
        if ($walletId <= 0 || $credits <= 0) {
            return false;
        }

        $wTbl = $this->prefix . 'q4i_ai_wallets';
        $tTbl = $this->prefix . 'q4i_ai_txns';
        $now  = date('Y-m-d H:i:s');

        if ($invoiceId > 0) {
            $dup = $this->runDb(
                "SELECT id FROM `{$tTbl}` WHERE `perfex_invoice_id` = ? AND `action_type` = 'topup_purchase' LIMIT 1",
                [$invoiceId],
                true
            );
            if (!empty($dup)) {
                return false; // Already fulfilled idempotently
            }
        }

        $isPurchased = $actionType === 'topup_purchase' ? $credits : 0.0;
        $this->runDb(
            "UPDATE `{$wTbl}` SET `credit_balance` = `credit_balance` + ?, `lifetime_purchased` = `lifetime_purchased` + ?, `updated_at` = ? WHERE `id` = ?",
            [$credits, $isPurchased, $now, $walletId],
            false
        );
        $this->runDb(
            "INSERT INTO `{$tTbl}` (`wallet_id`, `module_name`, `action_type`, `staff_id`, `credits_delta`, `perfex_invoice_id`, `reference`, `created_at`) VALUES (?, 'q4i_accounting', ?, ?, ?, ?, ?, ?)",
            [$walletId, $actionType, (int) $staffId, $credits, $invoiceId, $reference, $now],
            false
        );

        return true;
    }

    /**
     * Parse structured tag from an invoice description/adminnote and credit wallet automatically when paid.
     *
     * @param int $invoiceId
     * @return bool
     */
    public function fulfillTopupByInvoice($invoiceId)
    {
        $invoiceId = (int) $invoiceId;
        if ($invoiceId <= 0) {
            return false;
        }
        $inv = $this->CI->db->where('id', $invoiceId)->get(db_prefix() . 'invoices')->row();
        if (!$inv) {
            return false;
        }
        $haystack = (string) ($inv->adminnote ?? '') . ' ' . (string) ($inv->clientnote ?? '');
        if (preg_match('/Q4I-AI-TOPUP:(\d+):(\d+(?:\.\d+)?)/i', $haystack, $m)) {
            $walletId = (int) $m[1];
            $credits  = (float) $m[2];
            return $this->grantCredits($walletId, $credits, 'topup_purchase', 'Top-up Invoice #' . $inv->number, $invoiceId);
        }
        return false;
    }

    /**
     * Create a Perfex Invoice for purchasing a prepaid AI Token Pack (payable via Paystack/RexPay/Rave).
     * Automatically links Q4I-AI-TOPUP:<wallet_id>:<credits> so payment auto-credits the wallet.
     *
     * @param string      $packKey
     * @param int         $crmClientId
     * @param string|null $tenantSlug
     * @return array ['invoice_id' => int, 'pack' => array, 'wallet' => object]
     */
    public function createTopupInvoice($packKey, $crmClientId = 0, $tenantSlug = null)
    {
        $packs = self::creditPacks();
        if (!isset($packs[$packKey])) {
            throw new \InvalidArgumentException('Selected AI Credit Pack is invalid.');
        }
        $pack   = $packs[$packKey];
        $wallet = $this->getWallet($tenantSlug);
        $cid    = (int) $crmClientId;
        if ($cid <= 0 && !empty($wallet->clientid)) {
            $cid = (int) $wallet->clientid;
        }
        if ($cid <= 0) {
            $firstClient = $this->CI->db->select('userid')->order_by('userid', 'ASC')->limit(1)->get(db_prefix() . 'clients')->row();
            $cid = $firstClient ? (int) $firstClient->userid : 0;
        }
        if ($cid <= 0) {
            throw new \RuntimeException('No CRM customer record found to attach the AI top-up invoice.');
        }

        $this->CI->load->model('invoices_model');
        $this->CI->load->model('payment_modes_model');
        $activeModes = array_column($this->CI->payment_modes_model->get(), 'id');
        foreach (['paystack', 'rexpay', 'rave', 'stripe'] as $gw) {
            if (!in_array($gw, $activeModes, true) && get_option('paymentmethod_' . $gw . '_active') == '1') {
                $activeModes[] = $gw;
            }
        }

        $currency   = function_exists('get_base_currency') ? get_base_currency() : null;
        $currencyId = $currency ? (int) $currency->id : 1;
        $nextNumber = (int) (get_option('next_invoice_number') ?: 1);
        $tag        = 'Q4I-AI-TOPUP:' . (int) $wallet->id . ':' . number_format($pack['credits'], 2, '.', '');

        $invId = (int) $this->CI->invoices_model->add([
            'clientid'              => $cid,
            'number'                => $nextNumber,
            'date'                  => date('Y-m-d'),
            'duedate'               => date('Y-m-d', strtotime('+3 days')),
            'currency'              => $currencyId,
            'subtotal'              => $pack['price_ngn'],
            'discount_percent'      => 0,
            'discount_total'        => 0,
            'discount_type'         => '',
            'total'                 => $pack['price_ngn'],
            'adjustment'            => 0,
            'adminnote'             => $tag,
            'allowed_payment_modes' => $activeModes,
            'newitems'              => [[
                'order'            => 1,
                'description'      => $pack['label'],
                'long_description' => $pack['description'] . ' [' . $tag . ']',
                'qty'              => 1,
                'unit'             => 'Pack',
                'rate'             => $pack['price_ngn'],
                'taxname'          => [],
            ]],
        ]);

        if ($invId <= 0) {
            throw new \RuntimeException('Failed to create top-up invoice.');
        }

        return ['invoice_id' => $invId, 'pack' => $pack, 'wallet' => $wallet];
    }

    /**
     * Fetch recent AI wallet ledger transactions.
     *
     * @param string|null $tenantSlug
     * @param int         $limit
     * @return array
     */
    public function getTransactions($tenantSlug = null, $limit = 50)
    {
        $wallet = $this->getWallet($tenantSlug);
        $tTbl   = $this->prefix . 'q4i_ai_txns';
        return $this->runDb(
            "SELECT * FROM `{$tTbl}` WHERE `wallet_id` = ? ORDER BY `id` DESC LIMIT " . max(1, min(200, (int) $limit)),
            [(int) $wallet->id],
            true
        );
    }
}
