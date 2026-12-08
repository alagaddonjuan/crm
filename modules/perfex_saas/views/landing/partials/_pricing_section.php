<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$plans     = $packages ?? perfex_saas_q4i_landing_packages();
$planCount = count($plans);
?>
<section class="pricing section section-padding-top-bottom" data-bg-src="<?= perfex_saas_q4i_landing_asset('images/pricing/pricing-bg.png'); ?>" id="pricing">
  <div class="container">
    <div class="row justify-content-center text-center">
      <div class="col-lg-8">
        <div class="section-header">
          <span class="section-sub-title">Transparent Plans</span>
          <h2 class="section-title text-anime">
            Simple Pricing Built For Growing Teams
          </h2>
          <p class="mt-3" style="color: rgba(255,255,255,0.72);">
            Every plan includes a 14-day free trial, isolated cloud workspace, and native Paystack, Flutterwave, RexPay &amp; Stripe support.
          </p>
        </div>
      </div>
    </div>
    <div class="row section-padding-top">
      <div class="col-12">
        <div class="pricing__item-wrapper q4i-pricing-grid" data-count="<?= $planCount; ?>">
          <?php foreach ($plans as $plan) : ?>
            <div class="pricing__item <?= !empty($plan['featured']) ? 'q4i-featured-plan' : ''; ?>" <?= !empty($plan['featured']) ? 'data-active="true"' : ''; ?>>
              <div class="pricing-header">
                <h6 class="plan-type">
                  <?= html_escape($plan['name']); ?>
                  <?php if (!empty($plan['featured'])) : ?>
                    <span class="q4i-plan-badge">Most Popular</span>
                  <?php endif; ?>
                </h6>
                <div class="plan-info">
                  <span class="price"><?= html_escape($plan['price']); ?></span>
                  <span class="period">/ <?= html_escape($plan['period']); ?></span>
                </div>
                <div class="q4i-pricing-desc"<?= empty($plan['description']) ? ' aria-hidden="true"' : ''; ?>>
                  <?php if (!empty($plan['description'])) : ?>
                    <p><?= html_escape($plan['description']); ?></p>
                  <?php endif; ?>
                </div>
              </div>
              <div class="pricing-body">
                <ul>
                  <?php foreach ($plan['highlights'] as $line) : ?>
                    <?php if (trim((string) $line) === '') continue; ?>
                    <li>
                      <?= perfex_saas_q4i_landing_check_svg('none'); ?>
                      <?= html_escape($line); ?>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
              <div class="pricing-footer">
                <a class="saaslyn-1-btn w-100" href="<?= html_escape($plan['cta_url']); ?>">
                  <?= html_escape($plan['cta_label']); ?>
                </a>
                <span class="saving-info">
                  <?= $plan['trial_days'] > 0 ? ($plan['trial_days'] . '-day free trial • Upgrade or cancel anytime') : 'Instant workspace provisioning'; ?>
                </span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
