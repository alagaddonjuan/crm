<?php defined('BASEPATH') or exit('No direct script access allowed');

class Sa_aggregator_sync
{
    protected $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
    }

    /**
     * Fallback multi-platform aggregator API synchronization
     *
     * @param object $account
     * @param array $settings
     * @return array
     */
    public function sync($account, $settings = [])
    {
        $platform = $account->platform;
        $driver_class = 'sa_' . $platform . '_sync';

        if (file_exists(__DIR__ . '/' . ucfirst($driver_class) . '.php')) {
            $class_name = 'Sa_' . $platform . '_sync';
            $this->CI->load->library('social_analytics/sync/' . $class_name);
            return $this->CI->$driver_class->sync($account, $settings);
        }

        // Generic fallback
        $today = date('Y-m-d');
        $this->CI->db->insert(db_prefix() . 'sa_sync_logs', [
            'account_id'        => $account->id,
            'workspace_id'      => $account->workspace_id,
            'platform'          => $platform,
            'sync_type'         => 'cron',
            'status'            => 'warning',
            'records_processed' => 0,
            'message'           => 'Aggregator fallback: No dedicated driver for platform ' . $platform,
            'executed_at'       => date('Y-m-d H:i:s'),
        ]);

        return ['success' => false, 'message' => 'No driver found'];
    }
}

