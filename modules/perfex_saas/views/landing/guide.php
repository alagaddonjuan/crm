<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$brand         = $brand ?? perfex_saas_q4i_landing_brand();
$guideSections = $guide_sections ?? [];
$registerTo    = $register_url ?? perfex_saas_q4i_landing_register_url();
?>

<section class="q4i-guide-section section section-padding-top-bottom">
  <div class="container">
    <!-- Top Search & Overview Card -->
    <div class="q4i-guide-hero-card">
      <div class="row align-items-center g-4">
        <div class="col-lg-7">
          <span class="section-sub-title">Complete Self-Service Manual</span>
          <h2 class="section-title text-start mt-3 mb-2">
            Every Module, Button &amp; Daily Workflow Explained
          </h2>
          <p class="mb-0" style="color: rgba(255,255,255,0.78);">
            Step-by-step operating instructions across <?= html_escape($brand['brand_name']); ?>—from initial workspace &amp; payment setup to Accounting IFRS GL, 2026 NTA Tax, Multi-Branch Restaurant Offline POS, Social Publishing, and troubleshooting without waiting on support.
          </p>
        </div>
        <div class="col-lg-5">
          <div class="q4i-guide-search-box">
            <label for="q4iGuideSearch" class="q4i-guide-search-label">
              <i class="fa-regular fa-magnifying-glass"></i> Search User Guide
            </label>
            <div class="q4i-guide-search-input-wrap">
              <input
                type="search"
                id="q4iGuideSearch"
                class="q4i-guide-search-input"
                placeholder="Type keyword (e.g. Paystack, OCR, POS, TikTok, NTA, roles)..."
                autocomplete="off"
              />
              <button type="button" id="q4iGuideClearBtn" class="q4i-guide-clear-btn" style="display:none;" aria-label="Clear search">
                Clear
              </button>
            </div>
            <div class="q4i-guide-search-meta" id="q4iGuideSearchCount">
              Showing all <?= count($guideSections); ?> chapters
            </div>
          </div>
        </div>
      </div>

      <!-- Mobile Quick Jump Strip -->
      <div class="q4i-guide-mobile-pills d-lg-none mt-4">
        <?php foreach ($guideSections as $sec) : ?>
          <a href="#guide-<?= html_escape($sec['id']); ?>" class="q4i-guide-pill-link">
            <i class="<?= html_escape($sec['icon']); ?>"></i>
            <span><?= html_escape($sec['badge']); ?>: <?= html_escape($sec['title']); ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Main Two-Column Guide Layout -->
    <div class="row g-4 mt-2">
      <!-- Left Sticky Navigation -->
      <div class="col-lg-4 col-xl-3 d-none d-lg-block">
        <aside class="q4i-guide-sidebar">
          <div class="q4i-guide-nav-card">
            <h5 class="q4i-guide-nav-title">Chapters</h5>
            <ul class="q4i-guide-nav-list">
              <?php foreach ($guideSections as $idx => $sec) : ?>
                <li>
                  <a href="#guide-<?= html_escape($sec['id']); ?>" class="q4i-guide-nav-item <?= $idx === 0 ? 'is-active' : ''; ?>" data-guide-nav="<?= html_escape($sec['id']); ?>">
                    <span class="q4i-guide-nav-icon"><i class="<?= html_escape($sec['icon']); ?>"></i></span>
                    <span class="q4i-guide-nav-text">
                      <small><?= html_escape($sec['badge']); ?></small>
                      <strong><?= html_escape($sec['title']); ?></strong>
                    </span>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>

            <div class="q4i-guide-sidebar-cta">
              <p class="mb-2">Ready to test these features live?</p>
              <a href="<?= html_escape($registerTo); ?>" class="saaslyn-1-btn w-100 text-center">Start 14-Day Trial</a>
            </div>
          </div>
        </aside>
      </div>

      <!-- Right Documentation Chapters -->
      <div class="col-lg-8 col-xl-9">
        <div id="q4iGuideEmptyState" class="q4i-guide-empty" style="display:none;">
          <i class="fa-regular fa-circle-question fa-2x mb-2"></i>
          <h4>No matching guide topics found</h4>
          <p class="mb-3">Try a simpler keyword like <strong>Paystack</strong>, <strong>POS</strong>, <strong>OCR</strong>, <strong>Invoice</strong>, <strong>TikTok</strong>, or <strong>Roles</strong>.</p>
          <button type="button" class="saaslyn-2-btn" id="q4iGuideResetBtn">Show All Chapters</button>
        </div>

        <div id="q4iGuideChapters">
          <?php foreach ($guideSections as $sec) : ?>
            <article class="q4i-guide-chapter" id="guide-<?= html_escape($sec['id']); ?>" data-chapter-id="<?= html_escape($sec['id']); ?>">
              <div class="q4i-guide-chapter-header">
                <div class="q4i-guide-chapter-icon">
                  <i class="<?= html_escape($sec['icon']); ?>"></i>
                </div>
                <div>
                  <span class="q4i-guide-chapter-badge"><?= html_escape($sec['badge']); ?></span>
                  <h3 class="q4i-guide-chapter-title"><?= html_escape($sec['title']); ?></h3>
                  <p class="q4i-guide-chapter-summary"><?= html_escape($sec['summary']); ?></p>
                </div>
              </div>

              <div class="q4i-guide-items">
                <?php foreach ($sec['items'] as $item) :
                  $searchBlob = strtolower($sec['title'] . ' ' . $item['title'] . ' ' . $item['path'] . ' ' . $item['summary'] . ' ' . implode(' ', $item['steps']) . ' ' . ($item['tip'] ?? ''));
                ?>
                  <div class="q4i-guide-card" data-guide-search="<?= html_escape($searchBlob); ?>">
                    <div class="q4i-guide-card-head">
                      <h4 class="q4i-guide-card-title"><?= html_escape($item['title']); ?></h4>
                      <span class="q4i-guide-path">
                        <i class="fa-regular fa-compass"></i>
                        <?= html_escape($item['path']); ?>
                      </span>
                    </div>
                    <p class="q4i-guide-card-desc"><?= html_escape($item['summary']); ?></p>
                    <div class="q4i-guide-steps-wrap">
                      <h6 class="q4i-guide-steps-heading">How to Use It (Step-by-Step)</h6>
                      <ol class="q4i-guide-steps">
                        <?php foreach ($item['steps'] as $step) : ?>
                          <li><?= html_escape($step); ?></li>
                        <?php endforeach; ?>
                      </ol>
                    </div>
                    <?php if (!empty($item['tip'])) : ?>
                      <div class="q4i-guide-tip">
                        <i class="fa-regular fa-lightbulb"></i>
                        <span><strong>Tip:</strong> <?= html_escape($item['tip']); ?></span>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  var searchInput = document.getElementById('q4iGuideSearch');
  var clearBtn = document.getElementById('q4iGuideClearBtn');
  var resetBtn = document.getElementById('q4iGuideResetBtn');
  var countEl = document.getElementById('q4iGuideSearchCount');
  var emptyEl = document.getElementById('q4iGuideEmptyState');
  var chapters = document.querySelectorAll('.q4i-guide-chapter');
  var navLinks = document.querySelectorAll('.q4i-guide-nav-item');

  function applyFilter(raw) {
    var query = (raw || '').trim().toLowerCase();
    var visibleChapters = 0;
    var visibleCards = 0;

    chapters.forEach(function (chapter) {
      var cards = chapter.querySelectorAll('.q4i-guide-card');
      var chapterHits = 0;
      cards.forEach(function (card) {
        var hay = card.getAttribute('data-guide-search') || '';
        var match = query === '' || hay.indexOf(query) !== -1;
        card.style.display = match ? '' : 'none';
        if (match) {
          chapterHits++;
          visibleCards++;
        }
      });
      chapter.style.display = chapterHits > 0 ? '' : 'none';
      if (chapterHits > 0) {
        visibleChapters++;
      }
    });

    if (clearBtn) {
      clearBtn.style.display = query !== '' ? 'inline-block' : 'none';
    }
    if (emptyEl) {
      emptyEl.style.display = visibleCards === 0 ? 'block' : 'none';
    }
    if (countEl) {
      countEl.textContent = query === ''
        ? 'Showing all ' + chapters.length + ' chapters'
        : 'Found ' + visibleCards + ' matching topic(s) across ' + visibleChapters + ' chapter(s)';
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', function () {
      applyFilter(searchInput.value);
    });
  }
  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      searchInput.value = '';
      applyFilter('');
      searchInput.focus();
    });
  }
  if (resetBtn) {
    resetBtn.addEventListener('click', function () {
      searchInput.value = '';
      applyFilter('');
      searchInput.focus();
    });
  }

  navLinks.forEach(function (link) {
    link.addEventListener('click', function () {
      navLinks.forEach(function (n) { n.classList.remove('is-active'); });
      link.classList.add('is-active');
    });
  });
})();
</script>

<?php $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/partials/_cta_section'); ?>
