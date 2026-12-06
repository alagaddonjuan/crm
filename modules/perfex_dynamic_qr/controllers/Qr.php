<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Qr extends App_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('dynamic_qr_model');
        $this->load->library('user_agent');
    }

    /**
     * Remap all requests to handle slugs directly:
     * e.g., site_url('perfex_dynamic_qr/qr/sarah-smith')
     * or site_url('perfex_dynamic_qr/qr/vcard/sarah-smith')
     * or site_url('perfex_dynamic_qr/qr/exchange_contact')
     */
    public function _remap($method, $params = [])
    {
        if ($method === 'exchange_contact') {
            return $this->exchange_contact();
        }
        if ($method === 'vcard') {
            $slug = isset($params[0]) ? $params[0] : '';
            return $this->vcard($slug);
        }
        if ($method === 'route') {
            $slug = isset($params[0]) ? $params[0] : '';
            return $this->route($slug);
        }

        // If no method specified, or the method itself is the slug:
        if (empty($method) || $method === 'index') {
            $slug = isset($params[0]) ? $params[0] : '';
        } else {
            $slug = $method;
        }

        return $this->route($slug);
    }

    /**
     * Dynamic Dispatcher: Handles QR scan or NFC tap
     */
    public function route($slug = '')
    {
        if (empty($slug)) {
            show_404();
        }

        $qr = $this->dynamic_qr_model->get_by_slug($slug);
        if (!$qr) {
            show_404();
        }

        // If inactive, display friendly status notice instead of confusing 404
        if (!$qr->is_active) {
            echo '<!DOCTYPE html><html><head><meta charset="utf-8">';
            echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
            echo '<title>QR Code Paused</title>';
            echo '<style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;text-align:center;padding:80px 20px;background:#f8fafc;color:#1e293b} .card{max-width:440px;margin:0 auto;background:#fff;padding:36px 24px;border-radius:20px;box-shadow:0 10px 25px -5px rgba(0,0,0,0.06);border:1px solid #e2e8f0;}</style>';
            echo '</head><body><div class="card">';
            echo '<div style="font-size:42px;margin-bottom:12px;">⏸️</div>';
            echo '<h2 style="margin:0 0 10px;font-size:20px;color:#0f172a;">This QR Code is Currently Inactive</h2>';
            echo '<p style="color:#64748b;font-size:14px;line-height:1.6;margin:0 0 20px;">The link associated with this QR code has been temporarily paused by the administrator.</p>';
            echo '</div></body></html>';
            exit;
        }

        // 1. Log scan for analytics
        $this->dynamic_qr_model->log_scan($qr->id);

        // 2. Handle Marketing Mode (Dynamic URL, Call, WhatsApp, Email, SMS)
        if ($qr->type === 'marketing') {
            $destination = trim($qr->target_url ?? '');
            if (empty($destination)) {
                $destination = site_url();
            }

            // Fix single-slash typos like "https:/domain.com" -> "https://domain.com"
            if (preg_match('#^https?:\/([^\/])#i', $destination)) {
                $destination = preg_replace('#^https?:\/#i', 'https://', $destination);
            }

            // If it's a domain without protocol (e.g. "mywebsite.com"), prepend https://
            if (!preg_match('#^[a-zA-Z0-9\+\.\-]+:#', $destination)) {
                $destination = 'https://' . $destination;
            }

            // Web URL: clean 302 HTTP redirect without CodeIgniter prepending site_url()
            if (preg_match('#^https?://#i', $destination)) {
                header('Location: ' . $destination, true, 302);
                exit;
            }

            // Custom schemes: tel:, mailto:, sms:, wa.me, etc.
            // Fast HTML with JavaScript + meta refresh + instant action button
            echo '<!DOCTYPE html><html><head><meta charset="utf-8">';
            echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
            echo '<meta http-equiv="refresh" content="0;url=' . html_escape($destination) . '">';
            echo '<script>window.location.href = ' . json_encode($destination) . ';</script>';
            echo '<title>Connecting...</title>';
            echo '<style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;text-align:center;padding:60px 20px;background:#f8fafc;color:#1e293b} .btn{display:inline-block;padding:14px 28px;background:#4f46e5;color:#fff;border-radius:12px;text-decoration:none;font-weight:600;font-size:16px;box-shadow:0 4px 12px rgba(79,70,229,0.3);}</style>';
            echo '</head><body>';
            echo '<div style="max-width:400px;margin:0 auto;background:#fff;padding:32px 24px;border-radius:20px;box-shadow:0 10px 25px -5px rgba(0,0,0,0.05);">';
            echo '<h2 style="margin:0 0 10px;font-size:20px;">Connecting...</h2>';
            echo '<p style="color:#64748b;font-size:14px;margin-bottom:24px;">Opening your action now.</p>';
            echo '<a href="' . html_escape($destination) . '" class="btn">Tap here if not opened automatically</a>';
            echo '</div>';
            echo '</body></html>';
            exit;
        }

        // 3. Handle Staff NFC Business Card Mode
        if ($qr->type === 'staff') {
            $this->load->model('staff_model');
            $staff = $this->staff_model->get($qr->staff_id);

            if (!$staff || !$staff->active) {
                show_404();
            }

            $data['qr']      = $qr;
            $data['staff']   = $staff;
            $data['styling'] = !empty($qr->qr_styling) ? json_decode($qr->qr_styling, true) : [];
            $data['title']   = $staff->firstname . ' ' . $staff->lastname . ' - Digital Business Card';

            $this->render_view('business_card', $data);
        }
    }

    /**
     * Download .vcf file directly into recipient's phone contacts
     */
    public function vcard($slug = '')
    {
        $qr = $this->dynamic_qr_model->get_by_slug($slug);
        if (!$qr || $qr->type !== 'staff') {
            show_404();
        }

        $this->load->model('staff_model');
        $staff = $this->staff_model->get($qr->staff_id);
        if (!$staff) {
            show_404();
        }

        $name = $staff->firstname . ' ' . $staff->lastname;
        $company = get_option('companyname');

        $vcard = "BEGIN:VCARD\r\n";
        $vcard .= "VERSION:3.0\r\n";
        $vcard .= "FN:" . $name . "\r\n";
        $vcard .= "N:" . $staff->lastname . ";" . $staff->firstname . ";;;\r\n";
        if (!empty($company)) {
            $vcard .= "ORG:" . $company . "\r\n";
        }
        if (!empty($staff->phonenumber)) {
            $vcard .= "TEL;TYPE=WORK,VOICE:" . $staff->phonenumber . "\r\n";
        }
        if (!empty($staff->email)) {
            $vcard .= "EMAIL;TYPE=PREF,INTERNET:" . $staff->email . "\r\n";
        }
        $vcard .= "URL:" . site_url('perfex_dynamic_qr/qr/' . $slug) . "\r\n";
        $vcard .= "NOTE:Captured from Perfex CRM Dynamic NFC Card\r\n";
        $vcard .= "END:VCARD\r\n";

        $filename = slug_it($name) . '.vcf';

        $this->load->helper('download');
        force_download($filename, $vcard, 'text/vcard');
    }

    /**
     * Two-Way Contact Capture: Receives the prospect's info from the card
     * and automatically injects them as a Lead into Perfex CRM assigned to the staff!
     */
    public function exchange_contact()
    {
        $name        = trim($this->input->post('name', true) ?? '');
        $phone       = trim($this->input->post('phone', true) ?? '');
        $email       = trim($this->input->post('email', true) ?? '');
        $company     = trim($this->input->post('company', true) ?? '');
        $notes       = trim($this->input->post('notes', true) ?? '');
        $staff_id    = (int) ($this->input->post('staff_id', true) ?? 0);
        $slug        = trim($this->input->post('slug', true) ?? '');

        if (empty($name) || (empty($phone) && empty($email))) {
            echo json_encode([
                'success' => false,
                'message' => 'Please provide your name and at least a phone number or email address.',
            ]);
            return;
        }

        // Find the ID of the "NFC / QR Business Card" lead source
        $this->db->where('name', 'NFC / QR Business Card');
        $source_row = $this->db->get(db_prefix() . 'leads_sources')->row();
        $source_id  = $source_row ? $source_row->id : 1;

        // Get default lead status
        $this->load->model('leads_model');
        $statuses = $this->leads_model->get_status();
        $default_status = !empty($statuses) ? $statuses[0]['id'] : 1;

        $description = "Captured via Staff NFC / QR Business Card (Link: " . site_url('perfex_dynamic_qr/qr/' . $slug) . ")";
        if (!empty($notes)) {
            $description .= "\n\nProspect Note: " . $notes;
        }

        $lead_data = [
            'name'         => $name,
            'title'        => 'NFC Card Lead',
            'company'      => $company ?: '',
            'description'  => $description,
            'country'      => 0,
            'email'        => $email,
            'phonenumber'  => $phone,
            'source'       => $source_id,
            'assigned'     => $staff_id,
            'status'       => $default_status,
            'dateadded'    => date('Y-m-d H:i:s'),
            'is_public'    => 0,
        ];

        $lead_id = $this->leads_model->add($lead_data);

        if ($lead_id) {
            // Dispatch notification to staff member in Perfex CRM
            if ($staff_id > 0) {
                add_notification([
                    'description' => 'New contact captured from your NFC Business Card: ' . $name,
                    'touserid'    => $staff_id,
                    'fromcompany' => 1,
                    'link'        => 'leads/index/' . $lead_id,
                ]);
            }

            echo json_encode([
                'success' => true,
                'message' => 'Thank you! Your details have been shared directly with our team.',
                'lead_id' => $lead_id,
            ]);
            return;
        }

        echo json_encode([
            'success' => false,
            'message' => 'An error occurred while saving your contact. Please try again.',
        ]);
    }

    /**
     * Universal view renderer
     */
    private function render_view($view, $data = [])
    {
        try {
            $this->load->view($view, $data);
        } catch (Exception $e) {
            $this->load->view('perfex_dynamic_qr/' . $view, $data);
        }
    }
}
