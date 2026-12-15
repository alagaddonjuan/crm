<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $brand = $brand ?? perfex_saas_q4i_landing_brand(); ?>
<section class="appreciation section section-padding-top-bottom">
  <div class="container">
    <div class="row g-4 justify-content-center align-items-center">
      <div class="col-lg-6">
        <div class="appreciation__content">
          <div class="section-header">
            <h2 class="section-title text-start text-anime">
              Built By <?= html_escape($brand['legal_name']); ?> For Multi-Sector Growth
            </h2>
            <p>
              Most growing businesses outgrow rigid single-purpose tools or struggle with disconnected spreadsheets, WhatsApp chats, invoicing apps, and HR sheets.
            </p>
          </div>
          <div class="automation">
            <h6 class="automation-title">One Core CRM, Ten Specialized Verticals</h6>
            <p>
              Whether you operate a restaurant floor, hotel PMS, outpatient clinic, beauty studio, web agency, accounting firm, or church ministry, Q4I adapts to your exact operational workflow.
            </p>
          </div>
          <div class="lead-management">
            <h6 class="lead-management-title">African Payment &amp; Statutory Readiness</h6>
            <p>
              Native support for Paystack, Flutterwave, RexPay, NGN &amp; multi-currency billing, and Nigerian tax compliance pipelines gives teams speed without third-party glue code.
            </p>
          </div>
          <div class="btn-customer">
            <a class="saaslyn-1-btn v2" href="<?= html_escape($register_url ?? perfex_saas_q4i_landing_register_url()); ?>">Start Free Trial</a>
            <div class="customer">
              <div class="customer-avatars">
                <img src="<?= perfex_saas_q4i_landing_asset('images/appreciation/customer-1.png'); ?>" alt="Q4I CRM Hospitality Client" />
                <img src="<?= perfex_saas_q4i_landing_asset('images/appreciation/customer-2.png'); ?>" alt="Q4I CRM Healthcare Client" />
                <img src="<?= perfex_saas_q4i_landing_asset('images/appreciation/customer-3.png'); ?>" alt="Q4I CRM Agency Client" />
                <img src="<?= perfex_saas_q4i_landing_asset('images/appreciation/customer-4.png'); ?>" alt="Q4I CRM Enterprise Client" />
              </div>
              <div class="customer-info">
                <h6 class="total-customers">10 Suites</h6>
                <p>Unified Under 1 Cloud CRM</p>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="appreciation__thumb scale">
          <img src="<?= perfex_saas_q4i_landing_asset('images/appreciation/appreciation-thumb.png'); ?>" alt="Q4I CRM Platform" class="w-100" />
        </div>
      </div>
    </div>
  </div>
</section>

<?php $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/partials/_features_section'); ?>
<?php $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/partials/_customers_section'); ?>
<?php $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/partials/_testimonials_section'); ?>
<?php $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/partials/_cta_section'); ?>
