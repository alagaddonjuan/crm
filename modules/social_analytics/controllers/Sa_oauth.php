<?php defined('BASEPATH') or exit('No direct script access allowed');

class Sa_oauth extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('social_analytics/social_analytics_model');
        $this->load->library('encryption');
    }

    /**
     * Resolve platform API App/Client ID and Secret from sa_settings
     *
     * @param string $platform
     * @param array  $settings
     * @return array
     */
    private function _get_oauth_credentials($platform, $settings)
    {
        $prefix = 'sa_' . $platform . '_';

        $app_id = !empty($settings[$prefix . 'oauth2_client_id'])
            ? $settings[$prefix . 'oauth2_client_id']
            : (!empty($settings[$prefix . 'app_id'])
                ? $settings[$prefix . 'app_id']
                : (!empty($settings[$prefix . 'client_id'])
                    ? $settings[$prefix . 'client_id']
                    : (!empty($settings[$prefix . 'api_key'])
                        ? $settings[$prefix . 'api_key']
                        : ($settings['app_id'] ?? ''))));

        $app_secret = !empty($settings[$prefix . 'oauth2_client_secret'])
            ? $settings[$prefix . 'oauth2_client_secret']
            : (!empty($settings[$prefix . 'app_secret'])
                ? $settings[$prefix . 'app_secret']
                : (!empty($settings[$prefix . 'client_secret'])
                    ? $settings[$prefix . 'client_secret']
                    : (!empty($settings[$prefix . 'api_secret'])
                        ? $settings[$prefix . 'api_secret']
                        : ($settings['app_secret'] ?? ''))));

        $redirect_uri = !empty($settings[$prefix . 'redirect_uri'])
            ? $settings[$prefix . 'redirect_uri']
            : site_url('social_analytics/oauth_callback/' . $platform);

        $app_id     = trim((string)$app_id);
        $app_secret = trim((string)$app_secret);

        if ($platform === 'instagram' || $platform === 'threads') {
            $fb_settings = $this->social_analytics_model->get_platform_settings('facebook');
            $used_fb_id  = false;
            if ($app_id === '' && !empty($fb_settings['sa_facebook_app_id'])) {
                $app_id     = trim((string)$fb_settings['sa_facebook_app_id']);
                $used_fb_id = true;
            }
            if ($app_secret === '' && !empty($fb_settings['sa_facebook_app_secret'])) {
                $app_secret = trim((string)$fb_settings['sa_facebook_app_secret']);
            }

            if ($platform === 'instagram' && $this->input->get('use_ig_redirect') !== '1') {
                $ig_app_id = trim((string)($settings['sa_instagram_app_id'] ?? ''));
                $fb_app_id = trim((string)($fb_settings['sa_facebook_app_id'] ?? ''));
                if ($used_fb_id || $ig_app_id === '' || ($fb_app_id !== '' && $ig_app_id === $fb_app_id)) {
                    $redirect_uri = !empty($fb_settings['sa_facebook_redirect_uri'])
                        ? $fb_settings['sa_facebook_redirect_uri']
                        : site_url('social_analytics/oauth_callback/facebook');
                }
            }
        }

        return [
            'app_id'       => $app_id,
            'app_secret'   => $app_secret,
            'redirect_uri' => trim((string)$redirect_uri),
        ];
    }

    /**
     * Execute HTTP GET request and decode JSON response
     *
     * @param string $url
     * @return array|null
     */
    private function _http_get_json($url, array $headers = [])
    {
        if (!function_exists('curl_init')) {
            return null;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        $resp = curl_exec($ch);
        curl_close($ch);

        if (!$resp) {
            return null;
        }

        $decoded = json_decode($resp, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Execute HTTP POST request with form fields and decode JSON response
     *
     * @param string $url
     * @param array  $post_fields
     * @param array  $headers
     * @return array|null
     */
    private function _http_post_json($url, array $post_fields, array $headers = [])
    {
        if (!function_exists('curl_init')) {
            return null;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_fields));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        $resp = curl_exec($ch);
        curl_close($ch);

        if (!$resp) {
            return null;
        }

        $decoded = json_decode($resp, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Encode OAuth state payload as URL-safe base64 without padding characters.
     *
     * @param array $payload
     * @return string
     */
    private function _encode_oauth_state(array $payload)
    {
        return rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
    }

    /**
     * Decode incoming OAuth state (URL-safe base64, legacy base64, or numeric workspace ID).
     *
     * @param string $state
     * @return array
     */
    private function _decode_oauth_state($state)
    {
        $raw = trim((string)$state);
        if ($raw === '') {
            return [];
        }
        if (ctype_digit($raw)) {
            return ['workspace_id' => (int)$raw];
        }

        $b64 = strtr($raw, '-_', '+/');
        $pad = strlen($b64) % 4;
        if ($pad > 0) {
            $b64 .= str_repeat('=', 4 - $pad);
        }

        $decoded = json_decode((string)base64_decode($b64, true), true);
        if (!is_array($decoded)) {
            $decoded = json_decode((string)base64_decode($raw), true);
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * OAuth 2.0 Authorization Redirect Handler
     *
     * @param string $platform
     */
    public function authorize($platform = 'facebook')
    {
        $allowed_platforms = ['facebook', 'instagram', 'threads', 'tiktok', 'x', 'youtube', 'linkedin'];
        if (!in_array($platform, $allowed_platforms, true)) {
            show_404();
        }

        $workspace_id        = (int)$this->input->get('workspace_id') ?: 1;
        $account_name        = trim((string)$this->input->get('account_name'));
        $account_external_id = trim((string)$this->input->get('account_external_id'));
        $settings            = $this->social_analytics_model->get_platform_settings($platform);
        $creds               = $this->_get_oauth_credentials($platform, $settings);
        $code_verifier       = ($platform === 'x') ? bin2hex(random_bytes(32)) : '';

        $state = $this->_encode_oauth_state([
            'platform'            => $platform,
            'workspace_id'        => $workspace_id,
            'account_name'        => $account_name,
            'account_external_id' => $account_external_id,
            'redirect_uri'        => $creds['redirect_uri'],
            'code_verifier'       => $code_verifier,
        ]);

        $basic_only = ($this->input->get('basic_only') === '1' || $this->input->get('basic_pages_only') === '1');

        if ($platform === 'facebook' || $platform === 'instagram') {
            $app_id = $creds['app_id'];
            if (empty($app_id)) {
                set_alert('warning', 'Please enter and save your Facebook/Meta App ID and App Secret in Settings first.');
                redirect(admin_url('social_analytics/settings?tab=' . $platform));
                return;
            }

            $fb_settings = $this->social_analytics_model->get_platform_settings('facebook');
            $config_id   = trim((string)(!empty($settings['sa_' . $platform . '_config_id'])
                ? $settings['sa_' . $platform . '_config_id']
                : ($fb_settings['sa_facebook_config_id'] ?? '')));

            if ($platform === 'facebook') {
                $scope = $basic_only
                    ? 'pages_show_list,business_management,pages_read_engagement,pages_read_user_content,read_insights'
                    : 'pages_show_list,business_management,pages_read_engagement,pages_manage_posts,pages_read_user_content,read_insights';
            } elseif ($basic_only) {
                $scope = 'pages_show_list,business_management,pages_read_engagement';
            } else {
                $scope = 'pages_show_list,business_management,pages_read_engagement,instagram_basic,instagram_manage_insights,instagram_content_publish';
            }
            $rerequest = ($this->input->get('rerequest') !== '0');

            if ($config_id !== '' && !$basic_only && $this->input->get('use_scope_mode') !== '1') {
                $oauth_params = [
                    'client_id'                      => $app_id,
                    'redirect_uri'                   => $creds['redirect_uri'],
                    'state'                          => $state,
                    'config_id'                      => $config_id,
                    'override_default_response_type' => 'true',
                    'response_type'                  => 'code',
                ];
            } else {
                $oauth_params = [
                    'client_id'     => $app_id,
                    'redirect_uri'  => $creds['redirect_uri'],
                    'state'         => $state,
                    'scope'         => $scope,
                    'response_type' => 'code',
                ];
            }
            if ($rerequest) {
                $oauth_params['auth_type'] = 'rerequest';
            }

            $auth_url = 'https://www.facebook.com/v19.0/dialog/oauth?' . http_build_query($oauth_params);
            redirect($auth_url);
            return;
        }

        if ($platform === 'threads') {
            if (empty($creds['app_id'])) {
                set_alert('warning', 'Please enter your Meta Threads App ID and App Secret in Settings -> Threads first.');
                redirect(admin_url('social_analytics/settings?tab=threads'));
                return;
            }

            $threads_scope = $basic_only
                ? 'threads_basic,threads_manage_insights'
                : 'threads_basic,threads_content_publish,threads_manage_insights';

            $auth_url = 'https://threads.net/oauth/authorize?' . http_build_query([
                'client_id'     => $creds['app_id'],
                'redirect_uri'  => $creds['redirect_uri'],
                'scope'         => $threads_scope,
                'response_type' => 'code',
                'state'         => $state,
            ]);
            redirect($auth_url);
            return;
        }

        if ($platform === 'youtube') {
            if (empty($creds['app_id'])) {
                $yt_api_key = trim((string)($settings['sa_youtube_api_key'] ?? ''));
                $yt_lookup  = $account_external_id !== '' ? $account_external_id : $account_name;
                if ($yt_api_key !== '' && $yt_lookup !== '') {
                    $query_params = [
                        'part' => 'snippet,statistics',
                        'key'  => $yt_api_key,
                    ];
                    if (stripos($yt_lookup, 'UC') === 0) {
                        $query_params['id'] = $yt_lookup;
                    } else {
                        $query_params['forHandle'] = '@' . ltrim($yt_lookup, '@');
                    }

                    $ch_json = $this->_http_get_json('https://www.googleapis.com/youtube/v3/channels?' . http_build_query($query_params));
                    if (!empty($ch_json['items'][0]['id'])) {
                        $ch            = $ch_json['items'][0];
                        $channel_id    = (string)$ch['id'];
                        $channel_title = trim((string)($ch['snippet']['title'] ?? $yt_lookup)) ?: $channel_id;
                        $enc_tok       = $this->encryption->encrypt($yt_api_key);
                        $enc_ref       = $this->encryption->encrypt('RFR' . bin2hex(random_bytes(24)));

                        $account_id = $this->_save_oauth_account($workspace_id, 'youtube', $channel_title, $channel_id, $enc_tok, $enc_ref, false);
                        if ($account_id) {
                            $this->social_analytics_model->sync_account($account_id);
                        }
                        set_alert('success', 'Connected YouTube Channel "' . html_escape($channel_title) . '" via API Key and ran initial sync!');
                        redirect(admin_url('social_analytics/accounts?platform=youtube'));
                        return;
                    }
                }

                set_alert('warning', 'Please enter your Google OAuth Client ID and Client Secret in Settings -> YouTube first.');
                redirect(admin_url('social_analytics/settings?tab=youtube'));
                return;
            }

            $auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
                'client_id'     => $creds['app_id'],
                'redirect_uri'  => $creds['redirect_uri'],
                'response_type' => 'code',
                'scope'         => 'https://www.googleapis.com/auth/youtube.readonly',
                'access_type'   => 'offline',
                'prompt'        => 'consent',
                'state'         => $state,
            ]);
            redirect($auth_url);
            return;
        }

        if ($platform === 'linkedin') {
            if (empty($creds['app_id'])) {
                set_alert('warning', 'Please enter your LinkedIn Client ID and Client Secret in Settings -> LinkedIn first.');
                redirect(admin_url('social_analytics/settings?tab=linkedin'));
                return;
            }

            $personal_only = ($this->input->get('personal_only') === '1');
            $org_only      = ($this->input->get('org_only') === '1');
            $custom_param  = preg_replace('/[\s,]+/', ' ', trim((string)$this->input->get('li_scope')));
            $saved_custom  = preg_replace('/[\s,]+/', ' ', trim((string)($settings['sa_linkedin_custom_scopes'] ?? '')));
            $li_mode       = (string)($settings['sa_linkedin_account_mode'] ?? 'organization_only');

            if ($custom_param !== '') {
                $li_scope = $custom_param;
            } elseif ($basic_only) {
                $li_scope = 'openid profile email';
            } elseif ($personal_only || ($li_mode === 'personal_only' && !$org_only)) {
                $li_scope = 'openid profile email w_member_social';
            } elseif ($saved_custom !== '') {
                $li_scope = $saved_custom;
            } elseif ($li_mode === 'combined_legacy' && !$org_only) {
                $li_scope = 'openid profile email w_member_social rw_organization_admin w_organization_social r_organization_social';
            } else {
                // Dedicated Community Management API app requires organization scopes ONLY
                $li_scope = 'rw_organization_admin w_organization_social r_organization_social';
            }

            $auth_url = 'https://www.linkedin.com/oauth/v2/authorization?' . http_build_query([
                'response_type' => 'code',
                'client_id'     => $creds['app_id'],
                'redirect_uri'  => $creds['redirect_uri'],
                'scope'         => $li_scope,
                'state'         => $state,
            ], '', '&', PHP_QUERY_RFC3986);
            redirect($auth_url);
            return;
        }

        if ($platform === 'tiktok') {
            if (empty($creds['app_id'])) {
                set_alert('warning', 'Please enter your TikTok Client Key and Client Secret in Settings -> TikTok first.');
                redirect(admin_url('social_analytics/settings?tab=tiktok'));
                return;
            }

            $read_only = ($this->input->get('read_only') === '1');
            $tt_scope  = $read_only
                ? 'user.info.basic,user.info.profile,user.info.stats'
                : 'user.info.basic,user.info.profile,user.info.stats,video.publish,video.upload';

            $auth_url = 'https://www.tiktok.com/v2/auth/authorize/?' . http_build_query([
                'client_key'    => $creds['app_id'],
                'response_type' => 'code',
                'scope'         => $tt_scope,
                'redirect_uri'  => $creds['redirect_uri'],
                'state'         => $state,
            ]);
            redirect($auth_url);
            return;
        }

        if ($platform === 'x') {
            if (empty($creds['app_id'])) {
                $x_bearer = trim((string)($settings['sa_x_bearer_token'] ?? ''));
                $x_lookup = ltrim($account_external_id !== '' ? $account_external_id : $account_name, '@');
                if ($x_bearer !== '' && $x_lookup !== '') {
                    $x_json = $this->_http_get_json(
                        'https://api.x.com/2/users/by/username/' . rawurlencode($x_lookup) . '?user.fields=id,name,username,public_metrics',
                        ['Authorization: Bearer ' . $x_bearer]
                    );
                    if (!empty($x_json['data']['id'])) {
                        $x_id   = (string)$x_json['data']['id'];
                        $x_name = !empty($x_json['data']['username']) ? ('@' . ltrim((string)$x_json['data']['username'], '@')) : $x_lookup;
                        $enc_tok = $this->encryption->encrypt($x_bearer);
                        $enc_ref = $this->encryption->encrypt('RFR' . bin2hex(random_bytes(24)));

                        $account_id = $this->_save_oauth_account($workspace_id, 'x', $x_name, $x_id, $enc_tok, $enc_ref, false);
                        if ($account_id) {
                            $this->social_analytics_model->sync_account($account_id);
                        }
                        set_alert('warning', 'Connected X account "' . html_escape($x_name) . '" via read-only Bearer Token. To publish Tweets, add your X OAuth 2.0 Client ID & Client Secret in Settings -> X API and click Re-authorize.');
                        redirect(admin_url('social_analytics/accounts?platform=x'));
                        return;
                    }
                }

                set_alert('warning', 'Please enter your X OAuth 2.0 Client ID and Client Secret in Settings -> X first.');
                redirect(admin_url('social_analytics/settings?tab=x'));
                return;
            }

            $x_scope = $basic_only ? 'tweet.read users.read offline.access' : 'tweet.read tweet.write users.read offline.access';
            $code_challenge = rtrim(strtr(base64_encode(hash('sha256', $code_verifier, true)), '+/', '-_'), '=');
            $auth_url = 'https://twitter.com/i/oauth2/authorize?' . http_build_query([
                'response_type'         => 'code',
                'client_id'             => $creds['app_id'],
                'redirect_uri'          => $creds['redirect_uri'],
                'scope'                 => $x_scope,
                'state'                 => $state,
                'code_challenge'        => $code_challenge,
                'code_challenge_method' => 'S256',
            ]);
            redirect($auth_url);
            return;
        }

        set_alert('info', 'Connecting ' . ucfirst($platform) . ' via OAuth. If your API app credentials are set, authorization will proceed.');
        redirect(admin_url('social_analytics/accounts?platform=' . $platform));
    }

    /**
     * OAuth 2.0 Authorization Callback Handler
     *
     * @param string $platform
     */
    public function callback($platform = 'facebook')
    {
        $allowed_platforms = ['facebook', 'instagram', 'threads', 'tiktok', 'x', 'youtube', 'linkedin'];
        if (!in_array($platform, $allowed_platforms, true)) {
            show_404();
        }

        $code      = $this->input->get('code');
        $state     = $this->input->get('state');
        $raw_err   = trim((string)$this->input->get('error'));
        $raw_desc  = trim((string)$this->input->get('error_description'));
        $error     = trim($raw_err . ($raw_desc !== '' && $raw_desc !== $raw_err ? ': ' . $raw_desc : ''));

        if ($error !== '') {
            $err_str = html_escape($error);
            if ($platform === 'linkedin' && (stripos($error, 'scope') !== false || stripos($error, 'unauthorized_scope_error') !== false || stripos($error, 'organization') !== false)) {
                $retry_ws      = 1;
                $dec_err_state = $this->_decode_oauth_state($state);
                if (!empty($dec_err_state['workspace_id'])) {
                    $retry_ws = (int)$dec_err_state['workspace_id'];
                }
                $err_str .= '<br><small>Check that <strong>Settings &rarr; LinkedIn API</strong> uses your <strong>Community Management API</strong> app Client ID &amp; Secret, clear <strong>Custom OAuth Scopes Override</strong> (do NOT paste member scopes like <code>r_basicprofile</code> / <code>w_member_social</code>), or test a subset: '
                    . '<a href="' . admin_url('social_analytics/oauth_authorize/linkedin?workspace_id=' . $retry_ws . '&li_scope=' . rawurlencode('rw_organization_admin w_organization_social r_organization_social')) . '" class="btn btn-xs btn-info mleft5">Retry 3 Core Org Scopes</a> '
                    . '<a href="' . admin_url('social_analytics/oauth_authorize/linkedin?workspace_id=' . $retry_ws . '&li_scope=' . rawurlencode('rw_organization_admin')) . '" class="btn btn-xs btn-primary mleft5">Retry Admin Scope Only</a> '
                    . '<a href="' . admin_url('social_analytics/settings?tab=linkedin') . '" class="btn btn-xs btn-default mleft5">Open LinkedIn Settings</a></small>';
            } elseif ($platform === 'tiktok' && (stripos($error, 'scope') !== false || stripos($error, 'video.publish') !== false || stripos($error, 'unauthorized') !== false)) {
                $retry_ws      = 1;
                $dec_err_state = $this->_decode_oauth_state($state);
                if (!empty($dec_err_state['workspace_id'])) {
                    $retry_ws = (int)$dec_err_state['workspace_id'];
                }
                $err_str .= '<br><small>Ensure <strong>Content Posting API</strong> (<code>video.publish</code>, <code>video.upload</code>) is approved on your TikTok Developer App, or connect read-only analytics first: '
                    . '<a href="' . admin_url('social_analytics/oauth_authorize/tiktok?workspace_id=' . $retry_ws . '&read_only=1') . '" class="btn btn-xs btn-warning mleft5">Connect Analytics-Only Fallback</a></small>';
            } elseif (stripos($error, 'scope') !== false || stripos($error, 'permission') !== false || stripos($error, 'w_member_social') !== false) {
                $err_str .= '<br><small>Tip: Make sure the required publish permission/product is added in your Developer App dashboard (e.g., <strong>Share on LinkedIn</strong>, <strong>pages_manage_posts</strong>, <strong>instagram_content_publish</strong>, or <strong>X Read and Write</strong>).</small>';
            }
            set_alert('danger', 'OAuth authorization failed: ' . $err_str);
            redirect(admin_url('social_analytics/accounts?platform=' . urlencode((string)$platform)));
            return;
        }

        if (!empty($code)) {
            // Decode state first (supports numeric workspace ID or URL-safe/standard base64 JSON payload)
            $workspace_id        = 0;
            $state_account_name  = '';
            $state_external_id   = '';
            $state_platform      = '';
            $state_redirect_uri  = '';
            $state_code_verifier = '';

            $decoded_state = $this->_decode_oauth_state($state);
            if (!empty($decoded_state)) {
                $workspace_id        = !empty($decoded_state['workspace_id']) ? (int)$decoded_state['workspace_id'] : 0;
                $state_account_name  = trim((string)($decoded_state['account_name'] ?? ''));
                $state_external_id   = trim((string)($decoded_state['account_external_id'] ?? ''));
                $state_platform      = strtolower(trim((string)($decoded_state['platform'] ?? '')));
                $state_redirect_uri  = trim((string)($decoded_state['redirect_uri'] ?? ''));
                $state_code_verifier = trim((string)($decoded_state['code_verifier'] ?? ''));
            }

            if ($state_platform !== '' && in_array($state_platform, $allowed_platforms, true)) {
                $platform = $state_platform;
            }

            // Retrieve platform API credentials
            $settings = $this->social_analytics_model->get_platform_settings($platform);
            $creds    = $this->_get_oauth_credentials($platform, $settings);
            if ($state_redirect_uri !== '') {
                $creds['redirect_uri'] = $state_redirect_uri;
            }

            if (empty($workspace_id)) {
                $ws = $this->db->where('status', 'active')->get(db_prefix() . 'sa_workspaces')->row();
                $workspace_id = $ws ? (int)$ws->id : 1;
            }

            // Default account identity from state or platform fallback
            $account_name = $state_account_name !== '' ? $state_account_name : ucfirst($platform) . ' Connected Channel (' . date('M Y') . ')';
            $external_id  = $state_external_id !== '' ? $state_external_id : $platform . '_id_' . substr(md5(uniqid('', true)), 0, 10);

            if (in_array($platform, ['youtube', 'linkedin', 'tiktok', 'x'], true)) {
                $this->_handle_non_meta_oauth_callback(
                    $platform,
                    $code,
                    $workspace_id,
                    $account_name,
                    $external_id,
                    $state_external_id,
                    $creds,
                    $settings,
                    $state_code_verifier
                );
                return;
            }

            // Attempt to exchange authorization code for real access token
            $raw_access_token = '';
            $got_real_token   = false;
            $token_json       = null;
            $token_expires_in = 0;
            if (!empty($creds['app_id']) && !empty($creds['app_secret'])) {
                if ($platform === 'threads') {
                    $token_json = $this->_http_post_json('https://graph.threads.net/oauth/access_token', [
                        'client_id'     => $creds['app_id'],
                        'client_secret' => $creds['app_secret'],
                        'grant_type'    => 'authorization_code',
                        'redirect_uri'  => $creds['redirect_uri'],
                        'code'          => $code,
                    ]);
                } else {
                    $token_url = 'https://graph.facebook.com/v19.0/oauth/access_token?' . http_build_query([
                        'client_id'     => $creds['app_id'],
                        'client_secret' => $creds['app_secret'],
                        'redirect_uri'  => $creds['redirect_uri'],
                        'code'          => $code,
                    ]);

                    $token_json = $this->_http_get_json($token_url);
                }

                if (!empty($token_json['access_token'])) {
                    $raw_access_token = $token_json['access_token'];
                    $got_real_token   = true;
                    $token_expires_in = !empty($token_json['expires_in']) ? (int)$token_json['expires_in'] : 0;

                    // Exchange short-lived 1-2h tokens for 60-day long-lived tokens
                    if ($platform === 'threads') {
                        $ll_json = $this->_http_get_json('https://graph.threads.net/access_token?' . http_build_query([
                            'grant_type'    => 'th_exchange_token',
                            'client_secret' => $creds['app_secret'],
                            'access_token'  => $raw_access_token,
                        ]));
                        if (!empty($ll_json['access_token'])) {
                            $raw_access_token = (string)$ll_json['access_token'];
                            $token_expires_in = !empty($ll_json['expires_in']) ? (int)$ll_json['expires_in'] : (60 * 86400);
                        }
                    } else {
                        $ll_json = $this->_http_get_json('https://graph.facebook.com/v19.0/oauth/access_token?' . http_build_query([
                            'grant_type'        => 'fb_exchange_token',
                            'client_id'         => $creds['app_id'],
                            'client_secret'     => $creds['app_secret'],
                            'fb_exchange_token' => $raw_access_token,
                        ]));
                        if (!empty($ll_json['access_token'])) {
                            $raw_access_token = (string)$ll_json['access_token'];
                            $token_expires_in = !empty($ll_json['expires_in']) ? (int)$ll_json['expires_in'] : (60 * 86400);
                        }
                    }
                }
            }

            // Threads direct profile connection
            if ($platform === 'threads') {
                if (!$got_real_token) {
                    $err = $token_json['error_message'] ?? ($token_json['error']['message'] ?? 'Could not exchange Threads authorization code. Check your Threads App ID, App Secret, and Redirect URI in Settings -> Threads.');
                    set_alert('danger', 'Threads OAuth error: ' . html_escape((string)$err));
                    redirect(admin_url('social_analytics/accounts?platform=threads'));
                    return;
                }

                $me_url  = 'https://graph.threads.net/v1.0/me?' . http_build_query([
                    'fields'       => 'id,username,name',
                    'access_token' => $raw_access_token,
                ]);
                $me_json = $this->_http_get_json($me_url);
                if (!empty($me_json['id'])) {
                    $external_id  = (string)$me_json['id'];
                    $account_name = !empty($me_json['username'])
                        ? ('@' . ltrim((string)$me_json['username'], '@'))
                        : (!empty($me_json['name']) ? trim((string)$me_json['name']) : $account_name);
                }

                $encrypted_access_token  = $this->encryption->encrypt($raw_access_token);
                $encrypted_refresh_token = $this->encryption->encrypt('RFR' . bin2hex(random_bytes(24)));

                $account_id = $this->_save_oauth_account(
                    $workspace_id,
                    'threads',
                    $account_name,
                    $external_id,
                    $encrypted_access_token,
                    $encrypted_refresh_token,
                    ($state_external_id === ''),
                    $token_expires_in
                );
                if ($account_id) {
                    $this->social_analytics_model->sync_account($account_id);
                }

                log_activity('Social Analytics Threads OAuth Connected [Account: ' . $account_name . ', ID: ' . $external_id . ', Workspace: ' . $workspace_id . ']');
                set_alert('success', 'Successfully connected Threads account "' . html_escape($account_name) . '" and ran initial sync!');
                redirect(admin_url('social_analytics/accounts?platform=threads'));
                return;
            }

            // Never silently save a dummy user token when Meta Facebook/Instagram token exchange failed
            if (($platform === 'facebook' || $platform === 'instagram') && !$got_real_token) {
                $err = $token_json['error']['message'] ?? ($token_json['error_message'] ?? 'Could not exchange Meta authorization code for a Business Page token. Verify your App ID, App Secret, and Valid OAuth Redirect URI in Settings.');
                set_alert('danger', ucfirst($platform) . ' OAuth error: ' . html_escape((string)$err));
                redirect(admin_url('social_analytics/accounts?platform=' . $platform));
                return;
            }

            // If Meta returned a real user token, discover Facebook Pages (and linked Instagram accounts)
            if (($platform === 'facebook' || $platform === 'instagram') && $got_real_token) {
                $granted_permissions  = [];
                $declined_permissions = [];
                $perm_json = $this->_http_get_json('https://graph.facebook.com/v19.0/me/permissions?' . http_build_query([
                    'access_token' => $raw_access_token,
                ]));
                if (!empty($perm_json['data']) && is_array($perm_json['data'])) {
                    foreach ($perm_json['data'] as $perm_row) {
                        $pname = (string)($perm_row['permission'] ?? '');
                        if ($pname === '') {
                            continue;
                        }
                        if (($perm_row['status'] ?? '') === 'granted') {
                            $granted_permissions[] = $pname;
                        } else {
                            $declined_permissions[] = $pname;
                        }
                    }
                }

                $pages_by_id = [];
                $page_fields = 'id,name,category,access_token,fan_count,followers_count,instagram_business_account{id,username,name,profile_picture_url,followers_count,follows_count,media_count},connected_instagram_account{id,username,name,profile_picture_url,followers_count,follows_count,media_count}';

                // 1. Fetch personal / directly granted Pages via /me/accounts
                $pages_url  = 'https://graph.facebook.com/v19.0/me/accounts?' . http_build_query([
                    'fields'       => $page_fields,
                    'limit'        => 100,
                    'access_token' => $raw_access_token,
                ]);
                $pages_json = $this->_http_get_json($pages_url);
                if (!empty($pages_json['data']) && is_array($pages_json['data'])) {
                    $this->_collect_business_pages($pages_by_id, $pages_json['data'], $raw_access_token);
                }

                // 2. Fetch Business Portfolio owned & client Pages via /me/businesses
                $biz_url  = 'https://graph.facebook.com/v19.0/me/businesses?' . http_build_query([
                    'fields'       => 'id,name',
                    'limit'        => 50,
                    'access_token' => $raw_access_token,
                ]);
                $biz_json = $this->_http_get_json($biz_url);
                if (!empty($biz_json['data']) && is_array($biz_json['data'])) {
                    foreach ($biz_json['data'] as $biz) {
                        $biz_id   = trim((string)($biz['id'] ?? ''));
                        $biz_name = trim((string)($biz['name'] ?? 'Business'));
                        if ($biz_id === '') {
                            continue;
                        }

                        foreach (['owned_pages', 'client_pages'] as $edge) {
                            $edge_url  = 'https://graph.facebook.com/v19.0/' . rawurlencode($biz_id) . '/' . $edge . '?' . http_build_query([
                                'fields'       => $page_fields,
                                'limit'        => 100,
                                'access_token' => $raw_access_token,
                            ]);
                            $edge_json = $this->_http_get_json($edge_url);
                            if (!empty($edge_json['data']) && is_array($edge_json['data'])) {
                                $this->_collect_business_pages($pages_by_id, $edge_json['data'], $raw_access_token, $biz_name);
                            }
                        }
                    }
                }

                // 3. Inspect already-connected Facebook Pages ONLY using the fresh token (never recycle stale tokens during re-auth)
                $saved_fb_accounts = $this->db->where('workspace_id', $workspace_id)
                                              ->where('platform', 'facebook')
                                              ->get(db_prefix() . 'sa_accounts')
                                              ->result_array();
                foreach ($saved_fb_accounts as $saved_fb) {
                    $saved_pid = trim((string)($saved_fb['account_external_id'] ?? ''));
                    if ($saved_pid === '' || !ctype_digit($saved_pid) || isset($pages_by_id[$saved_pid])) {
                        continue;
                    }

                    $saved_url  = 'https://graph.facebook.com/v19.0/' . rawurlencode($saved_pid) . '?' . http_build_query([
                        'fields'       => $page_fields,
                        'access_token' => $raw_access_token,
                    ]);
                    $saved_json = $this->_http_get_json($saved_url);
                    if (is_array($saved_json) && !empty($saved_json['id']) && !empty($saved_json['access_token'])) {
                        $this->_collect_business_pages($pages_by_id, [$saved_json], $raw_access_token);
                    }
                }

                $pages = array_values($pages_by_id);

                // Sort any Q4-matching pages to the very top of the list
                usort($pages, function ($a, $b) {
                    $a_q4 = stripos((string)($a['name'] ?? ''), 'q4') !== false ? 0 : 1;
                    $b_q4 = stripos((string)($b['name'] ?? ''), 'q4') !== false ? 0 : 1;
                    if ($a_q4 !== $b_q4) {
                        return $a_q4 - $b_q4;
                    }
                    return strcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
                });

                $workspace      = $this->social_analytics_model->get_workspace($workspace_id);
                $workspace_name = ($workspace && !empty($workspace->name)) ? $workspace->name : ('Workspace #' . $workspace_id);

                if ($platform === 'instagram') {
                    $ig_pages = $this->_extract_instagram_accounts_from_pages($pages, $raw_access_token);

                    $this->load->view('social_analytics/accounts/select_facebook_page', [
                        'title'                => 'Select Instagram Account',
                        'platform'             => 'instagram',
                        'workspace_id'         => $workspace_id,
                        'workspace_name'       => $workspace_name,
                        'pages'                => $ig_pages,
                        'fb_pages'             => $pages,
                        'encrypted_user_token' => $this->encryption->encrypt($raw_access_token),
                        'granted_permissions'  => $granted_permissions,
                        'declined_permissions' => $declined_permissions,
                    ]);
                    return;
                }

                $this->load->view('social_analytics/accounts/select_facebook_page', [
                    'title'                => 'Select Facebook Page',
                    'platform'             => 'facebook',
                    'workspace_id'         => $workspace_id,
                    'workspace_name'       => $workspace_name,
                    'pages'                => $pages,
                    'fb_pages'             => [],
                    'encrypted_user_token' => $this->encryption->encrypt($raw_access_token),
                    'granted_permissions'  => $granted_permissions,
                    'declined_permissions' => $declined_permissions,
                ]);
                return;
            }

            if (empty($raw_access_token)) {
                $raw_access_token = 'EAA' . bin2hex(random_bytes(32));
            }
            $raw_refresh_token = 'RFR' . bin2hex(random_bytes(24));

            // Encrypt tokens using Perfex CRM encryption library before saving
            $encrypted_access_token  = $this->encryption->encrypt($raw_access_token);
            $encrypted_refresh_token = $this->encryption->encrypt($raw_refresh_token);

            $this->_save_oauth_account(
                $workspace_id,
                $platform,
                $account_name,
                $external_id,
                $encrypted_access_token,
                $encrypted_refresh_token,
                ($state_external_id === '')
            );

            // Log activity
            log_activity('Social Analytics OAuth Token Granted [Platform: ' . $platform . ', Workspace: ' . $workspace_id . ']');
            set_alert('success', 'Successfully connected ' . ucfirst($platform) . ' via OAuth! Credentials securely encrypted and stored.');
        } else {
            set_alert('warning', 'No authorization code was received from ' . ucfirst($platform) . '.');
        }

        redirect(admin_url('social_analytics/accounts?platform=' . $platform));
    }

    /**
     * Handle OAuth 2.0 token exchange & profile discovery for YouTube, LinkedIn, TikTok, and X
     *
     * @param string $platform
     * @param string $code
     * @param int    $workspace_id
     * @param string $account_name
     * @param string $external_id
     * @param string $state_external_id
     * @param array  $creds
     * @param array  $settings
     * @param string $code_verifier
     */
    private function _handle_non_meta_oauth_callback($platform, $code, $workspace_id, $account_name, $external_id, $state_external_id, array $creds, array $settings, $code_verifier = '')
    {
        $token_json = null;

        if ($platform === 'youtube') {
            $token_json = $this->_http_post_json('https://oauth2.googleapis.com/token', [
                'client_id'     => $creds['app_id'],
                'client_secret' => $creds['app_secret'],
                'code'          => $code,
                'grant_type'    => 'authorization_code',
                'redirect_uri'  => $creds['redirect_uri'],
            ]);
        } elseif ($platform === 'linkedin') {
            $token_json = $this->_http_post_json('https://www.linkedin.com/oauth/v2/accessToken', [
                'grant_type'    => 'authorization_code',
                'code'          => $code,
                'client_id'     => $creds['app_id'],
                'client_secret' => $creds['app_secret'],
                'redirect_uri'  => $creds['redirect_uri'],
            ]);
        } elseif ($platform === 'tiktok') {
            $token_json = $this->_http_post_json('https://open.tiktokapis.com/v2/oauth/token/', [
                'client_key'    => $creds['app_id'],
                'client_secret' => $creds['app_secret'],
                'code'          => $code,
                'grant_type'    => 'authorization_code',
                'redirect_uri'  => $creds['redirect_uri'],
            ]);
        } elseif ($platform === 'x') {
            $headers = [];
            if ($creds['app_id'] !== '' && $creds['app_secret'] !== '') {
                $headers[] = 'Authorization: Basic ' . base64_encode($creds['app_id'] . ':' . $creds['app_secret']);
            }
            $token_json = $this->_http_post_json('https://api.x.com/2/oauth2/token', [
                'grant_type'    => 'authorization_code',
                'code'          => $code,
                'redirect_uri'  => $creds['redirect_uri'],
                'code_verifier' => $code_verifier,
                'client_id'     => $creds['app_id'],
            ], $headers);
        }

        $raw_access_token  = $token_json['access_token'] ?? ($token_json['data']['access_token'] ?? '');
        $raw_refresh_token = $token_json['refresh_token'] ?? ($token_json['data']['refresh_token'] ?? ('RFR' . bin2hex(random_bytes(24))));
        $token_expires_in  = (int)($token_json['expires_in'] ?? ($token_json['data']['expires_in'] ?? 0));

        if (empty($raw_access_token)) {
            $err = $token_json['error_description']
                ?? ($token_json['error']['message'] ?? ($token_json['error_message'] ?? ($token_json['error'] ?? 'Could not exchange authorization code for an access token. Check your App credentials and Redirect URI.')));
            set_alert('danger', ucfirst($platform) . ' OAuth error: ' . html_escape((string)$err));
            redirect(admin_url('social_analytics/accounts?platform=' . $platform));
            return;
        }

        $bearer_header = ['Authorization: Bearer ' . $raw_access_token];

        if ($platform === 'youtube') {
            $ch_json = $this->_http_get_json('https://www.googleapis.com/youtube/v3/channels?part=snippet,statistics&mine=true', $bearer_header);
            if (!empty($ch_json['items'][0]['id'])) {
                $external_id = (string)$ch_json['items'][0]['id'];
                if (!empty($ch_json['items'][0]['snippet']['title'])) {
                    $account_name = (string)$ch_json['items'][0]['snippet']['title'];
                }
            }
        } elseif ($platform === 'linkedin') {
            $li_mode     = (string)($settings['sa_linkedin_account_mode'] ?? 'organization_only');
            $li_json     = ($li_mode === 'personal_only') ? $this->_http_get_json('https://api.linkedin.com/v2/userinfo', $bearer_header) : null;
            $has_personal = is_array($li_json) && !empty($li_json['sub']);
            $personal_ext_id = $has_personal ? (string)$li_json['sub'] : $external_id;
            $personal_name   = ($has_personal && !empty($li_json['name'])) ? (string)$li_json['name'] : $account_name;

            $encrypted_access_token  = $this->encryption->encrypt($raw_access_token);
            $encrypted_refresh_token = $this->encryption->encrypt($raw_refresh_token);

            $org_discovery = $this->_discover_linkedin_organizations($raw_access_token);

            if (!empty($org_discovery['orgs']) || $li_mode !== 'personal_only') {
                $workspace      = $this->social_analytics_model->get_workspace($workspace_id);
                $workspace_name = ($workspace && !empty($workspace->name)) ? $workspace->name : ('Workspace #' . $workspace_id);

                $this->load->view('social_analytics/accounts/select_linkedin_page', [
                    'title'                   => 'Select LinkedIn Business Page',
                    'workspace_id'            => $workspace_id,
                    'workspace_name'          => $workspace_name,
                    'org_pages'               => $org_discovery['orgs'],
                    'org_api_error'           => $org_discovery['error'],
                    'personal_profile'        => $has_personal ? [
                        'account_name' => $personal_name,
                        'external_id'  => $personal_ext_id,
                    ] : [],
                    'encrypted_access_token'  => $encrypted_access_token,
                    'encrypted_refresh_token' => $encrypted_refresh_token,
                    'token_expires_in'        => $token_expires_in,
                ]);
                return;
            }

            $external_id  = $personal_ext_id;
            $account_name = $personal_name;
        } elseif ($platform === 'tiktok') {
            $tt_json = $this->_http_get_json('https://open.tiktokapis.com/v2/user/info/?fields=open_id,display_name,username', $bearer_header);
            $tt_user = $tt_json['data']['user'] ?? ($tt_json['data'] ?? []);
            if (!empty($tt_user['open_id'])) {
                $external_id = (string)$tt_user['open_id'];
            }
            if (!empty($tt_user['username'])) {
                $account_name = '@' . ltrim((string)$tt_user['username'], '@');
            } elseif (!empty($tt_user['display_name'])) {
                $account_name = (string)$tt_user['display_name'];
            }
        } elseif ($platform === 'x') {
            $x_json = $this->_http_get_json('https://api.x.com/2/users/me?user.fields=id,name,username,public_metrics', $bearer_header);
            if (!empty($x_json['data']['id'])) {
                $external_id = (string)$x_json['data']['id'];
            }
            if (!empty($x_json['data']['username'])) {
                $account_name = '@' . ltrim((string)$x_json['data']['username'], '@');
            } elseif (!empty($x_json['data']['name'])) {
                $account_name = (string)$x_json['data']['name'];
            }
        }

        $encrypted_access_token  = $this->encryption->encrypt($raw_access_token);
        $encrypted_refresh_token = $this->encryption->encrypt($raw_refresh_token);

        $account_id = $this->_save_oauth_account(
            $workspace_id,
            $platform,
            $account_name,
            $external_id,
            $encrypted_access_token,
            $encrypted_refresh_token,
            ($state_external_id === ''),
            $token_expires_in
        );

        if ($account_id) {
            $this->social_analytics_model->sync_account($account_id);
        }

        log_activity('Social Analytics ' . ucfirst($platform) . ' OAuth Connected [Account: ' . $account_name . ', ID: ' . $external_id . ', Workspace: ' . $workspace_id . ']');
        set_alert('success', 'Successfully connected ' . ucfirst($platform) . ' account "' . html_escape($account_name) . '" and ran initial sync!');
        redirect(admin_url('social_analytics/accounts?platform=' . $platform));
    }

    /**
     * Discover LinkedIn Business / Company Pages where the user holds an APPROVED admin role.
     *
     * @param string $access_token
     * @return array
     */
    private function _discover_linkedin_organizations($access_token)
    {
        return $this->social_analytics_model->discover_linkedin_organizations($access_token);
    }

    /**
     * Persist selected LinkedIn Company Page (or personal fallback) from select_linkedin_page.php
     */
    public function save_selected_linkedin_page()
    {
        if (!$this->input->post()) {
            redirect(admin_url('social_analytics/accounts?platform=linkedin'));
            return;
        }

        $workspace_id      = (int)$this->input->post('workspace_id');
        $account_name      = trim((string)$this->input->post('account_name'));
        $external_id       = trim((string)$this->input->post('external_id'));
        $enc_access_token  = (string)$this->input->post('encrypted_access_token');
        $enc_refresh_token = (string)$this->input->post('encrypted_refresh_token');
        $token_expires_in  = (int)$this->input->post('token_expires_in');
        $replace_existing  = ((string)$this->input->post('replace_existing') === '1');

        if ($workspace_id <= 0 || $account_name === '' || $external_id === '' || $enc_access_token === '') {
            set_alert('danger', 'Invalid LinkedIn account selection data. Please authorize again.');
            redirect(admin_url('social_analytics/accounts?platform=linkedin'));
            return;
        }

        $dec_check = $this->encryption->decrypt($enc_access_token);
        if (empty($dec_check)) {
            set_alert('danger', 'Could not verify encrypted LinkedIn access token. Please re-authorize.');
            redirect(admin_url('social_analytics/accounts?platform=linkedin'));
            return;
        }

        if ($enc_refresh_token === '') {
            $enc_refresh_token = $this->encryption->encrypt('RFR' . bin2hex(random_bytes(24)));
        }

        $account_id = $this->_save_oauth_account(
            $workspace_id,
            'linkedin',
            $account_name,
            $external_id,
            $enc_access_token,
            $enc_refresh_token,
            $replace_existing,
            $token_expires_in
        );

        if ($account_id) {
            $this->social_analytics_model->sync_account($account_id);
            log_activity('Social Analytics LinkedIn Connected [Account: ' . $account_name . ', External ID: ' . $external_id . ', Workspace: ' . $workspace_id . ']');
            set_alert('success', 'Connected LinkedIn "' . html_escape($account_name) . '" (' . html_escape($external_id) . ')!');
        } else {
            set_alert('danger', 'Failed to save LinkedIn account.');
        }

        redirect(admin_url('social_analytics/accounts?platform=linkedin'));
    }

    /**
     * Resolve and connect a LinkedIn Company Page by numeric ID or company URL slug
     */
    public function connect_linkedin_organization()
    {
        if (!$this->input->post()) {
            redirect(admin_url('social_analytics/accounts?platform=linkedin'));
            return;
        }

        $workspace_id      = (int)$this->input->post('workspace_id');
        $raw_input         = trim((string)$this->input->post('org_identifier'));
        $enc_access_token  = (string)$this->input->post('encrypted_access_token');
        $enc_refresh_token = (string)$this->input->post('encrypted_refresh_token');
        $token_expires_in  = (int)$this->input->post('token_expires_in');
        $replace_existing  = ((string)$this->input->post('replace_existing') === '1');

        $raw_token = $enc_access_token !== '' ? $this->encryption->decrypt($enc_access_token) : '';
        if ($workspace_id <= 0 || $raw_input === '' || empty($raw_token)) {
            set_alert('danger', 'Please enter a valid LinkedIn Company Page URL or numeric ID after authorizing.');
            redirect(admin_url('social_analytics/accounts?platform=linkedin'));
            return;
        }

        $resolved = $this->social_analytics_model->resolve_linkedin_organization($raw_token, $raw_input);
        if (empty($resolved['org'])) {
            set_alert('danger', 'LinkedIn Organization lookup failed: ' . html_escape((string)$resolved['error']));
            redirect(admin_url('social_analytics/accounts?platform=linkedin'));
            return;
        }

        $org_urn  = $resolved['org']['urn'];
        $org_name = $resolved['org']['name'];

        if ($enc_refresh_token === '') {
            $enc_refresh_token = $this->encryption->encrypt('RFR' . bin2hex(random_bytes(24)));
        }

        $account_id = $this->_save_oauth_account(
            $workspace_id,
            'linkedin',
            $org_name,
            $org_urn,
            $enc_access_token,
            $enc_refresh_token,
            $replace_existing,
            $token_expires_in
        );

        if ($account_id) {
            $this->social_analytics_model->sync_account($account_id);
            log_activity('Social Analytics LinkedIn Company Page Connected [Page: ' . $org_name . ', URN: ' . $org_urn . ']');
            set_alert('success', 'Connected LinkedIn Company Page "' . html_escape($org_name) . '" (' . html_escape($org_urn) . ')!');
        } else {
            set_alert('danger', 'Failed to save LinkedIn Company Page.');
        }

        redirect(admin_url('social_analytics/accounts?platform=linkedin'));
    }

    /**
     * Save the Facebook Page selected by the user after OAuth login
     */
    public function save_selected_page()
    {
        if (!$this->input->post()) {
            redirect(admin_url('social_analytics/accounts?platform=facebook'));
            return;
        }

        $allowed_platforms = ['facebook', 'instagram', 'threads', 'tiktok', 'x', 'youtube', 'linkedin'];
        $workspace_id      = (int)$this->input->post('workspace_id');
        $platform          = strtolower(trim((string)$this->input->post('platform')));
        $page_id           = trim((string)$this->input->post('page_id'));
        $page_name         = trim((string)$this->input->post('page_name'));
        $enc_page_token    = (string)$this->input->post('encrypted_page_token');
        $replace_existing  = ((string)$this->input->post('replace_existing') === '1');

        if (!in_array($platform, $allowed_platforms, true)) {
            $platform = 'facebook';
        }

        if ($workspace_id <= 0 || $page_id === '' || $page_name === '' || $enc_page_token === '') {
            set_alert('danger', 'Invalid Facebook Page selection data. Please try authorizing again.');
            redirect(admin_url('social_analytics/accounts?platform=' . $platform));
            return;
        }

        $decrypted_check = $this->encryption->decrypt($enc_page_token);
        if (empty($decrypted_check)) {
            set_alert('danger', 'Could not verify encrypted Facebook Page token. Please re-authorize.');
            redirect(admin_url('social_analytics/accounts?platform=' . $platform));
            return;
        }

        $this->_finalize_page_connection($workspace_id, $platform, $page_id, $page_name, $enc_page_token, $replace_existing);
    }

    /**
     * Lookup and connect a Facebook Page directly by Page ID, handle, or URL
     */
    public function connect_by_identifier()
    {
        if (!$this->input->post()) {
            redirect(admin_url('social_analytics/accounts?platform=facebook'));
            return;
        }

        $workspace_id     = (int)$this->input->post('workspace_id');
        $platform         = strtolower(trim((string)$this->input->post('platform'))) ?: 'facebook';
        if (!in_array($platform, ['facebook', 'instagram'], true)) {
            $platform = 'facebook';
        }

        $raw_identifier   = (string)$this->input->post('page_identifier');
        $enc_user_token   = (string)$this->input->post('encrypted_user_token');
        $replace_existing = ((string)$this->input->post('replace_existing') === '1');

        $identifier = $this->_extract_facebook_page_identifier($raw_identifier);
        $user_token = $enc_user_token !== '' ? $this->encryption->decrypt($enc_user_token) : '';

        $candidate_tokens = [];
        if ($platform === 'instagram' && $workspace_id > 0) {
            $saved_fbs = $this->db->where('workspace_id', $workspace_id)
                                  ->where('platform', 'facebook')
                                  ->get(db_prefix() . 'sa_accounts')
                                  ->result_array();
            foreach ($saved_fbs as $saved_fb) {
                if (empty($saved_fb['access_token'])) {
                    continue;
                }
                $dec = $this->encryption->decrypt($saved_fb['access_token']);
                $tok = ($dec !== false && $dec !== '') ? $dec : $saved_fb['access_token'];
                if ($tok !== '' && trim((string)($saved_fb['account_external_id'] ?? '')) === $identifier) {
                    array_unshift($candidate_tokens, $tok);
                } elseif ($tok !== '') {
                    $candidate_tokens[] = $tok;
                }
            }
        }
        if (!empty($user_token)) {
            if ($platform === 'facebook') {
                array_unshift($candidate_tokens, $user_token);
            } else {
                $candidate_tokens[] = $user_token;
            }
        }
        $candidate_tokens = array_values(array_unique(array_filter($candidate_tokens)));

        if ($workspace_id <= 0 || $identifier === '' || empty($candidate_tokens)) {
            $label = ($platform === 'instagram') ? 'Instagram Account ID, Facebook Page ID, or Page URL' : 'Facebook Page ID, handle, or URL';
            set_alert('danger', 'Please provide a valid ' . $label . ' after authorizing.');
            redirect(admin_url('social_analytics/accounts?platform=' . $platform));
            return;
        }

        $fields = ($platform === 'instagram')
            ? 'id,name,username,access_token,followers_count,instagram_business_account{id,username,name,followers_count,follows_count,media_count},connected_instagram_account{id,username,name,followers_count,follows_count,media_count}'
            : 'id,name,category,access_token,fan_count,followers_count';

        $page_json     = null;
        $working_token = '';
        $last_error    = '';

        foreach ($candidate_tokens as $tok) {
            $lookup_url = 'https://graph.facebook.com/v19.0/' . rawurlencode($identifier) . '?' . http_build_query([
                'fields'       => $fields,
                'access_token' => $tok,
            ]);
            $resp = $this->_http_get_json($lookup_url);
            if (is_array($resp) && !empty($resp['id'])) {
                $page_json     = $resp;
                $working_token = $tok;
                break;
            }
            if (!empty($resp['error']['message'])) {
                $last_error = $resp['error']['message'];
            }
        }

        if (!is_array($page_json) || empty($page_json['id'])) {
            $err_msg = $last_error !== ''
                ? html_escape($last_error)
                : 'Account could not be resolved from Meta Graph API. Re-open authorization and grant access to your Business Portfolio and Page.';
            set_alert('danger', ucfirst($platform) . ' lookup failed: ' . $err_msg);
            redirect(admin_url('social_analytics/accounts?platform=' . $platform));
            return;
        }

        if ($platform === 'instagram') {
            $ig = !empty($page_json['instagram_business_account']['id'])
                ? $page_json['instagram_business_account']
                : (!empty($page_json['connected_instagram_account']['id']) ? $page_json['connected_instagram_account'] : null);

            if (is_array($ig) && !empty($ig['id'])) {
                $ig_id           = (string)$ig['id'];
                $ig_display_name = !empty($ig['username'])
                    ? ('@' . ltrim((string)$ig['username'], '@') . (!empty($ig['name']) ? ' (' . $ig['name'] . ')' : ''))
                    : ($ig['name'] ?? ('IG #' . $ig_id));
                $page_token     = !empty($page_json['access_token']) ? $page_json['access_token'] : $working_token;
                $enc_page_token = $this->encryption->encrypt($page_token);

                $this->_finalize_page_connection($workspace_id, 'instagram', $ig_id, $ig_display_name, $enc_page_token, $replace_existing);
                return;
            }

            if (!empty($page_json['username'])) {
                $ig_id           = (string)$page_json['id'];
                $ig_display_name = '@' . ltrim((string)$page_json['username'], '@');
                $enc_page_token  = $this->encryption->encrypt($working_token);

                $this->_finalize_page_connection($workspace_id, 'instagram', $ig_id, $ig_display_name, $enc_page_token, $replace_existing);
                return;
            }

            $page_label = !empty($page_json['name']) ? $page_json['name'] : ('Page #' . $page_json['id']);
            set_alert('warning', 'Facebook Page "' . html_escape($page_label) . '" (' . html_escape((string)$page_json['id']) . ') does not have an Instagram Professional (Business/Creator) account linked to it yet. Please link your Instagram account in Facebook Page Settings -> Linked Accounts -> Instagram (or Meta Business Suite), then try again.');
            redirect(admin_url('social_analytics/accounts?platform=instagram'));
            return;
        }

        if (empty($page_json['name'])) {
            set_alert('danger', 'Facebook Page lookup failed: missing Page name.');
            redirect(admin_url('social_analytics/accounts?platform=facebook'));
            return;
        }

        $page_token     = !empty($page_json['access_token']) ? $page_json['access_token'] : $working_token;
        $enc_page_token = $this->encryption->encrypt($page_token);

        $this->_finalize_page_connection(
            $workspace_id,
            'facebook',
            (string)$page_json['id'],
            (string)$page_json['name'],
            $enc_page_token,
            $replace_existing
        );
    }

    /**
     * Extract linked Instagram Business/Creator accounts from discovered Facebook Pages
     *
     * @param array  $pages
     * @param string $fallback_token
     * @return array
     */
    private function _extract_instagram_accounts_from_pages(array $pages, $fallback_token)
    {
        $ig_by_id = [];
        $ig_fields = 'instagram_business_account{id,username,name,followers_count,follows_count,media_count},connected_instagram_account{id,username,name,followers_count,follows_count,media_count}';

        foreach ($pages as $page) {
            $page_id = trim((string)($page['id'] ?? ''));
            if ($page_id === '') {
                continue;
            }

            $page_token = '';
            if (!empty($page['access_token'])) {
                $page_token = $page['access_token'];
            } elseif (!empty($page['encrypted_page_token'])) {
                $dec = $this->encryption->decrypt($page['encrypted_page_token']);
                if ($dec !== false && $dec !== '') {
                    $page_token = $dec;
                }
            }
            if ($page_token === '') {
                $page_token = $fallback_token;
            }

            $ig = !empty($page['instagram_business_account']['id'])
                ? $page['instagram_business_account']
                : (!empty($page['connected_instagram_account']['id']) ? $page['connected_instagram_account'] : null);

            if (!is_array($ig) || empty($ig['id'])) {
                $lookup_url = 'https://graph.facebook.com/v19.0/' . rawurlencode($page_id) . '?' . http_build_query([
                    'fields'       => $ig_fields,
                    'access_token' => $page_token,
                ]);
                $resp = $this->_http_get_json($lookup_url);
                if ((!is_array($resp) || (empty($resp['instagram_business_account']['id']) && empty($resp['connected_instagram_account']['id']))) && $page_token !== $fallback_token) {
                    $lookup_url = 'https://graph.facebook.com/v19.0/' . rawurlencode($page_id) . '?' . http_build_query([
                        'fields'       => $ig_fields,
                        'access_token' => $fallback_token,
                    ]);
                    $resp = $this->_http_get_json($lookup_url);
                }

                if (is_array($resp)) {
                    $ig = !empty($resp['instagram_business_account']['id'])
                        ? $resp['instagram_business_account']
                        : (!empty($resp['connected_instagram_account']['id']) ? $resp['connected_instagram_account'] : null);
                }
            }

            if (!is_array($ig) || empty($ig['id'])) {
                continue;
            }

            $ig_id = (string)$ig['id'];
            if (isset($ig_by_id[$ig_id])) {
                continue;
            }

            $display_name = !empty($ig['username'])
                ? ('@' . ltrim((string)$ig['username'], '@') . (!empty($ig['name']) ? ' (' . $ig['name'] . ')' : ''))
                : ($ig['name'] ?? ('IG #' . $ig_id));

            $enc_tok = !empty($page['encrypted_page_token'])
                ? $page['encrypted_page_token']
                : $this->encryption->encrypt($page_token);

            $ig_by_id[$ig_id] = [
                'id'                   => $ig_id,
                'name'                 => $display_name,
                'category'             => 'Linked to FB Page: ' . ($page['name'] ?? 'Page') . (!empty($page['category']) ? ' · ' . $page['category'] : ''),
                'followers_count'      => (int)($ig['followers_count'] ?? 0),
                'encrypted_page_token' => $enc_tok,
                'linked_page_id'       => $page_id,
            ];
        }

        return array_values($ig_by_id);
    }

    /**
     * Persist selected Facebook Page or Instagram Account, run initial sync, log activity, and redirect
     *
     * @param int    $workspace_id
     * @param string $platform
     * @param string $page_id
     * @param string $page_name
     * @param string $enc_page_token
     * @param bool   $replace_existing
     */
    private function _finalize_page_connection($workspace_id, $platform, $page_id, $page_name, $enc_page_token, $replace_existing)
    {
        $encrypted_refresh_token = $this->encryption->encrypt('RFR' . bin2hex(random_bytes(24)));

        $account_id = $this->_save_oauth_account(
            $workspace_id,
            $platform,
            $page_name,
            $page_id,
            $enc_page_token,
            $encrypted_refresh_token,
            $replace_existing
        );

        $label = ($platform === 'instagram') ? 'Instagram Account' : 'Facebook Page';

        if ($account_id) {
            $this->social_analytics_model->sync_account($account_id);
            log_activity('Social Analytics ' . $label . ' Connected [Account: ' . $page_name . ', ID: ' . $page_id . ', Workspace: ' . $workspace_id . ']');
            set_alert('success', 'Connected ' . $label . ' "' . html_escape($page_name) . '" to workspace and ran initial sync!');
        } else {
            set_alert('danger', 'Failed to save selected ' . $label . '.');
        }

        redirect(admin_url('social_analytics/accounts?platform=' . $platform));
    }

    /**
     * Merge Graph API Page records into a deduplicated ID-keyed map with encrypted page tokens
     *
     * @param array  $pages_by_id
     * @param array  $raw_pages
     * @param string $fallback_token
     * @param string $business_label
     */
    private function _collect_business_pages(&$pages_by_id, $raw_pages, $fallback_token, $business_label = '')
    {
        foreach ($raw_pages as $page) {
            $pid = trim((string)($page['id'] ?? ''));
            if ($pid === '') {
                continue;
            }

            $base_category = trim((string)($page['category'] ?? 'Facebook Page'));
            if ($business_label !== '' && stripos($base_category, $business_label) === false) {
                $page['category'] = $base_category . ' · ' . $business_label;
            } elseif (empty($page['category'])) {
                $page['category'] = $base_category;
            }

            $has_own_token = !empty($page['access_token']);
            if (!isset($pages_by_id[$pid])) {
                $raw_token                    = $has_own_token ? $page['access_token'] : $fallback_token;
                $page['encrypted_page_token'] = $this->encryption->encrypt($raw_token);
                $page['_has_own_token']       = $has_own_token;
                $pages_by_id[$pid]            = $page;
            } else {
                // Upgrade token if this response includes a Page-scoped token, and preserve Business label
                if ($has_own_token && empty($pages_by_id[$pid]['_has_own_token'])) {
                    $pages_by_id[$pid]['encrypted_page_token'] = $this->encryption->encrypt($page['access_token']);
                    $pages_by_id[$pid]['_has_own_token']       = true;
                }
                if ($business_label !== '' && stripos((string)($pages_by_id[$pid]['category'] ?? ''), $business_label) === false) {
                    $pages_by_id[$pid]['category'] = $page['category'];
                }
            }
        }
    }

    /**
     * Extract a Facebook Page ID or handle from raw input (ID, @handle, or full Facebook URL)
     *
     * @param string $input
     * @return string
     */
    private function _extract_facebook_page_identifier($input)
    {
        $raw = trim((string)$input);
        if ($raw === '') {
            return '';
        }

        if (stripos($raw, 'http://') === 0 || stripos($raw, 'https://') === 0 || stripos($raw, 'facebook.com') !== false) {
            if (stripos($raw, 'http') !== 0) {
                $raw = 'https://' . ltrim($raw, '/');
            }
            $parts = parse_url($raw);
            if (!empty($parts['query'])) {
                parse_str($parts['query'], $qs);
                if (!empty($qs['id']) && ctype_digit((string)$qs['id'])) {
                    return (string)$qs['id'];
                }
            }
            $path = trim((string)($parts['path'] ?? ''), '/');
            if ($path !== '') {
                $segments = array_values(array_filter(explode('/', $path), 'strlen'));
                if (!empty($segments)) {
                    if ($segments[0] === 'pages' || $segments[0] === 'p') {
                        return ltrim(trim((string)end($segments)), '@');
                    }
                    return ltrim(trim((string)$segments[0]), '@');
                }
            }
        }

        return ltrim(trim($raw, " \t\n\r\0\x0B/"), '@');
    }

    /**
     * Save or update an OAuth-connected social account row
     *
     * @param int    $workspace_id
     * @param string $platform
     * @param string $account_name
     * @param string $external_id
     * @param string $encrypted_access_token
     * @param string $encrypted_refresh_token
     * @param bool   $replace_existing
     * @return int|false
     */
    private function _save_oauth_account($workspace_id, $platform, $account_name, $external_id, $encrypted_access_token, $encrypted_refresh_token, $replace_existing = false, $expires_in_seconds = 0)
    {
        if ((int)$expires_in_seconds > 0) {
            $token_expires_at = date('Y-m-d H:i:s', time() + (int)$expires_in_seconds);
        } else {
            $expires_in_days  = ($platform === 'facebook' || $platform === 'instagram' || $platform === 'threads') ? 60 : 30;
            $token_expires_at = date('Y-m-d H:i:s', strtotime("+{$expires_in_days} days"));
        }

        $existing = $this->db->where('workspace_id', $workspace_id)
                             ->where('platform', $platform)
                             ->where('account_external_id', $external_id)
                             ->get(db_prefix() . 'sa_accounts')->row();

        if (!$existing && $replace_existing) {
            $existing = $this->db->where('workspace_id', $workspace_id)
                                 ->where('platform', $platform)
                                 ->order_by('id', 'ASC')
                                 ->get(db_prefix() . 'sa_accounts')->row();
        }

        if ($existing) {
            $this->db->where('id', $existing->id)->update(db_prefix() . 'sa_accounts', [
                'account_name'        => $account_name,
                'account_external_id' => $external_id,
                'access_token'        => $encrypted_access_token,
                'refresh_token'       => $encrypted_refresh_token,
                'token_expires_at'    => $token_expires_at,
                'sync_status'         => 'idle',
                'last_sync_at'        => date('Y-m-d H:i:s'),
            ]);
            return (int)$existing->id;
        }

        return $this->social_analytics_model->add_account([
            'workspace_id'        => $workspace_id,
            'platform'            => $platform,
            'account_name'        => $account_name,
            'account_external_id' => $external_id,
            'access_token'        => $encrypted_access_token,
            'refresh_token'       => $encrypted_refresh_token,
            'token_expires_at'    => $token_expires_at,
            'posting_frequency'   => 'daily',
            'auto_sync'           => 1,
        ]);
    }
}

