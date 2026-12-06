<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Onboarding extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (!perfex_saas_is_tenant() || !is_admin()) {
            return access_denied();
        }
    }

    /**
     * Save a step from the Tenant Onboarding Wizard via AJAX.
     *
     * @return void
     */
    public function save_step()
    {
        $step = (int) $this->input->post('step', true);
        $post = $this->input->post(null, true);

        if ($step === 1) {
            if (!empty($post['companyname'])) {
                update_option('companyname', trim((string) $post['companyname']));
                update_option('invoice_company_name', trim((string) $post['companyname']));
            }
            if (isset($post['company_phonenumber'])) {
                update_option('invoice_company_phonenumber', trim((string) $post['company_phonenumber']));
            }
            if (isset($post['company_address'])) {
                update_option('invoice_company_address', trim((string) $post['company_address']));
            }
            if (!empty($post['apply_ngn_vat'])) {
                $this->applyNigerianDefaults();
            }
            hooks()->do_action('q4i_onboarding_wizard_save_step_1', $post);
        } elseif ($step === 2) {
            if (!empty($post['theme_id']) && $this->db->table_exists(db_prefix() . 'si_custom_theme_list')) {
                update_option('si_custom_theme_default_theme', (string) (int) $post['theme_id']);
                update_option('si_custom_theme_daily_rotation', '0');
            }
        } elseif ($step === 3) {
            $wa = preg_replace('/\s+/', '', (string) ($post['whatsapp_number'] ?? ''));
            if ($wa !== '') {
                update_option('whatsapp_chat', 'enable');
                update_option('whatsapp_chat_clients_and_admin_area', $wa);
            }
        } elseif ($step === 4) {
            update_option('q4i_tenant_onboarding_completed', '1');
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['ok' => true, 'step' => $step]));
    }

    public function dismiss()
    {
        update_option('q4i_tenant_onboarding_completed', '1');
        if ($this->input->is_ajax_request()) {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['ok' => true]));
            return;
        }
        return redirect(admin_url());
    }

    public function reopen()
    {
        update_option('q4i_tenant_onboarding_completed', '0');
        return redirect(admin_url());
    }

    /**
     * Configure NGN currency as default and ensure 7.5% VAT tax rate exists.
     *
     * @return void
     */
    private function applyNigerianDefaults()
    {
        $currTable = db_prefix() . 'currencies';
        if ($this->db->table_exists($currTable)) {
            $ngn = $this->db->where('name', 'NGN')->get($currTable)->row();
            $this->db->update($currTable, ['isdefault' => 0]);
            if ($ngn) {
                $this->db->where('id', $ngn->id)->update($currTable, ['symbol' => '₦', 'isdefault' => 1]);
            } else {
                $this->db->insert($currTable, [
                    'symbol'             => '₦',
                    'name'               => 'NGN',
                    'decimal_separator'  => '.',
                    'thousand_separator' => ',',
                    'placement'          => 'before',
                    'isdefault'          => 1,
                ]);
            }
        }

        $taxTable = db_prefix() . 'taxes';
        if ($this->db->table_exists($taxTable)) {
            $vat = $this->db->where('taxrate', '7.50')->get($taxTable)->row();
            if (!$vat) {
                $this->db->insert($taxTable, [
                    'name'    => 'VAT',
                    'taxrate' => '7.50',
                ]);
            }
        }
    }
}
