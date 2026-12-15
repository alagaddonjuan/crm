<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/AuditLogService.php';
require_once __DIR__ . '/SpreadsheetSupport.php';

/**
 * Zero-Template Smart Excel/CSV & Bank Statement Ingestion Engine.
 * Supports arbitrary client spreadsheet layouts, saved mapping profiles,
 * SHA-256 cryptographic deduplication, running-balance gap alerts,
 * rule-based auto-categorization, and async chunked cron execution for 50k+ rows.
 */
class ExcelIngestionService
{
    /** @var object */
    protected $db;

    /** @var AuditLogService */
    protected $audit;

    /** @var bool */
    protected static $phpspreadsheetLoaded = false;

    public function __construct($db = null)
    {
        if ($db) {
            $this->db = $db;
        } else {
            $CI = &get_instance();
            $this->db = $CI->db;
        }
        $this->audit = new AuditLogService($this->db);
    }

    /**
     * Load PhpSpreadsheet autoloader safely once.
     *
     * @return bool
     */
    protected function loadPhpSpreadsheet()
    {
        return SpreadsheetSupport::load();
    }

    /**
     * Read spreadsheet/CSV rows cleanly as a zero-indexed array of row arrays.
     *
     * @param string $filePath
     * @param int    $maxRows 0 = all rows
     * @return array
     */
    public function readRows($filePath, $maxRows = 0)
    {
        if (!file_exists($filePath) || !is_file($filePath)) {
            throw new \RuntimeException('Spreadsheet file not found or unreadable.');
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if ($ext === 'xlsx' && (!is_readable($filePath) || !$this->loadPhpSpreadsheet())) {
            return $this->readXlsxNative($filePath, $maxRows);
        }

        if ($ext === 'csv' || !$this->loadPhpSpreadsheet()) {
            $rows = [];
            if (($handle = fopen($filePath, 'rb')) !== false) {
                $bom = fread($handle, 3);
                if ($bom !== "\xEF\xBB\xBF") {
                    rewind($handle);
                }
                while (($data = fgetcsv($handle)) !== false) {
                    $rows[] = array_map(static function ($v) {
                        return trim((string) $v);
                    }, $data);
                    if ($maxRows > 0 && count($rows) >= $maxRows) {
                        break;
                    }
                }
                fclose($handle);
            }
            return $rows;
        }

        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
            if (method_exists($reader, 'setReadDataOnly')) {
                $reader->setReadDataOnly(true);
            }
            $spreadsheet = $reader->load($filePath);
        } catch (\Throwable $e) {
            if ($ext === 'xlsx') {
                return $this->readXlsxNative($filePath, $maxRows);
            }
            throw $e;
        }
        $sheet       = $spreadsheet->getActiveSheet();
        $rows        = [];
        foreach ($sheet->getRowIterator() as $rowIdx => $row) {
            $cellIter = $row->getCellIterator();
            $cellIter->setIterateOnlyExistingCells(false);
            $cells = [];
            foreach ($cellIter as $cell) {
                $val = $cell->getValue();
                if ($val !== null && \PhpOffice\PhpSpreadsheet\Shared\Date::isDateTime($cell)) {
                    try {
                        $val = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($val)->format('Y-m-d');
                    } catch (\Throwable $e) {
                    }
                }
                $cells[] = trim((string) $val);
            }
            $rows[] = $cells;
            if ($maxRows > 0 && count($rows) >= $maxRows) {
                break;
            }
        }
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        return $rows;
    }

    /**
     * Preview headers & sample rows for the Visual Column Mapper UI.
     *
     * @param string $filePath
     * @return array ['preview_rows', 'suggested_header_row', 'suggested_map']
     */
    public function inspectSpreadsheet($filePath)
    {
        $rows = $this->readRows($filePath, 15);
        $suggestedHeaderRow = 1;
        $bestScore = -1;

        foreach ($rows as $idx => $r) {
            $nonEmpty = array_filter($r, static function ($c) { return trim($c) !== ''; });
            $joined   = strtolower(implode(' ', $nonEmpty));
            $score    = count($nonEmpty);
            foreach (['date', 'narration', 'description', 'remark', 'debit', 'credit', 'amount', 'balance', 'reference'] as $kw) {
                if (strpos($joined, $kw) !== false) {
                    $score += 3;
                }
            }
            if ($score > $bestScore && count($nonEmpty) >= 3) {
                $bestScore = $score;
                $suggestedHeaderRow = $idx + 1;
            }
        }

        $hdrRow = $rows[$suggestedHeaderRow - 1] ?? ($rows[0] ?? []);
        return [
            'preview_rows'         => $rows,
            'suggested_header_row' => $suggestedHeaderRow,
            'suggested_map'        => $this->guessColumnMapping($hdrRow),
        ];
    }

    /**
     * Auto-guess common Nigerian bank & client statement header labels.
     *
     * @param array $headers
     * @return array
     */
    public function guessColumnMapping(array $headers)
    {
        $map = ['date' => -1, 'reference' => -1, 'narration' => -1, 'money_in' => -1, 'money_out' => -1, 'signed_amount' => -1, 'balance' => -1];
        foreach ($headers as $idx => $label) {
            $h = strtolower(trim((string) $label));
            if ($h === '') {
                continue;
            }
            if ($map['date'] < 0 && preg_match('/txn.*date|trans.*date|posting.*date|\bdate\b|value.*date/', $h)) {
                $map['date'] = $idx;
            } elseif ($map['reference'] < 0 && preg_match('/\bref\b|reference|cheque|doc.*no|teller/', $h)) {
                $map['reference'] = $idx;
            } elseif ($map['narration'] < 0 && preg_match('/narration|remarks|description|particular|details|memo/', $h)) {
                $map['narration'] = $idx;
            } elseif ($map['money_in'] < 0 && preg_match('/credit|deposit|money.*in|\bcr\b|lodgement|inflow/', $h)) {
                $map['money_in'] = $idx;
            } elseif ($map['money_out'] < 0 && preg_match('/debit|withdrawal|money.*out|\bdr\b|payment|outflow/', $h)) {
                $map['money_out'] = $idx;
            } elseif ($map['balance'] < 0 && preg_match('/balance|\bbal\b|running/', $h)) {
                $map['balance'] = $idx;
            } elseif ($map['signed_amount'] < 0 && preg_match('/amount|value|\bamt\b/', $h)) {
                $map['signed_amount'] = $idx;
            }
        }
        return $map;
    }

    public function getMappingProfiles($accClientId)
    {
        $tbl = db_prefix() . 'q4i_acc_map_profiles';
        return $this->db->where_in('acc_client_id', [0, (int) $accClientId])
            ->order_by('acc_client_id', 'DESC')
            ->order_by('profile_name', 'ASC')
            ->get($tbl)
            ->result();
    }

    public function saveMappingProfile($accClientId, array $data, $staffId = 0)
    {
        $name = trim((string) ($data['profile_name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Mapping profile name is required.');
        }
        $colMap = [
            'date'          => (int) ($data['col_date'] ?? -1),
            'reference'     => (int) ($data['col_reference'] ?? -1),
            'narration'     => (int) ($data['col_narration'] ?? -1),
            'money_in'      => (int) ($data['col_money_in'] ?? -1),
            'money_out'     => (int) ($data['col_money_out'] ?? -1),
            'signed_amount' => (int) ($data['col_signed_amount'] ?? -1),
            'balance'       => (int) ($data['col_balance'] ?? -1),
        ];
        if ($colMap['date'] < 0 || $colMap['narration'] < 0) {
            throw new \InvalidArgumentException('Date and Narration columns must both be mapped.');
        }

        if ($staffId <= 0 && function_exists('get_staff_user_id')) {
            $staffId = (int) get_staff_user_id();
        }
        $tbl = db_prefix() . 'q4i_acc_map_profiles';
        $row = [
            'acc_client_id'    => (int) $accClientId,
            'profile_name'     => substr($name, 0, 120),
            'header_row_index' => max(1, (int) ($data['header_row_index'] ?? 1)),
            'date_format'      => trim((string) ($data['date_format'] ?? 'auto')) ?: 'auto',
            'column_map_json'  => json_encode($colMap),
            'created_by'       => $staffId,
            'created_at'       => date('Y-m-d H:i:s'),
        ];

        $this->db->insert($tbl, $row);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get($tbl)->row();
    }

    /**
     * Queue a mapped bank/client spreadsheet import; executes immediately for small files
     * or finishes incrementally via CRM Cron for large (50k+ row) workbooks.
     *
     * @param int    $accClientId
     * @param int    $bankAccountId
     * @param int    $profileId
     * @param string $filePath
     * @param string $fileName
     * @param int    $staffId
     * @param int    $syncLimitRows
     * @return object
     */
    public function queueImport($accClientId, $bankAccountId, $profileId, $filePath, $fileName, $staffId = 0, $syncLimitRows = 1000)
    {
        $accClientId   = (int) $accClientId;
        $bankAccountId = (int) $bankAccountId;
        $profileId     = (int) $profileId;
        if ($accClientId <= 0 || $bankAccountId <= 0 || $profileId <= 0) {
            throw new \InvalidArgumentException('Client entity, Bank GL Account, and Mapping Profile are required.');
        }

        $p       = db_prefix();
        $profile = $this->db->where('id', $profileId)->get($p . 'q4i_acc_map_profiles')->row();
        if (!$profile) {
            throw new \RuntimeException('Selected mapping profile not found.');
        }
        $rows = $this->readRows($filePath);
        $dataRowCount = max(0, count($rows) - max(1, (int) $profile->header_row_index));

        if ($staffId <= 0 && function_exists('get_staff_user_id')) {
            $staffId = (int) get_staff_user_id();
        }
        $this->db->insert($p . 'q4i_acc_bank_imports', [
            'acc_client_id'     => $accClientId,
            'bank_account_id'   => $bankAccountId,
            'profile_id'        => $profileId,
            'file_name'         => substr((string) $fileName, 0, 255),
            'file_path'         => $filePath,
            'file_sha256'       => hash_file('sha256', $filePath) ?: sha1($filePath),
            'total_rows'        => $dataRowCount,
            'processed_rows'    => 0,
            'duplicate_rows'    => 0,
            'gap_warnings_json' => json_encode([]),
            'job_status'        => 'queued',
            'uploaded_by'       => $staffId,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
        $importId = (int) $this->db->insert_id();
        $this->audit->record($accClientId, 'q4i_acc_bank_imports', $importId, 'queue_import', null, [
            'file_name' => $fileName,
            'rows'      => $dataRowCount,
        ], $staffId);

        // Execute first chunk synchronously so typical files finish immediately
        return $this->processImportChunk($importId, $syncLimitRows);
    }

    /**
     * Process next chunk of rows for a queued/processing import (safe for cron & CLI).
     *
     * @param int $importId
     * @param int $chunkSize
     * @return object
     */
    public function processImportChunk($importId, $chunkSize = 1000)
    {
        $p      = db_prefix();
        $import = $this->db->where('id', (int) $importId)->get($p . 'q4i_acc_bank_imports')->row();
        if (!$import || in_array($import->job_status, ['completed', 'failed'], true)) {
            return $import;
        }

        $profile = $this->db->where('id', (int) $import->profile_id)->get($p . 'q4i_acc_map_profiles')->row();
        if (!$profile) {
            $this->db->where('id', (int) $import->id)->update($p . 'q4i_acc_bank_imports', [
                'job_status'    => 'failed',
                'error_message' => 'Mapping profile deleted before processing completed.',
            ]);
            return $this->db->where('id', (int) $import->id)->get($p . 'q4i_acc_bank_imports')->row();
        }

        $this->db->where('id', (int) $import->id)->update($p . 'q4i_acc_bank_imports', ['job_status' => 'processing']);

        $colMap    = json_decode((string) $profile->column_map_json, true) ?: [];
        $allRows   = $this->readRows($import->file_path);
        $hdrOffset = max(1, (int) $profile->header_row_index);
        $dataRows  = array_slice($allRows, $hdrOffset);
        $rules     = $this->getActiveRules((int) $import->acc_client_id);

        $startIdx  = (int) $import->processed_rows;
        $endIdx    = min(count($dataRows), $startIdx + max(1, (int) $chunkSize));
        $dups      = (int) $import->duplicate_rows;
        $gaps      = json_decode((string) $import->gap_warnings_json, true) ?: [];
        $seenCounts= [];
        $prevBal   = null;

        // Pre-seed occurrence counts across earlier chunks in the same file so split chunks hash identically
        for ($k = 0; $k < $startIdx; $k++) {
            $parsedPrev = $this->extractRow($dataRows[$k], $colMap, $profile->date_format);
            if ($parsedPrev) {
                $sigKey = $parsedPrev['date'] . '|' . $parsedPrev['reference'] . '|' . $parsedPrev['narration'] . '|' . $parsedPrev['money_in'] . '|' . $parsedPrev['money_out'];
                $seenCounts[$sigKey] = ($seenCounts[$sigKey] ?? 0) + 1;
                if ($parsedPrev['balance'] !== null) {
                    $prevBal = (float) $parsedPrev['balance'];
                }
            }
        }

        for ($i = $startIdx; $i < $endIdx; $i++) {
            $parsed = $this->extractRow($dataRows[$i], $colMap, $profile->date_format);
            if (!$parsed) {
                continue;
            }

            // Detect running-balance continuity discontinuities (> 5 kobo tolerance)
            if ($prevBal !== null && $parsed['balance'] !== null) {
                $expected = round($prevBal + (float) $parsed['money_in'] - (float) $parsed['money_out'], 2);
                $actual   = round((float) $parsed['balance'], 2);
                if (abs($expected - $actual) > 0.05) {
                    $gaps[] = [
                        'row_number'       => $hdrOffset + $i + 1,
                        'txn_date'         => $parsed['date'],
                        'expected_balance' => $expected,
                        'actual_balance'   => $actual,
                        'narration'        => substr($parsed['narration'], 0, 80),
                    ];
                }
            }
            if ($parsed['balance'] !== null) {
                $prevBal = (float) $parsed['balance'];
            }

            $sigKey = $parsed['date'] . '|' . $parsed['reference'] . '|' . $parsed['narration'] . '|' . $parsed['money_in'] . '|' . $parsed['money_out'];
            $occ    = ($seenCounts[$sigKey] ?? 0) + 1;
            $seenCounts[$sigKey] = $occ;
            $rowSha = hash('sha256', (int) $import->bank_account_id . '|' . $sigKey . '|#' . $occ);

            $dupExists = $this->db->select('id')
                ->where('bank_account_id', (int) $import->bank_account_id)
                ->where('row_sha256', $rowSha)
                ->get($p . 'q4i_acc_bank_txns')
                ->row();
            if ($dupExists) {
                $dups++;
                continue;
            }

            $ruleMatch = $this->matchRule($parsed['narration'], (float) $parsed['money_in'], (float) $parsed['money_out'], $rules);
            $this->db->insert($p . 'q4i_acc_bank_txns', [
                'import_id'            => (int) $import->id,
                'acc_client_id'        => (int) $import->acc_client_id,
                'bank_account_id'      => (int) $import->bank_account_id,
                'txn_date'             => $parsed['date'],
                'reference'            => $parsed['reference'] !== '' ? substr($parsed['reference'], 0, 120) : null,
                'narration'            => substr($parsed['narration'], 0, 500),
                'money_in'             => $parsed['money_in'],
                'money_out'            => $parsed['money_out'],
                'running_balance'      => $parsed['balance'],
                'row_sha256'           => $rowSha,
                'rec_queue'            => $ruleMatch ? 'amber_suggested' : 'red_unmatched',
                'suggested_account_id' => $ruleMatch ? (int) $ruleMatch->target_account_id : 0,
                'match_confidence'     => $ruleMatch ? 75.00 : 0.00,
            ]);
            if ($ruleMatch) {
                $this->db->query("UPDATE `{$p}q4i_acc_rec_rules` SET `hit_count` = `hit_count` + 1 WHERE `id` = ?", [(int) $ruleMatch->id]);
            }
        }

        $done      = ($endIdx >= count($dataRows));
        $newStatus = $done ? 'completed' : 'processing';
        $this->db->where('id', (int) $import->id)->update($p . 'q4i_acc_bank_imports', [
            'processed_rows'    => $endIdx,
            'duplicate_rows'    => $dups,
            'gap_warnings_json' => json_encode(array_slice($gaps, 0, 100)),
            'job_status'        => $newStatus,
        ]);

        if ($done && file_exists(__DIR__ . '/ReconciliationService.php')) {
            require_once __DIR__ . '/ReconciliationService.php';
            (new ReconciliationService($this->db))->runThreeWayMatch((int) $import->acc_client_id, (int) $import->bank_account_id);
        }

        return $this->db->where('id', (int) $import->id)->get($p . 'q4i_acc_bank_imports')->row();
    }

    /**
     * Process any queued/processing large Excel imports safely during CRM Cron runs.
     *
     * @return int Processed import jobs count
     */
    public function processCronQueue()
    {
        $p    = db_prefix();
        $jobs = $this->db->where_in('job_status', ['queued', 'processing'])
            ->order_by('id', 'ASC')
            ->limit(3)
            ->get($p . 'q4i_acc_bank_imports')
            ->result();
        $count = 0;
        foreach ($jobs as $job) {
            $this->processImportChunk((int) $job->id, 1500);
            $count++;
        }
        return $count;
    }

    protected function extractRow(array $row, array $map, $dateFormat = 'auto')
    {
        $rawDate = trim((string) ($row[$map['date'] ?? -1] ?? ''));
        $narr    = trim((string) ($row[$map['narration'] ?? -1] ?? ''));
        if ($rawDate === '' && $narr === '') {
            return null;
        }
        $dateIso = $this->parseDateString($rawDate, $dateFormat);
        if (!$dateIso || $narr === '') {
            return null;
        }

        $ref   = ($map['reference'] ?? -1) >= 0 ? trim((string) ($row[$map['reference']] ?? '')) : '';
        $in    = ($map['money_in'] ?? -1) >= 0 ? max(0.0, $this->parseAmount($row[$map['money_in']] ?? '')) : 0.0;
        $out   = ($map['money_out'] ?? -1) >= 0 ? max(0.0, $this->parseAmount($row[$map['money_out']] ?? '')) : 0.0;
        $signedIdx = (int) ($map['signed_amount'] ?? -1);
        if ($in == 0.0 && $out == 0.0 && $signedIdx >= 0) {
            $signed = $this->parseAmount($row[$signedIdx] ?? '');
            if ($signed >= 0) {
                $in = $signed;
            } else {
                $out = abs($signed);
            }
        }
        if ($in <= 0.0 && $out <= 0.0) {
            return null;
        }

        $bal = ($map['balance'] ?? -1) >= 0 && trim((string) ($row[$map['balance']] ?? '')) !== ''
            ? number_format($this->parseAmount($row[$map['balance']]), 4, '.', '')
            : null;

        return [
            'date'      => $dateIso,
            'reference' => $ref,
            'narration' => $narr,
            'money_in'  => number_format(round($in, 4), 4, '.', ''),
            'money_out' => number_format(round($out, 4), 4, '.', ''),
            'balance'   => $bal,
        ];
    }

    public function parseAmount($raw)
    {
        $s = trim((string) $raw);
        if ($s === '' || $s === '-') {
            return 0.0;
        }
        $neg = false;
        if (preg_match('/^\((.+)\)$/', $s, $m)) {
            $neg = true;
            $s   = $m[1];
        }
        $clean = preg_replace('/[^0-9.\-]/', '', $s);
        $num   = is_numeric($clean) ? (float) $clean : 0.0;
        return $neg ? -abs($num) : $num;
    }

    public function parseDateString($raw, $format = 'auto')
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }
        if ($format !== 'auto' && $format !== '') {
            $dt = \DateTime::createFromFormat('!' . $format, $raw);
            if ($dt && $dt->format($format) === $raw) {
                return $dt->format('Y-m-d');
            }
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $raw)) {
            return substr($raw, 0, 10);
        }
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})/', $raw, $m)) {
            $day   = (int) $m[1];
            $month = (int) $m[2];
            $year  = (int) $m[3];
            if ($year < 100) {
                $year += 2000;
            }
            if ($month > 12 && $day <= 12) {
                [$day, $month] = [$month, $day];
            }
            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }
        $ts = strtotime($raw);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    public function getActiveRules($accClientId)
    {
        return $this->db->where_in('acc_client_id', [0, (int) $accClientId])
            ->where('is_active', 1)
            ->order_by('acc_client_id', 'DESC')
            ->order_by('hit_count', 'DESC')
            ->get(db_prefix() . 'q4i_acc_rec_rules')
            ->result();
    }

    public function saveRule($accClientId, $pattern, $targetAccountId, $direction = 'both', $taxCode = '')
    {
        $pattern = trim((string) $pattern);
        if ($pattern === '' || (int) $targetAccountId <= 0) {
            throw new \InvalidArgumentException('Pattern keyword and target COA account are required.');
        }
        $tbl = db_prefix() . 'q4i_acc_rec_rules';
        $this->db->insert($tbl, [
            'acc_client_id'     => (int) $accClientId,
            'pattern'           => substr($pattern, 0, 180),
            'match_type'        => 'contains',
            'direction'         => in_array($direction, ['in', 'out', 'both'], true) ? $direction : 'both',
            'target_account_id' => (int) $targetAccountId,
            'tax_code'          => $taxCode !== '' ? $taxCode : null,
            'hit_count'         => 1,
            'is_active'         => 1,
        ]);
        return (int) $this->db->insert_id();
    }

    protected function matchRule($narration, $moneyIn, $moneyOut, array $rules)
    {
        $dir = ($moneyIn > 0) ? 'in' : 'out';
        foreach ($rules as $rule) {
            if ($rule->direction !== 'both' && $rule->direction !== $dir) {
                continue;
            }
            if ($rule->match_type === 'exact' && strcasecmp($narration, $rule->pattern) === 0) {
                return $rule;
            }
            if ($rule->match_type === 'regex' && @preg_match('/' . $rule->pattern . '/i', $narration) === 1) {
                return $rule;
            }
            if (stripos($narration, $rule->pattern) !== false) {
                return $rule;
            }
        }
        return null;
    }

    public function getImports($accClientId, $limit = 30)
    {
        return $this->db->where('acc_client_id', (int) $accClientId)
            ->order_by('id', 'DESC')
            ->limit($limit)
            ->get(db_prefix() . 'q4i_acc_bank_imports')
            ->result();
    }

    /**
     * Native ZipArchive + SimpleXML reader for .xlsx workbooks (resilient even when OS ACL makes is_readable() return false).
     *
     * @param string $filePath
     * @param int    $maxRows
     * @return array
     */
    protected function readXlsxNative($filePath, $maxRows = 0)
    {
        if (!class_exists('ZipArchive')) {
            throw new \RuntimeException('ZipArchive extension is required to read .xlsx workbooks.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \RuntimeException('Unable to open .xlsx archive.');
        }

        $sharedStrings = [];
        $ssXml         = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $sx = @simplexml_load_string($ssXml);
            if ($sx && isset($sx->si)) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) ($run->t ?? '');
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheetXml === false) {
            return [];
        }

        $ws = @simplexml_load_string($sheetXml);
        if (!$ws || !isset($ws->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($ws->sheetData->row as $rowNode) {
            $cells  = [];
            $maxCol = -1;
            foreach ($rowNode->c as $c) {
                $ref    = (string) ($c['r'] ?? '');
                $colIdx = preg_match('/^([A-Z]+)/i', $ref, $cm) ? $this->colLettersToIndex($cm[1]) : (count($cells));
                $type   = (string) ($c['t'] ?? '');
                if ($type === 's') {
                    $idx = (int) ((string) $c->v);
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($c->is->t ?? '');
                } else {
                    $val = (string) ($c->v ?? '');
                }
                $cells[$colIdx] = trim($val);
                if ($colIdx > $maxCol) {
                    $maxCol = $colIdx;
                }
            }
            $rowArr = [];
            for ($cIdx = 0; $cIdx <= $maxCol; $cIdx++) {
                $rowArr[] = $cells[$cIdx] ?? '';
            }
            $rows[] = $rowArr;
            if ($maxRows > 0 && count($rows) >= $maxRows) {
                break;
            }
        }
        return $rows;
    }

    protected function colLettersToIndex($letters)
    {
        $letters = strtoupper($letters);
        $idx     = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $idx = $idx * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $idx - 1);
    }
}
