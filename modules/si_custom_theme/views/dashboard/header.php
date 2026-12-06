<?php defined('BASEPATH') or exit('No direct script access allowed');?>
<li class="icon header-si-ct-theme-toggle" data-toggle="tooltip" data-placement="bottom" data-title="<?php echo _l('si_ct_toggle_dark_mode');?>">
    <a href="#" id="si-custom-theme-dark-toggle" 
            data-theme="<?php echo ($dark_theme == 1) ? 'dark' : 'light'; ?>" 
            aria-label="<?php echo _l('si_ct_toggle_dark_mode');?>">
        <?php if ($dark_theme == 1): ?>
            <i class="fa fa-moon fa-moon-o fa-lg theme-icon"></i>
        <?php else: ?>
            <i class="fa fa-sun fa-sun-o fa-lg theme-icon"></i>
        <?php endif; ?>
    </a>
</li>