<?php

namespace modules\mailbox\services;

defined('BASEPATH') or exit('No direct script access allowed');

use Exception;

/**
 * AI Service for Mailbox Module
 * Supports Google Gemini and OpenAI for smart reply, email drafting, and summarization.
 * Customized for Q4I LTD corporate communications.
 */
class AiService
{
    /**
     * Check if AI is enabled and configured
     *
     * @return bool
     */
    public static function isConfigured()
    {
        $enabled = get_option('mailbox_ai_enabled');
        $apiKey  = self::getApiKey();

        return ('1' === (string)$enabled) && !empty($apiKey);
    }

    /**
     * Get active AI provider (gemini or openai)
     *
     * @return string
     */
    public static function getProvider()
    {
        $provider = get_option('mailbox_ai_provider');
        return !empty($provider) ? strtolower($provider) : 'gemini';
    }

    /**
     * Get API key for current provider
     *
     * @return string
     */
    public static function getApiKey()
    {
        $key = get_option('mailbox_ai_api_key');
        return !empty($key) ? trim($key) : '';
    }

    /**
     * Get active model name
     *
     * @return string
     */
    public static function getModel()
    {
        $model = get_option('mailbox_ai_model');
        if (!empty($model)) {
            return trim($model);
        }

        return self::getProvider() === 'openai' ? 'gpt-4o-mini' : 'gemini-1.5-flash';
    }

    /**
     * Get company context prompt
     *
     * @return string
     */
    public static function getCompanyContext()
    {
        $context = get_option('mailbox_ai_company_context');
        if (!empty($context)) {
            return trim($context);
        }

        return 'Q4I LTD is a professional international enterprise. Maintain high standards of professionalism, clarity, courtesy, and commercial acumen in all business communications.';
    }

    /**
     * Test connection to configured AI provider
     *
     * @param string|null $provider
     * @param string|null $apiKey
     * @param string|null $model
     * @return array
     */
    public static function testConnection($provider = null, $apiKey = null, $model = null)
    {
        $provider = $provider ?: self::getProvider();
        $apiKey   = $apiKey ?: self::getApiKey();
        $model    = $model ?: self::getModel();

        if (empty($apiKey)) {
            return [
                'success' => false,
                'message' => 'API Key is missing. Please provide a valid key.',
            ];
        }

        try {
            $systemPrompt = 'You are a test assistant. Respond with exactly the word "CONNECTED".';
            $userPrompt   = 'Ping';

            $reply = self::callProvider($provider, $apiKey, $model, $systemPrompt, $userPrompt);

            return [
                'success' => true,
                'message' => 'AI connection successful! Response from ' . strtoupper($provider) . ' (' . htmlspecialchars($model) . '): ' . htmlspecialchars(strip_tags($reply)),
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'AI Connection Failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Generate an email reply based on received email and user prompt
     *
     * @param array $emailData
     * @param string $tone
     * @param string $instructions
     * @param string $senderName
     * @return array
     * @throws Exception
     */
    public static function generateReply($emailData, $tone = 'professional', $instructions = '', $senderName = '')
    {
        if (!self::isConfigured()) {
            throw new Exception('AI features are not enabled or API key is not configured in Mailbox Settings.');
        }

        $companyContext = self::getCompanyContext();
        $toneDescription = self::getToneDescription($tone);

        $systemPrompt = "You are an expert executive email assistant working on behalf of Q4I LTD.\n"
            . "Company Context: {$companyContext}\n"
            . "Writing Tone: {$toneDescription}\n"
            . "Rules:\n"
            . "- Write a ready-to-send reply in clean HTML format (use <p>, <br>, <strong>, <ul>, <li> where appropriate).\n"
            . "- Do NOT wrap the output in markdown code blocks like ```html. Output raw HTML directly.\n"
            . "- Do NOT include email headers (To:, From:, Subject:, Date:) in your response.\n"
            . "- Do NOT include placeholder email signatures or footers if sender details are already provided.\n"
            . "- Be concise, helpful, actionable, and courteous.";

        $subject = isset($emailData['subject']) ? $emailData['subject'] : '';
        $fromName = isset($emailData['sender_name']) ? $emailData['sender_name'] : '';
        $fromEmail = isset($emailData['from_email']) ? $emailData['from_email'] : '';
        $body = isset($emailData['body']) ? strip_tags($emailData['body']) : '';

        // Truncate long bodies to ~4000 characters
        if (mb_strlen($body) > 4000) {
            $body = mb_substr($body, 0, 4000) . '... [trimmed]';
        }

        $userPrompt = "Please draft a reply to the following email:\n\n"
            . "From: {$fromName} <{$fromEmail}>\n"
            . "Subject: {$subject}\n\n"
            . "Email Content:\n{$body}\n\n";

        if (!empty($senderName)) {
            $userPrompt .= "My Name (Sender for Q4I LTD): {$senderName}\n";
        }

        if (!empty($instructions)) {
            $userPrompt .= "Specific Instructions for Reply: {$instructions}\n";
        } else {
            $userPrompt .= "Instructions: Acknowledge the message appropriately and address the inquiry or discussion points professionally.\n";
        }

        $replyHtml = self::callProvider(self::getProvider(), self::getApiKey(), self::getModel(), $systemPrompt, $userPrompt);
        $replyHtml = self::cleanHtmlOutput($replyHtml);

        return [
            'success'    => true,
            'reply_html' => $replyHtml,
            'tone'       => $tone,
        ];
    }

    /**
     * Draft a new email from scratch
     *
     * @param string $topic
     * @param string $tone
     * @param string $recipient
     * @param string $senderName
     * @return array
     * @throws Exception
     */
    public static function draftEmail($topic, $tone = 'professional', $recipient = '', $senderName = '')
    {
        if (!self::isConfigured()) {
            throw new Exception('AI features are not enabled or API key is not configured in Mailbox Settings.');
        }

        $companyContext  = self::getCompanyContext();
        $toneDescription = self::getToneDescription($tone);

        $systemPrompt = "You are an expert executive email assistant working on behalf of Q4I LTD.\n"
            . "Company Context: {$companyContext}\n"
            . "Writing Tone: {$toneDescription}\n"
            . "Task: Generate both a compelling Subject Line and a clean HTML Email Body based on the user's instructions.\n"
            . "Output format MUST be valid JSON with two keys: 'subject' (plain string) and 'body' (clean HTML string using <p>, <br>, <ul>, <li>).\n"
            . "Do NOT wrap in markdown code fences. Return ONLY the JSON object.";

        $userPrompt = "Draft an email regarding: {$topic}\n";
        if (!empty($recipient)) {
            $userPrompt .= "Recipient: {$recipient}\n";
        }
        if (!empty($senderName)) {
            $userPrompt .= "Sender Name (for Q4I LTD): {$senderName}\n";
        }

        $rawResponse = self::callProvider(self::getProvider(), self::getApiKey(), self::getModel(), $systemPrompt, $userPrompt);
        $cleanJson   = self::extractJson($rawResponse);
        $data        = json_decode($cleanJson, true);

        if (!$data || !isset($data['body'])) {
            // Fallback if model didn't return strict JSON
            return [
                'success'   => true,
                'subject'   => 'Inquiry regarding ' . mb_substr($topic, 0, 40),
                'body_html' => self::cleanHtmlOutput($rawResponse),
            ];
        }

        return [
            'success'   => true,
            'subject'   => isset($data['subject']) ? trim($data['subject']) : '',
            'body_html' => self::cleanHtmlOutput($data['body']),
        ];
    }

    /**
     * Summarize an email or thread
     *
     * @param string $body
     * @param string $subject
     * @param string $sender
     * @return array
     * @throws Exception
     */
    public static function summarizeEmail($body, $subject = '', $sender = '')
    {
        if (!self::isConfigured()) {
            throw new Exception('AI features are not enabled or API key is not configured in Mailbox Settings.');
        }

        $cleanBody = strip_tags($body);
        if (mb_strlen($cleanBody) > 6000) {
            $cleanBody = mb_substr($cleanBody, 0, 6000) . '... [trimmed]';
        }

        $systemPrompt = "You are an email analysis assistant for Q4I LTD.\n"
            . "Analyze the provided email and output a structured JSON response with:\n"
            . "1. 'summary': 2-3 concise sentences summarizing what the email is about.\n"
            . "2. 'key_points': An array of 2-4 strings summarizing key facts, requests, or questions.\n"
            . "3. 'action_items': An array of strings representing needed action items or follow-ups.\n"
            . "4. 'sentiment': One of ['Positive', 'Neutral', 'Concern / Complaint', 'Urgent'].\n"
            . "5. 'urgency': One of ['Low', 'Medium', 'High', 'Critical'].\n"
            . "Return ONLY valid JSON without markdown code fences.";

        $userPrompt = "Subject: {$subject}\nFrom: {$sender}\n\nEmail Content:\n{$cleanBody}";

        $rawResponse = self::callProvider(self::getProvider(), self::getApiKey(), self::getModel(), $systemPrompt, $userPrompt);
        $cleanJson   = self::extractJson($rawResponse);
        $data        = json_decode($cleanJson, true);

        if (!$data || !isset($data['summary'])) {
            return [
                'success'      => true,
                'summary'      => strip_tags($rawResponse),
                'key_points'   => [],
                'action_items' => [],
                'sentiment'    => 'Neutral',
                'urgency'      => 'Medium',
            ];
        }

        return [
            'success'      => true,
            'summary'      => $data['summary'],
            'key_points'   => isset($data['key_points']) && is_array($data['key_points']) ? $data['key_points'] : [],
            'action_items' => isset($data['action_items']) && is_array($data['action_items']) ? $data['action_items'] : [],
            'sentiment'    => isset($data['sentiment']) ? $data['sentiment'] : 'Neutral',
            'urgency'      => isset($data['urgency']) ? $data['urgency'] : 'Medium',
        ];
    }

    /**
     * Dispatch API call to selected provider
     *
     * @param string $provider
     * @param string $apiKey
     * @param string $model
     * @param string $systemPrompt
     * @param string $userPrompt
     * @return string
     * @throws Exception
     */
    private static function callProvider($provider, $apiKey, $model, $systemPrompt, $userPrompt)
    {
        if ('openai' === $provider) {
            return self::callOpenAi($apiKey, $model, $systemPrompt, $userPrompt);
        }

        return self::callGemini($apiKey, $model, $systemPrompt, $userPrompt);
    }

    /**
     * Call Google Gemini API via REST
     *
     * @param string $apiKey
     * @param string $model
     * @param string $systemPrompt
     * @param string $userPrompt
     * @return string
     * @throws Exception
     */
    private static function callGemini($apiKey, $model, $systemPrompt, $userPrompt)
    {
        $model = !empty($model) ? $model : 'gemini-1.5-flash';
        $url   = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemPrompt],
                ],
            ],
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [
                        ['text' => $userPrompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature'     => 0.6,
                'maxOutputTokens' => 2048,
            ],
        ];

        $response = self::executeHttpRequest($url, [
            'Content-Type: application/json',
        ], json_encode($payload));

        $data = json_decode($response, true);
        if (isset($data['error'])) {
            $errMsg = isset($data['error']['message']) ? $data['error']['message'] : json_encode($data['error']);
            throw new Exception("Gemini API Error: {$errMsg}");
        }

        if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
            return $data['candidates'][0]['content']['parts'][0]['text'];
        }

        throw new Exception('Unexpected response format from Gemini API.');
    }

    /**
     * Call OpenAI Chat Completion API via REST
     *
     * @param string $apiKey
     * @param string $model
     * @param string $systemPrompt
     * @param string $userPrompt
     * @return string
     * @throws Exception
     */
    private static function callOpenAi($apiKey, $model, $systemPrompt, $userPrompt)
    {
        $model = !empty($model) ? $model : 'gpt-4o-mini';
        $url   = 'https://api.openai.com/v1/chat/completions';

        $payload = [
            'model'       => $model,
            'messages'    => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ],
            'temperature' => 0.6,
        ];

        $response = self::executeHttpRequest($url, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ], json_encode($payload));

        $data = json_decode($response, true);
        if (isset($data['error'])) {
            $errMsg = isset($data['error']['message']) ? $data['error']['message'] : json_encode($data['error']);
            throw new Exception("OpenAI API Error: {$errMsg}");
        }

        if (isset($data['choices'][0]['message']['content'])) {
            return $data['choices'][0]['message']['content'];
        }

        throw new Exception('Unexpected response format from OpenAI API.');
    }

    /**
     * Execute standard HTTP POST via cURL
     *
     * @param string $url
     * @param array $headers
     * @param string $postData
     * @return string
     * @throws Exception
     */
    private static function executeHttpRequest($url, $headers, $postData)
    {
        if (!function_exists('curl_init')) {
            throw new Exception('PHP cURL extension is required for AI features but is not enabled on this server.');
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 40);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            throw new Exception("Network connection error: {$curlErr}");
        }

        if ($httpCode >= 400 && empty($response)) {
            throw new Exception("HTTP request failed with status code: {$httpCode}");
        }

        return $response;
    }

    /**
     * Tone description helper
     *
     * @param string $tone
     * @return string
     */
    private static function getToneDescription($tone)
    {
        $tones = [
            'professional' => 'Polite, clear, respectful, and corporate.',
            'friendly'     => 'Warm, welcoming, conversational yet professional.',
            'concise'      => 'Direct, brief, eliminating fluff while remaining polite.',
            'detailed'     => 'Comprehensive, structured, and informative.',
            'urgent'       => 'Time-sensitive, emphasizing priority and prompt action with courtesy.',
            'formal'       => 'Traditional, dignified, and executive-level phrasing.',
        ];

        return isset($tones[$tone]) ? $tones[$tone] : $tones['professional'];
    }

    /**
     * Clean markdown wrappers and whitespace from HTML output
     *
     * @param string $html
     * @return string
     */
    private static function cleanHtmlOutput($html)
    {
        $html = trim($html);
        // Strip ```html ... ``` or ``` ... ```
        if (preg_match('/^```(?:html)?\s*(.*?)\s*```$/is', $html, $matches)) {
            $html = trim($matches[1]);
        }

        return $html;
    }

    /**
     * Extract JSON from string that may contain markdown or commentary
     *
     * @param string $string
     * @return string
     */
    private static function extractJson($string)
    {
        $string = trim($string);
        // Remove markdown backticks if any
        if (preg_match('/```(?:json)?\s*(\{.*?\})\s*```/is', $string, $matches)) {
            return trim($matches[1]);
        }

        // Search for outermost { ... }
        $firstBrace = strpos($string, '{');
        $lastBrace  = strrpos($string, '}');
        if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
            return substr($string, $firstBrace, $lastBrace - $firstBrace + 1);
        }

        return $string;
    }

    /**
     * Extract structured CRM Lead data from an incoming email using AI
     *
     * @param array $emailData
     * @return array
     */
    public static function extractLeadData($emailData)
    {
        $subject   = isset($emailData['subject']) ? $emailData['subject'] : '';
        $fromName  = isset($emailData['sender_name']) ? $emailData['sender_name'] : '';
        $fromEmail = isset($emailData['from_email']) ? $emailData['from_email'] : '';
        $body      = isset($emailData['body']) ? strip_tags($emailData['body']) : '';

        // If AI is configured, invoke LLM for high-accuracy extraction
        if (self::isConfigured()) {
            try {
                $provider = self::getProvider();
                $apiKey   = self::getApiKey();
                $model    = self::getModel();

                $systemPrompt = "You are an intelligent business analyst for Q4I LTD (Quality, Inspection & Technical Solutions).\n"
                    . "Your task is to parse incoming client emails and extract structured CRM Lead data for Perfex CRM.\n"
                    . "Return ONLY a valid JSON object with the following fields:\n"
                    . "- name: Full name of the contact person / prospect\n"
                    . "- title: Job title or designation if found/inferred (e.g. Managing Director, Quality Manager), otherwise empty string\n"
                    . "- company: Organization or company name (from body, signature, or domain), or empty string\n"
                    . "- phonenumber: Telephone / mobile number if mentioned in body or signature, or empty string\n"
                    . "- email: Contact's primary email address\n"
                    . "- website: Company website URL if found or inferred from domain, or empty string\n"
                    . "- address: Physical street address or location if mentioned, or empty string\n"
                    . "- city: City if mentioned, or empty string\n"
                    . "- country: Country if mentioned, or empty string\n"
                    . "- description: A concise 2-3 sentence executive summary of what service they are requesting, inquiry scope, or project details\n"
                    . "- lead_value: Numeric budget or quote value if mentioned (e.g., 2500), otherwise empty string\n"
                    . "- urgency: 'Urgent', 'High', 'Normal', or 'Low'\n"
                    . "IMPORTANT: Output ONLY raw JSON. Do NOT wrap in markdown code blocks like ```json.";

                $userPrompt = "Please extract CRM Lead data from this incoming email:\n\n"
                    . "From: {$fromName} <{$fromEmail}>\n"
                    . "Subject: {$subject}\n\n"
                    . "Email Content:\n" . mb_substr($body, 0, 4000);

                $response = self::callProvider($provider, $apiKey, $model, $systemPrompt, $userPrompt);
                $rawJson  = self::extractJson($response);
                $json     = json_decode($rawJson, true);

                if (is_array($json) && !empty($json['name'])) {
                    return [
                        'name'         => trim($json['name']),
                        'title'        => !empty($json['title']) ? trim($json['title']) : '',
                        'company'      => !empty($json['company']) ? trim($json['company']) : self::extractCompanyFromEmail($fromEmail),
                        'phonenumber'  => !empty($json['phonenumber']) ? trim($json['phonenumber']) : self::extractPhoneFromBody($body),
                        'email'        => !empty($json['email']) ? trim($json['email']) : $fromEmail,
                        'website'      => !empty($json['website']) ? trim($json['website']) : self::extractWebsiteFromEmail($fromEmail),
                        'address'      => !empty($json['address']) ? trim($json['address']) : '',
                        'city'         => !empty($json['city']) ? trim($json['city']) : '',
                        'country'      => !empty($json['country']) ? trim($json['country']) : '',
                        'description'  => !empty($json['description']) ? trim($json['description']) : "Inquiry: {$subject}\n\n" . mb_substr($body, 0, 300),
                        'lead_value'   => !empty($json['lead_value']) ? (float)$json['lead_value'] : '',
                        'urgency'      => !empty($json['urgency']) ? trim($json['urgency']) : 'Normal',
                        'ai_extracted' => true,
                    ];
                }
            } catch (Exception $e) {
                // Fall back to heuristic extraction on AI error
            }
        }

        // Heuristic fallback if AI unavailable
        return self::heuristicLeadExtraction($emailData);
    }

    /**
     * Extract structured Ticket information from an email
     *
     * @param array $emailData
     * @return array
     */
    public static function extractTicketData($emailData)
    {
        $subject   = isset($emailData['subject']) ? $emailData['subject'] : '';
        $fromName  = isset($emailData['sender_name']) ? $emailData['sender_name'] : '';
        $fromEmail = isset($emailData['from_email']) ? $emailData['from_email'] : '';
        $body      = isset($emailData['body']) ? strip_tags($emailData['body']) : '';

        if (self::isConfigured()) {
            try {
                $provider = self::getProvider();
                $apiKey   = self::getApiKey();
                $model    = self::getModel();

                $systemPrompt = "You are a customer support & service ticketing specialist for Q4I LTD (Quality, Inspection & Technical Solutions).\n"
                    . "Analyze incoming client emails and extract structured ticket details.\n"
                    . "Return ONLY a valid JSON object with:\n"
                    . "- subject: Clean, descriptive ticket title (remove RE:, FW: if present)\n"
                    . "- message: Cleaned-up problem description or client request\n"
                    . "- priority: Priority integer: 1 (Low), 2 (Medium), 3 (High), or 4 (Urgent)\n"
                    . "- department_hint: Relevant department name (e.g. 'Quality & Inspection', 'Technical Support', 'Billing', 'General')\n"
                    . "IMPORTANT: Output ONLY raw JSON. No markdown code blocks.";

                $userPrompt = "Analyze this support/service inquiry email:\n\n"
                    . "From: {$fromName} <{$fromEmail}>\n"
                    . "Subject: {$subject}\n\n"
                    . "Content:\n" . mb_substr($body, 0, 4000);

                $response = self::callProvider($provider, $apiKey, $model, $systemPrompt, $userPrompt);
                $rawJson  = self::extractJson($response);
                $json     = json_decode($rawJson, true);

                if (is_array($json) && !empty($json['subject'])) {
                    return [
                        'subject'         => trim($json['subject']),
                        'message'         => !empty($json['message']) ? trim($json['message']) : $body,
                        'priority'        => isset($json['priority']) ? (int)$json['priority'] : 2,
                        'department_hint' => !empty($json['department_hint']) ? trim($json['department_hint']) : 'General Support',
                        'name'            => $fromName ?: self::extractNameFromEmail($fromEmail),
                        'email'           => $fromEmail,
                        'ai_extracted'    => true,
                    ];
                }
            } catch (Exception $e) {
                // Fall back to heuristic
            }
        }

        return [
            'subject'         => preg_replace('/^(?:re|fw|fwd):\s*/i', '', $subject),
            'message'         => $body,
            'priority'        => 2,
            'department_hint' => 'General Support',
            'name'            => $fromName ?: self::extractNameFromEmail($fromEmail),
            'email'           => $fromEmail,
            'ai_extracted'    => false,
        ];
    }

    /**
     * Heuristic lead extraction when AI is not configured
     *
     * @param array $emailData
     * @return array
     */
    public static function heuristicLeadExtraction($emailData)
    {
        $subject   = isset($emailData['subject']) ? $emailData['subject'] : '';
        $fromName  = isset($emailData['sender_name']) ? $emailData['sender_name'] : '';
        $fromEmail = isset($emailData['from_email']) ? $emailData['from_email'] : '';
        $body      = isset($emailData['body']) ? strip_tags($emailData['body']) : '';

        $name = !empty($fromName) ? trim($fromName) : self::extractNameFromEmail($fromEmail);
        $company = self::extractCompanyFromEmail($fromEmail);
        $phone = self::extractPhoneFromBody($body);
        $website = self::extractWebsiteFromEmail($fromEmail);

        return [
            'name'         => $name,
            'title'        => '',
            'company'      => $company,
            'phonenumber'  => $phone,
            'email'        => $fromEmail,
            'website'      => $website,
            'address'      => '',
            'city'         => '',
            'country'      => '',
            'description'  => "Inquiry regarding: {$subject}\n\n" . mb_substr($body, 0, 400),
            'lead_value'   => '',
            'urgency'      => 'Normal',
            'ai_extracted' => false,
        ];
    }

    /**
     * Extract human name from email address
     *
     * @param string $email
     * @return string
     */
    public static function extractNameFromEmail($email)
    {
        if (empty($email) || strpos($email, '@') === false) {
            return 'Prospective Client';
        }

        $userPart = explode('@', $email)[0];
        $parts = preg_split('/[._-]/', $userPart);
        $cleanParts = array_filter($parts, function ($p) {
            return !empty($p) && !is_numeric($p);
        });

        if (empty($cleanParts)) {
            return 'Prospective Client';
        }

        return ucwords(implode(' ', $cleanParts));
    }

    /**
     * Extract company name from email domain
     *
     * @param string $email
     * @return string
     */
    public static function extractCompanyFromEmail($email)
    {
        if (empty($email) || strpos($email, '@') === false) {
            return '';
        }

        $domain = explode('@', $email)[1];
        $domain = strtolower(trim($domain));

        // Skip generic public webmail providers
        $genericProviders = ['gmail.com', 'yahoo.com', 'hotmail.com', 'outlook.com', 'icloud.com', 'aol.com', 'mail.com', 'zoho.com', 'protonmail.com'];
        if (in_array($domain, $genericProviders)) {
            return '';
        }

        // e.g., acmesolutions.co.uk -> acmesolutions
        $domainParts = explode('.', $domain);
        $companyPart = $domainParts[0];

        return ucwords(preg_replace('/[-_]/', ' ', $companyPart));
    }

    /**
     * Extract website URL from email domain
     *
     * @param string $email
     * @return string
     */
    public static function extractWebsiteFromEmail($email)
    {
        if (empty($email) || strpos($email, '@') === false) {
            return '';
        }

        $domain = explode('@', $email)[1];
        $domain = strtolower(trim($domain));

        $genericProviders = ['gmail.com', 'yahoo.com', 'hotmail.com', 'outlook.com', 'icloud.com', 'aol.com', 'mail.com', 'zoho.com', 'protonmail.com'];
        if (in_array($domain, $genericProviders)) {
            return '';
        }

        return 'https://www.' . $domain;
    }

    /**
     * Extract phone number from text body
     *
     * @param string $body
     * @return string
     */
    public static function extractPhoneFromBody($body)
    {
        if (empty($body)) {
            return '';
        }

        // Match common international or local telephone patterns
        if (preg_match('/(?:tel|phone|mob|mobile|contact|call)[\s:]*([+0-9\(\)\s-]{8,20})/i', $body, $matches)) {
            return trim($matches[1]);
        }

        // Generic international phone pattern like +44 20 8000 0000 or (020) 8000-0000
        if (preg_match('/(\+?[0-9]{1,4}[\s-]?)?\(?[0-9]{2,5}\)?[\s-]?[0-9]{3,4}[\s-]?[0-9]{3,5}/', $body, $matches)) {
            $num = trim($matches[0]);
            if (strlen(preg_replace('/[^0-9]/', '', $num)) >= 7) {
                return $num;
            }
        }

        return '';
    }
}
