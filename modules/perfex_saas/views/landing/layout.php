<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$brand         = $brand ?? perfex_saas_q4i_landing_brand();
$active_nav    = $active_nav ?? '';
$seo           = $seo ?? perfex_saas_q4i_landing_seo($content_key ?? $active_nav ?: 'home', $brand);
$schema_json   = $schema_json ?? '';
$page_title    = $seo['title'] ?? ($page_title ?? $brand['brand_name']);
$breadcrumb    = $breadcrumb_title ?? '';
$is_logged_in  = !empty($is_logged_in);
$dashboard_url = $dashboard_url ?? site_url('clients');
$register_url  = $register_url ?? perfex_saas_q4i_landing_register_url();
$login_url     = $login_url ?? site_url('authentication/login');

$navLinks = [
    ['key' => 'home',       'label' => 'Home',       'url' => site_url('/')],
    ['key' => 'features',   'label' => 'Features',   'url' => site_url('features')],
    ['key' => 'industries', 'label' => 'Industries', 'url' => site_url('industries')],
    ['key' => 'pricing',    'label' => 'Pricing',    'url' => site_url('pricing')],
    ['key' => 'guide',      'label' => 'Guide',      'url' => site_url('guide')],
    ['key' => 'faq',        'label' => 'FAQ',        'url' => site_url('faq')],
    ['key' => 'contact',    'label' => 'Contact',    'url' => site_url('contact')],
];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="robots" content="<?= html_escape($seo['robots']); ?>" />
    <meta name="author" content="<?= html_escape($brand['legal_name']); ?>" />
    <meta name="theme-color" content="#0B0F1A" />
    <meta name="description" content="<?= html_escape($seo['description']); ?>" />
    <?php if (!empty($seo['keywords'])) : ?>
    <meta name="keywords" content="<?= html_escape($seo['keywords']); ?>" />
    <?php endif; ?>
    <?php if (!empty($seo['google_verification'])) : ?>
    <meta name="google-site-verification" content="<?= html_escape($seo['google_verification']); ?>" />
    <?php endif; ?>
    <?php if (!empty($seo['bing_verification'])) : ?>
    <meta name="msvalidate.01" content="<?= html_escape($seo['bing_verification']); ?>" />
    <?php endif; ?>
    <link rel="canonical" href="<?= html_escape($seo['canonical']); ?>" />

    <meta property="og:site_name" content="<?= html_escape($brand['brand_name']); ?>" />
    <meta property="og:locale" content="en_US" />
    <meta property="og:title" content="<?= html_escape($page_title); ?>" />
    <meta property="og:description" content="<?= html_escape($seo['description']); ?>" />
    <meta property="og:image" content="<?= html_escape($seo['og_image']); ?>" />
    <meta property="og:image:width" content="<?= (int) $seo['og_width']; ?>" />
    <meta property="og:image:height" content="<?= (int) $seo['og_height']; ?>" />
    <meta property="og:image:alt" content="<?= html_escape($seo['og_alt']); ?>" />
    <meta property="og:url" content="<?= html_escape($seo['canonical']); ?>" />
    <meta property="og:type" content="<?= html_escape($seo['og_type']); ?>" />

    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="<?= html_escape($page_title); ?>" />
    <meta name="twitter:description" content="<?= html_escape($seo['description']); ?>" />
    <meta name="twitter:image" content="<?= html_escape($seo['og_image']); ?>" />
    <meta name="twitter:image:alt" content="<?= html_escape($seo['og_alt']); ?>" />

    <title><?= html_escape($page_title); ?></title>

    <?php if ($schema_json !== '') : ?>
    <script type="application/ld+json"><?= $schema_json; ?></script>
    <?php endif; ?>

    <link rel="icon" href="<?= html_escape($brand['favicon_url']); ?>" type="image/png" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Urbanist:ital,wght@0,100..900;1,100..900&display=swap" />
    <link rel="stylesheet" href="<?= perfex_saas_q4i_landing_asset('css/plugins.css'); ?>?v=3" />
    <link rel="stylesheet" href="<?= perfex_saas_q4i_landing_asset('css/style.css'); ?>?v=4" />
    <link rel="stylesheet" href="<?= perfex_saas_q4i_landing_asset('css/q4i-landing.css'); ?>?v=10" />
    <?php hooks()->do_action('q4i_landing_head'); ?>
  </head>

  <body class="home-one">
    <!-- Preloader Start -->
    <div class="preloader">
      <div class="loading-container">
        <div class="loading"></div>
        <div id="loading-icon">
          <img src="<?= html_escape($brand['loader_logo_url'] ?? $brand['logo_url']); ?>" alt="<?= html_escape($brand['brand_name']); ?>" onerror="this.onerror=null;this.src='<?= html_escape($brand['icon_url']); ?>';" />
        </div>
      </div>
    </div>
    <!-- Preloader End -->

    <!-- Scroll to top Start -->
    <div class="progress-wrap">
      <svg class="progress-circle svg-content" width="100%" height="100%" viewBox="-1 -1 102 102">
        <path d="M50,1 a49,49 0 0,1 0,98 a49,49 0 0,1 0,-98"></path>
      </svg>
    </div>
    <!-- Scroll to top End -->

    <!-- Header Section Start -->
    <header class="header-one section">
      <div class="fix-menu">
        <div class="container">
          <div class="header-one__main">
            <a class="header-one__logo q4i-brand-logo" href="<?= site_url('/'); ?>">
              <img src="<?= html_escape($brand['logo_url']); ?>" alt="<?= html_escape($brand['brand_name']); ?>" onerror="this.onerror=null;this.src='<?= html_escape($brand['fallback_logo']); ?>';" />
            </a>
            <div class="header-one__main-menu menu-right">
              <nav class="circle">
                <ul>
                  <?php foreach ($navLinks as $item) : ?>
                    <li class="<?= $active_nav === $item['key'] ? 'active' : ''; ?>">
                      <a href="<?= html_escape($item['url']); ?>"><?= html_escape($item['label']); ?></a>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </nav>
              <div class="header-one__menu-btns">
                <div class="buttons">
                  <?php if ($is_logged_in) : ?>
                    <a class="saaslyn-1-btn v2" href="<?= html_escape($dashboard_url); ?>">Open Dashboard</a>
                  <?php else : ?>
                    <a class="saaslyn-2-btn" href="<?= html_escape($register_url); ?>">Start Free Trial</a>
                    <a class="saaslyn-1-btn v2" href="<?= html_escape($login_url); ?>">Login</a>
                  <?php endif; ?>
                </div>
                <button
                  class="hamburger-menu"
                  type="button"
                  data-bs-toggle="offcanvas"
                  data-bs-target="#offcanvasRight"
                  aria-controls="offcanvasRight"
                  aria-label="Open navigation menu"
                >
                  <span></span>
                  <span></span>
                  <span></span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </header>
    <!-- Header Section End -->

    <!-- Mobile Sidebar Start -->
    <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasRight">
      <div class="offcanvas-header">
        <h5 class="offcanvas-title">
          <a class="header__logo q4i-brand-logo" href="<?= site_url('/'); ?>">
            <img src="<?= html_escape($brand['logo_url']); ?>" alt="<?= html_escape($brand['brand_name']); ?>" onerror="this.onerror=null;this.src='<?= html_escape($brand['fallback_logo']); ?>';" />
          </a>
        </h5>
        <button type="button" class="hamburger-menu-close" data-bs-dismiss="offcanvas" aria-label="Close">
          <i class="fa-duotone fa-regular fa-xmark"></i>
        </button>
      </div>
      <div class="offcanvas-menu">
        <nav>
          <ul class="saaslyn__nav-list">
            <?php foreach ($navLinks as $item) : ?>
              <li class="saaslyn__nav-item">
                <a class="saaslyn__nav-link" href="<?= html_escape($item['url']); ?>"><?= html_escape($item['label']); ?></a>
              </li>
            <?php endforeach; ?>
            <li class="saaslyn__nav-item">
              <a class="saaslyn__nav-link" href="<?= site_url('about'); ?>">About Us</a>
            </li>
            <li class="saaslyn__nav-item">
              <a class="saaslyn__nav-link" href="<?= site_url('terms-of-service'); ?>">Terms of Service</a>
            </li>
            <li class="saaslyn__nav-item">
              <a class="saaslyn__nav-link" href="<?= site_url('privacy-policy'); ?>">Privacy Policy</a>
            </li>
            <?php if ($is_logged_in) : ?>
              <li class="saaslyn__nav-item">
                <a class="saaslyn__nav-link" href="<?= html_escape($dashboard_url); ?>">Open Dashboard</a>
              </li>
            <?php else : ?>
              <li class="saaslyn__nav-item">
                <a class="saaslyn__nav-link" href="<?= html_escape($register_url); ?>">Start Free Trial</a>
              </li>
              <li class="saaslyn__nav-item">
                <a class="saaslyn__nav-link" href="<?= html_escape($login_url); ?>">Client Login</a>
              </li>
            <?php endif; ?>
          </ul>
        </nav>
      </div>
      <div class="offcanvas-body">
        <p class="info">
          <?= html_escape($brand['legal_name']); ?> helps modern teams manage customers, invoicing, Paystack, Flutterwave &amp; RexPay payments, payroll, and 10 specialized industry operations from one cloud CRM.
        </p>
        <div class="offcanvas-img">
          <img
            src="<?= perfex_saas_q4i_landing_asset('images/sideber/sideber.webp'); ?>"
            alt="<?= html_escape($brand['brand_name']); ?> Workspace Showcase"
            class="w-100"
          />
        </div>
        <div class="contact-area">
          <h4 class="title">Contact Info</h4>
          <ul>
            <?php foreach (($brand['offices'] ?? []) as $office) : ?>
              <li class="d-flex align-items-start">
                <div class="icon" style="margin-top: 4px;"><i class="fal fa-map-marker-alt"></i></div>
                <div class="text">
                  <span class="q4i-office-country"><?= html_escape($office['label']); ?></span>
                  <?php foreach ($office['lines'] as $addrLine) : ?>
                    <span class="q4i-office-line"><?= html_escape($addrLine); ?></span>
                  <?php endforeach; ?>
                </div>
              </li>
            <?php endforeach; ?>
            <li class="d-flex align-items-center">
              <div class="icon"><i class="fal fa-envelope"></i></div>
              <div class="text">
                <a href="mailto:<?= html_escape($brand['email']); ?>"><?= html_escape($brand['email']); ?></a>
              </div>
            </li>
            <li class="d-flex align-items-center">
              <div class="icon"><i class="fal fa-clock"></i></div>
              <div class="text"><span><?= html_escape($brand['office_hours']); ?></span></div>
            </li>
            <li class="d-flex align-items-center">
              <div class="icon"><i class="far fa-phone"></i></div>
              <div class="text">
                <a href="<?= html_escape($brand['phone_href']); ?>"><?= html_escape($brand['phone']); ?></a>
              </div>
            </li>
            <?php if (!empty($brand['vat_number'])) : ?>
              <li class="d-flex align-items-center">
                <div class="icon"><i class="fal fa-file-invoice"></i></div>
                <div class="text"><span class="q4i-office-vat"><?= html_escape($brand['vat_number']); ?></span></div>
              </li>
            <?php endif; ?>
          </ul>
        </div>
        <?php if (!empty($brand['socials'])) : ?>
          <div class="social-area">
            <h4 class="title">Social Share</h4>
            <div class="social-icons v2">
              <ul>
                <?php foreach ($brand['socials'] as $soc) : ?>
                  <li>
                    <a href="<?= html_escape($soc['url']); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= html_escape($soc['label']); ?>">
                      <i class="<?= html_escape($soc['icon']); ?>"></i>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endif; ?>
        <div class="saaslyn__mobile-menu-copyright">
          <p class="saaslyn__mobile-menu-copyright-text">
            &copy; <span class="current-year"><?= date('Y'); ?></span>
            <a href="<?= site_url('/'); ?>"><?= html_escape($brand['legal_name']); ?></a>. All Rights Reserved.
          </p>
        </div>
      </div>
    </div>
    <!-- Mobile Sidebar End -->

    <div id="smooth-wrapper">
      <div id="smooth-content">
        <main>
          <?php if ($breadcrumb !== '') : ?>
            <section class="breadcrumb-area section">
              <div class="breadcrumb-area__wrapper" data-bg-src="<?= perfex_saas_q4i_landing_asset('images/breadcrumb/breadcrumb-bg.png'); ?>">
                <div class="container">
                  <div class="row">
                    <div class="col-12">
                      <div class="breadcrumb-area__content">
                        <h1 class="breadcrumb-title text-anime"><?= html_escape($breadcrumb); ?></h1>
                        <nav class="breadcrumb-nav" aria-label="breadcrumb">
                          <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= site_url('/'); ?>">Home</a></li>
                            <li class="breadcrumb-item active" aria-current="page"><?= html_escape($breadcrumb); ?></li>
                          </ol>
                        </nav>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </section>
          <?php endif; ?>

          <?php $this->load->view($content_view); ?>
        </main>

        <!-- Footer Section Start -->
        <footer class="footer-one v2 section section-padding-top">
          <div class="container">
            <div class="footer-one__wrapper">
              <img
                src="<?= perfex_saas_q4i_landing_asset('images/q4i-footer-watermark.svg'); ?>"
                alt="<?= html_escape($brand['brand_name']); ?>"
                class="footer-long-text"
              />
              <div class="row g-4">
                <div class="col-lg-5">
                  <div class="footer-one__left">
                    <a class="logo q4i-brand-logo" href="<?= site_url('/'); ?>">
                      <img src="<?= html_escape($brand['logo_url']); ?>" alt="<?= html_escape($brand['brand_name']); ?>" onerror="this.onerror=null;this.src='<?= html_escape($brand['fallback_logo']); ?>';" />
                    </a>
                    <h2 class="join-title text-anime">Power every team in one CRM.</h2>
                    <a class="join-btn" href="<?= html_escape($register_url); ?>">
                      <span class="text">Start 14-Day Trial</span>
                      <span class="icon-box">
                        <i class="fa-regular fa-arrow-right"></i>
                      </span>
                    </a>
                  </div>
                </div>
                <div class="col-lg-7">
                  <div class="footer-one__right" data-bg-src="<?= perfex_saas_q4i_landing_asset('images/footer/footer-content-bg.png'); ?>">
                    <div class="info-area">
                      <div class="links-group">
                        <h6 class="link-title">Company</h6>
                        <div class="link-list">
                          <ul>
                            <li><a href="<?= site_url('about'); ?>">About Us</a></li>
                            <li><a href="<?= site_url('industries'); ?>">Industries</a></li>
                            <li><a href="<?= site_url('faq'); ?>">FAQ</a></li>
                            <li><a href="<?= site_url('contact'); ?>">Contact Sales</a></li>
                          </ul>
                        </div>
                      </div>
                      <div class="links-group">
                        <h6 class="link-title">Platform &amp; Legal</h6>
                        <div class="link-list">
                          <ul>
                            <li><a href="<?= site_url('features'); ?>">Features</a></li>
                            <li><a href="<?= site_url('pricing'); ?>">Pricing Plans</a></li>
                            <li><a href="<?= site_url('guide'); ?>">Help &amp; User Guide</a></li>
                            <li><a href="<?= html_escape($login_url); ?>">Client Login</a></li>
                            <li><a href="<?= site_url('terms-of-service'); ?>">Terms of Service</a></li>
                            <li><a href="<?= site_url('privacy-policy'); ?>">Privacy Policy</a></li>
                          </ul>
                        </div>
                      </div>
                      <div class="links-group">
                        <h6 class="link-title">Our Offices</h6>
                        <div class="link-list">
                          <ul class="q4i-office-list">
                            <?php foreach (($brand['offices'] ?? []) as $office) : ?>
                              <li>
                                <span class="q4i-office-country"><?= html_escape($office['label']); ?></span>
                                <?php foreach ($office['lines'] as $addrLine) : ?>
                                  <span class="q4i-office-line"><?= html_escape($addrLine); ?></span>
                                <?php endforeach; ?>
                              </li>
                            <?php endforeach; ?>
                            <?php if (!empty($brand['vat_number'])) : ?>
                              <li><span class="q4i-office-vat"><?= html_escape($brand['vat_number']); ?></span></li>
                            <?php endif; ?>
                            <li><a href="mailto:<?= html_escape($brand['email']); ?>"><?= html_escape($brand['email']); ?></a></li>
                            <li><a href="<?= html_escape($brand['phone_href']); ?>"><?= html_escape($brand['phone']); ?></a></li>
                          </ul>
                        </div>
                      </div>
                    </div>
                    <div class="bottom-content">
                      <p class="copy-right">
                        &copy; <span class="current-year"><?= date('Y'); ?></span>
                        <a href="<?= site_url('/'); ?>"><?= html_escape($brand['legal_name']); ?></a>. All rights reserved.
                      </p>
                      <?php if (!empty($brand['socials'])) : ?>
                        <div class="social-icons">
                          <ul>
                            <?php foreach ($brand['socials'] as $soc) : ?>
                              <li>
                                <a href="<?= html_escape($soc['url']); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= html_escape($soc['label']); ?>">
                                  <i class="<?= html_escape($soc['icon']); ?>"></i>
                                </a>
                              </li>
                            <?php endforeach; ?>
                          </ul>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </footer>
        <!-- Footer Section End -->
      </div>
    </div>

    <script src="<?= perfex_saas_q4i_landing_asset('js/vendor/jquery-3.7.1.min.js'); ?>?v=1"></script>
    <script src="<?= perfex_saas_q4i_landing_asset('js/vendor/counter.js'); ?>?v=1"></script>
    <script src="<?= perfex_saas_q4i_landing_asset('js/vendor/bootstrap.bundle.min.js'); ?>?v=1"></script>
    <script src="<?= perfex_saas_q4i_landing_asset('js/vendor/jquery.meanmenu.min.js'); ?>?v=1"></script>
    <script src="<?= perfex_saas_q4i_landing_asset('js/vendor/swiper-bundle.min.js'); ?>?v=1"></script>
    <script src="<?= perfex_saas_q4i_landing_asset('js/vendor/jquery.magnific-popup.min.js'); ?>?v=1"></script>
    <script src="<?= perfex_saas_q4i_landing_asset('js/vendor/chart.js'); ?>?v=1"></script>
    <script src="<?= perfex_saas_q4i_landing_asset('js/vendor/gsap.min.js'); ?>?v=1"></script>
    <script src="<?= perfex_saas_q4i_landing_asset('js/vendor/ScrollSmoother.min.js'); ?>?v=1"></script>
    <script src="<?= perfex_saas_q4i_landing_asset('js/vendor/ScrollTrigger.min.js'); ?>?v=1"></script>
    <script src="<?= perfex_saas_q4i_landing_asset('js/vendor/ScrollToPlugin.min.js'); ?>?v=1"></script>
    <script src="<?= perfex_saas_q4i_landing_asset('js/vendor/SplitText.min.js'); ?>?v=1"></script>
    <script src="<?= perfex_saas_q4i_landing_asset('js/vendor/split-types.min.js'); ?>?v=1"></script>
    <script src="<?= perfex_saas_q4i_landing_asset('js/vendor/MotionPathPlugin.min.js'); ?>?v=1"></script>
    <script src="<?= perfex_saas_q4i_landing_asset('js/vendor/backToTop.js'); ?>?v=2"></script>
    <script src="<?= perfex_saas_q4i_landing_asset('js/main.js'); ?>?v=2"></script>
    <?php hooks()->do_action('q4i_landing_footer_scripts'); ?>
  </body>
</html>
