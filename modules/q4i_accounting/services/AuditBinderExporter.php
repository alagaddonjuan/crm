<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/SpreadsheetSupport.php';
require_once __DIR__ . '/LedgerService.php';
require_once __DIR__ . '/NtaTaxEngine.php';
require_once __DIR__ . '/AuditLogService.php';

/**
 * "Excel-In, Excel-Out" Live-Formula Workbook Generator & One-Click Audit Binder Packager.
 * Exports native Excel formulas (=SUM, variances, gross/net margins) and compiles complete
 * Audit Working Paper ZIP binders with hyperlinked source receipts and workpapers.
 */
class AuditBinderExporter
{
    /** @var object */
    protected $db;

    /** @var LedgerService */
    protected $ledger;

    /** @var NtaTaxEngine */
    protected $tax;

    /** @var AuditLogService */
    protected $audit;

    public function __construct($db = null)
    {
        if ($db) {
            $this->db = $db;
        } else {
            $CI = &get_instance();
            $this->db = $CI->db;
        }
        $this->ledger = new LedgerService($this->db);
        $this->tax    = new NtaTaxEngine($this->db);
        $this->audit  = new AuditLogService($this->db);
        if (!function_exists('q4i_accounting_upload_path')) {
            require_once dirname(__DIR__) . '/helpers/q4i_accounting_helper.php';
        }
    }

    /**
     * Generate a multi-tab Financial Reporting & Trial Balance .xlsx workbook with LIVE Excel formulas.
     *
     * @param int         $accClientId
     * @param string      $dateFrom
     * @param string      $dateTo
     * @param string|null $outputPath Optional destination path
     * @return string Absolute path to saved .xlsx file
     */
    public function exportLiveFormulaPackXlsx($accClientId, $dateFrom = '', $dateTo = '', $outputPath = null)
    {
        if (!SpreadsheetSupport::load()) {
            throw new \RuntimeException('PhpSpreadsheet library is required to generate live-formula Excel packs.');
        }

        $accClientId = (int) $accClientId;
        $p           = db_prefix();
        $client      = $this->db->where('id', $accClientId)->get($p . 'q4i_acc_clients')->row();
        $entityName  = $client ? $client->entity_name : ('Entity #' . $accClientId);
        $summary     = $this->ledger->getFinancialSummary($accClientId, $dateFrom, $dateTo);
        $tbRows      = $summary['trial_balance']['rows'] ?? [];
        $periodDesc  = ($dateFrom ?: 'Inception') . ' to ' . ($dateTo ?: date('Y-m-d'));

        $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $ss->getProperties()->setCreator('Q4I Accounting, Tax & Audit Suite')->setTitle($entityName . ' Financial Pack');

        // =====================================================================
        // TAB 1: TRIAL BALANCE (WITH LIVE =D-E AND =SUM FORMULAS)
        // =====================================================================
        $tbSheet = $ss->getActiveSheet();
        $tbSheet->setTitle('Trial Balance');
        $tbSheet->setCellValue('A1', $entityName . ' — Trial Balance (Base NGN)');
        $tbSheet->setCellValue('A2', 'Period: ' . $periodDesc . ' | Generated: ' . date('Y-m-d H:i'));
        $tbSheet->fromArray(['Account Code', 'Account Name', 'Account Type', 'Base Debit (NGN)', 'Base Credit (NGN)', 'Net Balance (Dr - Cr)'], null, 'A4');

        $rNum = 5;
        $startRow = $rNum;
        foreach ($tbRows as $row) {
            $tbSheet->setCellValue('A' . $rNum, $row->code);
            $tbSheet->setCellValue('B' . $rNum, $row->name);
            $tbSheet->setCellValue('C' . $rNum, strtoupper($row->account_type));
            $tbSheet->setCellValue('D' . $rNum, round((float) $row->debit, 2));
            $tbSheet->setCellValue('E' . $rNum, round((float) $row->credit, 2));
            $tbSheet->setCellValue('F' . $rNum, '=D' . $rNum . '-E' . $rNum);
            $rNum++;
        }
        $endRow = max($startRow, $rNum - 1);
        $totRow = $endRow + 1;
        $tbSheet->setCellValue('A' . $totRow, 'TOTALS');
        if (!empty($tbRows)) {
            $tbSheet->setCellValue('D' . $totRow, '=SUM(D' . $startRow . ':D' . $endRow . ')');
            $tbSheet->setCellValue('E' . $totRow, '=SUM(E' . $startRow . ':E' . $endRow . ')');
            $tbSheet->setCellValue('F' . $totRow, '=D' . $totRow . '-E' . $totRow);
        } else {
            $tbSheet->setCellValue('D' . $totRow, 0);
            $tbSheet->setCellValue('E' . $totRow, 0);
            $tbSheet->setCellValue('F' . $totRow, '=D' . $totRow . '-E' . $totRow);
        }
        foreach (range('A', 'F') as $col) {
            $tbSheet->getColumnDimension($col)->setAutoSize(true);
        }

        // =====================================================================
        // TAB 2: PROFIT OR LOSS (WITH LIVE SUBTOTAL & VARIANCE FORMULAS)
        // =====================================================================
        $plSheet = $ss->createSheet();
        $plSheet->setTitle('Profit & Loss');
        $plSheet->setCellValue('A1', $entityName . ' — Statement of Profit or Loss');
        $plSheet->setCellValue('A2', 'Period: ' . $periodDesc);
        $plSheet->fromArray(['Account Code', 'Account Description', 'Amount (NGN)'], null, 'A4');

        $pr = 5;
        $revStart = $pr;
        foreach ($tbRows as $row) {
            if ($row->account_type === 'revenue') {
                $plSheet->setCellValue('A' . $pr, $row->code);
                $plSheet->setCellValue('B' . $pr, $row->name);
                $plSheet->setCellValue('C' . $pr, round((float) $row->credit - (float) $row->debit, 2));
                $pr++;
            }
        }
        if ($pr === $revStart) {
            $plSheet->setCellValue('A' . $pr, '4000');
            $plSheet->setCellValue('B' . $pr, 'Revenue');
            $plSheet->setCellValue('C' . $pr, 0);
            $pr++;
        }
        $revTotRow = $pr;
        $plSheet->setCellValue('B' . $revTotRow, 'Total Revenue');
        $plSheet->setCellValue('C' . $revTotRow, '=SUM(C' . $revStart . ':C' . ($revTotRow - 1) . ')');
        $pr += 2;

        $cogsStart = $pr;
        foreach ($tbRows as $row) {
            if ($row->account_type === 'cogs') {
                $plSheet->setCellValue('A' . $pr, $row->code);
                $plSheet->setCellValue('B' . $pr, $row->name);
                $plSheet->setCellValue('C' . $pr, round((float) $row->debit - (float) $row->credit, 2));
                $pr++;
            }
        }
        if ($pr === $cogsStart) {
            $plSheet->setCellValue('A' . $pr, '5000');
            $plSheet->setCellValue('B' . $pr, 'Cost of Sales');
            $plSheet->setCellValue('C' . $pr, 0);
            $pr++;
        }
        $cogsTotRow = $pr;
        $plSheet->setCellValue('B' . $cogsTotRow, 'Total Cost of Sales');
        $plSheet->setCellValue('C' . $cogsTotRow, '=SUM(C' . $cogsStart . ':C' . ($cogsTotRow - 1) . ')');
        $pr++;

        $gpRow = $pr;
        $plSheet->setCellValue('B' . $gpRow, 'Gross Profit');
        $plSheet->setCellValue('C' . $gpRow, '=C' . $revTotRow . '-C' . $cogsTotRow);
        $pr += 2;

        $expStart = $pr;
        foreach ($tbRows as $row) {
            if ($row->account_type === 'expense') {
                $plSheet->setCellValue('A' . $pr, $row->code);
                $plSheet->setCellValue('B' . $pr, $row->name);
                $plSheet->setCellValue('C' . $pr, round((float) $row->debit - (float) $row->credit, 2));
                $pr++;
            }
        }
        if ($pr === $expStart) {
            $plSheet->setCellValue('A' . $pr, '6000');
            $plSheet->setCellValue('B' . $pr, 'Operating Expenses');
            $plSheet->setCellValue('C' . $pr, 0);
            $pr++;
        }
        $expTotRow = $pr;
        $plSheet->setCellValue('B' . $expTotRow, 'Total Operating Expenses');
        $plSheet->setCellValue('C' . $expTotRow, '=SUM(C' . $expStart . ':C' . ($expTotRow - 1) . ')');
        $pr++;

        $netProfRow = $pr;
        $plSheet->setCellValue('B' . $netProfRow, 'Net Operating Profit / (Loss)');
        $plSheet->setCellValue('C' . $netProfRow, '=C' . $gpRow . '-C' . $expTotRow);
        foreach (range('A', 'C') as $col) {
            $plSheet->getColumnDimension($col)->setAutoSize(true);
        }

        // =====================================================================
        // TAB 3: STATEMENT OF FINANCIAL POSITION (BALANCE SHEET)
        // =====================================================================
        $bsSheet = $ss->createSheet();
        $bsSheet->setTitle('Financial Position');
        $bsSheet->setCellValue('A1', $entityName . ' — Statement of Financial Position');
        $bsSheet->fromArray(['Code', 'Account Description', 'Balance (NGN)'], null, 'A3');

        $br = 4;
        $astStart = $br;
        foreach ($tbRows as $row) {
            if ($row->account_type === 'asset') {
                $bsSheet->setCellValue('A' . $br, $row->code);
                $bsSheet->setCellValue('B' . $br, $row->name);
                $bsSheet->setCellValue('C' . $br, round((float) $row->debit - (float) $row->credit, 2));
                $br++;
            }
        }
        if ($br === $astStart) {
            $bsSheet->setCellValue('A' . $br, '1000');
            $bsSheet->setCellValue('B' . $br, 'Assets');
            $bsSheet->setCellValue('C' . $br, 0);
            $br++;
        }
        $astTotRow = $br;
        $bsSheet->setCellValue('B' . $astTotRow, 'TOTAL ASSETS');
        $bsSheet->setCellValue('C' . $astTotRow, '=SUM(C' . $astStart . ':C' . ($astTotRow - 1) . ')');
        $br += 2;

        $leStart = $br;
        foreach ($tbRows as $row) {
            if (in_array($row->account_type, ['liability', 'equity'], true)) {
                $bsSheet->setCellValue('A' . $br, $row->code);
                $bsSheet->setCellValue('B' . $br, $row->name);
                $bsSheet->setCellValue('C' . $br, round((float) $row->credit - (float) $row->debit, 2));
                $br++;
            }
        }
        $bsSheet->setCellValue('A' . $br, '3999');
        $bsSheet->setCellValue('B' . $br, 'Current Period Net Profit / (Loss) (Linked)');
        $bsSheet->setCellValue('C' . $br, "='Profit & Loss'!C" . $netProfRow);
        $br++;
        $leTotRow = $br;
        $bsSheet->setCellValue('B' . $leTotRow, 'TOTAL LIABILITIES & EQUITY');
        $bsSheet->setCellValue('C' . $leTotRow, '=SUM(C' . $leStart . ':C' . ($leTotRow - 1) . ')');
        $br++;
        $bsSheet->setCellValue('B' . $br, 'Balance Sheet Variance Check (Assets - L&E)');
        $bsSheet->setCellValue('C' . $br, '=C' . $astTotRow . '-C' . $leTotRow);
        foreach (range('A', 'C') as $col) {
            $bsSheet->getColumnDimension($col)->setAutoSize(true);
        }

        // =====================================================================
        // TAB 4: 2026 NTA TAX SUMMARY
        // =====================================================================
        $taxSheet = $ss->createSheet();
        $taxSheet->setTitle('2026 NTA Tax Summary');
        $taxBaseline = $this->tax->extractBaselineFromGl($accClientId, $dateFrom, $dateTo);
        $ntaEval     = $this->tax->computeNta2026($taxBaseline);
        $taxSheet->setCellValue('A1', $entityName . ' — 2026 Nigeria Tax Act (NTA) Live Estimate');
        $taxSheet->fromArray([
            ['Metric', 'Value / Formula'],
            ['Turnover (Revenue)', $ntaEval['turnover']],
            ['Fixed Assets Gross Cost', $ntaEval['fixed_assets_value']],
            ['Assessable Profit (Estimate)', $ntaEval['assessable_profit']],
            ['NTA Small Company Status', $ntaEval['company_tier']],
            ['CIT Rate Applied (%)', $ntaEval['cit_rate_pct']],
            ['CIT Payable (Estimate)', '=B4*(B6/100)'],
            ['4% Unified Development Levy', $ntaEval['company_tier'] === 'nta_small_exempt' ? 0 : '=B4*0.04'],
            ['Output VAT (7.5%)', $ntaEval['output_vat']],
            ['Input VAT Recoverable', $ntaEval['input_vat']],
            ['Net VAT Payable / (Credit)', '=B9-B10'],
        ], null, 'A3');
        $taxSheet->getColumnDimension('A')->setAutoSize(true);
        $taxSheet->getColumnDimension('B')->setAutoSize(true);

        if ($outputPath === null) {
            $dir        = q4i_accounting_upload_path('exports');
            $outputPath = $dir . 'Financial_Pack_' . $accClientId . '_' . date('Ymd_His') . '.xlsx';
        }
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss);
        $writer->save($outputPath);
        $ss->disconnectWorksheets();
        unset($ss);
        return $outputPath;
    }

    /**
     * One-Click Audit Working Paper Binder (ZIP):
     * Bundles Live-Formula Financial Statements .xlsx, GL Detail CSV, Bank Rec Schedule,
     * 2026 Tax & TCC Vault Schedule, Immutable Audit Trail CSV, and Supporting Source Vouchers.
     *
     * @param int         $accClientId
     * @param string      $dateFrom
     * @param string      $dateTo
     * @param string|null $outputPath
     * @return string Absolute path to ZIP binder
     */
    public function exportAuditWorkingPaperBinderZip($accClientId, $dateFrom = '', $dateTo = '', $outputPath = null)
    {
        if (!class_exists('ZipArchive')) {
            throw new \RuntimeException('ZipArchive extension is required to compile the Audit Working Paper Binder.');
        }

        $accClientId = (int) $accClientId;
        $p           = db_prefix();
        $client      = $this->db->where('id', $accClientId)->get($p . 'q4i_acc_clients')->row();
        $entityName  = $client ? $client->entity_name : ('Entity_' . $accClientId);

        $dir       = q4i_accounting_upload_path('exports');
        $xlsxTemp  = $dir . 'binder_fin_' . $accClientId . '_' . uniqid() . '.xlsx';
        $this->exportLiveFormulaPackXlsx($accClientId, $dateFrom, $dateTo, $xlsxTemp);

        if ($outputPath === null) {
            $safeName   = preg_replace('/[^a-zA-Z0-9_-]/', '_', $entityName);
            $outputPath = $dir . 'Audit_Binder_' . $safeName . '_' . date('Ymd_His') . '.zip';
        }

        $zip = new \ZipArchive();
        if ($zip->open($outputPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($xlsxTemp);
            throw new \RuntimeException('Could not create Audit Binder ZIP archive.');
        }

        if (file_exists($xlsxTemp)) {
            $zip->addFile($xlsxTemp, '01_Financial_Statements_Live_Formulas.xlsx');
        }

        // 02_General_Ledger_Detail.csv
        $this->db->select('j.journal_no, j.entry_date, j.cost_center_code, j.review_stage, j.currency_code, j.fx_rate, a.code AS acct_code, a.name AS acct_name, jl.base_debit, jl.base_credit, jl.source_doc_id, jl.bank_txn_id, jl.memo');
        $this->db->from($p . 'q4i_acc_jlines AS jl');
        $this->db->join($p . 'q4i_acc_journals AS j', 'j.id = jl.journal_id', 'inner');
        $this->db->join($p . 'q4i_acc_accounts AS a', 'a.id = jl.account_id', 'left');
        $this->db->where('j.acc_client_id', $accClientId);
        if ($dateFrom !== '') { $this->db->where('j.entry_date >=', $dateFrom); }
        if ($dateTo !== '')   { $this->db->where('j.entry_date <=', $dateTo); }
        $glRows = $this->db->order_by('j.entry_date', 'ASC')->order_by('j.id', 'ASC')->get()->result();

        $glCsv = $this->rowsToCsvString(
            ['Journal No', 'Date', 'Cost Center', 'Stage', 'Currency', 'FX Rate', 'Acct Code', 'Account Name', 'Base Debit', 'Base Credit', 'OCR Source Doc ID', 'Bank Txn ID', 'Memo'],
            array_map(static function ($r) {
                return [$r->journal_no, $r->entry_date, $r->cost_center_code, $r->review_stage, $r->currency_code, $r->fx_rate, $r->acct_code, $r->acct_name, $r->base_debit, $r->base_credit, $r->source_doc_id, $r->bank_txn_id, $r->memo];
            }, $glRows)
        );
        $zip->addFromString('02_General_Ledger_Detail.csv', $glCsv);

        // 03_Bank_Reconciliation_Statement.csv
        $bankTxns = $this->db->where('acc_client_id', $accClientId)->order_by('txn_date', 'ASC')->get($p . 'q4i_acc_bank_txns')->result();
        $bankCsv  = $this->rowsToCsvString(
            ['Txn ID', 'Date', 'Reference', 'Narration', 'Money In', 'Money Out', 'Queue Status', 'Matched Journal ID', 'OCR Doc ID', 'Confidence %'],
            array_map(static function ($t) {
                return [$t->id, $t->txn_date, $t->reference, $t->narration, $t->money_in, $t->money_out, $t->rec_queue, $t->matched_journal_id, $t->matched_ocr_doc_id, $t->match_confidence];
            }, $bankTxns)
        );
        $zip->addFromString('03_Bank_Reconciliation_Statement.csv', $bankCsv);

        // 04_Tax_and_TCC_Vault.csv
        $taxComps = $this->db->where('acc_client_id', $accClientId)->order_by('id', 'DESC')->get($p . 'q4i_acc_tax_computations')->result();
        $taxCsv   = $this->rowsToCsvString(
            ['Worksheet', 'Period', 'Regime', 'Turnover', 'Profit', 'CIT Payable', 'Dev Levy / EDT', 'Net VAT', 'Total Liability'],
            array_map(static function ($w) {
                return [$w->worksheet_code, $w->period_label, $w->tax_regime ?? 'NTA_2026', $w->turnover, $w->assessable_profit, $w->cit_payable, ($w->dev_levy_payable ?? $w->edt_payable), $w->net_vat_payable, $w->total_tax_liability];
            }, $taxComps)
        );
        $zip->addFromString('04_2026_Tax_Schedules.csv', $taxCsv);

        // 05_Immutable_Audit_Trail.csv
        $logs    = $this->audit->getLogs($accClientId, [], 500);
        $logCsv  = $this->rowsToCsvString(
            ['Timestamp', 'Actor', 'IP Address', 'Table', 'Record ID', 'Action'],
            array_map(static function ($l) {
                return [$l->created_at, $l->actor_name, $l->ip_address, $l->entity_table, $l->entity_id, $l->action];
            }, $logs)
        );
        $zip->addFromString('05_Immutable_Audit_Trail.csv', $logCsv);

        // Include hyperlinked Supporting OCR Vouchers + PBC Audit Workpapers
        $manifest = ["Q4I AUDIT WORKING PAPER BINDER", "Entity: {$entityName}", "Generated: " . date('Y-m-d H:i:s'), "", "SUPPORTING SOURCE EVIDENCE:"];
        $ocrDocs  = $this->db->where('acc_client_id', $accClientId)->get($p . 'q4i_acc_ocr_docs')->result();
        foreach ($ocrDocs as $doc) {
            $abs = (strpos((string) $doc->file_path, ':') === 1 || strpos((string) $doc->file_path, '/') === 0)
                ? $doc->file_path
                : rtrim(str_replace('\\', '/', FCPATH), '/') . '/' . ltrim((string) $doc->file_path, '/');
            if (file_exists($abs)) {
                $zipName = 'Supporting_Vouchers/OCR_' . (int) $doc->id . '_' . basename($abs);
                $zip->addFile($abs, $zipName);
                $manifest[] = "- {$zipName} | Vendor: {$doc->vendor_name} | Total: {$doc->total_amount} | Journal ID: {$doc->posted_journal_id}";
            }
        }

        $wps = $this->db->where('acc_client_id', $accClientId)->get($p . 'q4i_acc_workpapers')->result();
        foreach ($wps as $wp) {
            if (!empty($wp->uploaded_file)) {
                $abs = q4i_accounting_upload_path('pbc') . $wp->uploaded_file;
                if (file_exists($abs)) {
                    $zipName = 'Workpapers_PBC/' . $wp->ref_code . '_' . basename($abs);
                    $zip->addFile($abs, $zipName);
                    $manifest[] = "- {$zipName} | Stage: {$wp->review_stage} | Signed: {$wp->partner_signed_by}";
                }
            }
        }

        $zip->addFromString('00_AUDIT_BINDER_INDEX.txt', implode("\n", $manifest));
        $zip->close();
        @unlink($xlsxTemp);

        $this->audit->record($accClientId, 'q4i_acc_advisory', $accClientId, 'export_audit_binder', null, ['file' => basename($outputPath)]);
        return $outputPath;
    }

    protected function rowsToCsvString(array $headers, array $rows)
    {
        $fh = fopen('php://temp', 'wb+');
        fputcsv($fh, $headers);
        foreach ($rows as $row) {
            fputcsv($fh, $row);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);
        return (string) $csv;
    }
}
