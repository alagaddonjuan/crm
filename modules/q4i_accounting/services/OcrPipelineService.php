<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/AiWalletService.php';
require_once __DIR__ . '/AuditLogService.php';
require_once __DIR__ . '/LedgerService.php';

/**
 * AI-Powered Receipt, Invoice & Voucher OCR Pipeline.
 * Supports multi-file web upload, mobile camera scan, and CRM Mailbox forwarding ingestion,
 * wired into Hybrid BYOK / Prepaid AI Credits and Split-Screen Journal Verification.
 */
class OcrPipelineService
{
    /** @var object */
    protected $CI;

    /** @var object */
    protected $db;

    /** @var AiWalletService */
    protected $wallet;

    /** @var AuditLogService */
    protected $audit;

    /** @var callable|null */
    protected $httpTransport;

    public function __construct($CI = null, ?callable $httpTransport = null)
    {
        $this->CI            = $CI ?: get_instance();
        $this->db            = $this->CI->db;
        $this->wallet        = new AiWalletService($this->CI);
        $this->audit         = new AuditLogService($this->db);
        $this->httpTransport = $httpTransport;
        if (!function_exists('q4i_accounting_upload_path')) {
            require_once dirname(__DIR__) . '/helpers/q4i_accounting_helper.php';
        }
    }

    /**
     * Enqueue a receipt, invoice, or voucher document into the client's OCR workspace.
     *
     * @param int    $accClientId
     * @param string $filePath
     * @param string $mimeType
     * @param string $channel upload | camera | email_forward | portal
     * @param int    $mailboxId
     * @return object
     */
    public function enqueueDocument($accClientId, $filePath, $mimeType = '', $channel = 'upload', $mailboxId = 0)
    {
        $accClientId = (int) $accClientId;
        if ($accClientId <= 0 || !file_exists($filePath)) {
            throw new \InvalidArgumentException('Valid client entity and existing document file are required.');
        }

        if ($mimeType === '') {
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            $mimeMap = [
                'pdf'  => 'application/pdf',
                'png'  => 'image/png',
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'webp' => 'image/webp',
            ];
            $mimeType = $mimeMap[$ext] ?? 'application/octet-stream';
        }

        $sha256 = hash_file('sha256', $filePath) ?: sha1($filePath . microtime());
        $p      = db_prefix();
        $dup    = $this->db->where('acc_client_id', $accClientId)
            ->where('file_sha256', $sha256)
            ->get($p . 'q4i_acc_ocr_docs')
            ->row();
        if ($dup) {
            return $dup;
        }

        // Persist relative path beneath FCPATH when inside uploads folder
        $normFcp  = str_replace('\\', '/', FCPATH);
        $normPath = str_replace('\\', '/', $filePath);
        $stored   = str_ireplace($normFcp, '', $normPath);

        $this->db->insert($p . 'q4i_acc_ocr_docs', [
            'acc_client_id'  => $accClientId,
            'source_channel' => substr(trim((string) $channel), 0, 30) ?: 'upload',
            'mailbox_id'     => (int) $mailboxId,
            'file_path'      => substr($stored, 0, 255),
            'mime_type'      => substr($mimeType, 0, 80),
            'file_sha256'    => $sha256,
            'ocr_status'     => 'queued',
            'currency_code'  => 'NGN',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $id  = (int) $this->db->insert_id();
        $doc = $this->db->where('id', $id)->get($p . 'q4i_acc_ocr_docs')->row();
        $this->audit->record($accClientId, 'q4i_acc_ocr_docs', $id, 'enqueue_ocr', null, $doc);
        return $doc;
    }

    /**
     * Extract structured accounting fields using Gemini Vision or OpenAI Vision
     * via the hybrid BYOK / Prepaid Credit Wallet.
     *
     * @param int $docId
     * @return object
     */
    public function extractWithAi($docId)
    {
        $p   = db_prefix();
        $doc = $this->db->where('id', (int) $docId)->get($p . 'q4i_acc_ocr_docs')->row();
        if (!$doc) {
            throw new \RuntimeException('OCR document not found.');
        }

        $absPath = $this->resolveAbsPath($doc->file_path);
        if (!file_exists($absPath)) {
            throw new \RuntimeException('Source receipt file missing on disk.');
        }

        $exec = $this->wallet->resolveExecutionConfig(1.00);
        if (empty($exec['api_key'])) {
            throw new \RuntimeException('No Gemini or OpenAI API key configured (neither Master key nor Client BYOK key).');
        }

        $bytes   = file_get_contents($absPath);
        $b64     = base64_encode($bytes);
        $prompt  = $this->buildOcrPrompt();
        $rawResp = ($exec['provider'] === 'openai')
            ? $this->callOpenAiVision($exec['api_key'], $doc->mime_type, $b64, $prompt)
            : $this->callGeminiVision($exec['api_key'], $doc->mime_type, $b64, $prompt);

        $parsed   = $this->parseAiJson($rawResp['text']);
        $sub      = round(max(0.0, (float) ($parsed['subtotal'] ?? 0)), 4);
        $vat      = round(max(0.0, (float) ($parsed['vat_amount'] ?? 0)), 4);
        $wht      = round(max(0.0, (float) ($parsed['wht_amount'] ?? 0)), 4);
        $tot      = round(max(0.0, (float) ($parsed['total_amount'] ?? 0)), 4);
        if ($tot <= 0.0 && ($sub > 0.0 || $vat > 0.0)) {
            $tot = round($sub + $vat, 4);
        }
        if ($sub <= 0.0 && $tot > 0.0) {
            $sub = round(max(0.0, $tot - $vat), 4);
        }

        $docDate = trim((string) ($parsed['doc_date'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $docDate)) {
            $ts      = $docDate !== '' ? strtotime($docDate) : false;
            $docDate = $ts !== false ? date('Y-m-d', $ts) : date('Y-m-d');
        }

        $conf = is_array($parsed['confidence'] ?? null) ? $parsed['confidence'] : [];
        $update = [
            'ocr_status'      => 'extracted',
            'vendor_name'     => substr(trim((string) ($parsed['vendor_name'] ?? 'Unknown Vendor')), 0, 180),
            'vendor_tin'      => substr(trim((string) ($parsed['vendor_tin'] ?? '')), 0, 60) ?: null,
            'invoice_number'  => substr(trim((string) ($parsed['invoice_number'] ?? '')), 0, 80) ?: null,
            'doc_date'        => $docDate,
            'currency_code'   => strtoupper(substr(trim((string) ($parsed['currency_code'] ?? 'NGN')), 0, 3)) ?: 'NGN',
            'subtotal'        => number_format($sub, 4, '.', ''),
            'vat_amount'      => number_format($vat, 4, '.', ''),
            'wht_amount'      => number_format($wht, 4, '.', ''),
            'total_amount'    => number_format($tot, 4, '.', ''),
            'raw_ai_json'     => json_encode($parsed, JSON_UNESCAPED_UNICODE),
            'confidence_json' => json_encode($conf, JSON_UNESCAPED_UNICODE),
        ];

        $this->db->where('id', (int) $doc->id)->update($p . 'q4i_acc_ocr_docs', $update);

        // Debit credit or log zero-cost BYOK usage after successful AI parse
        $this->wallet->debitCredits(
            'q4i_accounting',
            'receipt_ocr',
            1.00,
            (int) ($rawResp['tokens_in'] ?? 0),
            (int) ($rawResp['tokens_out'] ?? 0),
            'OCR-DOC-' . (int) $doc->id
        );

        return $this->db->where('id', (int) $doc->id)->get($p . 'q4i_acc_ocr_docs')->row();
    }

    /**
     * Save verified OCR fields and post a balanced double-entry journal linked permanently to source_doc_id.
     *
     * @param int   $docId
     * @param array $fields ['vendor_name', 'vendor_tin', 'invoice_number', 'doc_date', 'currency_code', 'fx_rate', 'cost_center_code', 'expense_account_id', 'vat_account_id', 'wht_account_id', 'credit_account_id', 'subtotal', 'vat_amount', 'wht_amount', 'total_amount', 'review_stage']
     * @param int   $staffId
     * @return array ['doc' => object, 'journal' => object]
     */
    public function verifyAndPostVoucher($docId, array $fields, $staffId = 0)
    {
        $p   = db_prefix();
        $doc = $this->db->where('id', (int) $docId)->get($p . 'q4i_acc_ocr_docs')->row();
        if (!$doc) {
            throw new \RuntimeException('OCR document not found.');
        }

        $expenseAcctId = (int) ($fields['expense_account_id'] ?? 0);
        $creditAcctId  = (int) ($fields['credit_account_id'] ?? 0);
        $vatAcctId     = (int) ($fields['vat_account_id'] ?? 0);
        $whtAcctId     = (int) ($fields['wht_account_id'] ?? 0);

        if ($expenseAcctId <= 0 || $creditAcctId <= 0) {
            throw new \InvalidArgumentException('Debit (Expense/Asset) and Credit (Bank/Cash/Payable) accounts are required.');
        }

        $sub = round(max(0.0, (float) ($fields['subtotal'] ?? $doc->subtotal)), 4);
        $vat = round(max(0.0, (float) ($fields['vat_amount'] ?? $doc->vat_amount)), 4);
        $wht = round(max(0.0, (float) ($fields['wht_amount'] ?? $doc->wht_amount)), 4);
        $tot = round(max(0.0, (float) ($fields['total_amount'] ?? $doc->total_amount)), 4);

        if ($tot <= 0.0 && ($sub + $vat) > 0.0) {
            $tot = round($sub + $vat, 4);
        }
        if ($sub <= 0.0 && $tot > 0.0) {
            $sub = round(max(0.0, $tot - $vat), 4);
        }

        $vendorName = trim((string) ($fields['vendor_name'] ?? $doc->vendor_name ?: 'Verified Supplier'));
        $docDate    = substr((string) ($fields['doc_date'] ?? $doc->doc_date ?: date('Y-m-d')), 0, 10);
        $invNo      = trim((string) ($fields['invoice_number'] ?? $doc->invoice_number));

        $lines = [];
        if ($vat > 0.0 && $vatAcctId > 0) {
            $lines[] = [
                'account_id'    => $expenseAcctId,
                'debit'         => $sub,
                'credit'        => 0,
                'source_doc_id' => (int) $doc->id,
                'memo'          => $vendorName . ($invNo ? " ({$invNo})" : ''),
            ];
            $lines[] = [
                'account_id'    => $vatAcctId,
                'debit'         => $vat,
                'credit'        => 0,
                'tax_code'      => 'VAT_INPUT',
                'source_doc_id' => (int) $doc->id,
                'memo'          => 'Input VAT — ' . $vendorName,
            ];
            $grossDr = round($sub + $vat, 4);
        } else {
            $grossDr = round(($sub + $vat) > 0 ? ($sub + $vat) : $tot, 4);
            $lines[] = [
                'account_id'    => $expenseAcctId,
                'debit'         => $grossDr,
                'credit'        => 0,
                'source_doc_id' => (int) $doc->id,
                'memo'          => $vendorName . ($invNo ? " ({$invNo})" : ''),
            ];
        }

        if ($wht > 0.0 && $whtAcctId > 0 && $wht < $grossDr) {
            $lines[] = [
                'account_id'    => $whtAcctId,
                'debit'         => 0,
                'credit'        => $wht,
                'tax_code'      => 'WHT_PAYABLE',
                'source_doc_id' => (int) $doc->id,
                'memo'          => 'WHT Withheld — ' . $vendorName,
            ];
            $netCr = round($grossDr - $wht, 4);
        } else {
            $netCr = $grossDr;
        }

        $lines[] = [
            'account_id'    => $creditAcctId,
            'debit'         => 0,
            'credit'        => $netCr,
            'source_doc_id' => (int) $doc->id,
            'memo'          => 'Settlement — ' . $vendorName,
        ];

        $ledger = new LedgerService($this->db);
        $header = [
            'entry_date'       => $docDate,
            'narration'        => 'OCR Voucher: ' . $vendorName . ($invNo ? ' #' . $invNo : ''),
            'reference'        => $invNo ?: ('OCR-' . (int) $doc->id),
            'cost_center_code' => $fields['cost_center_code'] ?? 'HQ',
            'currency_code'    => $fields['currency_code'] ?? $doc->currency_code ?: 'NGN',
            'fx_rate'          => (float) ($fields['fx_rate'] ?? 1.0),
            'source_type'      => 'ocr_voucher',
            'source_id'        => (int) $doc->id,
            'review_stage'     => $fields['review_stage'] ?? 'posted',
            'post_immediately' => empty($fields['review_stage']) || $fields['review_stage'] === 'posted',
        ];

        $journal = $ledger->createJournal((int) $doc->acc_client_id, $header, $lines, $staffId);
        if ($staffId <= 0 && function_exists('get_staff_user_id')) {
            $staffId = (int) get_staff_user_id();
        }

        $this->db->where('id', (int) $doc->id)->update($p . 'q4i_acc_ocr_docs', [
            'ocr_status'        => 'posted',
            'vendor_name'       => substr($vendorName, 0, 180),
            'vendor_tin'        => substr(trim((string) ($fields['vendor_tin'] ?? $doc->vendor_tin)), 0, 60) ?: null,
            'invoice_number'    => substr($invNo, 0, 80) ?: null,
            'doc_date'          => $docDate,
            'subtotal'          => number_format($sub, 4, '.', ''),
            'vat_amount'        => number_format($vat, 4, '.', ''),
            'wht_amount'        => number_format($wht, 4, '.', ''),
            'total_amount'      => number_format($grossDr, 4, '.', ''),
            'posted_journal_id' => (int) $journal->id,
            'verified_by'       => $staffId,
        ]);

        return [
            'doc'     => $this->db->where('id', (int) $doc->id)->get($p . 'q4i_acc_ocr_docs')->row(),
            'journal' => $journal,
        ];
    }

    /**
     * Ingest receipt/invoice attachments forwarded into CRM Mailbox matching client entity codes/emails.
     *
     * @param int $accClientId Optional filter (0 = scan all clients)
     * @param int $limit
     * @return int Count of newly queued OCR documents
     */
    public function ingestFromMailbox($accClientId = 0, $limit = 20)
    {
        $p = db_prefix();
        if (!$this->db->table_exists($p . 'mail_inbox') || !$this->db->table_exists($p . 'mail_attachment')) {
            return 0;
        }

        if ((int) $accClientId > 0) {
            $this->db->where('id', (int) $accClientId);
        }
        $clients = $this->db->get($p . 'q4i_acc_clients')->result();
        if (empty($clients)) {
            return 0;
        }

        $this->db->select('a.id AS att_id, a.mail_id, a.file_name, m.subject, m.from_email, m.to');
        $this->db->from($p . 'mail_attachment AS a');
        $this->db->join($p . 'mail_inbox AS m', 'm.id = a.mail_id', 'inner');
        $this->db->where('a.type', 'inbox');
        $rows = $this->db->order_by('a.id', 'DESC')->limit($limit)->get()->result();

        $queued    = 0;
        $ocrDir    = q4i_accounting_upload_path('ocr');
        $mboxRoot  = defined('MAILBOX_MODULE_UPLOAD_FOLDER')
            ? rtrim(MAILBOX_MODULE_UPLOAD_FOLDER, '/\\') . '/inbox/'
            : FCPATH . 'modules/mailbox/uploads/inbox/';

        foreach ($rows as $row) {
            $ext = strtolower(pathinfo((string) $row->file_name, PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf', 'png', 'jpg', 'jpeg', 'webp'], true)) {
                continue;
            }
            $srcPath = $mboxRoot . (int) $row->mail_id . '/' . $row->file_name;
            if (!file_exists($srcPath)) {
                continue;
            }

            $matchedClient = null;
            $haystack = strtolower((string) $row->subject . ' ' . (string) $row->to . ' ' . (string) $row->from_email);
            foreach ($clients as $cl) {
                $codeMatch  = !empty($cl->entity_code) && stripos($haystack, strtolower($cl->entity_code)) !== false;
                $emailMatch = !empty($cl->email) && stripos((string) $row->from_email, strtolower($cl->email)) !== false;
                if ($codeMatch || $emailMatch) {
                    $matchedClient = $cl;
                    break;
                }
            }
            if (!$matchedClient) {
                continue;
            }

            $destFile = $ocrDir . 'mbox_' . (int) $row->mail_id . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $row->file_name);
            if (!file_exists($destFile)) {
                @copy($srcPath, $destFile);
            }
            if (file_exists($destFile)) {
                $before = $this->db->select('id')->where('mailbox_id', (int) $row->mail_id)->where('file_sha256', hash_file('sha256', $destFile))->get($p . 'q4i_acc_ocr_docs')->row();
                if (!$before) {
                    $this->enqueueDocument((int) $matchedClient->id, $destFile, '', 'email_forward', (int) $row->mail_id);
                    $queued++;
                }
            }
        }
        return $queued;
    }

    public function getDocuments($accClientId, $status = '', $limit = 100)
    {
        $tbl = db_prefix() . 'q4i_acc_ocr_docs';
        $this->db->where('acc_client_id', (int) $accClientId);
        if ($status !== '') {
            $this->db->where('ocr_status', $status);
        }
        return $this->db->order_by('id', 'DESC')->limit($limit)->get($tbl)->result();
    }

    public function getDocument($docId)
    {
        return $this->db->where('id', (int) $docId)->get(db_prefix() . 'q4i_acc_ocr_docs')->row();
    }

    public function resolveAbsPath($storedPath)
    {
        $p = trim((string) $storedPath);
        if (strpos($p, ':') === 1 || strpos($p, '/') === 0) {
            return $p;
        }
        return rtrim(str_replace('\\', '/', FCPATH), '/') . '/' . ltrim($p, '/');
    }

    protected function buildOcrPrompt()
    {
        return 'Extract structured accounting fields from this receipt/invoice as strict JSON with keys: '
            . '{"vendor_name":string,"vendor_tin":string|null,"invoice_number":string|null,'
            . '"doc_date":"YYYY-MM-DD","currency_code":"NGN|USD|GBP|EUR",'
            . '"subtotal":number,"vat_amount":number,"wht_amount":number,"total_amount":number,'
            . '"suggested_coa_code":string,"confidence":{"vendor_name":0-1,"doc_date":0-1,"total_amount":0-1,"vat_amount":0-1}}. Return JSON only.';
    }

    protected function callGeminiVision($apiKey, $mimeType, $base64Data, $prompt)
    {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . urlencode($apiKey);
        $payload = [
            'contents' => [[
                'parts' => [
                    ['text' => $prompt],
                    ['inline_data' => ['mime_type' => $mimeType, 'data' => $base64Data]],
                ],
            ]],
            'generationConfig' => ['temperature' => 0.1, 'responseMimeType' => 'application/json'],
        ];
        $res = $this->postJson($url, ['Content-Type: application/json'], $payload);
        $text = (string) ($res['candidates'][0]['content']['parts'][0]['text'] ?? '');
        return [
            'text'       => $text,
            'tokens_in'  => (int) ($res['usageMetadata']['promptTokenCount'] ?? 0),
            'tokens_out' => (int) ($res['usageMetadata']['candidatesTokenCount'] ?? 0),
        ];
    }

    protected function callOpenAiVision($apiKey, $mimeType, $base64Data, $prompt)
    {
        if ($mimeType === 'application/pdf') {
            throw new \RuntimeException('Direct PDF OCR requires Gemini Vision or an image upload (JPG/PNG/WEBP).');
        }
        $url = 'https://api.openai.com/v1/chat/completions';
        $payload = [
            'model'           => 'gpt-4o-mini',
            'temperature'     => 0.1,
            'response_format' => ['type' => 'json_object'],
            'messages'        => [[
                'role'    => 'user',
                'content' => [
                    ['type' => 'text', 'text' => $prompt],
                    ['type' => 'image_url', 'image_url' => ['url' => 'data:' . $mimeType . ';base64,' . $base64Data]],
                ],
            ]],
        ];
        $res = $this->postJson($url, ['Content-Type: application/json', 'Authorization: Bearer ' . $apiKey], $payload);
        return [
            'text'       => (string) ($res['choices'][0]['message']['content'] ?? ''),
            'tokens_in'  => (int) ($res['usage']['prompt_tokens'] ?? 0),
            'tokens_out' => (int) ($res['usage']['completion_tokens'] ?? 0),
        ];
    }

    protected function postJson($url, array $headers, array $payload)
    {
        if (is_callable($this->httpTransport)) {
            return call_user_func($this->httpTransport, $url, $headers, $payload);
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 60,
        ]);
        $raw  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        if ($raw === false || $code >= 400) {
            throw new \RuntimeException('AI Vision API call failed (HTTP ' . $code . '): ' . ($err ?: substr((string) $raw, 0, 240)));
        }
        $dec = json_decode($raw, true);
        if (!is_array($dec)) {
            throw new \RuntimeException('Invalid JSON returned by AI Vision API.');
        }
        return $dec;
    }

    protected function parseAiJson($rawText)
    {
        $clean = trim((string) $rawText);
        $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean);
        $clean = preg_replace('/\s*```$/', '', $clean);
        $dec   = json_decode($clean, true);
        return is_array($dec) ? $dec : [];
    }
}
