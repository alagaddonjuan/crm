<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/BranchFinanceService.php';
require_once __DIR__ . '/PettyCashService.php';
require_once __DIR__ . '/LoanAmortizationService.php';
require_once __DIR__ . '/StrongRoomProcurementService.php';

/**
 * Slice R4 Service:
 * - Public QR Guest Feedback, <=3-Star Urgent Recovery Ticket & Coupon Loop
 * - Waiter Sales & Satisfaction Leaderboard
 * - Shared Hybrid AI Copilot ("702 Ops Advisor") via q4i_accounting AiWalletService (BYOK + Prepaid Credits)
 * - Nigerian NRS E-Invoicing B2C Daily Consolidated Retail Summary & B2B >= ₦50k IRN Readiness
 */
class FeedbackAiNrsService
{
    /** @var object */
    protected $CI;

    /** @var object */
    protected $db;

    /** @var BranchFinanceService */
    protected $branchFin;

    /** @var callable|null */
    protected $httpTransport;

    public function __construct($CI = null, ?callable $httpTransport = null)
    {
        $this->CI            = $CI ?: get_instance();
        $this->db            = $this->CI->db;
        $this->branchFin     = new BranchFinanceService($this->CI);
        $this->httpTransport = $httpTransport;
    }

    /* =========================================================================
     * 3-STAR GUEST FEEDBACK ESCALATION & RECOVERY COUPON LOOP
     * ====================================================================== */

    /**
     * Save diner ratings (Food, Service, Ambience), auto-trigger CRM Urgent Complaint Ticket
     * + Recovery Coupon on average rating <= 3.00.
     *
     * @param string|int $orderIdOrHash
     * @param array      $input
     * @return object
     */
    public function submitGuestFeedback($orderIdOrHash, array $input)
    {
        $p = db_prefix();
        if (is_numeric($orderIdOrHash)) {
            $order = $this->db->where('id', (int) $orderIdOrHash)->get($p . 'q4i_rest_orders')->row();
        } else {
            $order = $this->db->where('order_hash', trim((string) $orderIdOrHash))->get($p . 'q4i_rest_orders')->row();
        }
        if (!$order) {
            throw new \InvalidArgumentException('Order not found for guest feedback.');
        }

        $rFood = max(1, min(5, (int) ($input['rating_food'] ?? 5)));
        $rSvc  = max(1, min(5, (int) ($input['rating_service'] ?? 5)));
        $rAmb  = max(1, min(5, (int) ($input['rating_ambience'] ?? 5)));
        $avg   = round(($rFood + $rSvc + $rAmb) / 3.0, 2);

        $sentiment = 'neutral';
        if ($avg >= 4.0) {
            $sentiment = 'positive';
        } elseif ($avg <= 3.0) {
            $sentiment = 'negative';
        }

        $isBad        = ($avg <= 3.0);
        $ticketStatus = $isBad ? 'escalated' : 'none';
        $couponCode   = $isBad ? ('CARE-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6))) : null;
        $comment      = trim((string) ($input['comment'] ?? ''));
        $phone        = trim((string) ($input['customer_phone'] ?? ($order->customer_phone ?? '')));
        $now          = date('Y-m-d H:i:s');

        $this->db->insert($p . 'q4i_rest_feedback', [
            'order_id'           => (int) $order->id,
            'branch_id'          => (int) ($order->branch_id ?? 1),
            'waiter_staff_id'    => (int) ($order->staff_id ?? 0),
            'customer_phone'     => $phone !== '' ? substr($phone, 0, 60) : null,
            'rating_food'        => $rFood,
            'rating_service'     => $rSvc,
            'rating_ambience'    => $rAmb,
            'avg_rating'         => number_format($avg, 2, '.', ''),
            'comment'            => $comment !== '' ? $comment : null,
            'sentiment'          => $sentiment,
            'ticket_status'      => $ticketStatus,
            'reward_coupon_code' => $couponCode,
            'escalated_at'       => $isBad ? $now : null,
            'created_at'         => $now,
        ]);
        $fbId = (int) $this->db->insert_id();

        $perfexTicketId = 0;
        if ($isBad) {
            $perfexTicketId = $this->escalateLowRatingToCrmTicket($order, $avg, $comment, $couponCode, $now);
        }

        $fb = $this->db->where('id', $fbId)->get($p . 'q4i_rest_feedback')->row();
        if ($fb) {
            $fb->perfex_ticket_id = $perfexTicketId;
        }
        return $fb;
    }

    protected function escalateLowRatingToCrmTicket($order, $avgRating, $comment, $couponCode, $now)
    {
        $p = db_prefix();
        if (!$this->db->table_exists($p . 'tickets')) {
            return 0;
        }
        try {
            $this->db->insert($p . 'tickets', [
                'admin'      => 1,
                'userid'     => (int) ($order->clientid ?? 0),
                'contactid'  => 0,
                'email'      => '',
                'name'       => trim((string) ($order->customer_name ?: 'QR Diner')),
                'department' => 1,
                'priority'   => 3, // High / Urgent
                'status'     => 1, // Open
                'service'    => 0,
                'ticketkey'  => bin2hex(random_bytes(16)),
                'subject'    => sprintf('[URGENT RECOVERY] %.1f/5 Guest Rating — Order %s', $avgRating, $order->order_number),
                'message'    => "Branch ID: {$order->branch_id} | Waiter Staff #{$order->staff_id}\n"
                    . "Comment: " . ($comment ?: 'No text provided') . "\n"
                    . "Recovery Coupon Issued: {$couponCode}",
                'date'       => $now,
            ]);
            return (int) $this->db->insert_id();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function getRecentFeedback($branchId = 0, $limit = 40)
    {
        $p = db_prefix();
        $this->db->select('f.*, o.order_number, o.customer_name, b.name AS branch_name');
        $this->db->from($p . 'q4i_rest_feedback AS f');
        $this->db->join($p . 'q4i_rest_orders AS o', 'o.id = f.order_id', 'left');
        $this->db->join($p . 'q4i_rest_branches AS b', 'b.id = f.branch_id', 'left');
        if ($branchId > 0) {
            $this->db->where('f.branch_id', (int) $branchId);
        }
        return $this->db->order_by('f.id', 'DESC')->limit((int) $limit)->get()->result();
    }

    public function resolveFeedbackTicket($feedbackId)
    {
        $tbl = db_prefix() . 'q4i_rest_feedback';
        $this->db->where('id', (int) $feedbackId)->update($tbl, ['ticket_status' => 'resolved']);
        return $this->db->where('id', (int) $feedbackId)->get($tbl)->row();
    }

    /* =========================================================================
     * WAITER & STAFF SALES + CUSTOMER RATING LEADERBOARD
     * ====================================================================== */

    public function getWaiterLeaderboard($branchId = 0, $dateFrom = '', $dateTo = '')
    {
        $dateFrom = $dateFrom !== '' ? substr($dateFrom, 0, 10) : date('Y-m-01');
        $dateTo   = $dateTo !== '' ? substr($dateTo, 0, 10) : date('Y-m-d');
        $p        = db_prefix();

        $this->db->select(
            'o.staff_id, COUNT(o.id) AS orders_served, COALESCE(SUM(o.total), 0) AS total_sales, ' .
            'COALESCE(SUM(o.service_charge_amount), 0) AS service_charges',
            false
        );
        $this->db->from($p . 'q4i_rest_orders AS o');
        $this->db->where('o.staff_id >', 0);
        $this->db->where('o.status !=', 'cancelled');
        $this->db->where('DATE(o.created_at) >=', $dateFrom);
        $this->db->where('DATE(o.created_at) <=', $dateTo);
        if ($branchId > 0) {
            $this->db->where('o.branch_id', (int) $branchId);
        }
        $salesRows = $this->db->group_by('o.staff_id')->order_by('total_sales', 'DESC')->get()->result();

        $staffNames = [];
        if ($this->db->table_exists($p . 'staff')) {
            foreach ($this->db->select('staffid, firstname, lastname')->get($p . 'staff')->result() as $s) {
                $staffNames[(int) $s->staffid] = trim($s->firstname . ' ' . $s->lastname);
            }
        }

        $fbStats = [];
        if ($this->db->table_exists($p . 'q4i_rest_feedback')) {
            $fbRows = $this->db->select('waiter_staff_id, COUNT(id) AS rating_count, AVG(avg_rating) AS avg_score', false)
                ->where('waiter_staff_id >', 0)
                ->group_by('waiter_staff_id')
                ->get($p . 'q4i_rest_feedback')
                ->result();
            foreach ($fbRows as $fr) {
                $fbStats[(int) $fr->waiter_staff_id] = [
                    'rating_count' => (int) $fr->rating_count,
                    'avg_score'    => round((float) $fr->avg_score, 2),
                ];
            }
        }

        $board = [];
        foreach ($salesRows as $sr) {
            $sid   = (int) $sr->staff_id;
            $count = (int) $sr->orders_served;
            $sales = round((float) $sr->total_sales, 2);
            $board[] = [
                'staff_id'       => $sid,
                'staff_name'     => $staffNames[$sid] ?? ('Staff #' . $sid),
                'orders_served'  => $count,
                'total_sales'    => $sales,
                'avg_ticket'     => $count > 0 ? round($sales / $count, 2) : 0.0,
                'service_charges'=> round((float) $sr->service_charges, 2),
                'avg_rating'     => $fbStats[$sid]['avg_score'] ?? null,
                'rating_count'   => $fbStats[$sid]['rating_count'] ?? 0,
            ];
        }
        return $board;
    }

    /* =========================================================================
     * SHARED HYBRID AI COPILOT (BYOK / PREPAID CREDITS VIA AiWalletService)
     * ====================================================================== */

    public function getAiWalletSnapshot()
    {
        $walletFile = FCPATH . 'modules/q4i_accounting/services/AiWalletService.php';
        $p          = db_prefix();
        if (!file_exists($walletFile)
            || !$this->db->table_exists($p . 'q4i_ai_wallets')
            || !$this->db->table_exists($p . 'q4i_ai_txns')) {
            return null;
        }
        try {
            require_once $walletFile;
            $ciRef = function_exists('get_instance') ? get_instance() : $this->CI;
            $svc   = new AiWalletService($ciRef);
            return $svc->getWallet();
        } catch (\Throwable $e) {
            if (function_exists('log_message')) {
                log_message('error', 'q4i_restaurant getAiWalletSnapshot: ' . $e->getMessage());
            }
            return null;
        }
    }

    /**
     * Query the Restaurant Operations AI Advisor with live Branch P&L, Diesel, Petty Cash,
     * Stock Expiry, Loan Debt & Guest Feedback context — billed or BYOK via shared AiWalletService.
     *
     * @param string $question
     * @param int    $branchId
     * @param int    $staffId
     * @return array ['answer', 'mode', 'credits_charged', 'snapshot']
     */
    public function askAiAdvisor($question, $branchId = 0, $staffId = 0)
    {
        $question = trim((string) $question);
        if ($question === '') {
            throw new \InvalidArgumentException('Please enter a question for the Restaurant AI Copilot.');
        }

        $comparison = $this->branchFin->getGroupBranchComparison(date('Y-m-01'), date('Y-m-d'));
        $procSvc    = new StrongRoomProcurementService($this->CI);
        $expiring   = $procSvc->getExpiringBatches(7);
        $loansSvc   = new LoanAmortizationService($this->CI);
        $loanSum    = $loansSvc->getPortfolioSummary(-1);
        $badReviews = $this->db->where('ticket_status', 'escalated')->get(db_prefix() . 'q4i_rest_feedback')->result();

        $contextSummary = [
            'period'          => date('Y-m-01') . ' to ' . date('Y-m-d'),
            'branches'        => array_map(static function ($c) {
                return [
                    'code'                => $c['branch']->branch_code,
                    'name'                => $c['branch']->name,
                    'net_sales'           => $c['net_sales'],
                    'cogs_pct'            => $c['cogs_pct_of_sales'],
                    'petty_expenses'      => $c['petty_expenses_total'],
                    'diesel_pct_of_sales' => $c['diesel_pct_of_sales'],
                    'diesel_anomaly'      => $c['diesel_anomaly_flag'],
                    'net_profit'          => $c['net_operating_profit'],
                ];
            }, $comparison),
            'expiring_batches_7d' => count($expiring),
            'open_loan_debt'      => $loanSum['total_outstanding'],
            'next_30d_loan_due'   => $loanSum['next_30d_repayment_due'],
            'open_bad_reviews'    => count($badReviews),
        ];

        $walletFile = FCPATH . 'modules/q4i_accounting/services/AiWalletService.php';
        $modeUsed   = 'deterministic_summary';
        $charged    = false;
        $answerText = '';

        if (file_exists($walletFile) && $this->db->table_exists(db_prefix() . 'q4i_ai_wallets')) {
            require_once $walletFile;
            $walletSvc = new AiWalletService($this->CI);
            $execCfg   = $walletSvc->resolveExecutionConfig(2.00);
            $modeUsed  = $execCfg['mode'];
            $apiKey    = trim((string) ($execCfg['api_key'] ?? ''));

            if ($apiKey !== '') {
                try {
                    $llmRes = $this->callAdvisorLlm($execCfg['provider'], $apiKey, $question, $contextSummary);
                    $answerText = trim((string) ($llmRes['text'] ?? ''));
                    if ($answerText !== '') {
                        $deb = $walletSvc->debitCredits(
                            'q4i_restaurant',
                            'ops_copilot_query',
                            2.00,
                            (int) ($llmRes['tokens_in'] ?? 0),
                            (int) ($llmRes['tokens_out'] ?? 0),
                            'AI Copilot: ' . substr($question, 0, 80),
                            $staffId
                        );
                        $charged = (bool) ($deb['debited'] ?? false);
                    }
                } catch (\Throwable $e) {
                    $answerText = '';
                }
            }
        }

        if ($answerText === '') {
            $answerText = $this->buildDeterministicAdvisorReply($question, $contextSummary);
        }

        return [
            'answer'          => $answerText,
            'mode'            => $modeUsed,
            'credits_charged' => $charged ? 2.00 : 0.00,
            'context'         => $contextSummary,
        ];
    }

    protected function callAdvisorLlm($provider, $apiKey, $question, array $contextSummary)
    {
        $prompt = "You are the CFO & Restaurant Operations Advisor for a multi-branch Nigerian hospitality group.\n"
            . "Answer concisely with concrete numbers, action items, and risk flags based strictly on this telemetry:\n"
            . json_encode($contextSummary) . "\n\nQuestion: " . $question;

        if ($this->httpTransport) {
            return call_user_func($this->httpTransport, $provider, $apiKey, $prompt);
        }

        if ($provider === 'gemini') {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . urlencode($apiKey);
            $res = $this->postJson($url, ['Content-Type: application/json'], [
                'contents'         => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => ['temperature' => 0.2],
            ]);
            return [
                'text'       => (string) ($res['candidates'][0]['content']['parts'][0]['text'] ?? ''),
                'tokens_in'  => (int) ($res['usageMetadata']['promptTokenCount'] ?? 0),
                'tokens_out' => (int) ($res['usageMetadata']['candidatesTokenCount'] ?? 0),
            ];
        }

        $res = $this->postJson(
            'https://api.openai.com/v1/chat/completions',
            ['Content-Type: application/json', 'Authorization: Bearer ' . $apiKey],
            ['model' => 'gpt-4o-mini', 'messages' => [['role' => 'user', 'content' => $prompt]], 'temperature' => 0.2]
        );
        return [
            'text'       => (string) ($res['choices'][0]['message']['content'] ?? ''),
            'tokens_in'  => (int) ($res['usage']['prompt_tokens'] ?? 0),
            'tokens_out' => (int) ($res['usage']['completion_tokens'] ?? 0),
        ];
    }

    protected function buildDeterministicAdvisorReply($question, array $ctx)
    {
        $lines = ["Live Operational Brief ({$ctx['period']}):"];
        foreach ($ctx['branches'] as $b) {
            $flag = !empty($b['diesel_anomaly']) ? ' [HIGH DIESEL ALERT]' : '';
            $lines[] = sprintf(
                "- %s (%s): Net Sales NGN %s | Est COGS %.1f%% | Diesel %.2f%%%s | Net Profit NGN %s",
                $b['name'],
                $b['code'],
                number_format($b['net_sales'], 2),
                $b['cogs_pct'],
                $b['diesel_pct_of_sales'],
                $flag,
                number_format($b['net_profit'], 2)
            );
        }
        $lines[] = sprintf(
            "Alerts -> Expiring Stock (7d): %d batch(es) | Escalated Bad Reviews: %d | Active Debt: NGN %s (Next 30d Due: NGN %s).",
            $ctx['expiring_batches_7d'],
            $ctx['open_bad_reviews'],
            number_format($ctx['open_loan_debt'], 2),
            number_format($ctx['next_30d_loan_due'], 2)
        );
        return implode("\n", $lines);
    }

    protected function postJson($url, array $headers, array $payload)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 25,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        return json_decode((string) $raw, true) ?: [];
    }

    /* =========================================================================
     * NIGERIAN NRS E-INVOICING: B2C CONSOLIDATED SUMMARY vs B2B >= ₦50k IRN
     * ====================================================================== */

    /**
     * Separate daily retail POS tickets (< ₦50,000 B2C consolidated summary per branch)
     * from qualifying B2B / >= ₦50,000 orders requiring individual NRS E-Invoice IRN fiscalization.
     *
     * @param string $targetDate Y-m-d
     * @param int    $branchId
     * @return array
     */
    public function getNrsComplianceSummary($targetDate = '', $branchId = 0)
    {
        $targetDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $targetDate) ? $targetDate : date('Y-m-d');
        $p          = db_prefix();

        $this->db->select('o.*, b.name AS branch_name, b.branch_code');
        $this->db->from($p . 'q4i_rest_orders AS o');
        $this->db->join($p . 'q4i_rest_branches AS b', 'b.id = o.branch_id', 'left');
        $this->db->where('DATE(o.created_at)', $targetDate);
        $this->db->where('o.status !=', 'cancelled');
        if ($branchId > 0) {
            $this->db->where('o.branch_id', (int) $branchId);
        }
        $orders = $this->db->order_by('o.id', 'DESC')->get()->result();

        $b2cByBranch = [];
        $b2bQueue    = [];

        foreach ($orders as $o) {
            $total    = (float) $o->total;
            $hasCorp  = ((int) ($o->clientid ?? 0) > 0);
            $isB2B    = ($total >= 50000.00 || $hasCorp) && empty($o->is_b2c_retail);

            if ($isB2B) {
                $b2bQueue[] = [
                    'order_id'          => (int) $o->id,
                    'order_number'      => $o->order_number,
                    'branch_code'       => $o->branch_code ?: 'MAIN',
                    'customer_name'     => $o->customer_name,
                    'total'             => round($total, 2),
                    'vat_amount'        => round((float) $o->vat_amount, 2),
                    'perfex_invoice_id' => (int) ($o->perfex_invoice_id ?? 0),
                    'nrs_status'        => ((int) ($o->perfex_invoice_id ?? 0) > 0) ? 'IRN_READY_INVOICE_SYNCED' : 'NEEDS_INVOICE_SYNC',
                ];
            } else {
                $code = $o->branch_code ?: 'MAIN';
                if (!isset($b2cByBranch[$code])) {
                    $b2cByBranch[$code] = [
                        'branch_id'           => (int) $o->branch_id,
                        'branch_code'         => $code,
                        'branch_name'         => $o->branch_name ?: $code,
                        'fiscal_batch_ref'    => 'NRS-B2C-' . $code . '-' . str_replace('-', '', $targetDate),
                        'ticket_count'        => 0,
                        'net_sales'           => 0.0,
                        'vat_amount'          => 0.0,
                        'consumption_tax_amt' => 0.0,
                        'gross_total'         => 0.0,
                    ];
                }
                $b2cByBranch[$code]['ticket_count']++;
                $b2cByBranch[$code]['net_sales']           = round($b2cByBranch[$code]['net_sales'] + ((float) $o->subtotal - (float) $o->discount_amount), 2);
                $b2cByBranch[$code]['vat_amount']          = round($b2cByBranch[$code]['vat_amount'] + (float) $o->vat_amount, 2);
                $b2cByBranch[$code]['consumption_tax_amt'] = round($b2cByBranch[$code]['consumption_tax_amt'] + (float) ($o->consumption_tax_amt ?? 0), 2);
                $b2cByBranch[$code]['gross_total']         = round($b2cByBranch[$code]['gross_total'] + $total, 2);
            }
        }

        return [
            'date'          => $targetDate,
            'b2c_summaries' => array_values($b2cByBranch),
            'b2b_invoices'  => $b2bQueue,
        ];
    }
}
