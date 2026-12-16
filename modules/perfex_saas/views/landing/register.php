<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$fields           = $fields ?? ['firstname' => 'firstname', 'lastname' => 'lastname', 'email' => 'email', 'company' => 'company'];
$honeypot         = !empty($honeypot);
$requiredFields   = $requiredFields ?? ['contact' => [], 'company' => []];
$package          = $package ?? null;
$planParam        = $plan_param ?? 'ps_plan';
$canSubdomain     = !empty($can_subdomain);
$canCustomDomain  = !empty($can_customdomain);
$defaultHost      = $default_host ?? 'q4iltd.com';
$industriesList   = $industries ?? [];
$capturedVertical = $capturedVertical ?? '';
$capturedCoupon   = $capturedCoupon ?? '';
$capturedRef      = $capturedRef ?? '';
$countriesList    = $countries ?? [];
$defaultCountry   = (int) ($default_country ?? 0);
$requireTerms     = !empty($require_terms);
$showRecaptcha    = !empty($show_recaptcha);
$alerts           = $auth_alerts ?? [];
$valErrors        = validation_errors();
?>
<section class="sign-up section section-padding-top-bottom">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-12">
        <div class="sign-up__form-wrap section-middle w-100 text-center">
          <?= form_open(site_url('authentication/register'), ['class' => 'common-form-box', 'id' => 'q4i-register-form']); ?>
            <h3 class="form-title text-anime">Create an Account</h3>

            <?php if (!empty($package->name)) : ?>
              <div class="q4i-hero-badges mb-4 mt-0">
                <span class="q4i-hero-pill">
                  Selected Plan: <strong><?= html_escape($package->name); ?></strong>
                  <?php if ((int) ($package->trial_period ?? 0) > 0) : ?>
                    &bull; <?= (int) $package->trial_period; ?>-Day Free Trial
                  <?php endif; ?>
                </span>
              </div>
              <input type="hidden" name="<?= html_escape($planParam); ?>" value="<?= html_escape($package->slug ?? ''); ?>" />
            <?php endif; ?>

            <?php foreach ($alerts as $alert) : ?>
              <div class="q4i-alert <?= $alert['type'] === 'success' ? 'q4i-alert-success' : 'q4i-alert-danger'; ?>">
                <?= html_escape($alert['message']); ?>
              </div>
            <?php endforeach; ?>

            <?php if (trim((string) $valErrors) !== '') : ?>
              <div class="q4i-alert q4i-alert-danger"><?= $valErrors; ?></div>
            <?php endif; ?>

            <?php if ($honeypot) : ?>
              <div class="q4i-honeypot-field" aria-hidden="true">
                <input type="text" name="firstname" tabindex="-1" autocomplete="off" value="" />
                <input type="text" name="lastname" tabindex="-1" autocomplete="off" value="" />
                <input type="text" name="email" tabindex="-1" autocomplete="off" value="" />
                <input type="text" name="company" tabindex="-1" autocomplete="off" value="" />
              </div>
            <?php endif; ?>

            <div class="row gy-4">
              <div class="col-lg-6">
                <div class="input-group">
                  <label for="<?= html_escape($fields['firstname']); ?>">First Name*</label>
                  <input
                    type="text"
                    id="<?= html_escape($fields['firstname']); ?>"
                    name="<?= html_escape($fields['firstname']); ?>"
                    placeholder="Enter your first name"
                    value="<?= html_escape(set_value($fields['firstname'])); ?>"
                    required
                  />
                </div>
              </div>

              <div class="col-lg-6">
                <div class="input-group">
                  <label for="<?= html_escape($fields['lastname']); ?>">Last Name*</label>
                  <input
                    type="text"
                    id="<?= html_escape($fields['lastname']); ?>"
                    name="<?= html_escape($fields['lastname']); ?>"
                    placeholder="Enter your last name"
                    value="<?= html_escape(set_value($fields['lastname'])); ?>"
                    required
                  />
                </div>
              </div>

              <div class="col-lg-6">
                <div class="input-group">
                  <label for="<?= html_escape($fields['email']); ?>">Work Email*</label>
                  <input
                    type="email"
                    id="<?= html_escape($fields['email']); ?>"
                    name="<?= html_escape($fields['email']); ?>"
                    placeholder="you@company.com"
                    value="<?= html_escape(set_value($fields['email'])); ?>"
                    required
                  />
                </div>
              </div>

              <div class="col-lg-6">
                <div class="input-group">
                  <label for="contact_phonenumber">Phone Number<?= !empty($requiredFields['contact']['contact_contact_phonenumber']['is_required']) ? '*' : ''; ?></label>
                  <input
                    type="text"
                    id="contact_phonenumber"
                    name="contact_phonenumber"
                    placeholder="+234 800 000 0000"
                    value="<?= html_escape(set_value('contact_phonenumber')); ?>"
                    <?= !empty($requiredFields['contact']['contact_contact_phonenumber']['is_required']) ? 'required' : ''; ?>
                  />
                </div>
              </div>

              <div class="col-lg-6">
                <div class="input-group">
                  <label for="<?= html_escape($fields['company']); ?>">Company / Business Name<?= get_option('company_is_required') == 1 ? '*' : ''; ?></label>
                  <input
                    type="text"
                    id="<?= html_escape($fields['company']); ?>"
                    name="<?= html_escape($fields['company']); ?>"
                    placeholder="e.g. Acme Hospitality Ltd"
                    value="<?= html_escape(set_value($fields['company'])); ?>"
                    <?= get_option('company_is_required') == 1 ? 'required' : ''; ?>
                  />
                </div>
              </div>

              <div class="col-lg-6">
                <div class="input-group">
                  <label for="q4i_preferred_vertical">Primary Industry Suite (Optional)</label>
                  <select name="q4i_preferred_vertical" id="q4i_preferred_vertical">
                    <option value="">General Business / Multi-Purpose CRM</option>
                    <?php foreach ($industriesList as $indOpt) : ?>
                      <option value="<?= html_escape($indOpt['slug']); ?>" <?= $capturedVertical === $indOpt['slug'] ? 'selected' : ''; ?>>
                        <?= html_escape($indOpt['name']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <?php if ($canSubdomain || $canCustomDomain) : ?>
                <div class="col-12">
                  <div class="q4i-auth-section-label">Workspace Address</div>
                </div>
              <?php endif; ?>

              <?php if ($canSubdomain) : ?>
                <div class="<?= $canCustomDomain ? 'col-lg-6' : 'col-lg-12'; ?>">
                  <div class="input-group">
                    <label for="slug">Workspace Subdomain</label>
                    <input
                      type="text"
                      id="slug"
                      name="slug"
                      maxlength="<?= defined('PERFEX_SAAS_MAX_SLUG_LENGTH') ? (int) PERFEX_SAAS_MAX_SLUG_LENGTH : 25; ?>"
                      placeholder="yourcompany"
                      value="<?= html_escape(set_value('slug')); ?>"
                    />
                    <span class="q4i-subdomain-preview" id="q4i-slug-preview">
                      URL: https://<strong id="q4i-slug-val">yourcompany</strong>.<?= html_escape($defaultHost); ?>
                    </span>
                  </div>
                </div>
              <?php endif; ?>

              <?php if ($canCustomDomain) : ?>
                <div class="<?= $canSubdomain ? 'col-lg-6' : 'col-lg-12'; ?>">
                  <div class="input-group">
                    <label for="custom_domain">Custom Domain (Optional)</label>
                    <input
                      type="text"
                      id="custom_domain"
                      name="custom_domain"
                      placeholder="crm.yourcompany.com"
                      value="<?= html_escape(set_value('custom_domain')); ?>"
                    />
                  </div>
                </div>
              <?php endif; ?>

              <?php if (!empty($requiredFields['company']['company_country']['is_required']) && !empty($countriesList)) : ?>
                <div class="col-lg-6">
                  <div class="input-group">
                    <label for="country">Country*</label>
                    <select name="country" id="country" required>
                      <option value="">Select Country</option>
                      <?php foreach ($countriesList as $countryRow) :
                        $cid = (int) ($countryRow['country_id'] ?? 0);
                        $selVal = set_value('country', $defaultCountry);
                      ?>
                        <option value="<?= $cid; ?>" <?= (string) $selVal === (string) $cid ? 'selected' : ''; ?>>
                          <?= html_escape($countryRow['short_name'] ?? ''); ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
              <?php endif; ?>

              <?php
              $extraOptionalMap = [
                  ['group' => 'contact', 'key' => 'contact_website', 'name' => 'website', 'label' => 'Website'],
                  ['group' => 'contact', 'key' => 'contact_title', 'name' => 'title', 'label' => 'Job Title / Position'],
                  ['group' => 'company', 'key' => 'company_phonenumber', 'name' => 'phonenumber', 'label' => 'Company Phone'],
                  ['group' => 'company', 'key' => 'company_address', 'name' => 'address', 'label' => 'Company Address'],
                  ['group' => 'company', 'key' => 'company_city', 'name' => 'city', 'label' => 'City'],
                  ['group' => 'company', 'key' => 'company_state', 'name' => 'state', 'label' => 'State'],
                  ['group' => 'company', 'key' => 'company_zip', 'name' => 'zip', 'label' => 'Postal / Zip Code'],
              ];
              foreach ($extraOptionalMap as $extra) :
                  if (!empty($requiredFields[$extra['group']][$extra['key']]['is_required'])) :
              ?>
                <div class="col-lg-6">
                  <div class="input-group">
                    <label for="<?= html_escape($extra['name']); ?>"><?= html_escape($extra['label']); ?>*</label>
                    <input
                      type="text"
                      id="<?= html_escape($extra['name']); ?>"
                      name="<?= html_escape($extra['name']); ?>"
                      value="<?= html_escape(set_value($extra['name'])); ?>"
                      required
                    />
                  </div>
                </div>
              <?php endif; endforeach; ?>

              <?php if (!empty($has_custom_fields) && function_exists('render_custom_fields')) : ?>
                <div class="col-12 text-start">
                  <?= render_custom_fields('customers', '', ['show_on_client_portal' => 1]); ?>
                  <?= render_custom_fields('contacts', '', ['show_on_client_portal' => 1]); ?>
                </div>
              <?php endif; ?>

              <div class="col-lg-6">
                <div class="input-group">
                  <label for="q4i_coupon_code">Promo / Coupon Code (Optional)</label>
                  <input
                    type="text"
                    id="q4i_coupon_code"
                    name="q4i_coupon_code"
                    placeholder="e.g. LAUNCH50"
                    value="<?= html_escape(set_value('q4i_coupon_code', $capturedCoupon)); ?>"
                  />
                </div>
              </div>

              <div class="col-lg-6">
                <div class="input-group">
                  <label for="q4i_referral_code">Referral Code (Optional)</label>
                  <input
                    type="text"
                    id="q4i_referral_code"
                    name="q4i_referral_code"
                    placeholder="e.g. Q4IXXXX"
                    value="<?= html_escape(set_value('q4i_referral_code', $capturedRef)); ?>"
                  />
                </div>
              </div>

              <div class="col-lg-6">
                <div class="input-group">
                  <label for="password">Password*</label>
                  <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Create a strong password"
                    required
                  />
                </div>
              </div>

              <div class="col-lg-6">
                <div class="input-group">
                  <label for="passwordr">Confirm Password*</label>
                  <input
                    type="password"
                    id="passwordr"
                    name="passwordr"
                    placeholder="Re-enter your password"
                    required
                  />
                </div>
              </div>

              <div class="col-lg-12 pt-2">
                <div class="form-info-wrap">
                  <?php if ($requireTerms) : ?>
                    <div class="check-group">
                      <input type="checkbox" name="accept_terms_and_conditions" id="accept_terms_and_conditions" value="1" <?= set_checkbox('accept_terms_and_conditions', '1'); ?> required />
                      <label for="accept_terms_and_conditions">
                        I agree to the <a href="<?= site_url('terms-of-service'); ?>">Terms of Service</a> and <a href="<?= site_url('privacy-policy'); ?>">Privacy Policy</a>
                      </label>
                    </div>
                  <?php else : ?>
                    <p class="mb-3" style="font-size: 14px; color: rgba(255,255,255,0.68);">
                      By signing up for <?= html_escape($brand['brand_name'] ?? 'Q4I CRM'); ?>, you agree to Q4I Limited&rsquo;s
                      <a href="<?= site_url('terms-of-service'); ?>">Terms of Service</a>
                      and
                      <a href="<?= site_url('privacy-policy'); ?>">Privacy Policy</a>.
                    </p>
                  <?php endif; ?>

                  <?php if ($showRecaptcha) : ?>
                    <div class="q4i-recaptcha-box">
                      <div class="g-recaptcha" data-sitekey="<?= html_escape(get_option('recaptcha_site_key')); ?>"></div>
                    </div>
                  <?php endif; ?>

                  <button type="submit" class="saaslyn-1-btn w-100 border-0">
                    Sign Up &amp; Launch Workspace
                  </button>

                  <p class="mt-4">
                    Already have an account?
                    <a class="login-link" href="<?= site_url('authentication/login'); ?>">Log In</a>
                  </p>
                </div>
              </div>
            </div>
          <?= form_close(); ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php if ($canSubdomain) : ?>
<script>
document.addEventListener("DOMContentLoaded", function () {
  var companyEl = document.getElementById("<?= html_escape($fields['company']); ?>");
  var slugEl = document.getElementById("slug");
  var previewEl = document.getElementById("q4i-slug-val");
  if (!slugEl || !previewEl) return;
  var dirty = slugEl.value.trim().length > 0;
  function toSlug(v) {
    return String(v || "").toLowerCase().replace(/[^a-z0-9]+/g, "").slice(0, 25);
  }
  slugEl.addEventListener("input", function () {
    dirty = true;
    var clean = toSlug(slugEl.value);
    previewEl.textContent = clean || "yourcompany";
  });
  if (companyEl) {
    companyEl.addEventListener("input", function () {
      if (!dirty) {
        var clean = toSlug(companyEl.value);
        slugEl.value = clean;
        previewEl.textContent = clean || "yourcompany";
      }
    });
  }
});
</script>
<?php endif; ?>
<?php if ($showRecaptcha) : ?>
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php endif; ?>
