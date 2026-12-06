<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$registerTo = $register_url ?? perfex_saas_q4i_landing_register_url();
?>
<!-- Banner Section Start -->
<section class="banner-one section overflow-hidden" data-bg-src="<?= perfex_saas_q4i_landing_asset('images/banner/banner-one-bg.png'); ?>">
  <div class="banner-one__wrapper">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-12">
          <div class="banner-one__thumb scale">
            <img src="<?= perfex_saas_q4i_landing_asset('images/banner/banner-one-thumb.png'); ?>" alt="Q4I CRM Workspace Preview" />
          </div>
          <div class="banner-one__content">
            <h1 class="banner-title text-anime">
              Run Every Client, Team &amp;
              <br />
              <span>Industry In One CRM</span>
            </h1>
            <div class="q4i-hero-badges">
              <span class="q4i-hero-pill">10 Industry Suites Included</span>
              <span class="q4i-hero-pill">Paystack, Flutterwave &amp; RexPay Ready</span>
              <span class="q4i-hero-pill">14-Day Free Trial</span>
            </div>
            <div class="button-group mt-4">
              <a class="saaslyn-1-btn" href="<?= html_escape($registerTo); ?>">Start 14-Day Free Trial</a>
              <a class="learn-more" href="<?= site_url('industries'); ?>">
                Explore 10 Industries
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                  <path d="M9.00005 6C9.00005 6 15 10.4189 15 12C15 13.5812 9 18 9 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
              </a>
              <img src="<?= perfex_saas_q4i_landing_asset('images/banner/star-1.png'); ?>" alt="shape" class="star-1" />
              <img src="<?= perfex_saas_q4i_landing_asset('images/banner/star-2.png'); ?>" alt="shape" class="star-2" />
              <img src="<?= perfex_saas_q4i_landing_asset('images/banner/arrow.png'); ?>" alt="shape" class="arrow" />
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<!-- Banner Section End -->

<?php $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/partials/_features_section'); ?>
<?php $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/partials/_industries_grid'); ?>
<?php $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/partials/_analytics_section'); ?>
<?php $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/partials/_testimonials_section'); ?>
<?php $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/partials/_faq_section'); ?>
<?php $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/partials/_pricing_section'); ?>
<?php $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/partials/_cta_section'); ?>
