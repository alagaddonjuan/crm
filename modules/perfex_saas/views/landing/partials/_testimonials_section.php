<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $testimonials = perfex_saas_q4i_landing_testimonials(); ?>
<section class="testimonial section overflow-x-hidden section-padding-bottom">
  <div class="container">
    <div class="row justify-content-center text-center">
      <div class="col-md-9 col-xl-7 col-xxl-6">
        <div class="section-header">
          <span class="section-sub-title">Trusted By Our Customers</span>
          <h2 class="section-title text-anime">
            Organizations &amp; Teams Running On Q4I CRM
          </h2>
        </div>
      </div>
    </div>
  </div>
  <div class="container-fluid px-0">
    <div class="row row-padding-top">
      <div class="swiper testimonial__slider">
        <div class="swiper-wrapper">
          <?php foreach ($testimonials as $item) :
            $brandLogoPath = trim((string) ($item['brand_logo'] ?? ''));
            $hasBrandLogo  = $brandLogoPath !== ''
              && is_file(FCPATH . 'modules/' . PERFEX_SAAS_MODULE_NAME . '/assets/landing/' . ltrim($brandLogoPath, '/'));
          ?>
            <div class="swiper-slide">
              <div class="testimonial__item" data-bg-src="<?= perfex_saas_q4i_landing_asset('images/testimonial/testimonial-card-bg.png'); ?>">
                <div class="item-content">
                  <div class="item-header">
                    <div class="brand">
                      <?php if (!empty($item['company'])) : ?>
                        <div class="q4i-testimonial-logo-badge">
                          <?php if ($hasBrandLogo) : ?>
                            <img
                              src="<?= perfex_saas_q4i_landing_asset($brandLogoPath); ?>"
                              alt="<?= html_escape($item['company']); ?> logo"
                              class="q4i-testimonial-logo-img"
                            />
                          <?php else : ?>
                            <span class="q4i-testimonial-wordmark" style="--q4i-cust-accent: <?= html_escape($item['accent'] ?? '#4642FC'); ?>;">
                              <span class="q4i-testimonial-monogram"><?= html_escape($item['monogram'] ?? strtoupper(substr((string) $item['company'], 0, 2))); ?></span>
                              <span class="q4i-testimonial-wordmark-text"><?= html_escape($item['company']); ?></span>
                            </span>
                          <?php endif; ?>
                        </div>
                      <?php elseif (!empty($item['sector'])) : ?>
                        <span class="q4i-testimonial-sector-pill">
                          <?php if (!empty($item['sector_icon'])) : ?>
                            <i class="<?= html_escape($item['sector_icon']); ?>"></i>
                          <?php endif; ?>
                          <?= html_escape($item['sector']); ?>
                        </span>
                      <?php else : ?>
                        <img src="<?= perfex_saas_q4i_landing_asset($item['brand']); ?>" alt="<?= html_escape($item['role']); ?>" />
                      <?php endif; ?>
                    </div>
                    <h5 class="text"><?= html_escape($item['quote']); ?></h5>
                  </div>
                  <div class="author">
                    <h4 class="author-name"><?= html_escape($item['author']); ?></h4>
                    <span class="author-designation"><?= html_escape($item['role']); ?></span>
                  </div>
                </div>
                <div class="item-thumb">
                  <img src="<?= perfex_saas_q4i_landing_asset($item['avatar']); ?>" alt="<?= html_escape($item['author']); ?>" />
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
  <div class="container">
    <div class="row row-padding-top">
      <div class="col-12">
        <div class="testimonial__navigation">
          <div class="prev-testimonial">
            <i class="fa-classic fa-regular fa-angle-left"></i>
          </div>
          <div class="slide-counter">
            <span class="current-slide"></span> / <span class="total-slide"></span>
          </div>
          <div class="next-testimonial">
            <i class="fa-classic fa-regular fa-angle-right"></i>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
