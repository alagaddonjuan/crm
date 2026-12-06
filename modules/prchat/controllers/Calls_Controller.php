<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Calls Controller: Signaling endpoints for WebRTC calls
 * Supports both staff-to-staff and staff-to-client calls
 */
class Calls_Controller extends AdminController
{

    public function __construct()
    {
        parent::__construct();

        if (!$this->app_modules->is_active('prchat')) {
            redirect('admin');
        }

        if (get_option('pusher_chat_enabled') != '1') {
            show_error(_l('chat_pusher_not_enabled'));
        }
        $this->load->library('App_pusher');
    }

    /**
     * Staff call signaling trace (enable in application/config/config.php: log_threshold >= 2 for DEBUG).
     */
    private function logCallDebug($message, array $context = [])
    {
        $suffix = $context ? ' ' . json_encode($context) : '';
        log_message('DEV', 'prchat calls: ' . $message . $suffix);
    }

    /**
     * Get the appropriate channel based on recipient type
     * @param int $toId Recipient ID
     * @param string $recipientType 'staff' or 'client'
     * @return string Channel name
     */
    private function getChannel($toId, $recipientType = 'staff')
    {
        if ($recipientType === 'client') {
            return CHAT_CALLS_CLIENT_CHANNEL_PREFIX . $toId;
        }
        return CHAT_CALLS_STAFF_CHANNEL_PREFIX . $toId;
    }

    /**
     * Get caller info (avatar, name) based on caller type
     * @param int $fromId Caller ID
     * @param string $callerType 'staff' or 'client'
     * @return array ['avatar' => ..., 'name' => ...]
     */
    private function getCallerInfo($fromId, $callerType = 'staff')
    {
        if ($callerType === 'client') {
            // Get client/contact info
            $this->load->model('clients_model');
            $contact = $this->clients_model->get_contact((int)$fromId);
            $avatar = '';
            $name = '';
            if ($contact) {
                $name = $contact->firstname . ' ' . $contact->lastname;
                // Contact profile image
                if (function_exists('contact_profile_image_url')) {
                    $avatar = contact_profile_image_url((int)$fromId, 'small');
                }
            }
            return ['avatar' => $avatar, 'name' => $name];
        }

        // Staff info
        $avatar = function_exists('staff_profile_image_url') ? staff_profile_image_url((int)$fromId, 'small') : '';
        $name = function_exists('get_staff_full_name') ? get_staff_full_name((int)$fromId) : '';
        return ['avatar' => $avatar, 'name' => $name];
    }

    /**
     * Use posted from_id only when it matches the logged-in staff (avoids spoofing if POST is tampered).
     */
    private function resolveStaffFromId()
    {
        $sid  = (int) get_staff_user_id();
        $post = (int) $this->input->post('from_id');
        $this->logCallDebug('resolveStaffFromId', ['post' => $post, 'sid' => $sid]);

        return ($post > 0 && $post === $sid) ? $post : $sid;
    }

    /**
     * Send call offer to callee
     */
    public function startCall()
    {
        $fromId = $this->resolveStaffFromId();
        $toId   = $this->input->post('to_id');
        $sdp    = $this->input->post('sdp');
        $isVideo = (bool)$this->input->post('is_video');
        $recipientType = $this->input->post('recipient_type') ?: 'staff';
        $callerType = $this->input->post('caller_type') ?: 'staff';

        $channel = $this->getChannel($toId, $recipientType);
        $callerInfo = $this->getCallerInfo($fromId, $callerType);

        $payload = [
            'from_id' => (int)$fromId,
            'to_id'   => (int)$toId,
            'sdp'     => $sdp,
            'is_video' => $isVideo,
            'from_avatar' => $callerInfo['avatar'],
            'from_name' => $callerInfo['name'],
            'caller_type' => $callerType,
            'recipient_type' => $recipientType,
        ];

        $sdpLen = is_string($sdp) ? strlen($sdp) : 0;
        $this->logCallDebug('startCall trigger call-offer', [
            'channel'         => $channel,
            'from_id'         => (int) $fromId,
            'to_id'           => (int) $toId,
            'is_video'        => $isVideo,
            'recipient_type'  => $recipientType,
            'sdp_chars'       => $sdpLen,
        ]);

        $this->app_pusher->trigger($channel, 'call-offer', $payload);
        echo json_encode(['success' => true]);
    }

    /**
     * Answer call with SDP
     */
    public function answerCall()
    {
        $fromId = $this->resolveStaffFromId(); // callee
        $toId   = $this->input->post('to_id');   // caller
        $sdp    = $this->input->post('sdp');
        $isVideo = (bool)$this->input->post('is_video');
        $recipientType = $this->input->post('recipient_type') ?: 'staff';
        $callerType = $this->input->post('caller_type') ?: 'staff';

        $channel = $this->getChannel($toId, $recipientType);
        $callerInfo = $this->getCallerInfo($fromId, $callerType);

        $payload = [
            'from_id' => (int)$fromId,
            'to_id'   => (int)$toId,
            'sdp'     => $sdp,
            'is_video' => $isVideo,
            'from_avatar' => $callerInfo['avatar'],
            'from_name' => $callerInfo['name'],
            'caller_type' => $callerType,
            'recipient_type' => $recipientType,
        ];

        $sdpLen = is_string($sdp) ? strlen($sdp) : 0;
        $this->logCallDebug('answerCall trigger call-answer', [
            'channel'        => $channel,
            'from_id'        => (int) $fromId,
            'to_id'          => (int) $toId,
            'is_video'       => $isVideo,
            'recipient_type' => $recipientType,
            'sdp_chars'      => $sdpLen,
        ]);

        $this->app_pusher->trigger($channel, 'call-answer', $payload);
        echo json_encode(['success' => true]);
    }

    /**
     * Relay ICE candidate
     */
    public function iceCandidate()
    {
        $fromId = $this->resolveStaffFromId();
        $toId   = $this->input->post('to_id');
        $candidate = $this->input->post('candidate');
        $recipientType = $this->input->post('recipient_type') ?: 'staff';

        $channel = $this->getChannel($toId, $recipientType);
        $payload = [
            'from_id' => (int)$fromId,
            'to_id'   => (int)$toId,
            'candidate' => $candidate,
        ];
        $this->logCallDebug('iceCandidate call-ice', [
            'channel' => $channel,
            'from_id' => (int) $fromId,
            'to_id'   => (int) $toId,
        ]);
        $this->app_pusher->trigger($channel, 'call-ice', $payload);
        echo json_encode(['success' => true]);
    }

    /**
     * Hangup
     */
    public function hangup()
    {
        $fromId = $this->resolveStaffFromId();
        $toId   = $this->input->post('to_id');
        $recipientType = $this->input->post('recipient_type') ?: 'staff';

        $channel = $this->getChannel($toId, $recipientType);
        $payload = [
            'from_id' => (int)$fromId,
            'to_id'   => (int)$toId,
        ];
        $this->logCallDebug('hangup call-hangup', ['channel' => $channel, 'from_id' => (int) $fromId, 'to_id' => (int) $toId]);
        $this->app_pusher->trigger($channel, 'call-hangup', $payload);
        echo json_encode(['success' => true]);
    }

    /**
     * Decline (callee explicitly declines before answering)
     */
    public function decline()
    {
        $fromId = $this->resolveStaffFromId(); // callee
        $toId   = $this->input->post('to_id');   // caller
        $recipientType = $this->input->post('recipient_type') ?: 'staff';

        $channel = $this->getChannel($toId, $recipientType);
        $payload = [
            'from_id' => (int)$fromId,
            'to_id'   => (int)$toId,
        ];
        $this->logCallDebug('decline call-declined', ['channel' => $channel, 'from_id' => (int) $fromId, 'to_id' => (int) $toId]);
        $this->app_pusher->trigger($channel, 'call-declined', $payload);
        echo json_encode(['success' => true]);
    }

    /**
     * Notify about mute status change
     */
    public function muteStatus()
    {
        $fromId = $this->resolveStaffFromId();
        $toId   = $this->input->post('to_id');
        $isMuted = (bool)$this->input->post('is_muted');
        $recipientType = $this->input->post('recipient_type') ?: 'staff';

        $channel = $this->getChannel($toId, $recipientType);
        $payload = [
            'from_id' => (int)$fromId,
            'to_id'   => (int)$toId,
            'is_muted' => $isMuted,
        ];
        $this->logCallDebug('muteStatus call-mute-status', ['channel' => $channel, 'from_id' => (int) $fromId, 'to_id' => (int) $toId]);
        $this->app_pusher->trigger($channel, 'call-mute-status', $payload);
        echo json_encode(['success' => true]);
    }

    /**
     * Start group call: notifies all online group members via their calls channel
     */
    public function startGroupCall()
    {
        $fromId = $this->resolveStaffFromId();
        $groupId = (int)$this->input->post('group_id');
        $isVideo = (bool)$this->input->post('is_video');
        $callId = $this->input->post('call_id') ?: ('grp_call_' . $groupId . '_' . time());
        $groupName = $this->input->post('group_name');

        if (!$groupId) {
            echo json_encode(['success' => false, 'error' => 'Missing group_id']);
            return;
        }

        $this->load->model('prchat_model', 'chat_model');

        if (empty($groupName)) {
            $this->db->select('group_name');
            $this->db->where('id', $groupId);
            $grp = $this->db->get(db_prefix() . 'chatgroups')->row();
            if ($grp && !empty($grp->group_name)) {
                $groupName = str_replace(CHAT_GROUP_PRESENCE_PREFIX, '', $grp->group_name);
            } else {
                $groupName = 'Group #' . $groupId;
            }
        }

        $callerInfo = $this->getCallerInfo($fromId, 'staff');
        $members = $this->chat_model->getCurrentGroupUsers($groupId);

        $payload = [
            'group_id'      => $groupId,
            'group_name'    => $groupName,
            'call_id'       => $callId,
            'caller_id'     => (int)$fromId,
            'caller_name'   => $callerInfo['name'],
            'caller_avatar' => $callerInfo['avatar'],
            'is_video'      => $isVideo,
            'created_at'    => time(),
        ];

        $notified = [];
        $memberDetails = [];
        if (!empty($members)) {
            foreach ($members as $m) {
                $memberId = (int)$m['member_id'];
                if ($memberId > 0 && $memberId !== (int)$fromId) {
                    $channel = $this->getChannel($memberId, 'staff');
                    $this->app_pusher->trigger($channel, 'group-call-invite', $payload);
                    $notified[] = $memberId;
                    $mInfo = $this->getCallerInfo($memberId, 'staff');
                    $memberDetails[] = [
                        'id'     => $memberId,
                        'name'   => $mInfo['name'] ?: trim(($m['firstname'] ?? '') . ' ' . ($m['lastname'] ?? '')),
                        'avatar' => $mInfo['avatar'],
                        'status' => 'ringing',
                    ];
                }
            }
        }

        $this->logCallDebug('startGroupCall dispatched invite', [
            'group_id'   => $groupId,
            'group_name' => $groupName,
            'from_id'    => $fromId,
            'call_id'    => $callId,
            'notified'   => $notified,
        ]);

        echo json_encode([
            'success'        => true,
            'call_id'        => $callId,
            'group_name'     => $groupName,
            'notified_count' => count($notified),
            'members'        => $notified,
            'member_details' => $memberDetails,
        ]);
    }

    /**
     * WebRTC signaling relay between group members
     */
    public function groupSignal()
    {
        $fromId = $this->resolveStaffFromId();
        $toId = (int)$this->input->post('to_id');
        $groupId = (int)$this->input->post('group_id');
        $callId = $this->input->post('call_id');
        $signalType = $this->input->post('signal_type');
        $signalData = $this->input->post('signal_data');
        $extraPeerIds = $this->input->post('peer_ids');

        if (!$groupId) {
            echo json_encode(['success' => false, 'error' => 'Missing group_id']);
            return;
        }

        $callerInfo = $this->getCallerInfo($fromId, 'staff');

        $payload = [
            'from_id'     => (int)$fromId,
            'from_name'   => $callerInfo['name'],
            'from_avatar' => $callerInfo['avatar'],
            'to_id'       => (int)$toId,
            'group_id'    => (int)$groupId,
            'call_id'     => $callId,
            'signal_type' => $signalType,
            'signal_data' => $signalData,
        ];

        if ($toId <= 0) {
            // Broadcast to all other group members + any active extra peers invited mid-call
            $this->load->model('prchat_model', 'chat_model');
            $members = $this->chat_model->getCurrentGroupUsers($groupId);
            $sentIds = [];
            if (!empty($members)) {
                foreach ($members as $m) {
                    $mid = (int)$m['member_id'];
                    if ($mid > 0 && $mid !== (int)$fromId && !isset($sentIds[$mid])) {
                        $sentIds[$mid] = true;
                        $ch = $this->getChannel($mid, 'staff');
                        $this->app_pusher->trigger($ch, 'group-call-signal', $payload);
                    }
                }
            }
            if (!empty($extraPeerIds)) {
                $extras = is_array($extraPeerIds) ? $extraPeerIds : explode(',', (string)$extraPeerIds);
                foreach ($extras as $eid) {
                    $mid = (int)$eid;
                    if ($mid > 0 && $mid !== (int)$fromId && !isset($sentIds[$mid])) {
                        $sentIds[$mid] = true;
                        $ch = $this->getChannel($mid, 'staff');
                        $this->app_pusher->trigger($ch, 'group-call-signal', $payload);
                    }
                }
            }
        } else {
            // Targeted to a specific peer
            $channel = $this->getChannel($toId, 'staff');
            $this->app_pusher->trigger($channel, 'group-call-signal', $payload);
        }

        $this->logCallDebug('groupSignal relayed', [
            'signal_type' => $signalType,
            'from_id'     => $fromId,
            'to_id'       => $toId,
            'group_id'    => $groupId,
            'call_id'     => $callId,
        ]);

        echo json_encode(['success' => true]);
    }

    /**
     * Mid-call SDP renegotiation (e.g. Voice Call -> Screen Share / Camera Upgrade)
     */
    public function renegotiate()
    {
        $fromId = $this->resolveStaffFromId();
        $toId   = (int) $this->input->post('to_id');
        $sdp    = $this->input->post('sdp');
        $recipientType = $this->input->post('recipient_type') ?: 'staff';
        $callerType    = $this->input->post('caller_type') ?: 'staff';

        if (!$toId || !$sdp) {
            echo json_encode(['success' => false, 'error' => 'Missing to_id or sdp']);
            return;
        }

        $channel = $this->getChannel($toId, $recipientType);
        $payload = [
            'from_id'        => (int) $fromId,
            'to_id'          => (int) $toId,
            'sdp'            => $sdp,
            'caller_type'    => $callerType,
            'recipient_type' => $recipientType,
        ];

        $this->logCallDebug('renegotiate trigger call-renegotiate', [
            'channel' => $channel,
            'from_id' => (int) $fromId,
            'to_id'   => (int) $toId,
        ]);

        $this->app_pusher->trigger($channel, 'call-renegotiate', $payload);
        echo json_encode(['success' => true]);
    }

    /**
     * Send live emoji reaction / raise-hand emotion during 1-on-1 call
     */
    public function reaction()
    {
        $fromId = $this->resolveStaffFromId();
        $toId   = (int) $this->input->post('to_id');
        $emoji  = $this->input->post('emoji');
        $recipientType = $this->input->post('recipient_type') ?: 'staff';

        if (!$toId || !$emoji) {
            echo json_encode(['success' => false, 'error' => 'Missing to_id or emoji']);
            return;
        }

        $channel = $this->getChannel($toId, $recipientType);
        $callerInfo = $this->getCallerInfo($fromId, 'staff');

        $payload = [
            'from_id'   => (int) $fromId,
            'from_name' => $callerInfo['name'],
            'to_id'     => (int) $toId,
            'emoji'     => $emoji,
        ];

        $this->app_pusher->trigger($channel, 'call-reaction', $payload);
        echo json_encode(['success' => true]);
    }

    /**
     * Re-ring an invited group member or invite another staff member mid-call
     */
    public function ringMember()
    {
        $fromId = $this->resolveStaffFromId();
        $targetId = (int) $this->input->post('target_id');
        $groupId = (int) $this->input->post('group_id');
        $groupName = $this->input->post('group_name') ?: ('Group #' . $groupId);
        $callId = $this->input->post('call_id');
        $isVideo = (bool) $this->input->post('is_video');

        if (!$targetId || !$groupId || !$callId) {
            echo json_encode(['success' => false, 'error' => 'Missing required parameters']);
            return;
        }

        $callerInfo = $this->getCallerInfo($fromId, 'staff');
        $targetInfo = $this->getCallerInfo($targetId, 'staff');
        $channel = $this->getChannel($targetId, 'staff');

        $payload = [
            'group_id'      => $groupId,
            'group_name'    => $groupName,
            'call_id'       => $callId,
            'caller_id'     => (int) $fromId,
            'caller_name'   => $callerInfo['name'],
            'caller_avatar' => $callerInfo['avatar'],
            'is_video'      => $isVideo,
            'created_at'    => time(),
        ];

        $this->app_pusher->trigger($channel, 'group-call-invite', $payload);

        echo json_encode([
            'success' => true,
            'member'  => [
                'id'     => $targetId,
                'name'   => $targetInfo['name'] ?: ('Staff #' . $targetId),
                'avatar' => $targetInfo['avatar'],
                'status' => 'ringing',
            ],
        ]);
    }

    /**
     * Fetch active CRM staff list for mid-call invite picker
     */
    public function getCallStaffList()
    {
        $selfId = (int) get_staff_user_id();
        $this->db->select('staffid, firstname, lastname');
        $this->db->from(db_prefix() . 'staff');
        $this->db->where('active', 1);
        $this->db->where('staffid !=', $selfId);
        $this->db->order_by('firstname', 'ASC');
        $rows = $this->db->get()->result_array();

        $staff = [];
        foreach ($rows as $r) {
            $id = (int) $r['staffid'];
            $staff[] = [
                'id'     => $id,
                'name'   => trim($r['firstname'] . ' ' . $r['lastname']),
                'avatar' => function_exists('staff_profile_image_url') ? staff_profile_image_url($id, 'small') : '',
            ];
        }

        echo json_encode(['success' => true, 'staff' => $staff]);
    }

    /**
     * Schedule a meeting & optionally create Perfex Calendar event + group notifications
     */
    public function scheduleMeeting()
    {
        $fromId = $this->resolveStaffFromId();
        $groupId = (int) $this->input->post('group_id');
        $groupName = trim((string) $this->input->post('group_name')) ?: ('Group #' . $groupId);
        $title = trim((string) $this->input->post('title')) ?: ($groupName . ' Sync');
        $scheduledAtRaw = trim((string) $this->input->post('scheduled_at'));
        $isVideo = (bool) $this->input->post('is_video');

        if (!$groupId || empty($scheduledAtRaw)) {
            echo json_encode(['success' => false, 'error' => 'Group and date/time are required']);
            return;
        }

        $ts = strtotime($scheduledAtRaw);
        if (!$ts) {
            echo json_encode(['success' => false, 'error' => 'Invalid date/time format']);
            return;
        }

        $callId = 'mtg_' . $groupId . '_' . $ts . '_' . substr(md5(uniqid('', true)), 0, 6);
        $joinUrl = admin_url('prchat/Prchat_Controller/chat_full_view?tab=groups&group=' . $groupId . '&join_call=' . urlencode($callId) . '&video=' . ($isVideo ? '1' : '0'));

        // Add Perfex Calendar event safely if events table exists
        $eventsTable = db_prefix() . 'events';
        if ($this->db->table_exists($eventsTable)) {
            try {
                $eventData = [
                    'title'       => $title,
                    'description' => 'Q4 Chat Group ' . ($isVideo ? 'Video' : 'Voice') . " Meeting\nJoin Link: " . $joinUrl,
                    'userid'      => (int) $fromId,
                    'start'       => date('Y-m-d H:i:s', $ts),
                    'end'         => date('Y-m-d H:i:s', $ts + 3600),
                    'public'      => 1,
                    'color'       => '#2563eb',
                ];
                if ($this->db->field_exists('isstartnotified', $eventsTable)) {
                    $eventData['isstartnotified'] = 0;
                }
                $this->db->insert($eventsTable, $eventData);
            } catch (\Throwable $e) {
                $this->logCallDebug('scheduleMeeting calendar insert skipped', ['err' => $e->getMessage()]);
            }
        }

        // Notify group members via Perfex notifications
        $this->load->model('prchat_model', 'chat_model');
        $members = $this->chat_model->getCurrentGroupUsers($groupId);
        if (!empty($members) && function_exists('add_notification')) {
            foreach ($members as $m) {
                $mid = (int) $m['member_id'];
                if ($mid > 0 && $mid !== (int) $fromId) {
                    add_notification([
                        'description'     => 'Scheduled ' . ($isVideo ? 'Video' : 'Voice') . ' Meeting: ' . $title . ' (' . date('M d, H:i', $ts) . ')',
                        'touserid'        => $mid,
                        'fromuserid'      => (int) $fromId,
                        'link'            => 'prchat/Prchat_Controller/chat_full_view?tab=groups&group=' . $groupId . '&join_call=' . urlencode($callId) . '&video=' . ($isVideo ? '1' : '0'),
                        'additional_data' => serialize([$groupName, date('Y-m-d H:i', $ts)]),
                    ]);
                }
            }
        }

        // Build standard iCalendar (.ics) content
        $icsStart = gmdate('Ymd\THis\Z', $ts);
        $icsEnd = gmdate('Ymd\THis\Z', $ts + 3600);
        $icsNow = gmdate('Ymd\THis\Z');
        $icsContent = "BEGIN:VCALENDAR\r\n" .
            "VERSION:2.0\r\n" .
            "PRODID:-//Q4ILTD//Q4 Chat Meeting//EN\r\n" .
            "BEGIN:VEVENT\r\n" .
            "UID:" . $callId . "@q4chat\r\n" .
            "DTSTAMP:" . $icsNow . "\r\n" .
            "DTSTART:" . $icsStart . "\r\n" .
            "DTEND:" . $icsEnd . "\r\n" .
            "SUMMARY:" . str_replace(["\r", "\n"], ' ', $title) . "\r\n" .
            "DESCRIPTION:Join Q4 Chat Meeting: " . $joinUrl . "\r\n" .
            "LOCATION:" . $joinUrl . "\r\n" .
            "END:VEVENT\r\n" .
            "END:VCALENDAR\r\n";

        echo json_encode([
            'success'      => true,
            'call_id'      => $callId,
            'title'        => $title,
            'scheduled_at' => date('Y-m-d H:i', $ts),
            'timestamp'    => $ts,
            'join_url'     => $joinUrl,
            'ics_content'  => $icsContent,
        ]);
    }

    /**
     * Generate AI Meeting Summary from transcript, chat log, and metadata
     */
    public function summarizeMeeting()
    {
        $title = trim((string) $this->input->post('title')) ?: 'Team Meeting';
        $groupName = trim((string) $this->input->post('group_name')) ?: 'Group';
        $duration = trim((string) $this->input->post('duration')) ?: '00:00';
        $participants = trim((string) $this->input->post('participants')) ?: 'Team Members';
        $transcript = trim((string) $this->input->post('transcript'));
        $chatLog = trim((string) $this->input->post('chat_log'));

        $sourceText = "Meeting: {$title}\nGroup: {$groupName}\nDuration: {$duration}\nParticipants: {$participants}\n";
        if ($transcript !== '') {
            $sourceText .= "\nSpoken Notes / Transcript:\n{$transcript}\n";
        }
        if ($chatLog !== '') {
            $sourceText .= "\nIn-Call Chat Messages:\n{$chatLog}\n";
        }

        $geminiKey = trim((string) get_option('chatbot_gemini_api_key'));
        $openaiKey = trim((string) get_option('chatbot_openai_api_key'));
        $provider = trim((string) get_option('chatbot_default_provider')) ?: ($geminiKey ? 'gemini' : 'openai');

        $prompt = "You are an executive assistant. Summarize this team meeting concisely into structured sections:\n" .
            "1. **Summary** (2-3 crisp sentences)\n" .
            "2. **Key Discussion Points** (bullet points)\n" .
            "3. **Action Items & Next Steps** (bullet points)\n\n" .
            $sourceText;

        $summary = '';
        $usedAi = false;

        if ($provider === 'gemini' && $geminiKey !== '' && function_exists('curl_init')) {
            try {
                $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . urlencode($geminiKey);
                $body = json_encode([
                    'contents' => [['parts' => [['text' => $prompt]]]],
                ]);
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_POST           => true,
                    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                    CURLOPT_POSTFIELDS     => $body,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 20,
                ]);
                $resp = curl_exec($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($code >= 200 && $code < 300 && $resp) {
                    $decoded = json_decode($resp, true);
                    if (!empty($decoded['candidates'][0]['content']['parts'][0]['text'])) {
                        $summary = trim($decoded['candidates'][0]['content']['parts'][0]['text']);
                        $usedAi = true;
                    }
                }
            } catch (\Throwable $e) {
                $this->logCallDebug('summarizeMeeting gemini error', ['err' => $e->getMessage()]);
            }
        }

        if ($summary === '' && $openaiKey !== '' && function_exists('curl_init')) {
            try {
                $ch = curl_init('https://api.openai.com/v1/chat/completions');
                curl_setopt_array($ch, [
                    CURLOPT_POST           => true,
                    CURLOPT_HTTPHEADER     => [
                        'Content-Type: application/json',
                        'Authorization: Bearer ' . $openaiKey,
                    ],
                    CURLOPT_POSTFIELDS     => json_encode([
                        'model'    => 'gpt-4o-mini',
                        'messages' => [
                            ['role' => 'system', 'content' => 'You summarize internal business meetings cleanly.'],
                            ['role' => 'user', 'content' => $prompt],
                        ],
                    ]),
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 20,
                ]);
                $resp = curl_exec($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($code >= 200 && $code < 300 && $resp) {
                    $decoded = json_decode($resp, true);
                    if (!empty($decoded['choices'][0]['message']['content'])) {
                        $summary = trim($decoded['choices'][0]['message']['content']);
                        $usedAi = true;
                    }
                }
            } catch (\Throwable $e) {
                $this->logCallDebug('summarizeMeeting openai error', ['err' => $e->getMessage()]);
            }
        }

        // Clean structured fallback if no AI API key is set or network unavailable
        if ($summary === '') {
            $summary = "📋 Meeting Summary — {$title} ({$groupName})\n" .
                "⏱ Duration: {$duration}\n" .
                "👥 Participants: {$participants}\n\n";
            if ($transcript !== '') {
                $summary .= "📝 Key Notes & Transcript:\n" . $transcript . "\n\n";
            }
            if ($chatLog !== '') {
                $summary .= "💬 In-Call Chat Highlights:\n" . $chatLog . "\n";
            }
            if ($transcript === '' && $chatLog === '') {
                $summary .= "No spoken notes or chat messages were captured during this session.";
            }
        }

        echo json_encode([
            'success' => true,
            'summary' => $summary,
            'used_ai' => $usedAi,
        ]);
    }
}
