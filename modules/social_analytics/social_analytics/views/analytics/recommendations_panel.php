<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php if (!empty($recommendations)) { ?>
    <div class="sa-rec-panel">
        <div class="sa-rec-panel-header">
            <div>
                <h4 class="sa-rec-panel-title">
                    <i class="fa fa-magic mright5" style="color: #6366f1;"></i>
                    Smart Analytics Recommendations
                </h4>
                <div class="small" style="color: #64748b; margin-top: 2px;">
                    Actionable publishing and growth insights generated automatically from your synced performance data.
                </div>
            </div>
            <?php if (empty($is_client_portal)) { ?>
                <a href="<?php echo admin_url('social_analytics/publisher' . (!empty($selected_workspace) ? '?workspace_id=' . (int)$selected_workspace : '')); ?>" class="btn btn-primary btn-sm" style="background: #6366f1; border-color: #6366f1;">
                    <i class="fa fa-paper-plane mright5"></i>Open Post Creator & Auto-Poster
                </a>
            <?php } ?>
        </div>

        <div class="sa-rec-grid">
            <?php foreach ($recommendations as $rec) {
                $priority = in_array($rec['priority'] ?? 'growth', ['high', 'medium', 'growth'], true) ? $rec['priority'] : 'growth';
                $badge_label = ($priority === 'high') ? 'High Impact' : (($priority === 'medium') ? 'Quick Win' : 'Growth Opportunity');
                $pub_query = http_build_query([
                    'workspace_id' => $selected_workspace ?? '',
                    'platform'     => $rec['suggested_platform'] ?? '',
                    'post_type'    => $rec['suggested_type'] ?? 'post',
                    'caption'      => $rec['suggested_caption'] ?? '',
                    'best_time'    => $rec['suggested_time'] ?? '14:00',
                ]);
            ?>
                <div class="sa-rec-card priority-<?php echo $priority; ?>">
                    <div>
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                            <span class="sa-rec-badge priority-<?php echo $priority; ?>"><?php echo $badge_label; ?></span>
                            <span class="small" style="color: #64748b; font-weight: 600;">
                                <?php echo html_escape($rec['category'] ?? 'Optimization'); ?>
                            </span>
                        </div>
                        <h5 class="sa-rec-title"><?php echo html_escape($rec['title'] ?? ''); ?></h5>
                        <p class="sa-rec-insight"><?php echo html_escape($rec['insight'] ?? ''); ?></p>
                    </div>

                    <?php if (empty($is_client_portal)) { ?>
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; padding-top: 8px; border-top: 1px solid #e2e8f0;">
                            <span class="small" style="color: #475569;">
                                <?php echo function_exists('sa_platform_badge') ? sa_platform_badge($rec['suggested_platform'] ?? 'facebook', false, 12) : ucfirst($rec['suggested_platform'] ?? 'facebook'); ?>
                                <span class="mleft5">Best: <?php echo html_escape($rec['suggested_time'] ?? '14:00'); ?></span>
                            </span>
                            <a href="<?php echo admin_url('social_analytics/publisher?' . $pub_query); ?>" class="btn btn-xs btn-info">
                                <i class="fa fa-plus-circle mright5"></i><?php echo html_escape($rec['action_label'] ?? 'Use in Post Creator'); ?>
                            </a>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    </div>
<?php } ?>
