<?php

namespace modules\mailbox\services;

defined('BASEPATH') or exit('No direct script access allowed');

use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Folder;
use Webklex\PHPIMAP\Message;
use Exception;

/**
 * IMAP Service Wrapper
 * Provides unified interface for IMAP operations with OAuth2 support
 */
class ImapService
{
    private $client;
    private $config;
    private $currentFolder;
    private $lastError = '';
    private $replyToCache = [];
    private $messageCache = [];
    
    public function __construct($config)
    {
        $this->config = $config;
        
        // Initialize ClientManager with default config if not already set
        // Check if config is empty or doesn't have the required structure
        $configPath = __DIR__ . '/../vendor/webklex/php-imap/src/config/imap.php';
        if (file_exists($configPath)) {
            // Use ClientManager's setConfig method to properly initialize
            try {
                $manager = new ClientManager($configPath);
            } catch (Exception $e) {
                // If that fails, try loading config directly
                if (empty(ClientManager::$config) || !isset(ClientManager::$config['default'])) {
                    $imapConfig = require $configPath;
                    ClientManager::$config = $imapConfig;
                }
            }
        } else {
            // Set minimal default config if file doesn't exist
            if (empty(ClientManager::$config) || !isset(ClientManager::$config['default'])) {
                ClientManager::$config = [
                    'default' => 'default',
                    'accounts' => [
                        'default' => [
                            'host' => 'localhost',
                            'port' => 993,
                            'protocol' => 'imap',
                            'encryption' => 'ssl',
                            'validate_cert' => true,
                            'username' => '',
                            'password' => '',
                            'authentication' => null,
                            'timeout' => 30,
                            'extensions' => [],
                            'proxy' => [
                                'socket' => null,
                                'request_fulluri' => false,
                                'username' => null,
                                'password' => null,
                            ],
                        ],
                    ],
                    'options' => [
                        'debug' => false,
                        'uid_cache' => true,
                        'delimiter' => '/',
                        'sequence' => 1,
                        'fetch' => 1,
                        'fetch_order' => 'desc',
                        'fetch_body' => true,
                        'fetch_flags' => true,
                        'soft_fail' => true,
                        'fallback_date' => '01.01.1970 00:00:00',
                        'message_key' => 'list',
                        'common_folders' => [
                            'sent' => 'INBOX/Sent',
                        ],
                        'dispositions' => ['attachment', 'inline'],
                    ],
                ];
            }
        }
        if (isset(ClientManager::$config['options']) && is_array(ClientManager::$config['options'])) {
            ClientManager::$config['options']['soft_fail'] = true;
            ClientManager::$config['options']['fetch_order'] = 'desc';
            ClientManager::$config['options']['message_key'] = 'list';
            if (empty(ClientManager::$config['options']['fallback_date'])) {
                ClientManager::$config['options']['fallback_date'] = '01.01.1970 00:00:00';
            }
        }
    }
    
    /**
     * Connect to IMAP server
     * Supports both password and OAuth2 authentication
     *
     * @param array $staff Staff data array
     * @return bool
     */
    public function connect($staff)
    {
        try {
            if (isset($staff['auth_method']) && $staff['auth_method'] === 'oauth2') {
                return $this->connectOAuth($staff);
            }
            return $this->connectPassword($staff);
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            log_activity('IMAP Connection Error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Connect using OAuth2
     *
     * @param array $staff
     * @return bool
     */
    private function connectOAuth($staff)
    {
        $accessToken = $this->getValidAccessToken($staff);
        
        if (empty($accessToken)) {
            log_activity('OAuth access token is empty for staff: ' . $staff['email']);
            return false;
        }
        
        // Auto-detect IMAP server based on provider
        $provider = $staff['oauth_provider'] ?? '';
        $imapServer = $this->getOAuthImapServer($provider);
        
        // Build complete config array with all required fields
        $clientConfig = [
            'host'          => $imapServer,
            'port'          => 993, // OAuth providers use SSL on port 993
            'encryption'    => 'ssl',
            'validate_cert' => $this->config['validate_cert'] ?? true,
            'username'      => $staff['email'],
            'password'      => $accessToken,
            'protocol'      => 'imap',
            'authentication' => 'oauth',
            'timeout'       => 30,
            'extensions'    => [],
            'proxy'         => [
                'socket' => null,
                'request_fulluri' => false,
                'username' => null,
                'password' => null,
            ],
            'options'       => [
                'fetch_order' => 'desc',
                'message_key' => 'list',
                'open' => [
                    'XOAUTH2' => $this->buildOAuthString($staff['email'], $accessToken)
                ]
            ]
        ];
        
        // Use ClientManager::make() to avoid config dependency issues  
        $manager = new ClientManager();
        $this->client = $manager->make($clientConfig);
        
        try {
            $connected = $this->client->connect();
            if ($connected) {
                log_activity('OAuth IMAP connection successful for ' . $staff['email']);
            } else {
                log_activity('OAuth IMAP connection failed for ' . $staff['email']);
            }
            return $connected;
        } catch (Exception $e) {
            // Detailed error logging for debugging
            $errorDetails = [
                'Exception Class' => get_class($e),
                'Message' => $e->getMessage(),
                'Code' => $e->getCode(),
                'File' => $e->getFile() . ':' . $e->getLine(),
            ];
            
            log_activity('OAuth IMAP connection failed for ' . $staff['email'] . '. Exception: ' . get_class($e));
            log_activity('IMAP Error Details: ' . json_encode($errorDetails));
            
            // Log previous exceptions in chain
            $previous = $e->getPrevious();
            $depth = 1;
            while ($previous && $depth <= 3) {
                log_activity('IMAP Underlying Error #' . $depth . ': [' . get_class($previous) . '] ' . $previous->getMessage());
                $previous = $previous->getPrevious();
                $depth++;
            }
            
            // Store error for retrieval
            $this->lastError = $e->getMessage();
            
            return false;
        }
    }
    
    /**
     * Get IMAP server for OAuth provider
     *
     * @param string $provider
     * @return string
     */
    private function getOAuthImapServer($provider)
    {
        switch (strtolower($provider)) {
            case 'gmail':
                return 'imap.gmail.com';
            case 'outlook':
            case 'microsoft365':
            case 'microsoft':
                return 'outlook.office365.com';
            default:
                // Fallback to configured server
                return $this->config['imap_server'] ?? 'localhost';
        }
    }
    
    /**
     * Connect using password (backward compatibility)
     *
     * @param array $staff
     * @return bool
     */
    private function connectPassword($staff)
    {
        $encrypted_password = $staff['mail_password'];
        $password = decrypt_mail_password($encrypted_password);
        
        if (empty($password)) {
            log_activity('IMAP Password is empty after decryption for ' . $staff['email']);
            return false;
        }
        
        // Debug logging (without revealing actual password)
        log_activity('IMAP Password Auth Debug for ' . $staff['email'] . ':');
        log_activity('  - Encrypted Password Length: ' . strlen($encrypted_password) . ' characters');
        log_activity('  - Decrypted Password Length: ' . strlen($password) . ' characters');
        log_activity('  - Looks Still Encrypted: ' . (strlen($password) > 40 ? 'YES (PROBLEM!)' : 'NO (Good)'));
        log_activity('  - Password First 4 chars: ' . substr($password, 0, 4) . '****');
        log_activity('  - Username: ' . $staff['email']);
        log_activity('  - Password Empty: ' . (empty($password) ? 'YES' : 'NO'));
        $raw_encryption = $this->config['encryption'] ?? 'ssl';
        $encryption = (empty($raw_encryption) || strtolower($raw_encryption) === 'none' || $raw_encryption === 'false') ? false : strtolower($raw_encryption);
        $port = !empty($this->config['port']) ? (int)$this->config['port'] : ($encryption === 'ssl' ? 993 : 143);
        if ($encryption === 'tls' && $port !== 993) {
            $encryption = 'starttls';
        }

        log_activity('  - Server: ' . $this->config['imap_server'] . ':' . $port);
        log_activity('  - Encryption: ' . ($encryption ? $encryption : 'none'));
        
        // Build complete config array with all required fields
        $clientConfig = [
            'host'          => $this->config['imap_server'],
            'port'          => $port,
            'encryption'    => $encryption,
            'validate_cert' => false, // Set to false to support cPanel / InterServer self-signed / mismatched certificates
            'username'      => $staff['email'],
            'password'      => $password,
            'protocol'      => 'imap',
            'authentication' => null,
            'timeout'       => 30,
            'extensions'    => [],
            'proxy'         => [
                'socket' => null,
                'request_fulluri' => false,
                'username' => null,
                'password' => null,
            ],
            'options'       => [
                'fetch_order' => 'desc',
                'message_key' => 'list',
                'soft_fail'   => true,
            ],
        ];
        
        log_activity('IMAP Config built for ' . $staff['email'] . ':');
        log_activity('  - Config Username: ' . $clientConfig['username']);
        log_activity('  - Config Password Length: ' . strlen($clientConfig['password']) . ' chars');
        log_activity('  - Config Password First 4: ' . substr($clientConfig['password'], 0, 4) . '****');
        log_activity('  - Config Host: ' . $clientConfig['host'] . ':' . $clientConfig['port']);
        log_activity('  - Config Encryption: ' . ($clientConfig['encryption'] ? $clientConfig['encryption'] : 'none'));
        
        // Use ClientManager::make() to avoid config dependency issues  
        $manager = new ClientManager();
        $this->client = $manager->make($clientConfig);
        
        try {
            $connected = $this->client->connect();
            if ($connected) {
                log_activity('Password IMAP connection successful for ' . $staff['email']);
            }
            return $connected;
        } catch (\Throwable $e) {
            // Detailed error logging for debugging
            $errorDetails = [
                'Exception Class' => get_class($e),
                'Message' => $e->getMessage(),
                'Code' => $e->getCode(),
                'File' => $e->getFile() . ':' . $e->getLine(),
            ];
            
            log_activity('Password IMAP connection failed for ' . $staff['email'] . '. Exception: ' . get_class($e));
            log_activity('IMAP Error Details: ' . json_encode($errorDetails));
            
            // Log previous exceptions in chain
            $previous = $e->getPrevious();
            $depth = 1;
            $underlyingError = '';
            while ($previous && $depth <= 3) {
                if (empty($underlyingError)) {
                    $underlyingError = $previous->getMessage();
                }
                log_activity('IMAP Underlying Error #' . $depth . ': [' . get_class($previous) . '] ' . $previous->getMessage());
                $previous = $previous->getPrevious();
                $depth++;
            }
            
            // Store error for retrieval with underlying details
            $detailsMsg = !empty($underlyingError) && $underlyingError !== $e->getMessage() ? ': ' . $underlyingError : '';
            $this->lastError = $e->getMessage() . $detailsMsg;
            
            return false;
        }
    }
    
    /**
     * Build OAuth2 string for IMAP
     *
     * @param string $username
     * @param string $accessToken
     * @return string
     */
    private function buildOAuthString($username, $accessToken)
    {
        return base64_encode("user=" . $username . "\x01auth=Bearer " . $accessToken . "\x01\x01");
    }
    
    /**
     * Get valid access token (refresh if expired)
     *
     * @param array $staff
     * @return string
     */
    private function getValidAccessToken($staff)
    {
        $CI = &get_instance();
        
        // Check if token is expired
        if (!empty($staff['oauth_token_expires_at'])) {
            $expiresAt = strtotime($staff['oauth_token_expires_at']);
            
            if ($expiresAt <= time() + 300) { // Refresh 5 minutes before expiry
                log_activity('Token expired or expiring soon, attempting refresh for ' . $staff['email']);
                
                // Check if per-staff OAuth credentials exist
                $clientId = !empty($staff['oauth_client_id']) ? decrypt_mail_password($staff['oauth_client_id']) : '';
                $clientSecret = !empty($staff['oauth_client_secret']) ? decrypt_mail_password($staff['oauth_client_secret']) : '';
                
                if (empty($clientId) || empty($clientSecret)) {
                    log_activity('OAuth credentials (client_id/client_secret) not configured for ' . $staff['email'] . '. Token refresh skipped. Please save OAuth credentials and reconnect.');
                    return decrypt_mail_password($staff['oauth_access_token']);
                }
                
                // Token expired or expiring soon, refresh it
                try {
                    $oauth = $this->getOAuthProvider($staff['oauth_provider'], $clientId, $clientSecret, $staff['oauth_tenant_id'] ?? null);
                    $refreshToken = decrypt_mail_password($staff['oauth_refresh_token']);
                    
                    if (empty($refreshToken)) {
                        log_activity('Refresh token is empty for ' . $staff['email']);
                        return decrypt_mail_password($staff['oauth_access_token']);
                    }
                    
                    log_activity('Refreshing token for ' . $staff['email']);
                    $tokens = $oauth->refreshToken($refreshToken);
                    
                    if ($tokens && isset($tokens['access_token'])) {
                        log_activity('Token refreshed successfully for ' . $staff['email']);
                        // Update database
                        $CI->db->where('staffid', $staff['staffid']);
                        $updateData = [
                            'oauth_access_token' => encrypt_mail_password($tokens['access_token']),
                            'oauth_token_expires_at' => date('Y-m-d H:i:s', time() + ($tokens['expires_in'] ?? 3600))
                        ];
                        
                        // Update refresh token if provided
                        if (isset($tokens['refresh_token'])) {
                            $updateData['oauth_refresh_token'] = encrypt_mail_password($tokens['refresh_token']);
                        }
                        
                        $CI->db->update(db_prefix().'staff', $updateData);
                        
                        return $tokens['access_token'];
                    }
                } catch (Exception $e) {
                    // Silent fail for token refresh
                }
            }
        }
        
        $token = decrypt_mail_password($staff['oauth_access_token']);
        return $token;
    }
    
    /**
     * Get OAuth provider instance
     *
     * @param string $provider
     * @param string $clientId
     * @param string $clientSecret
     * @param string|null $tenantId (for Outlook)
     * @return object
     * @throws Exception
     */
    private function getOAuthProvider($provider, $clientId = null, $clientSecret = null, $tenantId = null)
    {
        $providerClass = 'modules\\mailbox\\services\\oauth\\' . ucfirst($provider) . 'OAuth';
        if (class_exists($providerClass)) {
            if ($provider === 'outlook') {
                return new $providerClass($clientId, $clientSecret, $tenantId);
            } else {
                return new $providerClass($clientId, $clientSecret);
            }
        }
        throw new Exception("OAuth provider not found: {$provider}");
    }
    
    /**
     * Check if connected
     *
     * @return bool
     */
    public function isConnected()
    {
        return $this->client !== null && $this->client->isConnected();
    }
    
    /**
     * Get error message
     *
     * @return string
     */
    public function getError()
    {
        if (!empty($this->lastError)) {
            return $this->lastError;
        }

        if (!$this->client) {
            return 'Not connected';
        }
        
        // Webklex Client throws exceptions instead of storing errors
        // Check connection status
        if (!$this->client->isConnected()) {
            return 'Connection failed';
        }
        
        // If connected, no error
        return '';
    }
    
    /**
     * Select folder
     *
     * @param string $folder
     * @return bool
     */
    public function selectFolder($folder)
    {
        if (!$this->isConnected()) {
            return false;
        }
        
        try {
            // 1. Direct getFolder attempt
            try {
                $this->currentFolder = $this->client->getFolder($folder);
                if ($this->currentFolder !== null) {
                    return true;
                }
            } catch (\Throwable $e) {}

            // 2. Case-insensitive search across all available folders
            try {
                $folders = $this->client->getFolders(false);
                foreach ($folders as $f) {
                    if (strcasecmp($f->name, $folder) === 0 || strcasecmp($f->full_name, $folder) === 0 || strcasecmp($f->path, $folder) === 0) {
                        $this->currentFolder = $f;
                        return true;
                    }
                }
            } catch (\Throwable $e) {}

            // 3. Fallback specifically for INBOX
            if (strcasecmp($folder, 'inbox') === 0) {
                foreach (['INBOX', 'inbox', 'Inbox'] as $tryName) {
                    try {
                        $f = $this->client->getFolderByName($tryName) ?: $this->client->getFolderByPath($tryName);
                        if ($f !== null) {
                            $this->currentFolder = $f;
                            return true;
                        }
                    } catch (\Throwable $e) {}
                }
            }

            // 4. Direct IMAP SELECT fallback (matches test_imap_connection which issues SELECT <folder> directly)
            $directCandidates = [$folder];
            if (strcasecmp($folder, 'inbox') === 0 && !in_array('INBOX', $directCandidates, true)) {
                $directCandidates[] = 'INBOX';
            }
            foreach ($directCandidates as $candidateFolder) {
                try {
                    $status = $this->client->openFolder($candidateFolder, true);
                    if (!empty($status)) {
                        $this->currentFolder = new Folder($this->client, $candidateFolder, '/', []);
                        return true;
                    }
                } catch (\Throwable $e) {}
            }

            return false;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            log_activity('Folder selection error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get all folders
     *
     * @return array
     */
    public function getFolders()
    {
        if (!$this->isConnected()) {
            return [];
        }
        
        try {
            $folders = $this->client->getFolders();
            $folderNames = [];
            foreach ($folders as $folder) {
                $folderNames[] = $folder->name;
            }
            return $folderNames;
        } catch (Exception $e) {
            log_activity('Get folders error: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get unread messages
     * Returns array compatible with old format (newest first)
     *
     * @param bool $withbody
     * @param int $limit
     * @return array
     */
    public function getUnreadMessages($withbody = false, $limit = 0)
    {
        if (!$this->currentFolder) {
            log_activity('Cannot get unread messages: No folder selected');
            return [];
        }
        
        try {
            // Use setFetchBody(false) for fast list retrieval; individual bodies are fetched as needed
            $query = $this->currentFolder->messages()
                ->softFail(true)
                ->leaveUnread()
                ->setFetchFlags(true)
                ->setFetchBody(false)
                ->setFetchOrderDesc()
                ->unseen();

            if ($limit > 0) {
                $query->limit($limit);
            }

            $messages = $query->get();
            return $this->formatMessages($messages, $withbody);
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            log_activity('Error fetching unread messages: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get messages (newest first, with safe batching to prevent 500 memory crash)
     * Returns array compatible with old format
     *
     * @param bool $withbody
     * @param int $limit Max messages to fetch (defaults to 150 to prevent memory exhaustion on large mailboxes)
     * @return array
     */
    public function getMessages($withbody = false, $limit = 150)
    {
        if (!$this->currentFolder) {
            return [];
        }
        
        try {
            log_activity('Fetching messages from folder: ' . $this->currentFolder->name . ' (limit: ' . ($limit > 0 ? $limit : 'all') . ', order: desc)');
            // Use setFetchBody(false) for fast bulk retrieval without memory exhaustion
            $query = $this->currentFolder->messages()
                ->softFail(true)
                ->leaveUnread()
                ->setFetchFlags(true)
                ->setFetchBody(false)
                ->setFetchOrderDesc(); // Ensure newest emails are fetched first!

            if ($limit > 0) {
                $query->limit($limit);
            }

            $messages = $query->all()->get();
            $count = is_countable($messages) ? count($messages) : 0;
            log_activity('Found ' . $count . ' messages');
            return $this->formatMessages($messages, $withbody);
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            log_activity('Get messages error: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
            return [];
        }
    }
    
    /**
     * Get messages since UID (for incremental sync, newest first)
     *
     * @param int $uid
     * @param int $limit
     * @return array
     */
    public function getMessagesSinceUid($uid, $limit = 150)
    {
        if (!$this->currentFolder) {
            return [];
        }
        
        try {
            // Get messages with UID greater than provided (lightweight header fetch)
            $query = $this->currentFolder->messages()
                ->softFail(true)
                ->leaveUnread()
                ->setFetchFlags(true)
                ->setFetchBody(false)
                ->setFetchOrderDesc()
                ->where('uid', '>', $uid);

            if ($limit > 0) {
                $query->limit($limit);
            }

            $messages = $query->get();
            return $this->formatMessages($messages, false);
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            log_activity('Get messages since UID error: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Format messages to match old format
     *
     * @param array $messages
     * @param bool $withbody
     * @return array
     */
    private function formatMessages($messages, $withbody = true)
    {
        $formatted = [];
        
        foreach ($messages as $message) {
            $formatted[] = $this->formatMessage($message, $withbody);
        }
        
        return $formatted;
    }
    
    /**
     * Format single message to match old format
     *
     * @param Message $message
     * @param bool $withbody
     * @return array
     */
    private function formatMessage(Message $message, $withbody = true)
    {
        $from = $message->getFrom();
        $to = $message->getTo();
        $cc = $message->getCc();
        
        // Handle from address safely
        $fromStr = '';
        if (!empty($from)) {
            try {
                // getFrom() returns an Attribute object
                if (method_exists($from, 'first')) {
                    $fromAddr = $from->first();
                    if ($fromAddr) {
                        // Check if it's an Address object with mail property
                        if (is_object($fromAddr) && isset($fromAddr->mail)) {
                            $fromStr = ($fromAddr->personal ?? '') . ' <' . ($fromAddr->mail ?? '') . '>';
                        } elseif (is_string($fromAddr)) {
                            // If it's already a string, use it directly
                            $fromStr = $fromAddr;
                        }
                    }
                } elseif (method_exists($from, 'toString')) {
                    // Fallback to toString if first() doesn't work
                    $fromStr = $from->toString();
                } elseif (is_string($from)) {
                    $fromStr = $from;
                }
            } catch (Exception $e) {
                log_activity('Error extracting From address: ' . $e->getMessage());
            }
        }
        
        // Handle to addresses safely
        $toArray = [];
        if ($to && method_exists($to, 'all')) {
            try {
                $toAll = $to->all();
                if (is_countable($toAll) && count($toAll) > 0) {
                    $toArray = array_map(function($address) {
                        return ($address->personal ?? '') . ' <' . ($address->mail ?? '') . '>';
                    }, $toAll);
                }
            } catch (Exception $e) {
                log_activity('Error getting To addresses: ' . $e->getMessage());
            }
        }
        
        // Handle cc addresses safely
        $ccArray = [];
        if ($cc && method_exists($cc, 'count') && method_exists($cc, 'all')) {
            try {
                if ($cc->count() > 0) {
                    $ccAll = $cc->all();
                    if (is_countable($ccAll) && count($ccAll) > 0) {
                        $ccArray = array_map(function($address) {
                            return ($address->personal ?? '') . ' <' . ($address->mail ?? '') . '>';
                        }, $ccAll);
                    }
                }
            } catch (Exception $e) {
                log_activity('Error getting CC addresses: ' . $e->getMessage());
            }
        }
        
        // Extract threading headers
        $messageId = '';
        $inReplyTo = '';
        $references = '';
        
        try {
            $msgIdAttr = $message->getMessageId();
            if ($msgIdAttr && method_exists($msgIdAttr, 'first')) {
                $messageId = $msgIdAttr->first() ?? '';
            } elseif ($msgIdAttr && method_exists($msgIdAttr, 'toString')) {
                $messageId = $msgIdAttr->toString();
            }
            
            $inReplyToAttr = $message->getInReplyTo();
            if ($inReplyToAttr) {
                if (is_array($inReplyToAttr)) {
                    $inReplyTo = !empty($inReplyToAttr) ? $inReplyToAttr[0] : '';
                } elseif (method_exists($inReplyToAttr, 'first')) {
                    $inReplyTo = $inReplyToAttr->first() ?? '';
                } elseif (method_exists($inReplyToAttr, 'toString')) {
                    $inReplyTo = $inReplyToAttr->toString();
                }
            }
            
            $referencesAttr = $message->getReferences();
            if ($referencesAttr) {
                if (is_array($referencesAttr)) {
                    $references = implode(' ', $referencesAttr);
                } elseif (method_exists($referencesAttr, 'all')) {
                    $refs = $referencesAttr->all();
                    $references = is_array($refs) ? implode(' ', $refs) : '';
                } elseif (method_exists($referencesAttr, 'toString')) {
                    $references = $referencesAttr->toString();
                }
            }
        } catch (Exception $e) {
            log_activity('Error extracting threading headers: ' . $e->getMessage());
        }
        
        $replyToArray = [];
        try {
            $replyToAttr = $message->getReplyTo();
            if ($replyToAttr && method_exists($replyToAttr, 'all')) {
                $replyToAll = $replyToAttr->all();
                if (is_countable($replyToAll) && count($replyToAll) > 0) {
                    foreach ($replyToAll as $addr) {
                        if (is_object($addr) && !empty($addr->mail)) {
                            $replyToArray[] = $addr->mail;
                        } elseif (is_string($addr) && trim($addr) !== '') {
                            $replyToArray[] = trim($addr);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {}

        $msgUid = $message->getUid();
        if ($msgUid) {
            $this->replyToCache[$msgUid] = $replyToArray;
        }

        $subjectStr = '';
        try {
            $subjAttr = $message->getSubject();
            if (is_object($subjAttr) && method_exists($subjAttr, 'toString')) {
                $subjectStr = $subjAttr->toString();
            } else {
                $subjectStr = (string)($subjAttr ?? '');
            }
        } catch (\Throwable $e) {}

        $formatted = [
            'uid' => $msgUid,
            'subject' => $subjectStr,
            'from' => $fromStr,
            'reply_to' => $replyToArray,
            'to' => $toArray,
            'cc' => $ccArray,
            'date' => $this->getMessageDate($message),
            'unread' => $this->isMessageUnread($message),
            'answered' => $this->isMessageAnswered($message),
            'deleted' => $this->isMessageDeleted($message),
            'message_id' => $messageId,
            'in_reply_to' => $inReplyTo,
            'references' => $references,
        ];
        
        if ($withbody) {
            $bodyData = $this->getBody($message);
            $formatted['body'] = $bodyData['body'];
            $formatted['html'] = $bodyData['html'];

            // Preserve full attachment metadata (including content_id & data) extracted by getBody()
            if (!empty($bodyData['attachments'])) {
                $formatted['attachments'] = $bodyData['attachments'];
            } else {
                $formatted['attachments'] = [];
                try {
                    if (!$message->getBodies()) {
                        $message->parseBody();
                    }

                    $attachments = $message->getAttachments();
                    if ($attachments && method_exists($attachments, 'count') && $attachments->count() > 0) {
                        $attachmentIndex = 0;
                        foreach ($attachments as $attachment) {
                            $name = '';
                            try {
                                if (method_exists($attachment, 'getName')) {
                                    $name = $attachment->getName();
                                }
                                if (empty($name) && property_exists($attachment, 'name')) {
                                    $name = $attachment->name;
                                }
                                if (empty($name) && isset($attachment->name)) {
                                    $name = $attachment->name;
                                }
                            } catch (Exception $e) {}

                            if (empty($name) || strtolower(trim((string)$name)) === 'undefined') {
                                $name = 'attachment_' . ($attachmentIndex + 1);
                            }

                            $size = 0;
                            try {
                                if (method_exists($attachment, 'getSize')) {
                                    $size = $attachment->getSize();
                                } elseif (isset($attachment->size)) {
                                    $size = $attachment->size;
                                }
                            } catch (Exception $e) {}

                            $cid = '';
                            try {
                                if (method_exists($attachment, 'getId')) {
                                    $cid = trim((string)$attachment->getId(), "<> \t\r\n");
                                } elseif (isset($attachment->id)) {
                                    $cid = trim((string)$attachment->id, "<> \t\r\n");
                                }
                            } catch (Exception $e) {}

                            $formatted['attachments'][] = [
                                'name'       => $name,
                                'size'       => $size,
                                'filename'   => $name,
                                'content_id' => $cid,
                            ];

                            $attachmentIndex++;
                        }
                    }
                } catch (Exception $e) {
                    log_activity('Error getting attachments: ' . $e->getMessage());
                }
            }
        } else {
            $formatted['body'] = null;
            $formatted['html'] = false;
            $formatted['attachments'] = [];
        }
        
        return $formatted;
    }
    
    /**
     * Get message date safely
     *
     * @param Message $message
     * @return string
     */
    private function getMessageDate(Message $message)
    {
        try {
            $dateAttr = $message->getDate();
            if ($dateAttr && method_exists($dateAttr, 'toDate')) {
                $carbonDate = $dateAttr->toDate();
                if ($carbonDate instanceof \Carbon\Carbon) {
                    return $carbonDate->format('Y-m-d H:i:s');
                }
            }
            // Fallback: try to get first value
            if ($dateAttr && method_exists($dateAttr, 'first')) {
                $dateValue = $dateAttr->first();
                if ($dateValue) {
                    if ($dateValue instanceof \Carbon\Carbon) {
                        return $dateValue->format('Y-m-d H:i:s');
                    }
                    if (is_string($dateValue)) {
                        $parsed = \Carbon\Carbon::parse($dateValue);
                        return $parsed->format('Y-m-d H:i:s');
                    }
                }
            }
        } catch (\Throwable $e) {
            log_activity('Error parsing message date: ' . $e->getMessage());
        }
        
        // Final fallback
        return date('Y-m-d H:i:s');
    }
    
    /**
     * Check if message is unread (not seen)
     *
     * @param Message $message
     * @return bool
     */
    private function isMessageUnread(Message $message)
    {
        try {
            $flags = $message->getFlags();
            if ($flags && method_exists($flags, 'get')) {
                $seenFlag = $flags->get("seen");
                return $seenFlag === null; // Not seen = unread
            }
        } catch (Exception $e) {
            log_activity('Error checking unread status: ' . $e->getMessage());
        }
        return true; // Default to unread if we can't determine
    }
    
    /**
     * Check if message is answered
     *
     * @param Message $message
     * @return bool
     */
    private function isMessageAnswered(Message $message)
    {
        try {
            $flags = $message->getFlags();
            if ($flags && method_exists($flags, 'get')) {
                $answeredFlag = $flags->get("answered");
                return $answeredFlag !== null;
            }
        } catch (Exception $e) {
            // Ignore errors
        }
        return false;
    }
    
    /**
     * Check if message is deleted
     *
     * @param Message $message
     * @return bool
     */
    private function isMessageDeleted(Message $message)
    {
        try {
            $flags = $message->getFlags();
            if ($flags && method_exists($flags, 'get')) {
                $deletedFlag = $flags->get("deleted");
                return $deletedFlag !== null;
            }
        } catch (Exception $e) {
            // Ignore errors
        }
        return false;
    }
    
    /**
     * Get email body
     *
     * @param mixed $message Message object or UID
     * @return array
     */
    public function getBody($message)
    {
        if (is_numeric($message)) {
            $uid = (int)$message;
            if (isset($this->messageCache[$uid]) && $this->messageCache[$uid] instanceof Message) {
                $message = $this->messageCache[$uid];
            } else {
                // If UID provided, get message first with body
                try {
                    $message = $this->currentFolder->messages()
                        ->softFail(true)
                        ->leaveUnread()
                        ->setFetchBody(true)
                        ->setFetchFlags(true)
                        ->getMessageByUid($uid);
                    if ($message instanceof Message) {
                        if (count($this->messageCache) >= 5) {
                            array_shift($this->messageCache);
                        }
                        $this->messageCache[$uid] = $message;
                    }
                } catch (\Throwable $e) {
                    log_activity('Get body error for UID ' . $uid . ': ' . $e->getMessage());
                    return ['body' => '', 'html' => false, 'attachments' => []];
                }
            }
        }
        
        if (!$message instanceof Message) {
            return ['body' => '', 'html' => false, 'attachments' => []];
        }

        try {
            if (empty($message->getBodies())) {
                $message->parseBody();
            }
        } catch (\Throwable $e) {}
        
        $htmlBody = $message->getHTMLBody();
        $textBody = $message->getTextBody();
        
        $attachments = [];
        try {
            $attCollection = $message->getAttachments();
            if ($attCollection && method_exists($attCollection, 'count') && $attCollection->count() > 0) {
                $idx = 0;
                foreach ($attCollection as $att) {
                    $name = '';
                    try {
                        if (method_exists($att, 'getName')) { $name = $att->getName(); }
                        if (empty($name) && isset($att->name)) { $name = $att->name; }
                    } catch (\Throwable $e) {}
                    $content = '';
                    try {
                        if (method_exists($att, 'getContent')) {
                            $content = $att->getContent();
                        } elseif (property_exists($att, 'content')) {
                            $content = $att->content;
                        }
                    } catch (\Throwable $e) {}

                    $contentId = '';
                    try {
                        if (method_exists($att, 'getId')) { $contentId = trim((string)$att->getId(), "<> \t\r\n"); }
                        elseif (isset($att->id)) { $contentId = trim((string)$att->id, "<> \t\r\n"); }
                    } catch (\Throwable $e) {}
                    $disposition = '';
                    try {
                        if (method_exists($att, 'getDisposition')) { $disposition = strtolower(trim((string)$att->getDisposition())); }
                        elseif (isset($att->disposition)) { $disposition = strtolower(trim((string)$att->disposition)); }
                    } catch (\Throwable $e) {}
                    $contentType = '';
                    try {
                        if (method_exists($att, 'getContentType')) { $contentType = strtolower(trim((string)$att->getContentType())); }
                        elseif (isset($att->content_type)) { $contentType = strtolower(trim((string)$att->content_type)); }
                    } catch (\Throwable $e) {}

                    $extMap = [
                        'image/png'     => 'png',
                        'image/jpeg'    => 'jpg',
                        'image/jpg'     => 'jpg',
                        'image/gif'     => 'gif',
                        'image/webp'    => 'webp',
                        'image/svg+xml' => 'svg',
                        'image/bmp'     => 'bmp',
                    ];
                    $cleanName = trim((string)$name);
                    if ($cleanName === '' || strtolower($cleanName) === 'undefined') {
                        $cidStem = $contentId !== '' ? preg_replace('/[^a-zA-Z0-9._-]/', '_', explode('@', $contentId)[0]) : '';
                        $cleanName = ($cidStem !== '' ? $cidStem : ('inline_' . ($idx + 1)));
                    }
                    if (pathinfo($cleanName, PATHINFO_EXTENSION) === '' && isset($extMap[$contentType])) {
                        $cleanName .= '.' . $extMap[$contentType];
                    }

                    $attachments[] = [
                        'name'        => $cleanName,
                        'filename'    => $cleanName,
                        'content_id'  => $contentId,
                        'disposition' => $disposition,
                        'size'        => method_exists($att, 'getSize') ? $att->getSize() : ($att->size ?? 0),
                        'data'        => $content
                    ];
                    $idx++;
                }
            }
        } catch (\Throwable $e) {}

        return [
            'body' => $htmlBody ?: $textBody,
            'html' => !empty($htmlBody),
            'attachments' => $attachments
        ];
    }
    
    /**
     * Get attachment
     *
     * @param int $uid
     * @param int $index
     * @return array|false
     */
    public function getAttachment($uid, $index = 0)
    {
        if (!$this->currentFolder) {
            return false;
        }
        
        try {
            $uidKey = (int)$uid;
            if (isset($this->messageCache[$uidKey]) && $this->messageCache[$uidKey] instanceof Message) {
                $message = $this->messageCache[$uidKey];
            } else {
                // Fetch message with body and attachments
                $message = $this->currentFolder->messages()
                    ->softFail(true)
                    ->leaveUnread()
                    ->setFetchBody(true)
                    ->setFetchFlags(true)
                    ->getMessageByUid($uid);
            }
            
            if (!$message) {
                return false;
            }
            
            // Parse body to load attachments
            if (empty($message->getBodies())) {
                $message->parseBody();
            }
            
            $attachments = $message->getAttachments();
            if (!$attachments) {
                return false;
            }
            
            $attachmentCount = $attachments->count();
            if (!$attachmentCount || $attachmentCount <= $index) {
                return false;
            }
            
            // Convert collection to array to access by numeric index
            // AttachmentCollection extends PaginatedCollection which may not support numeric get()
            $attachmentsArray = $attachments->all();
            if (!isset($attachmentsArray[$index])) {
                // Try alternative: iterate to find by index
                $currentIndex = 0;
                $attachment = null;
                foreach ($attachments as $att) {
                    if ($currentIndex == $index) {
                        $attachment = $att;
                        break;
                    }
                    $currentIndex++;
                }
                
                if (!$attachment) {
                    return false;
                }
            } else {
                $attachment = $attachmentsArray[$index];
            }
            
            if (!$attachment) {
                return false;
            }
            
            
            // Get attachment content - try multiple methods
            $content = '';
            try {
                // Method 1: Use getContent() method
                if (method_exists($attachment, 'getContent')) {
                    $content = $attachment->getContent();
                }
                
                // Method 2: Access content property directly
                if (empty($content) && property_exists($attachment, 'content')) {
                    $content = $attachment->content;
                }
                
                // Method 3: Try magic getter
                if (empty($content)) {
                    try {
                        $reflection = new \ReflectionClass($attachment);
                        if ($reflection->hasProperty('content')) {
                            $prop = $reflection->getProperty('content');
                            $prop->setAccessible(true);
                            $content = $prop->getValue($attachment);
                        }
                    } catch (\ReflectionException $e) {
                        // Ignore reflection errors
                    }
                }
                
                // Method 4: Try accessing as array/object
                if (empty($content) && is_object($attachment)) {
                    try {
                        $content = $attachment->content ?? '';
                    } catch (Exception $e) {
                        // Ignore
                    }
                }
            } catch (Exception $e) {
                // Silent fail
            }
            
            // Get attachment name - try multiple methods
            $name = '';
            try {
                // Method 1: Try getName() method (magic method)
                try {
                    $name = $attachment->getName();
                } catch (Exception $e) {
                    // Ignore
                }
                
                // Method 2: Try direct property access
                if (empty($name) && property_exists($attachment, 'name')) {
                    $name = $attachment->name;
                }
                
                // Method 3: Try isset check
                if (empty($name) && isset($attachment->name)) {
                    $name = $attachment->name;
                }
                
                // Method 4: Try reflection to access protected/private property
                if (empty($name)) {
                    try {
                        $reflection = new \ReflectionClass($attachment);
                        if ($reflection->hasProperty('name')) {
                            $prop = $reflection->getProperty('name');
                            $prop->setAccessible(true);
                            $name = $prop->getValue($attachment);
                        }
                    } catch (\ReflectionException $e) {
                        // Ignore reflection errors
                    }
                }
                
                // Method 5: Try accessing attributes array (if it exists)
                if (empty($name) && property_exists($attachment, 'attributes')) {
                    try {
                        $reflection = new \ReflectionClass($attachment);
                        if ($reflection->hasProperty('attributes')) {
                            $prop = $reflection->getProperty('attributes');
                            $prop->setAccessible(true);
                            $attrs = $prop->getValue($attachment);
                            if (is_array($attrs) && isset($attrs['name'])) {
                                $name = $attrs['name'];
                            }
                        }
                    } catch (\ReflectionException $e) {
                        // Ignore
                    }
                }
            } catch (Exception $e) {
                // Silent fail
            }
            
            // Get attachment size
            $size = 0;
            try {
                if (method_exists($attachment, 'getSize')) {
                    $size = $attachment->getSize();
                } elseif (property_exists($attachment, 'size')) {
                    $size = $attachment->size;
                } elseif (isset($attachment->size)) {
                    $size = $attachment->size;
                }
            } catch (Exception $e) {
                // Ignore size errors
            }
            
            // Only use fallback if name is truly empty
            if (empty($name) || trim($name) === '') {
                $name = 'attachment_' . ($index + 1);
            } else {
                // Clean up the name - remove any null bytes or weird characters
                $name = trim($name);
                $name = str_replace(["\0", "\r", "\n"], '', $name);
            }
            
            $result = [
                'name' => $name,
                'size' => $size,
                'content' => $content,
            ];
            
            return $result;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Mark message as read/unread
     *
     * @param int $uid
     * @param bool $seen
     * @return bool
     */
    /**
     * Set message as seen/unseen
     *
     * @param int $uid
     * @param bool $seen
     * @return bool
     */
    public function setUnseenMessage($uid, $seen = true)
    {
        if (!$this->currentFolder) {
            return false;
        }
        
        try {
            $message = $this->currentFolder->messages()->getMessageByUid($uid);
            
            if (!$message) {
                return false;
            }
            
            if ($seen) {
                // Mark as read by setting the "Seen" flag
                $message->setFlag("Seen");
            } else {
                // Mark as unread by removing the "Seen" flag
                $message->unsetFlag("Seen");
            }
            
            return true;
        } catch (Exception $e) {
            log_activity('Set unseen message error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get reply-to addresses
     *
     * @param int $uid
     * @return array
     */
    public function getReplyToAddresses($uid)
    {
        if (isset($this->replyToCache[$uid])) {
            return $this->replyToCache[$uid];
        }
        $uidKey = (int)$uid;
        if (isset($this->replyToCache[$uidKey])) {
            return $this->replyToCache[$uidKey];
        }
        if (!$this->currentFolder) {
            return [];
        }
        
        try {
            if (isset($this->messageCache[$uidKey]) && $this->messageCache[$uidKey] instanceof Message) {
                $message = $this->messageCache[$uidKey];
            } else {
                $message = $this->currentFolder->messages()
                    ->softFail(true)
                    ->leaveUnread()
                    ->setFetchBody(false)
                    ->setFetchFlags(false)
                    ->getMessageByUid($uid);
            }
            
            if (!$message) {
                return [];
            }
            
            $replyTo = $message->getReplyTo();
            if (!$replyTo || !method_exists($replyTo, 'all')) {
                return [];
            }
            
            $replyToAll = $replyTo->all();
            if (!is_countable($replyToAll) || count($replyToAll) === 0) {
                return [];
            }
            
            $addrs = array_values(array_filter(array_map(function($address) {
                return is_object($address) ? ($address->mail ?? '') : (is_string($address) ? trim($address) : '');
            }, $replyToAll)));
            $this->replyToCache[$uidKey] = $addrs;
            return $addrs;
        } catch (\Throwable $e) {
            log_activity('Get reply-to error: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Close connection
     */
    public function close()
    {
        if ($this->client) {
            try {
                $this->client->disconnect();
            } catch (Exception $e) {
                // Ignore disconnect errors
            }
        }
    }
    
    public function __destruct()
    {
        $this->close();
    }
}
