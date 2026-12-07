<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $industriesList = $industries ?? perfex_saas_q4i_landing_industries(); ?>
<section class="features section section-padding-top-bottom" id="industries">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-10 col-lg-9 col-xxl-8">
        <div class="section-header">
          <span class="section-sub-title">10 Built-In Vertical Suites</span>
          <h2 class="section-title text-anime">
            Built For Every Industry You Run Or Serve.
          </h2>
          <p class="mt-3" style="color: rgba(255,255,255,0.72);">
            Activate tailored modules for hospitality, healthcare, salons, agencies, media studios, accounting practices, or churches inside one unified SaaS platform.
          </p>
        </div>
      </div>
    </div>

    <div class="row row-padding-top">
      <div class="col-12">
        <div class="features-item__wrapper q4i-industries-wrapper">
          <?php foreach ($industriesList as $idx => $ind) : ?>
            <div class="features__item" <?= $idx === 0 ? 'data-active="true"' : ''; ?>>
              <div class="item-icon">
                <i class="<?= html_escape($ind['icon']); ?>" style="font-size: 28px;"></i>
              </div>
              <div class="item-content">
                <span class="q4i-suite-badge"><?= html_escape($ind['badge']); ?></span>
                <h6 class="item-title">
                  <a href="<?= html_escape(perfex_saas_q4i_landing_register_url('', $ind['slug'])); ?>"><?= html_escape($ind['name']); ?></a>
                </h6>
                <p><?= html_escape($ind['summary']); ?></p>
                <ul class="q4i-suite-bullets">
                  <?php foreach ($ind['features'] as $bullet) : ?>
                    <li>
                      <i class="fa-regular fa-check"></i>
                      <span><?= html_escape($bullet); ?></span>
                    </li>
                  <?php endforeach; ?>
                </ul>
                <a class="q4i-suite-cta" href="<?= html_escape(perfex_saas_q4i_landing_register_url('', $ind['slug'])); ?>">
                  <span>Launch <?= html_escape($ind['badge']); ?> Trial</span>
                  <i class="fa-regular fa-arrow-right"></i>
                </a>
              </div>
              <img
                src="<?= perfex_saas_q4i_landing_asset('images/features/features-item-shape.png'); ?>"
                alt="suite decoration"
                class="item-shape"
              />
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
