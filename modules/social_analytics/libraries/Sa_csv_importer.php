<?php defined('BASEPATH') or exit('No direct script access allowed');

class Sa_csv_importer
{
    protected $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
    }

    /**
     * Download sample CSV template tailored to platform & data type
     *
     * @param string $platform
     * @param string $data_type
     */
    public function download_sample_template($platform = 'facebook', $data_type = 'daily_metrics')
    {
        $filename = 'sample_' . $platform . '_' . $data_type . '_template.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);

        $output = fopen('php://output', 'w');

        if ($data_type === 'daily_metrics') {
            switch ($platform) {
                case 'facebook':
                    fputcsv($output, [
                        'metric_date', 'followers_total', 'followers_gained', 'followers_lost',
                        'impressions', 'views', 'reactions_likes', 'comments', 'shares_retweets',
                        'clicks', 'profile_actions', 'messages_count', 'posts_published', 'sentiment_score'
                    ]);
                    fputcsv($output, [
                        date('Y-m-d', strtotime('-1 day')), '25400', '120', '15',
                        '84200', '31000', '2850', '340', '190',
                        '450', '85', '42', '3', '0.78'
                    ]);
                    break;

                case 'instagram':
                    fputcsv($output, [
                        'metric_date', 'followers_total', 'followers_gained', 'followers_lost',
                        'impressions', 'views', 'reactions_likes', 'comments', 'shares_retweets',
                        'clicks', 'profile_actions', 'posts_published', 'stories_count'
                    ]);
                    fputcsv($output, [
                        date('Y-m-d', strtotime('-1 day')), '48200', '210', '32',
                        '125000', '98000', '6400', '480', '620',
                        '780', '320', '2', '5'
                    ]);
                    break;

                case 'tiktok':
                    fputcsv($output, [
                        'metric_date', 'followers_total', 'followers_gained', 'followers_lost',
                        'views', 'reactions_likes', 'comments', 'shares_retweets',
                        'watch_time_minutes', 'profile_actions', 'posts_published'
                    ]);
                    fputcsv($output, [
                        date('Y-m-d', strtotime('-1 day')), '65000', '450', '40',
                        '240000', '18500', '950', '2100',
                        '14500.50', '640', '4'
                    ]);
                    break;

                case 'x':
                    fputcsv($output, [
                        'metric_date', 'followers_total', 'followers_gained', 'followers_lost',
                        'following_total', 'impressions', 'reactions_likes', 'comments',
                        'shares_retweets', 'mentions_count', 'clicks', 'posts_published'
                    ]);
                    fputcsv($output, [
                        date('Y-m-d', strtotime('-1 day')), '31500', '85', '12',
                        '850', '92000', '1840', '220',
                        '730', '95', '540', '6'
                    ]);
                    break;

                case 'youtube':
                    fputcsv($output, [
                        'metric_date', 'followers_total', 'followers_gained', 'followers_lost',
                        'views', 'watch_time_minutes', 'reactions_likes', 'dislikes',
                        'comments', 'shares_retweets', 'posts_published'
                    ]);
                    fputcsv($output, [
                        date('Y-m-d', strtotime('-1 day')), '112000', '350', '45',
                        '84000', '28500.00', '4200', '65',
                        '380', '410', '1'
                    ]);
                    break;

                case 'linkedin':
                    fputcsv($output, [
                        'metric_date', 'followers_total', 'followers_gained', 'followers_lost',
                        'impressions', 'views', 'reactions_likes', 'comments', 'shares_retweets',
                        'clicks', 'profile_actions', 'posts_published'
                    ]);
                    fputcsv($output, [
                        date('Y-m-d', strtotime('-1 day')), '18500', '45', '8',
                        '42000', '16000', '1240', '165', '88',
                        '720', '35', '1'
                    ]);
                    break;

                case 'threads':
                    fputcsv($output, [
                        'metric_date', 'followers_total', 'followers_gained', 'followers_lost',
                        'views', 'reactions_likes', 'comments', 'shares_retweets',
                        'profile_actions', 'posts_published'
                    ]);
                    fputcsv($output, [
                        date('Y-m-d', strtotime('-1 day')), '28000', '110', '18',
                        '54000', '2100', '420', '190',
                        '65', '2'
                    ]);
                    break;

                default:
                    fputcsv($output, [
                        'metric_date', 'followers_total', 'followers_gained', 'followers_lost',
                        'impressions', 'views', 'reactions_likes', 'comments', 'shares_retweets',
                        'clicks', 'profile_actions', 'posts_published'
                    ]);
                    fputcsv($output, [
                        date('Y-m-d', strtotime('-1 day')), '10000', '50', '5',
                        '20000', '8000', '500', '50', '30',
                        '100', '25', '1'
                    ]);
                    break;
            }
        } elseif ($data_type === 'posts') {
            fputcsv($output, [
                'external_post_id', 'post_type', 'caption', 'published_at',
                'impressions', 'views', 'likes', 'dislikes', 'comments', 'shares', 'clicks', 'sentiment'
            ]);
            fputcsv($output, [
                'POST_' . time(), 'video', 'Exclusive product launch event highlights! #launch', date('Y-m-d H:i:s', strtotime('-2 days')),
                '45000', '28000', '2400', '12', '180', '320', '450', 'positive'
            ]);
        } elseif ($data_type === 'demographics') {
            fputcsv($output, [
                'recorded_date', 'dimension_type', 'dimension_key', 'metric_value', 'audience_type'
            ]);
            fputcsv($output, [date('Y-m-d', strtotime('-1 day')), 'age', '18-24', '32.50', 'follower']);
            fputcsv($output, [date('Y-m-d', strtotime('-1 day')), 'age', '25-34', '44.20', 'follower']);
            fputcsv($output, [date('Y-m-d', strtotime('-1 day')), 'gender', 'female', '58.00', 'follower']);
            fputcsv($output, [date('Y-m-d', strtotime('-1 day')), 'gender', 'male', '42.00', 'follower']);
            fputcsv($output, [date('Y-m-d', strtotime('-1 day')), 'country', 'US', '41.50', 'viewer']);
        }

        fclose($output);
        exit;
    }

    /**
     * Parse uploaded CSV file and import metrics cleanly with ON DUPLICATE KEY UPDATE
     *
     * @param string $file_path
     * @param int $account_id
     * @param int $workspace_id
     * @param string $platform
     * @param string $data_type
     * @return array
     */
    public function import_csv($file_path, $account_id, $workspace_id, $platform, $data_type = 'daily_metrics')
    {
        if (!file_exists($file_path) || !is_readable($file_path)) {
            return ['success' => false, 'message' => 'Unable to read uploaded CSV file.'];
        }

        $handle = fopen($file_path, 'r');
        if (!$handle) {
            return ['success' => false, 'message' => 'Failed to open CSV stream.'];
        }

        $headers = fgetcsv($handle);
        if (!$headers) {
            fclose($handle);
            return ['success' => false, 'message' => 'CSV file is empty or missing valid headers.'];
        }

        // Clean headers (trim, lowercase)
        $clean_headers = array_map(function ($h) {
            return strtolower(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $h)));
        }, $headers);

        $imported = 0;
        $updated  = 0;
        $errors   = [];
        $row_idx  = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $row_idx++;
            if (empty(array_filter($row))) {
                continue; // Skip blank lines
            }

            if (count($row) !== count($clean_headers)) {
                $errors[] = "Row {$row_idx}: Column count does not match header count.";
                continue;
            }

            $data = array_combine($clean_headers, array_map('trim', $row));

            if ($data_type === 'daily_metrics') {
                $metric_date = $data['metric_date'] ?? '';
                if (empty($metric_date) || !strtotime($metric_date)) {
                    $errors[] = "Row {$row_idx}: Invalid or missing metric_date.";
                    continue;
                }
                $metric_date = date('Y-m-d', strtotime($metric_date));

                $followers_total   = (int)($data['followers_total'] ?? 0);
                $followers_gained  = (int)($data['followers_gained'] ?? 0);
                $followers_lost    = (int)($data['followers_lost'] ?? 0);
                $following_total   = (int)($data['following_total'] ?? 0);
                $impressions       = (int)($data['impressions'] ?? 0);
                $views             = (int)($data['views'] ?? 0);
                $watch_time_minutes= (float)($data['watch_time_minutes'] ?? 0.00);
                $reactions_likes   = (int)($data['reactions_likes'] ?? 0);
                $dislikes          = (int)($data['dislikes'] ?? 0);
                $comments          = (int)($data['comments'] ?? 0);
                $shares_retweets   = (int)($data['shares_retweets'] ?? 0);
                $clicks            = (int)($data['clicks'] ?? 0);
                $profile_actions   = (int)($data['profile_actions'] ?? 0);
                $messages_count    = (int)($data['messages_count'] ?? 0);
                $mentions_count    = (int)($data['mentions_count'] ?? 0);
                $posts_published   = (int)($data['posts_published'] ?? 0);

                $engagements_total = $reactions_likes + $comments + $shares_retweets + $clicks;

                // Extra JSON metrics for platform specifics
                $extra_metrics = [];
                if (isset($data['sentiment_score'])) {
                    $extra_metrics['sentiment_score'] = (float)$data['sentiment_score'];
                }
                if (isset($data['stories_count'])) {
                    $extra_metrics['stories_count'] = (int)$data['stories_count'];
                }

                $extra_json = !empty($extra_metrics) ? json_encode($extra_metrics) : null;

                $sql = 'INSERT INTO `' . db_prefix() . 'sa_daily_metrics` (
                    `account_id`, `workspace_id`, `platform`, `metric_date`,
                    `followers_total`, `followers_gained`, `followers_lost`, `following_total`,
                    `impressions`, `views`, `watch_time_minutes`, `engagements_total`,
                    `reactions_likes`, `dislikes`, `comments`, `shares_retweets`,
                    `clicks`, `profile_actions`, `messages_count`, `mentions_count`,
                    `posts_published`, `platform_extra_metrics`, `source`
                ) VALUES (
                    ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, "import"
                ) ON DUPLICATE KEY UPDATE
                    `followers_total` = VALUES(`followers_total`),
                    `followers_gained` = VALUES(`followers_gained`),
                    `followers_lost` = VALUES(`followers_lost`),
                    `following_total` = VALUES(`following_total`),
                    `impressions` = VALUES(`impressions`),
                    `views` = VALUES(`views`),
                    `watch_time_minutes` = VALUES(`watch_time_minutes`),
                    `engagements_total` = VALUES(`engagements_total`),
                    `reactions_likes` = VALUES(`reactions_likes`),
                    `dislikes` = VALUES(`dislikes`),
                    `comments` = VALUES(`comments`),
                    `shares_retweets` = VALUES(`shares_retweets`),
                    `clicks` = VALUES(`clicks`),
                    `profile_actions` = VALUES(`profile_actions`),
                    `messages_count` = VALUES(`messages_count`),
                    `mentions_count` = VALUES(`mentions_count`),
                    `posts_published` = VALUES(`posts_published`),
                    `platform_extra_metrics` = VALUES(`platform_extra_metrics`),
                    `source` = "import"';

                $bindings = [
                    $account_id, $workspace_id, $platform, $metric_date,
                    $followers_total, $followers_gained, $followers_lost, $following_total,
                    $impressions, $views, $watch_time_minutes, $engagements_total,
                    $reactions_likes, $dislikes, $comments, $shares_retweets,
                    $clicks, $profile_actions, $messages_count, $mentions_count,
                    $posts_published, $extra_json
                ];

                $this->CI->db->query($sql, $bindings);
                $imported++;
            } elseif ($data_type === 'posts') {
                $external_post_id = !empty($data['external_post_id']) ? $data['external_post_id'] : 'POST_' . uniqid();
                $post_type = $data['post_type'] ?? 'post';
                $caption = $data['caption'] ?? '';
                $published_at = !empty($data['published_at']) ? date('Y-m-d H:i:s', strtotime($data['published_at'])) : date('Y-m-d H:i:s');
                $impressions = (int)($data['impressions'] ?? 0);
                $views = (int)($data['views'] ?? 0);
                $likes = (int)($data['likes'] ?? 0);
                $dislikes = (int)($data['dislikes'] ?? 0);
                $comments = (int)($data['comments'] ?? 0);
                $shares = (int)($data['shares'] ?? 0);
                $clicks = (int)($data['clicks'] ?? 0);
                $sentiment = in_array(strtolower($data['sentiment'] ?? ''), ['positive', 'negative']) ? strtolower($data['sentiment']) : 'neutral';

                $engagements = $likes + $comments + $shares + $clicks;
                $engagement_rate = ($impressions > 0) ? round(($engagements / $impressions) * 100, 4) : 0.0000;

                // Check existing
                $existing = $this->CI->db->where('account_id', $account_id)
                                         ->where('external_post_id', $external_post_id)
                                         ->get(db_prefix() . 'sa_posts')->row();

                $post_record = [
                    'account_id'       => $account_id,
                    'workspace_id'     => $workspace_id,
                    'platform'         => $platform,
                    'external_post_id' => $external_post_id,
                    'post_type'        => $post_type,
                    'caption'          => $caption,
                    'published_at'     => $published_at,
                    'impressions'      => $impressions,
                    'views'            => $views,
                    'likes'            => $likes,
                    'dislikes'         => $dislikes,
                    'comments'         => $comments,
                    'shares'           => $shares,
                    'clicks'           => $clicks,
                    'engagement_rate'  => $engagement_rate,
                    'sentiment'        => $sentiment,
                ];

                if ($existing) {
                    $this->CI->db->where('id', $existing->id)->update(db_prefix() . 'sa_posts', $post_record);
                    $updated++;
                } else {
                    $post_record['created_at'] = date('Y-m-d H:i:s');
                    $this->CI->db->insert(db_prefix() . 'sa_posts', $post_record);
                    $imported++;
                }
            } elseif ($data_type === 'demographics') {
                $recorded_date = !empty($data['recorded_date']) ? date('Y-m-d', strtotime($data['recorded_date'])) : date('Y-m-d');
                $dimension_type = in_array($data['dimension_type'] ?? '', ['age', 'gender', 'country', 'language', 'device']) ? $data['dimension_type'] : 'age';
                $dimension_key = trim($data['dimension_key'] ?? 'unknown');
                $metric_value = (float)($data['metric_value'] ?? 0.00);
                $audience_type = in_array($data['audience_type'] ?? '', ['follower', 'viewer']) ? $data['audience_type'] : 'follower';

                $existing = $this->CI->db->where('account_id', $account_id)
                                         ->where('recorded_date', $recorded_date)
                                         ->where('dimension_type', $dimension_type)
                                         ->where('dimension_key', $dimension_key)
                                         ->where('audience_type', $audience_type)
                                         ->get(db_prefix() . 'sa_demographics')->row();

                if ($existing) {
                    $this->CI->db->where('id', $existing->id)->update(db_prefix() . 'sa_demographics', [
                        'metric_value' => $metric_value
                    ]);
                    $updated++;
                } else {
                    $this->CI->db->insert(db_prefix() . 'sa_demographics', [
                        'account_id'     => $account_id,
                        'workspace_id'   => $workspace_id,
                        'platform'       => $platform,
                        'recorded_date'  => $recorded_date,
                        'dimension_type' => $dimension_type,
                        'dimension_key'  => $dimension_key,
                        'metric_value'   => $metric_value,
                        'audience_type'  => $audience_type,
                    ]);
                    $imported++;
                }
            }
        }

        fclose($handle);

        return [
            'success'  => true,
            'imported' => $imported,
            'updated'  => $updated,
            'errors'   => $errors,
        ];
    }
}

