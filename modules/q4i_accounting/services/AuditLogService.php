<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Immutable Append-Only Audit Trail ("Black Box") for Accounting & Finance Operations.
 * Records User, IP, Before/After JSON snapshots, and Action without ever permitting UPDATE or DELETE.
 */
class AuditLogService
{
    /** @var object */
    protected $db;

    public function __construct($db = null)
    {
        if ($db) {
            $this->db = $db;
        } else {
            $CI = &get_instance();
            $this->db = $CI->db;
        }
    }

    /**
     * Record an immutable financial/governance event.
     *
     * @param int    $accClientId
     * @param string $entityTable
     * @param int    $entityId
     * @param string $action
     * @param mixed  $before
     * @param mixed  $after
     * @param int    $staffId
     * @param string $actorName
     * @param string $ipAddress
     * @return int
     */
    public function record(
        $accClientId,
        $entityTable,
        $entityId,
        $action,
        $before = null,
        $after = null,
        $staffId = 0,
        $actorName = '',
        $ipAddress = ''
    ) {
        if ($staffId <= 0 && function_exists('get_staff_user_id')) {
            $staffId = (int) get_staff_user_id();
        }
        if ($actorName === '') {
            $actorName = function_exists('get_staff_full_name') && $staffId > 0
                ? (string) get_staff_full_name($staffId)
                : 'System';
        }
        if ($ipAddress === '') {
            $CI = &get_instance();
            $ipAddress = isset($CI->input) && method_exists($CI->input, 'ip_address')
                ? (string) $CI->input->ip_address()
                : ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        }

        $row = [
            'acc_client_id' => (int) $accClientId,
            'staff_id'      => (int) $staffId,
            'actor_name'    => substr($actorName, 0, 150),
            'ip_address'    => substr($ipAddress, 0, 45),
            'entity_table'  => substr((string) $entityTable, 0, 60),
            'entity_id'     => (int) $entityId,
            'action'        => substr((string) $action, 0, 40),
            'before_json'   => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
            'after_json'    => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE) : null,
            'created_at'    => date('Y-m-d H:i:s'),
        ];

        $this->db->insert(db_prefix() . 'q4i_acc_audit_log', $row);
        return (int) $this->db->insert_id();
    }

    /**
     * Fetch chronological audit log entries (filtered optionally by client or entity).
     *
     * @param int   $accClientId
     * @param array $filters
     * @param int   $limit
     * @return array
     */
    public function getLogs($accClientId = 0, array $filters = [], $limit = 150)
    {
        $table = db_prefix() . 'q4i_acc_audit_log';
        if ((int) $accClientId > 0) {
            $this->db->where('acc_client_id', (int) $accClientId);
        }
        if (!empty($filters['entity_table'])) {
            $this->db->where('entity_table', trim((string) $filters['entity_table']));
        }
        if (!empty($filters['action'])) {
            $this->db->where('action', trim((string) $filters['action']));
        }
        return $this->db->order_by('id', 'DESC')->limit(max(1, min(500, (int) $limit)))->get($table)->result();
    }
}
