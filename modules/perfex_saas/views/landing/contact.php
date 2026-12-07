<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$brand         = $brand ?? perfex_saas_q4i_landing_brand();
$industries    = $industries ?? perfex_saas_q4i_landing_industries();
$old           = $old_input ?? [];
$flash_success = $flash_success ?? '';
$form_error    = $form_error_msg ?? '';
?>
<section class="contact section section-padding-top-bottom overflow-hidden">
  <div class="container section-padding-bottom">
    <div class="row g-4">
      <div class="col-lg-5 order-lg-2">
        <div class="contact__info">
          <div class="info-list">
            <div class="info-item">
              <div class="item-icon">
                <i class="fa-light fa-phone-volume"></i>
              </div>
              <div class="item-content">
                <h6 class="item-title">Call Sales &amp; Support</h6>
                <a href="<?= html_escape($brand['phone_href']); ?>"><?= html_escape($brand['phone']); ?></a>
              </div>
            </div>

            <div class="info-item">
              <div class="item-icon">
                <i class="fa-sharp fa-light fa-circle-envelope"></i>
              </div>
              <div class="item-content">
                <h6 class="item-title">Email Our Team</h6>
                <a href="mailto:<?= html_escape($brand['email']); ?>"><?= html_escape($brand['email']); ?></a>
              </div>
            </div>

            <div class="info-item">
              <div class="item-icon">
                <i class="fa-sharp fa-light fa-location-dot"></i>
              </div>
              <div class="item-content">
                <h6 class="item-title">Our Offices</h6>
                <?php foreach (($brand['offices'] ?? []) as $office) : ?>
                  <div class="mt-2">
                    <span class="q4i-office-country"><?= html_escape($office['label']); ?></span>
                    <?php foreach ($office['lines'] as $addrLine) : ?>
                      <span style="display:block;"><?= html_escape($addrLine); ?></span>
                    <?php endforeach; ?>
                  </div>
                <?php endforeach; ?>
                <?php if (!empty($brand['vat_number'])) : ?>
                  <span class="q4i-office-vat mt-2"><?= html_escape($brand['vat_number']); ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <div class="info-thumb scale">
            <img src="<?= perfex_saas_q4i_landing_asset('images/contact/contact-thumb.png'); ?>" alt="Q4I CRM Team" class="w-100" />
          </div>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="contact__form-area">
          <h3 class="form-title text-anime">Tell Us About Your Business</h3>
          <p>
            Need help choosing between Starter, SME Growth, or Agency — or want a guided walkthrough of one of our 10 industry suites? Send us a message and our onboarding specialists will respond promptly.
          </p>

          <?php if ($flash_success !== '') : ?>
            <div class="q4i-alert q4i-alert-success"><?= html_escape($flash_success); ?></div>
          <?php endif; ?>
          <?php if ($form_error !== '') : ?>
            <div class="q4i-alert q4i-alert-danger"><?= html_escape($form_error); ?></div>
          <?php endif; ?>

          <?= form_open(site_url('contact'), ['class' => 'contact__form', 'autocomplete' => 'off']); ?>
            <div class="row g-3">
              <div class="col-md-6">
                <div class="input-group">
                  <label for="contact_name" class="form-label">Your Name*</label>
                  <input
                    type="text"
                    class="form-control"
                    id="contact_name"
                    name="name"
                    placeholder="e.g. Tunde Balogun"
                    value="<?= html_escape($old['name'] ?? ''); ?>"
                    required
                  />
                </div>
              </div>

              <div class="col-md-6">
                <div class="input-group">
                  <label for="contact_email" class="form-label">Work Email*</label>
                  <input
                    type="email"
                    class="form-control"
                    id="contact_email"
                    name="email"
                    placeholder="name@company.com"
                    value="<?= html_escape($old['email'] ?? ''); ?>"
                    required
                  />
                </div>
              </div>

              <div class="col-md-6">
                <div class="input-group">
                  <label for="contact_phone" class="form-label">Phone / WhatsApp</label>
                  <input
                    type="text"
                    class="form-control"
                    id="contact_phone"
                    name="phone"
                    placeholder="+234..."
                    value="<?= html_escape($old['phone'] ?? ''); ?>"
                  />
                </div>
              </div>

              <div class="col-md-6">
                <div class="input-group">
                  <label for="contact_company" class="form-label">Company / Organization</label>
                  <input
                    type="text"
                    class="form-control"
                    id="contact_company"
                    name="company"
                    placeholder="Business name"
                    value="<?= html_escape($old['company'] ?? ''); ?>"
                  />
                </div>
              </div>

              <div class="col-12">
                <div class="input-group">
                  <label for="contact_industry" class="form-label">Primary Industry Suite</label>
                  <select class="form-control" id="contact_industry" name="industry">
                    <option value="">General Multi-Purpose CRM</option>
                    <?php foreach ($industries as $ind) :
                      $selected = (($old['industry'] ?? '') === $ind['name']) ? 'selected' : '';
                    ?>
                      <option value="<?= html_escape($ind['name']); ?>" <?= $selected; ?>>
                        <?= html_escape($ind['name']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <div class="col-12">
                <div class="input-group">
                  <label for="contact_message" class="form-label">Message*</label>
                  <textarea
                    class="form-control"
                    id="contact_message"
                    name="message"
                    rows="5"
                    placeholder="Tell us about your team size, industry workflows, or timeline..."
                    required
                  ><?= html_escape($old['message'] ?? ''); ?></textarea>
                </div>
              </div>
            </div>

            <div class="button-area mt-4">
              <button type="submit" class="saaslyn-6-btn">Send Inquiry</button>
            </div>
          <?= form_close(); ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php $this->load->view(PERFEX_SAAS_MODULE_NAME . '/landing/partials/_cta_section'); ?>
