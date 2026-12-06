<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $industriesList = $industries ?? perfex_saas_q4i_landing_industries(); ?>
<section class="section section-padding-top-bottom" id="industries">
  <div class="container">
    <div class="row justify-content-center text-center">
      <div class="col-lg-8">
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
        <div class="q4i-industries-grid">
          <?php foreach ($industriesList as $ind) : ?>
            <div class="q4i-industry-card">
              <div>
                <div class="q4i-industry-card__top">
                  <span class="q4i-industry-card__icon">
                    <i class="<?= html_escape($ind['icon']); ?>"></i>
                  </span>
                  <span class="q4i-industry-card__badge"><?= html_escape($ind['badge']); ?></span>
                </div>
                <h5><?= html_escape($ind['name']); ?></h5>
                <p><?= html_escape($ind['summary']); ?></p>
                <ul>
                  <?php foreach ($ind['features'] as $bullet) : ?>
                    <li><i class="fa-regular fa-check"></i><span><?= html_escape($bullet); ?></span></li>
                  <?php endforeach; ?>
                </ul>
              </div>
              <a class="q4i-industry-card__cta" href="<?= html_escape(perfex_saas_q4i_landing_register_url('', $ind['slug'])); ?>">
                <span>Launch <?= html_escape($ind['badge']); ?> Trial</span>
                <i class="fa-regular fa-arrow-right"></i>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
