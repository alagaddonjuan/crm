<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $faqsList = $faqs ?? perfex_saas_q4i_landing_faqs(); ?>
<section class="faq section section-padding-top-bottom">
  <div class="container">
    <div class="row g-3 justify-content-between align-items-end">
      <div class="col-md-6 col-lg-5">
        <div class="section-header">
          <span class="section-sub-title">FAQ</span>
          <h2 class="section-title text-start text-anime">
            Frequently Asked Questions
          </h2>
        </div>
      </div>
      <div class="col-md-6 col-lg-5">
        <div class="section-header">
          <p>
            Straightforward answers about launching your workspace, NGN &amp; card payments, custom domains, and switching plans.
          </p>
        </div>
      </div>
    </div>
    <div class="row row-padding-top">
      <div class="col-lg-12">
        <div class="faq__accordion accordion" id="q4iFaqAccordion">
          <?php foreach ($faqsList as $idx => $faq) :
            $collapseId = 'q4iFaqCollapse' . $idx;
            $isOpen = $idx === 0;
          ?>
            <div class="accordion-item">
              <h6 class="accordion-header">
                <button
                  class="accordion-button <?= $isOpen ? '' : 'collapsed'; ?>"
                  type="button"
                  data-bs-toggle="collapse"
                  data-bs-target="#<?= $collapseId; ?>"
                  aria-expanded="<?= $isOpen ? 'true' : 'false'; ?>"
                  aria-controls="<?= $collapseId; ?>"
                >
                  <?= html_escape($faq['question']); ?>
                </button>
              </h6>
              <div
                id="<?= $collapseId; ?>"
                class="accordion-collapse collapse <?= $isOpen ? 'show' : ''; ?>"
                data-bs-parent="#q4iFaqAccordion"
              >
                <div class="accordion-body">
                  <?= html_escape($faq['answer']); ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
