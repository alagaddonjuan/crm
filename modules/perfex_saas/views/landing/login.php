<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$allowRegister = !empty($allow_register);
$showRecaptcha = !empty($show_recaptcha);
$alerts        = $auth_alerts ?? [];
$oldEmail      = $old_email ?? '';
?>
<section class="login section section-padding-top-bottom">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-12">
        <div class="login__form-wrap section-middle w-100 text-center">
          <?= form_open(site_url('authentication/login'), ['class' => 'common-form-box']); ?>
            <?php hooks()->do_action('clients_login_form_start'); ?>
            <h3 class="form-title text-anime">Log in to your account</h3>

            <?php foreach ($alerts as $alert) : ?>
              <div class="q4i-alert <?= $alert['type'] === 'success' ? 'q4i-alert-success' : 'q4i-alert-danger'; ?>">
                <?= html_escape($alert['message']); ?>
              </div>
            <?php endforeach; ?>

            <div class="row gy-4">
              <div class="col-lg-12">
                <div class="input-group">
                  <label for="email"><?= _l('clients_login_email'); ?></label>
                  <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your work email"
                    value="<?= html_escape(set_value('email', $oldEmail)); ?>"
                    required
                    autofocus
                  />
                  <?php if (form_error('email') !== '') : ?>
                    <span class="q4i-form-field-error"><?= strip_tags(form_error('email')); ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="col-lg-12">
                <div class="input-group">
                  <label for="password"><?= _l('clients_login_password'); ?></label>
                  <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                  />
                  <?php if (form_error('password') !== '') : ?>
                    <span class="q4i-form-field-error"><?= strip_tags(form_error('password')); ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="col-lg-12">
                <div class="check-group mb-0">
                  <input type="checkbox" name="remember" id="remember" value="1" />
                  <label for="remember"><?= _l('clients_login_remember'); ?></label>
                </div>
              </div>

              <?php if ($showRecaptcha) : ?>
                <div class="col-lg-12">
                  <div class="q4i-recaptcha-box">
                    <div class="g-recaptcha" data-sitekey="<?= html_escape(get_option('recaptcha_site_key')); ?>"></div>
                  </div>
                  <?php if (form_error('g-recaptcha-response') !== '') : ?>
                    <span class="q4i-form-field-error"><?= strip_tags(form_error('g-recaptcha-response')); ?></span>
                  <?php endif; ?>
                </div>
              <?php endif; ?>

              <div class="col-lg-12 pt-2">
                <div class="form-info-wrap">
                  <button type="submit" class="saaslyn-1-btn w-100 border-0">
                    Log In
                  </button>
                  <p class="my-4">
                    Or <a href="<?= site_url('authentication/forgot_password'); ?>"><span>Forgot Password?</span></a>
                  </p>
                  <?php if ($allowRegister) : ?>
                    <p>
                      Don&rsquo;t have an account?
                      <a class="login-link" href="<?= html_escape(perfex_saas_q4i_landing_register_url()); ?>">Sign Up</a>
                    </p>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <?php hooks()->do_action('clients_login_form_end'); ?>
          <?= form_close(); ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php if ($showRecaptcha) : ?>
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php endif; ?>
