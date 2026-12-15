<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/BranchFinanceService.php';

/**
 * Loans, Investor Notes & Staff Advances Amortization Engine:
 * - Generates exact monthly amortization schedules (Annuity / Reducing Balance OR 0% straight-line)
 * - Tracks Total Debt, Next 30-Day Repayments Due, and Weighted Average Cost of Capital
 * - Posts Monthly Principal + Interest Accrual / Repayment journals into Group GL
 */
class LoanAmortizationService
{
    /** @var object */
    protected $CI;

    /** @var object */
    protected $db;

    /** @var BranchFinanceService */
    protected $branchFin;

    public function __construct($CI = null)
    {
        $this->CI        = $CI ?: get_instance();
        $this->db        = $this->CI->db;
        $this->branchFin = new BranchFinanceService($this->CI);
    }

    /**
     * Pure amortization schedule calculator.
     *
     * @param float  $principal
     * @param float  $annualInterestPct
     * @param int    $tenorMonths
     * @param string $startDate Y-m-d
     * @return array ['monthly_payment' => float, 'schedule' => array]
     */
    public function buildSchedule($principal, $annualInterestPct, $tenorMonths, $startDate)
    {
        $p      = max(0.0, round((float) $principal, 2));
        $rate   = max(0.0, (float) $annualInterestPct);
        $months = max(1, (int) $tenorMonths);
        $r      = ($rate / 100.0) / 12.0;

        if ($r <= 0.0) {
            $pmt = round($p / $months, 2);
        } else {
            $pow = pow(1 + $r, $months);
            $pmt = round(($p * $r * $pow) / ($pow - 1), 2);
        }

        $schedule = [];
        $opening  = $p;
        $baseTs   = strtotime(substr((string) $startDate, 0, 10) . ' 00:00:00') ?: time();

        for ($m = 1; $m <= $months; $m++) {
            $interest  = $r > 0 ? round($opening * $r, 2) : 0.0;
            $principalPart = ($m === $months) ? round($opening, 2) : round($pmt - $interest, 2);
            if ($principalPart > $opening) {
                $principalPart = round($opening, 2);
            }
            $installment = round($principalPart + $interest, 2);
            $closing     = max(0.0, round($opening - $principalPart, 2));

            $schedule[] = [
                'month'           => $m,
                'due_date'        => date('Y-m-d', strtotime("+{$m} month", $baseTs)),
                'opening_balance' => $opening,
                'installment'     => $installment,
                'principal_part'  => $principalPart,
                'interest_part'   => $interest,
                'closing_balance' => $closing,
                'posted'          => false,
                'gl_journal_id'   => 0,
            ];
            $opening = $closing;
        }

        return [
            'monthly_payment' => $pmt,
            'schedule'        => $schedule,
        ];
    }

    /**
     * Create a new Loan / Advance facility & persist its amortization schedule.
     *
     * @param int   $branchId 0 = Group HQ
     * @param array $data
     * @return object
     */
    public function createLoan($branchId, array $data)
    {
        $lender    = trim((string) ($data['lender_or_staff'] ?? ''));
        $principal = round((float) ($data['principal_amount'] ?? 0), 2);
        $ratePct   = max(0.0, round((float) ($data['interest_rate_pct'] ?? 0), 2));
        $tenor     = max(1, (int) ($data['tenor_months'] ?? 12));
        $startDate = !empty($data['start_date']) ? substr((string) $data['start_date'], 0, 10) : date('Y-m-d');
        $loanType  = in_array(($data['loan_type'] ?? ''), ['bank_loan', 'investor_note', 'staff_advance', 'director_loan'], true)
            ? $data['loan_type'] : 'bank_loan';

        if ($lender === '' || $principal <= 0) {
            throw new \InvalidArgumentException('Lender/Borrower name and positive principal amount are required.');
        }

        $calc = $this->buildSchedule($principal, $ratePct, $tenor, $startDate);

        $this->db->insert(db_prefix() . 'q4i_rest_loans', [
            'branch_id'             => (int) $branchId,
            'loan_type'             => $loanType,
            'lender_or_staff'       => substr($lender, 0, 160),
            'staff_id'              => (int) ($data['staff_id'] ?? 0),
            'principal_amount'      => number_format($principal, 2, '.', ''),
            'interest_rate_pct'     => number_format($ratePct, 2, '.', ''),
            'tenor_months'          => $tenor,
            'start_date'            => $startDate,
            'outstanding_principal' => number_format($principal, 2, '.', ''),
            'monthly_payment'       => number_format($calc['monthly_payment'], 2, '.', ''),
            'schedule_json'         => json_encode($calc['schedule']),
            'accrued_months'        => 0,
            'status'                => 'active',
            'created_at'            => date('Y-m-d H:i:s'),
        ]);

        return $this->getLoan((int) $this->db->insert_id());
    }

    public function getLoan($loanId)
    {
        $row = $this->db->where('id', (int) $loanId)->get(db_prefix() . 'q4i_rest_loans')->row();
        if ($row) {
            $row->schedule = json_decode((string) $row->schedule_json, true) ?: [];
        }
        return $row;
    }

    public function getLoans($branchId = -1, $status = '')
    {
        $p = db_prefix();
        $this->db->select('l.*, b.name AS branch_name, b.branch_code');
        $this->db->from($p . 'q4i_rest_loans AS l');
        $this->db->join($p . 'q4i_rest_branches AS b', 'b.id = l.branch_id', 'left');
        if ($branchId >= 0) {
            $this->db->where('l.branch_id', (int) $branchId);
        }
        if ($status !== '') {
            $this->db->where('l.status', $status);
        }
        $rows = $this->db->order_by('l.status', 'ASC')->order_by('l.id', 'DESC')->get()->result();
        foreach ($rows as $r) {
            $r->schedule = json_decode((string) $r->schedule_json, true) ?: [];
        }
        return $rows;
    }

    public function getPortfolioSummary($branchId = -1)
    {
        $loans           = $this->getLoans($branchId, 'active');
        $totalOut        = 0.0;
        $weightedSum     = 0.0;
        $next30dDue      = 0.0;
        $cutoffDate      = date('Y-m-d', strtotime('+30 days'));

        foreach ($loans as $l) {
            $out = round((float) $l->outstanding_principal, 2);
            $rt  = (float) $l->interest_rate_pct;
            $totalOut    = round($totalOut + $out, 2);
            $weightedSum += ($out * $rt);

            foreach ($l->schedule as $step) {
                if (empty($step['posted'])) {
                    // Include next upcoming unpaid installment within 30 days (or immediate next cycle)
                    if ($step['due_date'] <= $cutoffDate || (int) $step['month'] === ((int) $l->accrued_months + 1)) {
                        $next30dDue = round($next30dDue + (float) $step['installment'], 2);
                    }
                    break;
                }
            }
        }

        $weightedRate = $totalOut > 0 ? round($weightedSum / $totalOut, 2) : 0.0;
        return [
            'active_count'              => count($loans),
            'total_outstanding'         => $totalOut,
            'next_30d_repayment_due'    => $next30dDue,
            'weighted_avg_interest_pct' => $weightedRate,
        ];
    }

    /**
     * Post monthly amortization installment (Principal reduction + Interest Expense vs Bank).
     *
     * @param int $loanId
     * @param int $monthNumber 0 = next unposted month
     * @param int $staffId
     * @return object
     */
    public function postMonthlyAccrual($loanId, $monthNumber = 0, $staffId = 0)
    {
        $loan = $this->getLoan($loanId);
        if (!$loan) {
            throw new \InvalidArgumentException('Loan record not found.');
        }
        if ($loan->status !== 'active') {
            throw new \RuntimeException('Loan is already settled or inactive.');
        }

        $targetMonth = $monthNumber > 0 ? (int) $monthNumber : ((int) $loan->accrued_months + 1);
        $schedule    = $loan->schedule;
        $idx         = -1;

        foreach ($schedule as $i => $row) {
            if ((int) $row['month'] === $targetMonth) {
                $idx = $i;
                break;
            }
        }
        if ($idx < 0) {
            throw new \InvalidArgumentException("Amortization month #{$targetMonth} not found in schedule.");
        }
        if (!empty($schedule[$idx]['posted'])) {
            throw new \RuntimeException("Month #{$targetMonth} has already been posted.");
        }

        $step       = $schedule[$idx];
        $principalP = round((float) $step['principal_part'], 2);
        $interestP  = round((float) $step['interest_part'], 2);
        $totalPay   = round($principalP + $interestP, 2);

        $journalId  = 0;
        $accId      = $this->branchFin->ensureHospitalityLedgerClient();
        $ledgerFile = FCPATH . 'modules/q4i_accounting/services/LedgerService.php';
        $p          = db_prefix();

        if ($accId > 0 && file_exists($ledgerFile) && $this->db->table_exists($p . 'q4i_acc_journals')) {
            require_once $ledgerFile;
            $loanLiabAcct = $this->branchFin->getAccountIdByCode($accId, '2200');
            $intExpAcct   = $this->branchFin->getAccountIdByCode($accId, '6060') ?: $this->branchFin->getAccountIdByCode($accId, '6030');
            $bankAcct     = $this->branchFin->getAccountIdByCode($accId, '1020') ?: $this->branchFin->getAccountIdByCode($accId, '1010');

            if ($loanLiabAcct && $bankAcct && $totalPay > 0) {
                $cc = 'HQ';
                if ((int) $loan->branch_id > 0) {
                    $br = $this->branchFin->getBranch((int) $loan->branch_id);
                    if ($br) {
                        $cc = $br->branch_code;
                    }
                }
                $lines = [
                    ['account_id' => $loanLiabAcct, 'debit' => $principalP, 'credit' => 0, 'memo' => "Principal Repayment ({$loan->lender_or_staff} M{$targetMonth})"],
                ];
                if ($interestP > 0 && $intExpAcct) {
                    $lines[] = ['account_id' => $intExpAcct, 'debit' => $interestP, 'credit' => 0, 'memo' => "Interest Expense ({$loan->lender_or_staff} M{$targetMonth})"];
                }
                $lines[] = ['account_id' => $bankAcct, 'debit' => 0, 'credit' => ($interestP > 0 && $intExpAcct) ? $totalPay : $principalP, 'memo' => 'Loan Installment Bank Outflow'];

                $ledger  = new LedgerService($this->db);
                $journal = $ledger->createJournal($accId, [
                    'entry_date'       => $step['due_date'],
                    'narration'        => "Loan Amortization M{$targetMonth}: {$loan->lender_or_staff}",
                    'reference'        => "LOAN-{$loan->id}-M{$targetMonth}",
                    'cost_center_code' => $cc,
                    'source_type'      => 'loan_amortization',
                    'source_id'        => (int) $loan->id,
                    'post_immediately' => true,
                ], $lines, $staffId);
                $journalId = (int) ($journal->id ?? 0);
            }
        }

        $schedule[$idx]['posted']        = true;
        $schedule[$idx]['gl_journal_id'] = $journalId;

        $newOut       = max(0.0, round((float) $loan->outstanding_principal - $principalP, 2));
        $newAccrued   = max((int) $loan->accrued_months, $targetMonth);
        $nextStatus   = ($newOut <= 0.01 || $newAccrued >= (int) $loan->tenor_months) ? 'paid_off' : 'active';

        $this->db->where('id', (int) $loan->id)->update($p . 'q4i_rest_loans', [
            'outstanding_principal' => number_format($newOut, 2, '.', ''),
            'accrued_months'        => $newAccrued,
            'status'                => $nextStatus,
            'schedule_json'         => json_encode($schedule),
        ]);

        return $this->getLoan($loan->id);
    }
}
