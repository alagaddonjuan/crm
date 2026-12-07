<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$alerts     = $auth_alerts ?? [];
$formAction = $form_action ?? current_url();
?>
<section class="login section section-padding-top-bottom">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-12">
        <div class="login__form-wrap section-middle w-100 text-center">
          <?= form_open($formAction, ['class' => 'common-form-box']); ?>
            <h3 class="form-title text-anime">Choose a new password</h3>

            <?php foreach ($alerts as $alert) : ?>
              <div class="q4i-alert <?= $alert['type'] === 'success' ? 'q4i-alert-success' : 'q4i-alert-danger'; ?>">
                <?= html_escape($alert['message']); ?>
              </div>
            <?php endforeach; ?>

            <div class="row gy-4">
              <div class="col-lg-12">
                <div class="input-group">
                  <label for="password">New Password</label>
                  <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter new password"
                    required
                    autofocus
                  />
                  <?php if (form_error('password') !== '') : ?>
                    <span class="q4i-form-field-error"><?= strip_tags(form_error('password')); ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="col-lg-12">
                <div class="input-group">
                  <label for="passwordr">Confirm New Password</label>
                  <input
                    type="password"
                    id="passwordr"
                    name="passwordr"
                    placeholder="Confirm new password"
                    required
                  />
                  <?php if (form_error('passwordr') !== '') : ?>
                    <span class="q4i-form-field-error"><?= strip_tags(form_error('passwordr')); ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="col-lg-12 pt-2">
                <div class="form-info-wrap">
                  <button type="submit" class="saaslyn-1-btn w-100 border-0">
                    Update Password
                  </button>
                  <p class="mt-4">
                    <a class="login-link" href="<?= site_url('authentication/login'); ?>">Return to Login</a>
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
