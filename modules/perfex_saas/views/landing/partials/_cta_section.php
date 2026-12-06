<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$ctaTitle   = $cta_title ?? 'Launch Your Isolated Business Workspace In Under 60 Seconds.';
$ctaSub     = $cta_sub ?? 'Start your 14-day free trial with instant subdomain provisioning, Nigerian payment gateways, and your chosen industry suite ready out of the box.';
$registerTo = $register_url ?? perfex_saas_q4i_landing_register_url();
?>
<section class="cta section section-padding-bottom">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="section-header cta__content-wrapper" data-bg-src="<?= perfex_saas_q4i_landing_asset('images/cta/cta-bg.png'); ?>">
          <div class="cta__content">
            <h2 class="section-title text-anime"><?= html_escape($ctaTitle); ?></h2>
            <p><?= html_escape($ctaSub); ?></p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
              <a class="saaslyn-1-btn v2" href="<?= html_escape($registerTo); ?>">Start 14-Day Free Trial</a>
              <a class="saaslyn-2-btn" href="<?= site_url('contact'); ?>">Talk To Sales</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
