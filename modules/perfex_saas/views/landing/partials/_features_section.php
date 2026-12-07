<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $featuresList = $features ?? perfex_saas_q4i_landing_features(); ?>
<section class="features section section-padding-top-bottom">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-9 col-lg-8 col-xxl-7">
        <div class="section-header">
          <span class="section-sub-title">Core Platform</span>
          <h2 class="section-title text-anime">
            Everything Your Business Needs Inside One Cloud CRM.
          </h2>
        </div>
      </div>
    </div>
    <div class="row row-padding-top">
      <div class="col-12">
        <div class="features-item__wrapper">
          <?php foreach ($featuresList as $feat) : ?>
            <div class="features__item" <?= !empty($feat['active']) ? 'data-active="true"' : ''; ?>>
              <div class="item-icon">
                <i class="<?= html_escape($feat['icon'] ?? 'fa-regular fa-bolt'); ?>" style="font-size: 28px;"></i>
              </div>
              <div class="item-content">
                <h6 class="item-title">
                  <a href="<?= site_url('features'); ?>"><?= html_escape($feat['title']); ?></a>
                </h6>
                <p><?= html_escape($feat['description']); ?></p>
                <?php if (($feat['slug'] ?? '') === 'billing-gateways' && function_exists('perfex_saas_q4i_landing_gateway_badges_html')) : ?>
                  <?= perfex_saas_q4i_landing_gateway_badges_html(); ?>
                <?php endif; ?>
              </div>
              <img
                src="<?= perfex_saas_q4i_landing_asset('images/features/features-item-shape.png'); ?>"
                alt="feature decoration"
                class="item-shape"
              />
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
