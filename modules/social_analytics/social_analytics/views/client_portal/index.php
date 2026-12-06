<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<div class="panel_s section-heading section-social-analytics">
    <div class="panel-body">
        <h3 class="no-margin font-bold text-info">
            <i class="fa fa-line-chart mright5"></i><?php echo _l('sa_client_portal_title'); ?>
        </h3>
        <p class="text-muted small mtop5">Real-time social media performance and audience intelligence</p>
    </div>
</div>

<!-- Client Portal Sub-Navigation Tabs -->
<div class="sa-client-nav">
    <ul class="nav nav-pills" role="tablist">
        <li role="presentation" class="<?php echo ($active_page === 'overview' ? 'active' : ''); ?>">
            <a href="<?php echo site_url('social_analytics/client/overview'); ?>">
                <i class="fa fa-globe mright5"></i>Overview
            </a>
        </li>
        <li role="presentation" class="<?php echo ($active_page === 'facebook' ? 'active' : ''); ?>">
            <a href="<?php echo site_url('social_analytics/client/facebook'); ?>">
                <i class="fa fa-facebook-square mright5"></i>Facebook
            </a>
        </li>
        <li role="presentation" class="<?php echo ($active_page === 'instagram' ? 'active' : ''); ?>">
            <a href="<?php echo site_url('social_analytics/client/instagram'); ?>">
                <i class="fa fa-instagram mright5"></i>Instagram
            </a>
        </li>
        <li role="presentation" class="<?php echo ($active_page === 'tiktok' ? 'active' : ''); ?>">
            <a href="<?php echo site_url('social_analytics/client/tiktok'); ?>">
                <i class="fa fa-music mright5"></i>TikTok
            </a>
        </li>
        <li role="presentation" class="<?php echo ($active_page === 'x' ? 'active' : ''); ?>">
            <a href="<?php echo site_url('social_analytics/client/x'); ?>">
                <i class="fa fa-twitter mright5"></i>X (Twitter)
            </a>
        </li>
        <li role="presentation" class="<?php echo ($active_page === 'youtube' ? 'active' : ''); ?>">
            <a href="<?php echo site_url('social_analytics/client/youtube'); ?>">
                <i class="fa fa-youtube-play mright5"></i>YouTube
            </a>
        </li>
    </ul>
</div>

<!-- Embedded Analytics Dashboard Partial -->
<div class="mtop15">
    <?php $this->load->view('social_analytics/analytics/' . $active_page); ?>
</div>

