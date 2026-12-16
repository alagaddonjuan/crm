<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$brand         = $brand ?? perfex_saas_q4i_landing_brand();
$guideSections = $guide_sections ?? [];
$registerTo    = $register_url ?? perfex_saas_q4i_landing_register_url();

$totalTopics = 0;
foreach ($guideSections as $sItem) {
  $totalTopics += count($sItem['items'] ?? []);
}
$formatGuideCopy = static function ($text) {
  return str_replace(' -> ', ' › ', (string) $text);
};
?>

<section class="q4i-guide-section section section-padding-top-bottom" id="q4iGuideTop">
  <div class="container">
    <!-- Overview & Search Header -->
    <div class="q4i-guide-hero-card">
      <div class="row align-items-center g-4">
        <div class="col-lg-7">
          <span class="q4i-guide-eyebrow">Documentation &middot; Operations Manual</span>
          <h2 class="q4i-guide-hero-title">
            Everything you need to run <?= html_escape($brand['brand_name']); ?>
          </h2>
          <p class="q4i-guide-hero-desc">
            Practical, step-by-step operating instructions across workspaces, payment gateways, email &amp; WhatsApp CRM, IFRS accounting, 2026 NTA tax, multi-branch restaurant POS, and daily troubleshooting.
          </p>
        </div>
        <div class="col-lg-5">
          <div class="q4i-guide-search-box">
            <label for="q4iGuideSearch" class="q4i-guide-search-label">Search manual</label>
            <div class="q4i-guide-search-input-wrap">
              <i class="fa-regular fa-magnifying-glass q4i-guide-search-ico" aria-hidden="true"></i>
              <input
                type="search"
                id="q4iGuideSearch"
                class="q4i-guide-search-input"
                placeholder="Search Paystack, OCR, POS, TikTok, NTA, roles..."
                autocomplete="off"
              />
              <button type="button" id="q4iGuideClearBtn" class="q4i-guide-clear-btn" style="display:none;" aria-label="Clear search">
                Clear
              </button>
            </div>
            <div class="q4i-guide-search-meta" id="q4iGuideSearchCount">
              <?= count($guideSections); ?> chapters &middot; <?= (int) $totalTopics; ?> guides
            </div>
          </div>
        </div>
      </div>

      <!-- Mobile Quick Jump Strip -->
      <div class="q4i-guide-mobile-pills d-lg-none mt-4">
        <?php foreach ($guideSections as $mIdx => $sec) :
          $shortTitle = $sec['short_title'] ?? $sec['title'];
        ?>
          <button type="button" class="q4i-guide-pill-link" data-guide-jump="<?= html_escape($sec['id']); ?>">
            <span class="q4i-guide-pill-num"><?= sprintf('%02d', $mIdx + 1); ?></span>
            <span><?= html_escape($shortTitle); ?></span>
          </button>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Main Two-Column Guide Layout -->
    <div class="row g-4 mt-3" id="q4iGuideLayoutRow">
      <!-- Left Floating Table of Contents -->
      <div class="col-lg-4 col-xl-3 d-none d-lg-block" id="q4iGuideSidebarCol">
        <aside class="q4i-guide-sidebar" id="q4iGuideSidebar">
          <nav class="q4i-guide-nav-card" aria-label="Guide chapters">
            <div class="q4i-guide-nav-head">
              <h5 class="q4i-guide-nav-title">On this page</h5>
            </div>
            <ul class="q4i-guide-nav-list">
              <?php foreach ($guideSections as $idx => $sec) :
                $shortTitle = $sec['short_title'] ?? $sec['title'];
              ?>
                <li>
                  <button type="button" class="q4i-guide-nav-item <?= $idx === 0 ? 'is-active' : ''; ?>" data-guide-nav="<?= html_escape($sec['id']); ?>" title="<?= html_escape($sec['badge'] . ': ' . $sec['title']); ?>">
                    <span class="q4i-guide-nav-num"><?= sprintf('%02d', $idx + 1); ?></span>
                    <span class="q4i-guide-nav-label"><?= html_escape($shortTitle); ?></span>
                  </button>
                </li>
              <?php endforeach; ?>
            </ul>
            <div class="q4i-guide-nav-foot">
              <span><?= count($guideSections); ?> chapters</span>
              <button type="button" class="q4i-guide-top-link" id="q4iGuideTopLink">
                Back to top &uarr;
              </button>
            </div>
          </nav>
        </aside>
      </div>

      <!-- Right Documentation Chapters -->
      <div class="col-lg-8 col-xl-9" id="q4iGuideChaptersCol">
        <div id="q4iGuideEmptyState" class="q4i-guide-empty" style="display:none;">
          <i class="fa-regular fa-circle-question fa-lg mb-2" aria-hidden="true"></i>
          <h4>No matching guides found</h4>
          <p class="mb-3">Try a simpler keyword like <strong>Paystack</strong>, <strong>POS</strong>, <strong>OCR</strong>, <strong>Invoice</strong>, <strong>TikTok</strong>, or <strong>Roles</strong>.</p>
          <button type="button" class="q4i-guide-chapter-btn" id="q4iGuideResetBtn">Show all chapters</button>
        </div>

        <div id="q4iGuideChapters">
          <?php
          $totalGuideChapters = count($guideSections);
          foreach ($guideSections as $cIdx => $sec) :
            $prevSec = $cIdx > 0 ? $guideSections[$cIdx - 1] : null;
            $nextSec = ($cIdx < $totalGuideChapters - 1) ? $guideSections[$cIdx + 1] : null;
          ?>
            <article class="q4i-guide-chapter" id="guide-<?= html_escape($sec['id']); ?>" data-chapter-id="<?= html_escape($sec['id']); ?>">
              <header class="q4i-guide-chapter-header">
                <div class="q4i-guide-chapter-badge">
                  <i class="<?= html_escape($sec['icon']); ?>" aria-hidden="true"></i>
                  <span><?= html_escape($sec['badge']); ?></span>
                </div>
                <h3 class="q4i-guide-chapter-title"><?= html_escape($sec['title']); ?></h3>
                <p class="q4i-guide-chapter-summary"><?= html_escape($sec['summary']); ?></p>
              </header>

              <div class="q4i-guide-items">
                <?php foreach ($sec['items'] as $item) :
                  $searchBlob    = strtolower($sec['title'] . ' ' . ($sec['short_title'] ?? '') . ' ' . $item['title'] . ' ' . $item['path'] . ' ' . $item['summary'] . ' ' . implode(' ', $item['steps']) . ' ' . ($item['tip'] ?? ''));
                  $formattedPath = $formatGuideCopy($item['path']);
                ?>
                  <div class="q4i-guide-card" data-guide-search="<?= html_escape($searchBlob); ?>">
                    <div class="q4i-guide-card-head">
                      <h4 class="q4i-guide-card-title"><?= html_escape($formatGuideCopy($item['title'])); ?></h4>
                      <span class="q4i-guide-path" title="Navigation path">
                        <i class="fa-regular fa-compass" aria-hidden="true"></i>
                        <span><?= html_escape($formattedPath); ?></span>
                      </span>
                    </div>
                    <p class="q4i-guide-card-desc"><?= html_escape($formatGuideCopy($item['summary'])); ?></p>
                    <div class="q4i-guide-steps-wrap">
                      <h6 class="q4i-guide-steps-heading">Steps</h6>
                      <ol class="q4i-guide-steps">
                        <?php foreach ($item['steps'] as $step) : ?>
                          <li><?= html_escape($formatGuideCopy($step)); ?></li>
                        <?php endforeach; ?>
                      </ol>
                    </div>
                    <?php if (!empty($item['tip'])) : ?>
                      <div class="q4i-guide-tip">
                        <span class="q4i-guide-tip-label">Note:</span>
                        <span><?= html_escape($formatGuideCopy($item['tip'])); ?></span>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>

              <!-- Editorial Chapter Pager -->
              <div class="q4i-guide-chapter-pager">
                <div>
                  <?php if ($prevSec) : ?>
                    <button type="button" class="q4i-guide-chapter-btn" data-guide-jump="<?= html_escape($prevSec['id']); ?>">
                      <i class="fa-regular fa-arrow-left" aria-hidden="true"></i>
                      <span><?= html_escape($prevSec['short_title'] ?? $prevSec['badge']); ?></span>
                    </button>
                  <?php endif; ?>
                </div>
                <div class="q4i-guide-pager-select-wrap">
                  <select class="q4i-guide-jump-select" data-own-chapter="<?= html_escape($sec['id']); ?>" aria-label="Jump to chapter">
                    <?php foreach ($guideSections as $optIdx => $opt) :
                      $optLabel = sprintf('%02d · %s', $optIdx + 1, $opt['short_title'] ?? $opt['title']);
                    ?>
                      <option value="<?= html_escape($opt['id']); ?>" <?= $opt['id'] === $sec['id'] ? 'selected' : ''; ?>>
                        <?= html_escape($optLabel); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div>
                  <?php if ($nextSec) : ?>
                    <button type="button" class="q4i-guide-chapter-btn is-next" data-guide-jump="<?= html_escape($nextSec['id']); ?>">
                      <span><?= html_escape($nextSec['short_title'] ?? $nextSec['badge']); ?></span>
                      <i class="fa-regular fa-arrow-right" aria-hidden="true"></i>
                    </button>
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
  <i class="fa-regular fa-book-open" aria-hidden="true"></i>
  <select id="q4iGuideFloatingSelect" class="q4i-guide-floating-select" aria-label="Switch guide chapter">
    <?php foreach ($guideSections as $fIdx => $opt) : ?>
      <option value="<?= html_escape($opt['id']); ?>">
        <?= html_escape(sprintf('%02d · %s', $fIdx + 1, $opt['short_title'] ?? $opt['title'])); ?>
      </option>
    <?php endforeach; ?>
  </select>
</div>

<script>
(function () {
  var SIDEBAR_TOP = 92;
  var searchInput = document.getElementById('q4iGuideSearch');
  var clearBtn = document.getElementById('q4iGuideClearBtn');
  var resetBtn = document.getElementById('q4iGuideResetBtn');
  var countEl = document.getElementById('q4iGuideSearchCount');
  var emptyEl = document.getElementById('q4iGuideEmptyState');
  var sidebarCol = document.getElementById('q4iGuideSidebarCol');
  var sidebar = document.getElementById('q4iGuideSidebar');
  var chaptersCol = document.getElementById('q4iGuideChaptersCol');
  var topSection = document.getElementById('q4iGuideTop');
  var topLink = document.getElementById('q4iGuideTopLink');
  var chapters = Array.prototype.slice.call(document.querySelectorAll('.q4i-guide-chapter'));
  var navLinks = Array.prototype.slice.call(document.querySelectorAll('.q4i-guide-nav-item'));
  var jumpSelects = Array.prototype.slice.call(document.querySelectorAll('.q4i-guide-jump-select'));
  var floatingWrap = document.getElementById('q4iGuideFloatingSwitcher');
  var floatingSelect = document.getElementById('q4iGuideFloatingSelect');
  var lastAppliedY = -1;
  var lastActiveId = '';
  var totalTopicsCount = document.querySelectorAll('.q4i-guide-card').length;

  // Move mobile floating switcher out of #smooth-content so fixed positioning works cleanly
  if (floatingWrap && floatingWrap.parentNode !== document.body) {
    document.body.appendChild(floatingWrap);
  }

  function getSmoother() {
    return window.ScrollSmoother && window.ScrollSmoother.get ? window.ScrollSmoother.get() : null;
  }

  function setActiveChapter(chapterId) {
    if (!chapterId || chapterId === lastActiveId) return;
    lastActiveId = chapterId;
    navLinks.forEach(function (link) {
      link.classList.toggle('is-active', link.getAttribute('data-guide-nav') === chapterId);
    });
    if (floatingSelect && floatingSelect.value !== chapterId) {
      floatingSelect.value = chapterId;
    }
  }

  function updateActiveFromRects() {
    var visible = [];
    for (var i = 0; i < chapters.length; i++) {
      if (chapters[i].style.display !== 'none') {
        visible.push(chapters[i]);
      }
    }
    if (!visible.length) return;

    var current = visible[0].getAttribute('data-chapter-id');
    for (var j = 0; j < visible.length; j++) {
      if (visible[j].getBoundingClientRect().top <= 165) {
        current = visible[j].getAttribute('data-chapter-id');
      }
    }
    if (chaptersCol && (window.innerHeight - chaptersCol.getBoundingClientRect().bottom) > 60) {
      current = visible[visible.length - 1].getAttribute('data-chapter-id');
    }
    setActiveChapter(current);
  }

  // Keep desktop TOC sidebar aligned smoothly with #smooth-content scroll offset
  function updateSidebarFloat(force) {
    if (!sidebar || !sidebarCol || !chaptersCol) return;
    var smoother = getSmoother();
    if (!smoother || window.innerWidth < 992) {
      if (lastAppliedY !== -1) {
        lastAppliedY = -1;
        sidebar.style.transform = '';
        sidebar.style.position = '';
        sidebar.style.top = '';
        sidebar.style.willChange = '';
      }
      return;
    }

    sidebar.style.position = 'relative';
    sidebar.style.top = 'auto';
    sidebar.style.willChange = 'transform';

    var colTop = sidebarCol.getBoundingClientRect().top;
    var chHeight = chaptersCol.offsetHeight;
    var sideHeight = sidebar.offsetHeight;
    var maxShift = Math.max(0, chHeight - sideHeight);
    var desired = colTop < SIDEBAR_TOP ? Math.min(maxShift, SIDEBAR_TOP - colTop) : 0;
    desired = Math.round(desired * 10) / 10;

    if (force || Math.abs(desired - lastAppliedY) > 0.05) {
      lastAppliedY = desired;
      sidebar.style.transform = 'translate3d(0, ' + desired + 'px, 0)';
      updateActiveFromRects();
    }
  }

  function scrollToTargetElement(el, offsetTop) {
    if (!el) return;
    var smoother = getSmoother();
    if (smoother && typeof smoother.scrollTo === 'function') {
      smoother.scrollTo(el, true, 'top ' + offsetTop + 'px');
    } else {
      var y = el.getBoundingClientRect().top + window.pageYOffset - offsetTop;
      window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
    }
  }

  function scrollToChapter(chapterId) {
    var target = document.getElementById('guide-' + chapterId);
    if (!target) return;
    setActiveChapter(chapterId);
    scrollToTargetElement(target, SIDEBAR_TOP);
    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, '', '#guide-' + chapterId);
    }
  }

  function applyFilter(raw) {
    var query = (raw || '').trim().toLowerCase();
    var visibleChapters = 0;
    var visibleCards = 0;
    var matchedIds = {};

    chapters.forEach(function (chapter) {
      var cid = chapter.getAttribute('data-chapter-id');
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
        matchedIds[cid] = true;
      }
    });

    navLinks.forEach(function (link) {
      var cid = link.getAttribute('data-guide-nav');
      var dimmed = query !== '' && !matchedIds[cid];
      link.classList.toggle('is-dimmed', dimmed);
    });

    if (clearBtn) clearBtn.style.display = query !== '' ? 'inline-flex' : 'none';
    if (emptyEl) emptyEl.style.display = visibleCards === 0 ? 'block' : 'none';
    if (countEl) {
      countEl.textContent = query === ''
        ? chapters.length + ' chapters \u00B7 ' + totalTopicsCount + ' guides'
        : visibleCards + ' matching guide' + (visibleCards === 1 ? '' : 's') + ' across ' + visibleChapters + ' chapter' + (visibleChapters === 1 ? '' : 's');
    }

    lastAppliedY = -1;
    updateSidebarFloat(true);
    updateActiveFromRects();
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

  if (topLink && topSection) {
    topLink.addEventListener('click', function (e) {
      e.preventDefault();
      scrollToTargetElement(topSection, SIDEBAR_TOP);
    });
  }

  document.querySelectorAll('[data-guide-jump]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      scrollToChapter(btn.getAttribute('data-guide-jump'));
    });
  });

  jumpSelects.forEach(function (sel) {
    sel.addEventListener('change', function () {
      var targetId = sel.value;
      var ownId = sel.getAttribute('data-own-chapter');
      scrollToChapter(targetId);
      if (ownId) sel.value = ownId;
    });
  });

  if (floatingSelect) {
    floatingSelect.addEventListener('change', function () {
      scrollToChapter(floatingSelect.value);
    });
  }

  window.addEventListener('load', function () {
    if (window.gsap && window.gsap.ticker) {
      window.gsap.ticker.add(function () { updateSidebarFloat(false); });
    }
    window.addEventListener('scroll', function () {
      if (!getSmoother()) updateActiveFromRects();
    }, { passive: true });
    window.addEventListener('resize', function () {
      updateSidebarFloat(true);
    });
    updateSidebarFloat(true);
    updateActiveFromRects();

    if (window.location.hash && window.location.hash.indexOf('#guide-') === 0) {
      var initialChapter = window.location.hash.replace('#guide-', '');
      setTimeout(function () { scrollToChapter(initialChapter); }, 100);
    }
  });
})();
</script>

<?php $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/partials/_cta_section'); ?>
