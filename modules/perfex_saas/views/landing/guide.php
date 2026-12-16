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
    <div class="row g-4 mt-2" id="q4iGuideLayoutRow">
      <!-- Left Sticky Navigation -->
      <div class="col-lg-4 col-xl-3 d-none d-lg-block">
        <aside class="q4i-guide-sidebar" id="q4iGuideSidebar">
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
      <div class="col-lg-8 col-xl-9" id="q4iGuideChaptersCol">
        <div id="q4iGuideEmptyState" class="q4i-guide-empty" style="display:none;">
          <i class="fa-regular fa-circle-question fa-2x mb-2"></i>
          <h4>No matching guide topics found</h4>
          <p class="mb-3">Try a simpler keyword like <strong>Paystack</strong>, <strong>POS</strong>, <strong>OCR</strong>, <strong>Invoice</strong>, <strong>TikTok</strong>, or <strong>Roles</strong>.</p>
          <button type="button" class="saaslyn-2-btn" id="q4iGuideResetBtn">Show All Chapters</button>
        </div>

        <div id="q4iGuideChapters">
          <?php
          $totalGuideChapters = count($guideSections);
          foreach ($guideSections as $cIdx => $sec) :
            $prevSec = $cIdx > 0 ? $guideSections[$cIdx - 1] : null;
            $nextSec = ($cIdx < $totalGuideChapters - 1) ? $guideSections[$cIdx + 1] : null;
          ?>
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

              <!-- Quick Chapter Pager & Switcher (No need to scroll back up) -->
              <div class="q4i-guide-chapter-pager">
                <div>
                  <?php if ($prevSec) : ?>
                    <a href="#guide-<?= html_escape($prevSec['id']); ?>" class="q4i-guide-chapter-btn" data-guide-jump="<?= html_escape($prevSec['id']); ?>">
                      <i class="fa-regular fa-arrow-left"></i>
                      <span><?= html_escape($prevSec['badge']); ?></span>
                    </a>
                  <?php endif; ?>
                </div>
                <div class="q4i-guide-pager-select-wrap">
                  <select class="q4i-guide-jump-select" aria-label="Jump to another chapter">
                    <?php foreach ($guideSections as $opt) : ?>
                      <option value="<?= html_escape($opt['id']); ?>" <?= $opt['id'] === $sec['id'] ? 'selected' : ''; ?>>
                        <?= html_escape($opt['badge'] . ': ' . $opt['title']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div>
                  <?php if ($nextSec) : ?>
                    <a href="#guide-<?= html_escape($nextSec['id']); ?>" class="q4i-guide-chapter-btn is-next" data-guide-jump="<?= html_escape($nextSec['id']); ?>">
                      <span><?= html_escape($nextSec['badge']); ?></span>
                      <i class="fa-regular fa-arrow-right"></i>
                    </a>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Floating Quick Chapter Switcher for mobile / narrow viewports -->
<div class="q4i-guide-floating-jump d-lg-none" id="q4iGuideFloatingSwitcher">
  <i class="fa-regular fa-book-open"></i>
  <select id="q4iGuideFloatingSelect" class="q4i-guide-floating-select" aria-label="Switch guide chapter">
    <?php foreach ($guideSections as $opt) : ?>
      <option value="<?= html_escape($opt['id']); ?>">
        <?= html_escape($opt['badge'] . ' — ' . $opt['title']); ?>
      </option>
    <?php endforeach; ?>
  </select>
</div>

<script>
(function () {
  var searchInput = document.getElementById('q4iGuideSearch');
  var clearBtn = document.getElementById('q4iGuideClearBtn');
  var resetBtn = document.getElementById('q4iGuideResetBtn');
  var countEl = document.getElementById('q4iGuideSearchCount');
  var emptyEl = document.getElementById('q4iGuideEmptyState');
  var chapters = Array.prototype.slice.call(document.querySelectorAll('.q4i-guide-chapter'));
  var navLinks = Array.prototype.slice.call(document.querySelectorAll('.q4i-guide-nav-item'));
  var pillLinks = Array.prototype.slice.call(document.querySelectorAll('.q4i-guide-pill-link'));
  var jumpSelects = Array.prototype.slice.call(document.querySelectorAll('.q4i-guide-jump-select'));
  var floatingWrap = document.getElementById('q4iGuideFloatingSwitcher');
  var floatingSelect = document.getElementById('q4iGuideFloatingSelect');
  var navCard = document.querySelector('.q4i-guide-nav-card');
  var sidebarPin = null;

  // Move floating switcher directly under body so #smooth-content transforms don't trap fixed positioning
  if (floatingWrap && floatingWrap.parentNode !== document.body) {
    document.body.appendChild(floatingWrap);
  }

  function setActiveChapter(chapterId) {
    if (!chapterId) return;
    navLinks.forEach(function (link) {
      var active = link.getAttribute('data-guide-nav') === chapterId;
      link.classList.toggle('is-active', active);
      if (active && navCard && navCard.scrollHeight > navCard.clientHeight) {
        var top = link.offsetTop - navCard.clientHeight / 2 + link.offsetHeight / 2;
        navCard.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
      }
    });
    if (floatingSelect && floatingSelect.value !== chapterId) {
      floatingSelect.value = chapterId;
    }
  }

  function scrollToChapter(chapterId) {
    var target = document.getElementById('guide-' + chapterId);
    if (!target) return;
    setActiveChapter(chapterId);

    var smoother = window.ScrollSmoother && window.ScrollSmoother.get ? window.ScrollSmoother.get() : null;
    if (smoother && typeof smoother.scrollTo === 'function') {
      smoother.scrollTo(target, true, 'top 104px');
    } else {
      var y = target.getBoundingClientRect().top + window.pageYOffset - 104;
      window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
    }
  }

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

    if (clearBtn) clearBtn.style.display = query !== '' ? 'inline-block' : 'none';
    if (emptyEl) emptyEl.style.display = visibleCards === 0 ? 'block' : 'none';
    if (countEl) {
      countEl.textContent = query === ''
        ? 'Showing all ' + chapters.length + ' chapters'
        : 'Found ' + visibleCards + ' matching topic(s) across ' + visibleChapters + ' chapter(s)';
    }

    if (window.ScrollTrigger) {
      setTimeout(function () { window.ScrollTrigger.refresh(); }, 50);
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', function () { applyFilter(searchInput.value); });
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
    link.addEventListener('click', function (e) {
      e.preventDefault();
      scrollToChapter(link.getAttribute('data-guide-nav'));
    });
  });

  pillLinks.forEach(function (pill) {
    pill.addEventListener('click', function (e) {
      e.preventDefault();
      var href = pill.getAttribute('href') || '';
      scrollToChapter(href.replace(/^#guide-/, ''));
    });
  });

  document.querySelectorAll('[data-guide-jump]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      scrollToChapter(btn.getAttribute('data-guide-jump'));
    });
  });

  jumpSelects.forEach(function (sel) {
    sel.addEventListener('change', function () {
      scrollToChapter(sel.value);
    });
  });

  if (floatingSelect) {
    floatingSelect.addEventListener('change', function () {
      scrollToChapter(floatingSelect.value);
    });
  }

  window.addEventListener('load', function () {
    var row = document.getElementById('q4iGuideLayoutRow');
    var sidebar = document.getElementById('q4iGuideSidebar');
    var chaptersCol = document.getElementById('q4iGuideChaptersCol');

    if (window.gsap && window.ScrollTrigger && row && sidebar && chaptersCol) {
      var mm = window.gsap.matchMedia();
      mm.add('(min-width: 992px)', function () {
        sidebarPin = window.ScrollTrigger.create({
          trigger: row,
          start: 'top 104px',
          end: function () {
            return '+=' + Math.max(0, chaptersCol.offsetHeight - sidebar.offsetHeight - 16);
          },
          pin: sidebar,
          pinSpacing: false,
          anticipatePin: 1,
          invalidateOnRefresh: true,
        });

        return function () {
          if (sidebarPin) {
            sidebarPin.kill();
            sidebarPin = null;
          }
        };
      });

      // ScrollSpy: highlight whichever chapter the user is currently reading
      chapters.forEach(function (ch) {
        var cid = ch.getAttribute('data-chapter-id');
        window.ScrollTrigger.create({
          trigger: ch,
          start: 'top 180px',
          end: 'bottom 180px',
          onEnter: function () { setActiveChapter(cid); },
          onEnterBack: function () { setActiveChapter(cid); },
        });
      });

      window.ScrollTrigger.refresh();
    } else {
      // Fallback ScrollSpy when GSAP ScrollTrigger isn't active
      var updateActiveOnScroll = function () {
        var current = chapters[0] ? chapters[0].getAttribute('data-chapter-id') : '';
        chapters.forEach(function (ch) {
          if (ch.style.display === 'none') return;
          if (ch.getBoundingClientRect().top <= 170) {
            current = ch.getAttribute('data-chapter-id');
          }
        });
        setActiveChapter(current);
      };
      window.addEventListener('scroll', updateActiveOnScroll, { passive: true });
    }
  });
})();
</script>

<?php $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/partials/_cta_section'); ?>
