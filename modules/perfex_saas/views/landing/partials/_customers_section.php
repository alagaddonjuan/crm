<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $customers = $customers ?? perfex_saas_q4i_landing_customers(); ?>
<?php if (!empty($customers)) : ?>
<section class="q4i-customers-section section section-padding-bottom">
  <div class="container">
    <div class="brand-3__content">
      <div class="brand-title">
        <span class="line"></span>
        <span class="q4i-customers-eyebrow">Trusted By Our Customers</span>
        <span class="line"></span>
      </div>
    </div>
    <div class="q4i-customers-grid">
      <?php foreach ($customers as $customer) :
        $hasLogoFile = !empty($customer['logo'])
          && is_file(FCPATH . 'modules/' . PERFEX_SAAS_MODULE_NAME . '/assets/landing/' . ltrim((string) $customer['logo'], '/'));
      ?>
        <div class="q4i-customer-card">
          <div class="q4i-customer-logo-stage">
            <?php if ($hasLogoFile) : ?>
              <img
                src="<?= perfex_saas_q4i_landing_asset($customer['logo']); ?>"
                alt="<?= html_escape($customer['name']); ?> logo"
                class="q4i-customer-logo-img"
              />
            <?php else : ?>
              <div class="q4i-customer-wordmark" style="--q4i-cust-accent: <?= html_escape($customer['accent'] ?? '#4642FC'); ?>;">
                <span class="q4i-customer-monogram"><?= html_escape($customer['monogram'] ?? strtoupper(substr((string) $customer['name'], 0, 2))); ?></span>
                <span class="q4i-customer-wordmark-text"><?= html_escape($customer['name']); ?></span>
              </div>
            <?php endif; ?>
          </div>
          <div class="q4i-customer-meta">
            <h6 class="q4i-customer-name"><?= html_escape($customer['name']); ?></h6>
            <?php if (!empty($customer['tag'])) : ?>
              <span class="q4i-customer-tag"><?= html_escape($customer['tag']); ?></span>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
