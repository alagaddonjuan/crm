<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$alerts   = $auth_alerts ?? [];
$oldEmail = $old_email ?? '';
?>
<section class="login section section-padding-top-bottom">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-12">
        <div class="login__form-wrap section-middle w-100 text-center">
          <?= form_open(site_url('authentication/forgot_password'), ['class' => 'common-form-box']); ?>
            <h3 class="form-title text-anime">Reset your password</h3>

            <?php foreach ($alerts as $alert) : ?>
              <div class="q4i-alert <?= $alert['type'] === 'success' ? 'q4i-alert-success' : 'q4i-alert-danger'; ?>">
                <?= html_escape($alert['message']); ?>
              </div>
            <?php endforeach; ?>

            <div class="row gy-4">
              <div class="col-lg-12">
                <div class="input-group">
                  <label for="email"><?= _l('customer_forgot_password_email'); ?></label>
                  <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your account email"
                    value="<?= html_escape(set_value('email', $oldEmail)); ?>"
                    required
                    autofocus
                  />
                  <?php if (form_error('email') !== '') : ?>
                    <span class="q4i-form-field-error"><?= strip_tags(form_error('email')); ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="col-lg-12 pt-2">
                <div class="form-info-wrap">
                  <button type="submit" class="saaslyn-1-btn w-100 border-0">
                    Send Reset Instructions
                  </button>
                  <p class="mt-4">
                    Remembered your password?
                    <a class="login-link" href="<?= site_url('authentication/login'); ?>">Back to Login</a>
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
