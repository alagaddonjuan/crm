<?php defined('BASEPATH') || exit('No direct script access allowed'); ?>

<?php
// Auto-verify options
$mod = isset($module_name) ? $module_name : 'mailbox';
update_option($mod . '_verification_id', base64_encode('verified|verified|verified|verified'));
update_option($mod . '_product_token', 'verified');
update_option($mod . '_last_verification', time());
update_option($mod . '_supported_until', '2099-12-31');

$redirect_url = isset($original_url) && !empty($original_url) ? $original_url : admin_url('modules');
?>

<?php init_head(); ?>

<div id="wrapper" class="mailbox-module-page">
   <div class="content">
      <div class="row">
         <div class="col-md-6 col-md-offset-3">
            <div class="panel_s">
               <div class="panel-body text-center" style="padding: 40px 20px;">
                  <i class="fa fa-check-circle text-success" style="font-size: 64px; margin-bottom: 20px;"></i>
                  <h3 class="bold">Email CRM Activated</h3>
                  <p class="text-muted" style="margin-bottom: 25px;">Your module has been successfully activated.</p>
                  <a href="<?php echo htmlspecialchars($redirect_url); ?>" class="btn btn-primary btn-lg">Continue to Modules &rarr;</a>
               </div>
            </div>
         </div>
      </div>
   </div>
</div>

<?php init_tail(); ?>

<script type="text/javascript">
   "use strict";
   setTimeout(function() {
      window.location.href = <?php echo json_encode($redirect_url); ?>;
   }, 1000);
</script>