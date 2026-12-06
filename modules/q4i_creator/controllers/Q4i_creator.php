<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_creator extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (staff_cant('view', Q4I_CREATOR_MODULE_NAME)) {
            access_denied(Q4I_CREATOR_MODULE_NAME);
        }
        $this->load->helper('q4i_creator/q4i_creator');
        $this->load->model('q4i_creator/q4i_creator_model', 'crt_model');
    }

    public function index()
    {
        return $this->deals();
    }

    public function deals()
    {
        $stage = trim((string) $this->input->get('stage', true));
        $data['title']        = _l('q4i_crt_deals');
        $data['settings']     = q4i_creator_get_settings();
        $data['deals']        = $this->crt_model->get_deals($stage);
        $data['creators']     = $this->crt_model->get_creators(true);
        $data['filter_stage'] = $stage;
        $this->load->view('q4i_creator/deals', $data);
    }

    public function create_deal()
    {
        if (staff_cant('create', Q4I_CREATOR_MODULE_NAME)) {
            access_denied(Q4I_CREATOR_MODULE_NAME);
        }
        try {
            $deal = $this->crt_model->create_deal($this->input->post(null, true));
            set_alert('success', 'Campaign #' . $deal->deal_code . ' created.');
            redirect(admin_url('q4i_creator/deal/' . (int) $deal->id));
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
            redirect(admin_url('q4i_creator/deals'));
        }
    }

    public function deal($dealId)
    {
        $deal = $this->crt_model->get_deal((int) $dealId);
        if (!$deal) {
            show_404();
        }
        $data['title']    = $deal->campaign_title . ' (' . $deal->deal_code . ')';
        $data['settings'] = q4i_creator_get_settings();
        $data['deal']     = $deal;
        $this->load->view('q4i_creator/deal_detail', $data);
    }

    public function issue_invoice($dealId, $type = 'deposit')
    {
        if (staff_cant('edit', Q4I_CREATOR_MODULE_NAME)) {
            access_denied(Q4I_CREATOR_MODULE_NAME);
        }
        try {
            $invId = $this->crt_model->issue_deal_invoice((int) $dealId, $type);
            set_alert('success', ucfirst($type) . ' Perfex Invoice #' . $invId . ' ready.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_creator/deal/' . (int) $dealId));
    }

    public function add_deliverable()
    {
        if (staff_cant('create', Q4I_CREATOR_MODULE_NAME)) {
            access_denied(Q4I_CREATOR_MODULE_NAME);
        }
        $post   = $this->input->post(null, true);
        $dealId = (int) ($post['deal_id'] ?? 0);
        try {
            if (!empty($_FILES['preview_file']['name'])) {
                $destDir = q4i_creator_upload_path('previews');
                $ext     = strtolower(pathinfo($_FILES['preview_file']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['mp4', 'mov', 'png', 'jpg', 'jpeg', 'webp', 'pdf'], true)) {
                    $fileName = 'cut_' . time() . '_' . substr(bin2hex(random_bytes(3)), 0, 6) . '.' . $ext;
                    if (@move_uploaded_file($_FILES['preview_file']['tmp_name'], $destDir . $fileName)) {
                        $post['preview_file'] = $fileName;
                    }
                }
            }
            $this->crt_model->add_deliverable($post);
            set_alert('success', 'Campaign deliverable added.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_creator/deal/' . $dealId));
    }

    public function approve_deliverable($deliverableId, $dealId)
    {
        if (staff_cant('edit', Q4I_CREATOR_MODULE_NAME)) {
            access_denied(Q4I_CREATOR_MODULE_NAME);
        }
        $this->crt_model->approve_deliverable((int) $deliverableId);
        set_alert('success', 'Deliverable marked Approved.');
        redirect(admin_url('q4i_creator/deal/' . (int) $dealId));
    }

    public function creators()
    {
        $data['title']     = _l('q4i_crt_creators');
        $data['settings']  = q4i_creator_get_settings();
        $data['creators']  = $this->crt_model->get_creators(false);
        $data['ratecards'] = $this->crt_model->get_ratecards();
        $this->load->view('q4i_creator/creators', $data);
    }

    public function save_creator()
    {
        if (staff_cant('create', Q4I_CREATOR_MODULE_NAME)) {
            access_denied(Q4I_CREATOR_MODULE_NAME);
        }
        try {
            $cr = $this->crt_model->save_creator($this->input->post(null, true));
            set_alert('success', 'Creator Media Kit #' . $cr->creator_code . ' saved.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_creator/creators'));
    }

    public function save_ratecard()
    {
        if (staff_cant('create', Q4I_CREATOR_MODULE_NAME)) {
            access_denied(Q4I_CREATOR_MODULE_NAME);
        }
        try {
            $this->crt_model->save_ratecard($this->input->post(null, true));
            set_alert('success', 'Rate card package added.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_creator/creators'));
    }

    public function studio()
    {
        $date = trim((string) $this->input->get('date', true));
        $data['title']       = _l('q4i_crt_studio');
        $data['settings']    = q4i_creator_get_settings();
        $data['resources']   = $this->crt_model->get_resources(false);
        $data['bookings']    = $this->crt_model->get_studio_bookings($date ?: null);
        $data['filter_date'] = $date;
        $this->load->view('q4i_creator/studio', $data);
    }

    public function create_booking()
    {
        if (staff_cant('create', Q4I_CREATOR_MODULE_NAME)) {
            access_denied(Q4I_CREATOR_MODULE_NAME);
        }
        try {
            $bk = $this->crt_model->create_studio_booking($this->input->post(null, true));
            set_alert('success', 'Studio Booking #' . $bk->booking_code . ' confirmed (' . q4i_creator_money($bk->total_fee) . ').');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_creator/studio'));
    }

    public function save_resource()
    {
        if (staff_cant('create', Q4I_CREATOR_MODULE_NAME)) {
            access_denied(Q4I_CREATOR_MODULE_NAME);
        }
        try {
            $this->crt_model->save_resource($this->input->post(null, true));
            set_alert('success', 'Studio / Camera gear resource added.');
        } catch (\Throwable $e) {
            set_alert('danger', $e->getMessage());
        }
        redirect(admin_url('q4i_creator/studio'));
    }

    public function payouts()
    {
        $data['title']    = _l('q4i_crt_payouts');
        $data['settings'] = q4i_creator_get_settings();
        $data['deals']    = $this->crt_model->get_deals();
        $this->load->view('q4i_creator/payouts', $data);
    }

    public function pay_creator($dealId)
    {
        if (!is_admin() && staff_cant('edit', Q4I_CREATOR_MODULE_NAME)) {
            access_denied(Q4I_CREATOR_MODULE_NAME);
        }
        $this->crt_model->mark_creator_payout_paid((int) $dealId);
        set_alert('success', 'Creator payout marked settled.');
        redirect(admin_url('q4i_creator/payouts'));
    }

    public function settings()
    {
        if (!is_admin() && staff_cant('edit', Q4I_CREATOR_MODULE_NAME)) {
            access_denied(Q4I_CREATOR_MODULE_NAME);
        }
        $data['title']    = _l('q4i_crt_settings');
        $data['settings'] = q4i_creator_get_settings();
        $data['presets']  = q4i_creator_presets();
        $this->load->view('q4i_creator/settings', $data);
    }

    public function apply_preset()
    {
        if (!is_admin() && staff_cant('edit', Q4I_CREATOR_MODULE_NAME)) {
            access_denied(Q4I_CREATOR_MODULE_NAME);
        }
        $key = trim((string) $this->input->post('preset_key', true));
        if (q4i_creator_apply_preset($key)) {
            set_alert('success', 'Creator & Media Studio mode updated.');
        } else {
            set_alert('danger', 'Unknown preset key.');
        }
        redirect(admin_url('q4i_creator/settings'));
    }
}
