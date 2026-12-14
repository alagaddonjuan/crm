<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php 
// Debug: Log view loading
if (function_exists('log_activity')) {
    try {
    } catch (Exception $e) {
        // Silently fail if logging fails
    }
}
?>

<?php init_head(); ?>

<div id="wrapper" class="mailbox-module-page">
    <div class="content" style="padding-top:50px;">
	    <div class="row">
            <div class="col-md-2">
                <div class="panel_s mbot50">
                    <div class="">
                        <a href="<?php echo admin_url().'mailbox/compose'; ?>" class="btn btn-danger display-block">
                            <i class="fa fa-edit"></i>
                            <?php echo _l('mailbox_compose'); ?>
                        </a>
                    </div>
                </div>

                <ul class="nav navbar-pills navbar-pills-flat nav-tabs nav-stacked customer-tabs" role="tablist">
                    <li class="<?php if ('inbox' == $group) { echo 'active '; } ?>mail_tab_<?php echo $group; ?>">
                        <a data-group="inbox" href="<?php echo admin_url('mailbox?group=inbox'); ?>">
                            <i class="fa fa-inbox menu-icon" aria-hidden="true"></i>
                            <?php echo _l('mailbox_inbox'); ?>
                            <?php
                                // Build where conditions for unread count
                                $CI = &get_instance();
                                $where_unread = ['read' => '0', 'to_staff_id' => get_staff_user_id(), 'trash' => '0'];
                                // Only add archived condition if column exists
                                if ($CI->db->field_exists('archived', db_prefix() . 'mail_inbox')) {
                                    $where_unread['archived'] = '0';
                                }
                                $num_unread = total_rows(db_prefix().'mail_inbox', $where_unread);
                                if ($num_unread > 0) { ?>
                                    <span class="badge menu-badge bg-danger pull-right"><?php echo $num_unread; ?></span>
                                <?php
                                }  ?>
                        </a>
                    </li>
                    <li class="<?php if ('starred' == $group) { echo 'active '; } ?>mail_tab_<?php echo $group; ?>">
                        <a data-group="starred" href="<?php echo admin_url('mailbox?group=starred'); ?>">
                            <i class="fa fa-star menu-icon orange" aria-hidden="true"></i>
                            <?php echo _l('mailbox_starred'); ?>
                        </a>
                    </li>
                    <li class="<?php if ('sent' == $group) { echo 'active '; } ?>mail_tab_<?php echo $group; ?>">
                        <a data-group="sent" href="<?php echo admin_url('mailbox?group=sent'); ?>">
                            <i class="fa fa-envelope menu-icon" aria-hidden="true"></i>
                            <?php echo _l('mailbox_sent'); ?>
                        </a>
                    </li>
                    <li class="<?php if ('important' == $group) { echo 'active '; } ?>mail_tab_<?php echo $group; ?>">
                        <a data-group="important" href="<?php echo admin_url('mailbox?group=important'); ?>">
                            <i class="fa fa-bookmark menu-icon red" aria-hidden="true"></i>
                            <?php echo _l('mailbox_important'); ?>
                        </a>
                    </li>
                    <li class="<?php if ('draft' == $group) { echo 'active ';  } ?>mail_tab_<?php echo $group; ?>">
                        <a data-group="draft" href="<?php echo admin_url('mailbox?group=draft'); ?>">
                            <i class="fa fa-file menu-icon" aria-hidden="true"></i>
                            <?php echo _l('mailbox_draft'); ?>
                        </a>
                    </li>
                    <li class="<?php if ('scheduled' == $group) { echo 'active ';  } ?>mail_tab_<?php echo $group; ?>">
                        <a data-group="scheduled" href="<?php echo admin_url('mailbox?group=scheduled'); ?>">
                            <i class="fa fa-clock menu-icon" aria-hidden="true"></i>
                            <?php echo _l('mailbox_scheduled'); ?>
                            <?php
                                $CI = &get_instance();
                                $num_scheduled = total_rows(db_prefix().'mail_outbox', ['sender_staff_id' => get_staff_user_id(), 'scheduled_status' => 'Scheduled']);
                                if ($num_scheduled > 0) { ?>
                                    <span class="badge menu-badge bg-info"><?php echo $num_scheduled; ?></span>
                                <?php } ?>
                        </a>
                    </li>
                    <li class="<?php if ('trash' == $group) { echo 'active ';  } ?>mail_tab_<?php echo $group; ?>">
                        <a data-group="trash" href="<?php echo admin_url('mailbox?group=trash'); ?>">
                            <i class="fa fa-trash menu-icon" aria-hidden="true"></i>
                            <?php echo _l('mailbox_trash'); ?>
                        </a>
                    </li>
                    <?php
                        // Archive menu item (only if column exists AND feature is enabled)
                        $CI = &get_instance();
                        $archive_enabled_setting = get_option('mailbox_archive_enabled');
                        if ($archive_enabled_setting === '' || $archive_enabled_setting === null) {
                            $archive_enabled_setting = '1'; // Default: enabled
                        }
                        if ($CI->db->field_exists('archived', db_prefix() . 'mail_inbox') && $archive_enabled_setting == '1') {
                    ?>
                    <li class="<?php if ('archive' == $group) { echo 'active ';  } ?>mail_tab_<?php echo $group; ?>">
                        <a data-group="archive" href="<?php echo admin_url('mailbox?group=archive'); ?>">
                            <i class="fa fa-archive menu-icon" aria-hidden="true"></i>
                            <?php echo _l('mailbox_archive'); ?>
                        </a>
                    </li>
                    <?php } ?>
                    <?php
                        // Snoozed menu item (only if column exists AND feature is enabled)
                        $CI = &get_instance();
                        $snooze_enabled_setting = get_option('mailbox_snooze_enabled');
                        if ($snooze_enabled_setting === '' || $snooze_enabled_setting === null) {
                            $snooze_enabled_setting = '1'; // Default: enabled
                        }
                        if ($CI->db->field_exists('snoozed_until', db_prefix() . 'mail_inbox') && $snooze_enabled_setting == '1') {
                    ?>
                    <li class="<?php if ('snoozed' == $group) { echo 'active ';  } ?>mail_tab_<?php echo $group; ?>">
                        <a data-group="snoozed" href="<?php echo admin_url('mailbox?group=snoozed'); ?>">
                            <i class="fa fa-clock menu-icon" aria-hidden="true"></i>
                            <?php echo _l('mailbox_snoozed'); ?>
                        </a>
                    </li>
                    <?php } ?>
                    <?php
                        // Rules menu item (only if table exists AND feature is enabled)
                        $CI = &get_instance();
                        $rules_enabled_setting = get_option('mailbox_enable_rules');
                        if ($rules_enabled_setting === '' || $rules_enabled_setting === null) {
                            $rules_enabled_setting = '1'; // Default: enabled
                        }
                        if ($CI->db->table_exists(db_prefix() . 'mail_rules') && $rules_enabled_setting == '1') {
                    ?>
                    <li class="<?php if ('rules' == $group) { echo 'active ';  } ?>mail_tab_<?php echo $group; ?>">
                        <a data-group="rules" href="<?php echo admin_url('mailbox/rules_index'); ?>">
                            <i class="fa fa-filter menu-icon" aria-hidden="true"></i>
                            <?php echo _l('mailbox_rules'); ?>
                        </a>
                    </li>
                    <?php } ?>
                </ul>
                
                <?php
                // Display tags list below navigation tabs
                $CI = &get_instance();
                $CI->load->model('mailbox_model');
                $tags = get_mail_tags();
                if (!empty($tags)) {
                    $current_tag = $CI->input->get('search_tag');
                ?>
                <ul class="nav navbar-pills navbar-pills-flat nav-tabs nav-stacked customer-tabs mailbox-tags-nav" role="tablist" style="margin-top: 15px;">
                    <?php foreach ($tags as $tag) { 
                        $is_active = ($current_tag == $tag['id']) ? 'active' : '';
                    ?>
                    <li class="mailbox-tag-item <?php echo $is_active; ?>">
                        <a href="<?php echo admin_url('mailbox?group=' . $group . '&search_tag=' . $tag['id']); ?>" style="padding: 8px 15px;">
                            <span class="label" style="color: #fff; background: <?php echo htmlspecialchars($tag['color'] ?: '#999'); ?>; margin-right: 5px;"><?php echo htmlspecialchars($tag['name']); ?></span>
                        </a>
                    </li>
                    <?php } ?>
                    <?php if ($current_tag) { ?>
                    <li class="mailbox-tag-item">
                        <a href="<?php echo admin_url('mailbox?group=' . $group); ?>" style="padding: 8px 15px; color: #999;">
                            <i class="fa fa-times" style="margin-right: 5px;"></i> Clear filter
                        </a>
                    </li>
                    <?php } ?>
                </ul>
                <?php } ?>
            </div>
            <div class="col-md-10">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="tab-content">
                            <h4 class="customer-profile-group-heading">
                                <?php if ('detail' == $group) {
                                    echo $title;
                                } else {
                                    echo _l('mailbox_' . $group);
                                }
                                ?>
                            </h4>
                            <?php if ('compose' != $group && 'detail' != $group) { ?>
                            <!-- Top Control Bar: Search, Sync & View Options -->
                            <div class="mailbox-top-control-bar mbot15">
                                <div class="mailbox-control-left">
                                    <button type="button" class="btn btn-sm btn-default" id="toggle_advanced_search_btn" onclick="toggleAdvancedSearch();">
                                        <i class="fa fa-search"></i> <?php echo _l('mailbox_advanced_search'); ?>
                                        <i class="fa fa-chevron-down" id="advanced_search_chevron" style="margin-left: 3px; font-size: 10px;"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-primary" id="btn_sync_emails" onclick="runManualEmailSync(this);" title="Fetch incoming emails immediately">
                                        <i class="fa fa-refresh"></i> Sync Emails
                                    </button>
                                    <button type="button" class="btn btn-sm btn-success" id="btn_import_all_emails" onclick="runImportAllEmails(this);" title="Import all existing emails from server (including read ones)">
                                        <i class="fa fa-cloud-download"></i> Import All Emails
                                    </button>
                                    <button type="button" class="btn btn-sm btn-warning" id="btn_debug_sync" onclick="runSyncDiagnostics(this);" title="Run step-by-step sync & import diagnostic test">
                                        <i class="fa fa-stethoscope"></i> Debug Sync
                                    </button>
                                </div>
                                <div class="mailbox-control-right">
                                    <?php if ($group != 'draft') { ?>
                                    <button type="button" class="btn btn-sm btn-default" id="toggle_preview_pane" onclick="togglePreviewPane();">
                                        <i class="fa fa-columns"></i> <span id="preview_pane_text"><?php echo _l('mailbox_show_preview'); ?></span>
                                    </button>
                                    <?php } ?>
                                    <div class="btn-group" id="density_dropdown">
                                        <button type="button" class="btn btn-sm btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                            <i class="fa fa-th"></i> <span id="density_display_text"><?php echo _l('mailbox_density_comfortable'); ?></span>
                                            <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-right" id="density_menu">
                                            <li class="dropdown-header"><?php echo _l('mailbox_density'); ?></li>
                                            <li><a href="javascript:void(0);" data-density="comfortable" id="density_comfortable"><i class="fa fa-check"></i> <?php echo _l('mailbox_density_comfortable'); ?></a></li>
                                            <li><a href="javascript:void(0);" data-density="cozy" id="density_cozy"><i class="fa"></i> <?php echo _l('mailbox_density_cozy'); ?></a></li>
                                            <li><a href="javascript:void(0);" data-density="compact" id="density_compact"><i class="fa"></i> <?php echo _l('mailbox_density_compact'); ?></a></li>
                                        </ul>
                                    </div>
                                    <div class="btn-group" id="column_visibility_dropdown">
                                        <button type="button" class="btn btn-sm btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                            <i class="fa fa-eye"></i> <?php echo _l('mailbox_columns'); ?>
                                            <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-right" id="column_visibility_menu">
                                            <li class="dropdown-header"><?php echo _l('mailbox_show_hide_columns'); ?></li>
                                            <li><a href="javascript:void(0);" data-column="1"><i class="fa fa-check"></i> <?php echo _l('mailbox_tag_heading'); ?></a></li>
                                            <li><a href="javascript:void(0);" data-column="2"><i class="fa fa-check"></i> <?php echo ($group == 'sent' || $group == 'draft' || $group == 'scheduled') ? _l('mailbox_to') : _l('mailbox_from'); ?></a></li>
                                            <li><a href="javascript:void(0);" data-column="3"><i class="fa fa-check"></i> <?php echo _l('mailbox_subject'); ?></a></li>
                                            <li><a href="javascript:void(0);" data-column="4" data-preview-label="<?php echo _l('mailbox_date'); ?>" data-main-label="<?php echo _l('mailbox_body'); ?>"><i class="fa fa-check"></i> <span class="column-label"><?php echo _l('mailbox_body'); ?></span></a></li>
                                            <li><a href="javascript:void(0);" data-column="5"><i class="fa fa-check"></i> <?php echo _l('assigned_customers'); ?></a></li>
                                            <?php if ($group == 'sent' || $group == 'draft' || $group == 'scheduled') { ?>
                                            <li><a href="javascript:void(0);" data-column="6"><i class="fa fa-check"></i> <?php echo _l('mailbox_scheduled_at'); ?></a></li>
                                            <li><a href="javascript:void(0);" data-column="7"><i class="fa fa-check"></i> <?php echo _l('mailbox_date'); ?></a></li>
                                            <?php } else { ?>
                                            <li><a href="javascript:void(0);" data-column="6"><i class="fa fa-check"></i> <?php echo _l('mailbox_date'); ?></a></li>
                                            <?php } ?>
                                            <li role="separator" class="divider"></li>
                                            <li><a href="javascript:void(0);" id="show_all_columns"><i class="fa fa-check-square"></i> <?php echo _l('mailbox_show_all'); ?></a></li>
                                            <li><a href="javascript:void(0);" id="reset_columns"><i class="fa fa-refresh"></i> <?php echo _l('mailbox_reset_columns'); ?></a></li>
                                            <li><a href="javascript:void(0);" id="hide_all_columns"><i class="fa fa-square"></i> <?php echo _l('mailbox_hide_all'); ?></a></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Advanced Search Panel -->
                            <div class="row mbot15" id="advanced_search_panel" style="display: none;">
                                <div class="col-md-12">
                                    <div class="panel panel-default">
                                        <div class="panel-body">
                                            <form id="advanced_search_form" onsubmit="applyAdvancedSearch(); return false;">
                                                <div class="row">
                                                    <div class="col-md-3">
                                                        <?php echo render_input('search_from', 'mailbox_search_from', '', 'text', ['placeholder' => _l('mailbox_search_from_placeholder')]); ?>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <?php echo render_input('search_subject', 'mailbox_search_subject', '', 'text', ['placeholder' => _l('mailbox_search_subject_placeholder')]); ?>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <?php echo render_input('search_body', 'mailbox_search_body', '', 'text', ['placeholder' => _l('mailbox_search_body_placeholder')]); ?>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="form-group">
                                                            <label for="search_tag"><?php echo _l('mailbox_search_tag'); ?></label>
                                                            <select name="search_tag" id="search_tag" class="form-control selectpicker" data-none-selected-text="<?php echo _l('mailbox_all_tags'); ?>">
                                                                <option value=""><?php echo _l('mailbox_all_tags'); ?></option>
                                                                <?php 
                                                                $tags = get_mail_tags();
                                                                foreach ($tags as $tag) {
                                                                    echo '<option value="' . htmlspecialchars($tag['id']) . '">' . htmlspecialchars($tag['name']) . '</option>';
                                                                }
                                                                ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-3">
                                                        <?php echo render_date_input('search_date_from', 'mailbox_search_date_from', ''); ?>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <?php echo render_date_input('search_date_to', 'mailbox_search_date_to', ''); ?>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="form-group">
                                                            <label for="search_has_attachment"><?php echo _l('mailbox_has_attachment'); ?></label>
                                                            <select name="search_has_attachment" id="search_has_attachment" class="form-control selectpicker">
                                                                <option value=""><?php echo _l('mailbox_all'); ?></option>
                                                                <option value="1"><?php echo _l('mailbox_yes'); ?></option>
                                                                <option value="0"><?php echo _l('mailbox_no'); ?></option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="form-group">
                                                            <label for="search_read"><?php echo _l('mailbox_read_status'); ?></label>
                                                            <select name="search_read" id="search_read" class="form-control selectpicker">
                                                                <option value=""><?php echo _l('mailbox_all'); ?></option>
                                                                <option value="1"><?php echo _l('mailbox_read'); ?></option>
                                                                <option value="0"><?php echo _l('mailbox_unread'); ?></option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <button type="submit" class="btn btn-primary">
                                                            <i class="fa fa-search"></i> <?php echo _l('mailbox_search'); ?>
                                                        </button>
                                                        <button type="button" class="btn btn-default" onclick="clearAdvancedSearch();">
                                                            <i class="fa fa-times"></i> <?php echo _l('mailbox_clear'); ?>
                                                        </button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php } ?>
                            
                            <?php if ('compose' != $group && 'detail' != $group) {
                                $bulk_type = in_array($group, ['sent', 'draft', 'scheduled']) ? 'outbox' : 'inbox';
                            ?>
                                <!-- LIST VIEW BULK ACTIONS TOOLBAR -->
                                <div class="mailbox-smart-toolbar">
                                    <!-- Select / Deselect Group -->
                                    <div class="mailbox-toolbar-group">
                                        <a href="javascript:void(0)" class="mailbox-toolbar-btn" data-toggle="tooltip" title="<?php echo _l('mailbox_select_all'); ?>" onclick="$('#mass_select_all, .select-all-checkbox, .mail-checkbox').prop('checked', true).trigger('change'); return false;">
                                            <i class="fa fa-check-square text-primary" aria-hidden="true"></i>
                                        </a>
                                        <a href="javascript:void(0)" class="mailbox-toolbar-btn" data-toggle="tooltip" title="<?php echo _l('mailbox_deselect_all'); ?>" onclick="$('#mass_select_all, .select-all-checkbox, .mail-checkbox').prop('checked', false).trigger('change'); return false;">
                                            <i class="fa fa-minus-square text-muted" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                    <div class="mailbox-toolbar-separator"></div>

                                    <!-- Star Group -->
                                    <div class="mailbox-toolbar-group">
                                        <a href="javascript:void(0)" class="mailbox-toolbar-btn" data-toggle="tooltip" title="<?php echo _l('mailbox_add_star'); ?>" onclick="update_mass('<?php echo $group; ?>','starred',0,'<?php echo $bulk_type; ?>'); return false;">
                                            <i class="fa fa-star text-warning" aria-hidden="true"></i>
                                        </a>
                                        <a href="javascript:void(0)" class="mailbox-toolbar-btn" data-toggle="tooltip" title="<?php echo _l('mailbox_remove_star'); ?>" onclick="update_mass('<?php echo $group; ?>','starred',1,'<?php echo $bulk_type; ?>'); return false;">
                                            <i class="fa fa-star mail-icon-muted" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                    <div class="mailbox-toolbar-separator"></div>

                                    <!-- Important Group -->
                                    <div class="mailbox-toolbar-group">
                                        <a href="javascript:void(0)" class="mailbox-toolbar-btn" data-toggle="tooltip" title="<?php echo _l('mailbox_mark_as_important'); ?>" onclick="update_mass('<?php echo $group; ?>','important',0,'<?php echo $bulk_type; ?>'); return false;">
                                            <i class="fa fa-bookmark text-success" aria-hidden="true"></i>
                                        </a>
                                        <a href="javascript:void(0)" class="mailbox-toolbar-btn" data-toggle="tooltip" title="<?php echo _l('mailbox_mark_as_not_important'); ?>" onclick="update_mass('<?php echo $group; ?>','important',1,'<?php echo $bulk_type; ?>'); return false;">
                                            <i class="fa fa-bookmark mail-icon-muted" aria-hidden="true"></i>
                                        </a>
                                    </div>

                                    <?php if ($bulk_type === 'inbox') { ?>
                                        <?php
                                            // Archive bulk actions (only if column exists AND feature is enabled)
                                            $CI = &get_instance();
                                            $archive_enabled_setting = get_option('mailbox_archive_enabled');
                                            if ($archive_enabled_setting === '' || $archive_enabled_setting === null) {
                                                $archive_enabled_setting = '1'; // Default: enabled
                                            }
                                            if ($CI->db->field_exists('archived', db_prefix() . 'mail_inbox') && $archive_enabled_setting == '1') {
                                        ?>
                                        <div class="mailbox-toolbar-separator"></div>
                                        <div class="mailbox-toolbar-group">
                                            <a href="javascript:void(0)" class="mailbox-toolbar-btn" data-toggle="tooltip" title="<?php echo _l('mailbox_archive'); ?>" onclick="update_mass('<?php echo $group; ?>','archived',0,'inbox'); return false;">
                                                <i class="fa fa-archive text-info" aria-hidden="true"></i>
                                            </a>
                                            <a href="javascript:void(0)" class="mailbox-toolbar-btn" data-toggle="tooltip" title="<?php echo _l('mailbox_unarchive'); ?>" onclick="update_mass('<?php echo $group; ?>','archived',1,'inbox'); return false;">
                                                <i class="fa fa-inbox mail-icon-muted" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                        <?php } ?>

                                        <div class="mailbox-toolbar-separator"></div>
                                        <!-- Read / Unread Group -->
                                        <div class="mailbox-toolbar-group">
                                            <a href="javascript:void(0)" class="mailbox-toolbar-btn" data-toggle="tooltip" title="<?php echo _l('mailbox_mark_as_read'); ?>" onclick="update_mass('<?php echo $group; ?>','read',1,'inbox'); return false;">
                                                <i class="fa fa-envelope-open mail-icon-muted" aria-hidden="true"></i>
                                            </a>
                                            <a href="javascript:void(0)" class="mailbox-toolbar-btn" data-toggle="tooltip" title="<?php echo _l('mailbox_mark_as_unread'); ?>" onclick="update_mass('<?php echo $group; ?>','read',0,'inbox'); return false;">
                                                <i class="fa fa-envelope text-primary" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    <?php } ?>

                                    <div class="mailbox-toolbar-separator"></div>
                                    <!-- Delete Group -->
                                    <div class="mailbox-toolbar-group">
                                        <a href="javascript:void(0)" class="mailbox-toolbar-btn mailbox-toolbar-btn-danger" data-toggle="tooltip" title="<?php echo _l('mailbox_delete'); ?>" onclick="update_mass('<?php echo $group; ?>','trash',1,'<?php echo $bulk_type; ?>'); return false;">
                                            <i class="fa fa-trash text-danger" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php } else if ('detail' == $group) { ?>
                                <!-- DETAIL VIEW ACTION TOOLBAR -->
                                <?php
                                    $back_group = (isset($type) && $type == 'outbox') ? 'sent' : 'inbox';
                                    $starred       = (isset($mailbox->stared) && 1 == $mailbox->stared) ? 'fa-star text-warning' : 'fa-star mail-icon-muted';
                                    $msg_starred   = (isset($mailbox->stared) && 1 == $mailbox->stared) ? _l('mailbox_remove_star') : _l('mailbox_add_star');
                                    $important     = (isset($mailbox->important) && 1 == $mailbox->important) ? 'fa-bookmark text-success' : 'fa-bookmark mail-icon-muted';
                                    $msg_important = (isset($mailbox->important) && 1 == $mailbox->important) ? _l('mailbox_mark_as_not_important') : _l('mailbox_mark_as_important');
                                    $cur_stared    = isset($mailbox->stared) ? (int)$mailbox->stared : 0;
                                    $cur_important = isset($mailbox->important) ? (int)$mailbox->important : 0;
                                ?>
                                <div class="mailbox-detail-toolbar">
                                    <div class="detail-toolbar-left">
                                        <a href="<?php echo admin_url('mailbox?group=' . $back_group); ?>" class="btn btn-sm btn-default" data-toggle="tooltip" title="<?php echo _l('mailbox_back'); ?>">
                                            <i class="fa fa-arrow-left"></i> <span class="hidden-xs"><?php echo _l('mailbox_back'); ?></span>
                                        </a>
                                        
                                        <span class="detail-toolbar-sep"></span>

                                        <!-- Reply Buttons -->
                                        <a href="<?php echo admin_url('mailbox/reply/'.$mailbox->id.'/reply/'.$type); ?>" class="btn btn-sm btn-primary" data-toggle="tooltip" title="<?php echo _l('mailbox_reply'); ?>">
                                            <i class="fa fa-reply"></i> <span class="hidden-xs"><?php echo _l('mailbox_reply'); ?></span>
                                        </a>
                                        <a href="<?php echo admin_url('mailbox/reply/'.$mailbox->id.'/replyall/'.$type); ?>" class="btn btn-sm btn-info" data-toggle="tooltip" title="<?php echo _l('mailbox_reply_all'); ?>">
                                            <i class="fa fa-reply-all"></i> <span class="hidden-xs"><?php echo _l('mailbox_reply_all'); ?></span>
                                        </a>
                                        <a href="<?php echo admin_url('mailbox/reply/'.$mailbox->id.'/forward/'.$type); ?>" class="btn btn-sm btn-default" data-toggle="tooltip" title="<?php echo _l('mailbox_forward'); ?>">
                                            <i class="fa fa-share"></i> <span class="hidden-xs"><?php echo _l('mailbox_forward'); ?></span>
                                        </a>
                                    </div>

                                    <div class="detail-toolbar-right">
                                        <?php if (get_option('mailbox_ai_enabled') === '1') { ?>
                                        <button type="button" class="btn btn-sm btn-default" onclick="mailboxAi.summarizeEmail(<?php echo $mailbox->id; ?>, '<?php echo $type; ?>', '#ai-summary-container');" style="background: #f0fdf4; border-color: #86efac; color: #15803d; font-weight: 600;" data-toggle="tooltip" title="<?php echo _l('mailbox_ai_summarize'); ?>">
                                            <i class="fa fa-magic"></i> <span class="hidden-xs"><?php echo _l('mailbox_ai_summarize'); ?></span>
                                        </button>
                                        <span class="detail-toolbar-sep"></span>
                                        <?php } ?>

                                        <!-- Star -->
                                        <button type="button" class="mailbox-toolbar-btn" data-toggle="tooltip" title="<?php echo $msg_starred; ?>" onclick="update_field('detail','starred',<?php echo $cur_stared; ?>,<?php echo $mailbox->id; ?>,'<?php echo $type; ?>');">
                                            <i class="fa <?php echo $starred; ?>"></i>
                                        </button>

                                        <!-- Important -->
                                        <button type="button" class="mailbox-toolbar-btn" data-toggle="tooltip" title="<?php echo $msg_important; ?>" onclick="update_field('detail','important',<?php echo $cur_important; ?>,<?php echo $mailbox->id; ?>,'<?php echo $type; ?>');">
                                            <i class="fa <?php echo $important; ?>"></i>
                                        </button>

                                        <?php
                                            $CI = &get_instance();
                                            $archive_enabled_setting = get_option('mailbox_archive_enabled');
                                            if ($archive_enabled_setting === '' || $archive_enabled_setting === null) {
                                                $archive_enabled_setting = '1';
                                            }
                                            if ($CI->db->field_exists('archived', db_prefix() . 'mail_inbox') && $archive_enabled_setting == '1' && $type == 'inbox') {
                                                $archived = isset($mailbox->archived) ? (int)$mailbox->archived : 0;
                                                $archive_icon = $archived ? 'fa-archive text-info' : 'fa-archive mail-icon-muted';
                                                $archive_msg = $archived ? _l('mailbox_unarchive') : _l('mailbox_archive');
                                        ?>
                                        <!-- Archive -->
                                        <button type="button" class="mailbox-toolbar-btn" data-toggle="tooltip" title="<?php echo $archive_msg; ?>" onclick="update_field('detail','archived',<?php echo $archived; ?>,<?php echo $mailbox->id; ?>,'inbox');">
                                            <i class="fa <?php echo $archive_icon; ?>"></i>
                                        </button>
                                        <?php } ?>

                                        <?php
                                            $snooze_enabled_setting = get_option('mailbox_snooze_enabled');
                                            if ($snooze_enabled_setting === '' || $snooze_enabled_setting === null) {
                                                $snooze_enabled_setting = '1';
                                            }
                                            if ($CI->db->field_exists('snoozed_until', db_prefix() . 'mail_inbox') && $snooze_enabled_setting == '1' && $type == 'inbox') {
                                                $snoozed = !empty($mailbox->snoozed_until) && strtotime($mailbox->snoozed_until) > time();
                                                $snooze_icon = $snoozed ? 'fa-clock text-warning' : 'fa-clock mail-icon-muted';
                                                $snooze_msg = $snoozed ? _l('mailbox_unsnooze') : _l('mailbox_snooze');
                                        ?>
                                        <!-- Snooze -->
                                        <button type="button" class="mailbox-toolbar-btn" data-toggle="tooltip" title="<?php echo $snooze_msg; ?>" onclick="<?php echo $snoozed ? 'unsnooze_email('.$mailbox->id.');' : '$(\'#snooze_modal\').modal(\'show\'); $(\'#snooze_email_id\').val('.$mailbox->id.');'; ?>">
                                            <i class="fa <?php echo $snooze_icon; ?>"></i>
                                        </button>
                                        <?php } ?>

                                        <!-- Delete -->
                                        <button type="button" class="mailbox-toolbar-btn mailbox-toolbar-btn-danger" data-toggle="tooltip" title="<?php echo _l('mailbox_delete'); ?>" onclick="if(confirm('<?php echo _l('confirm_action_prompt'); ?>')) { update_field('detail','trash',1,<?php echo $mailbox->id; ?>,'<?php echo $type; ?>'); }">
                                            <i class="fa fa-trash text-danger"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php } ?>
                            
                            <div class="tab-content">
                                <?php if ('compose' == $group && !isset($type)) {
                                    $this->load->view('mailbox/mailbox_compose');
                                } else if ('compose' == $group && 'reply' == $type) {
                                    $this->load->view('mailbox/mailbox_reply');
                                } else if ('detail' == $group && 'inbox' == $type) {
                                    $this->load->view('mailbox/mailbox_detail');
                                } else if ('detail' == $group && 'outbox' == $type) {
                                    $this->load->view('mailbox/mailbox_detail_outbox');
                                } else if ('rules' == $group) {
                                    $this->load->view('mailbox/rules/index');
                                } else { ?>
                                    
                                    <!-- Split View Container - Hidden for drafts -->
                                    <?php if ($group != 'draft') { ?>
                                    <div class="row" id="mailbox_split_view" style="display: none;">
                                        <div class="col-md-6" id="mailbox_list_panel">
                                            <?php
                                                // Limited columns for preview pane: Tag, From, Subject, Date
                                                $table_data_preview = [];
                                                $obj_preview = [
                                                    'name'    => _l('mailbox_from'),
                                                    'th_attrs'=> ['class'=>'toggleable text-left', 'id'=>'th-mailbox-from-preview', 'style'=>'width: 24%; text-align: left;'],
                                                ];
                                                if ('sent' == $group || 'scheduled' == $group) {
                                                    $obj_preview = [
                                                        'name'    => _l('mailbox_to'),
                                                        'th_attrs'=> ['class'=>'toggleable text-left', 'id'=>'th-mailbox-to-preview', 'style'=>'width: 24%; text-align: left;'],
                                                    ];
                                                }
                                                $_table_data_preview = [
                                                    [
                                                        'name'    => '<span class="hide"> - </span><div class="checkbox mass_select_all_wrap"><input type="checkbox" id="mass_select_all_preview" data-to-table="mailbox-preview"><label></label></div>',
                                                        'th_attrs'=> ['class'=>'toggleable text-left', 'id'=>'th-mailbox-select-preview', 'style'=>'width: 82px; min-width: 82px; max-width: 86px; text-align: left;'],
                                                    ],
                                                    [
                                                        'name'    => _l('mailbox_tag_heading'),
                                                        'th_attrs'=> ['class'=>'toggleable text-left', 'id'=>'th-mailbox-tag-preview', 'style'=>'width: 72px; min-width: 65px; max-width: 85px; text-align: left;'],
                                                    ],
                                                    $obj_preview,
                                                    [
                                                        'name'    => _l('mailbox_subject'),
                                                        'th_attrs'=> ['class'=>'toggleable text-left', 'id'=>'th-mailbox-subject-preview', 'style'=>'width: 38%; text-align: left;'],
                                                    ],
                                                    [
                                                        'name'    => _l('mailbox_date'),
                                                        'th_attrs'=> ['class'=>'toggleable sorting sorting_desc text-right', 'id'=>'th-mailbox-date-preview', 'style'=>'width: 90px; min-width: 80px; max-width: 100px; text-align: right;'],
                                                    ],
                                                ];
                                                foreach ($_table_data_preview as $_t) {
                                                    array_push($table_data_preview, $_t);
                                                }

                                                $table_data_preview = hooks()->apply_filters('mailbox_table_columns_preview', $table_data_preview);

                                                render_datatable($table_data_preview, 'mailbox-preview', [], [
                                                    'data-last-order-identifier' => 'mailbox-preview',
                                                    'data-default-order'         => get_table_last_order('mailbox'),
                                                    'data-manual-init'           => 'true', // Prevent auto-initialization
                                                ]);
                                                ?>
                                        </div>
                                        <div class="col-md-6" id="mailbox_preview_panel">
                                            <div class="panel panel-default">
                                                <div class="panel-heading">
                                                    <h4 class="panel-title"><?php echo _l('mailbox_preview'); ?></h4>
                                                    <button type="button" class="close pull-right" onclick="closePreviewPane();" style="margin-top: -20px; margin-right: -10px;">
                                                        <span>&times;</span>
                                                    </button>
                                                </div>
                                                <div class="panel-body" id="preview_content">
                                                    <p class="text-muted text-center"><?php echo _l('mailbox_select_email_to_preview'); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php } ?>
                                    
                                    <!-- Full Width Table (when preview is hidden) -->
                                    <div id="mailbox_full_table">
                                        <?php
                                        // Define table columns for full width view
                                        $table_data = [];
                                        $obj = [
                                            'name'    => _l('mailbox_from'),
                                            'th_attrs'=> ['class'=>'toggleable text-left', 'id'=>'th-mailbox-from', 'style'=>'width: 15%; min-width: 115px; text-align: left;'],
                                        ];
                                        if ('sent' == $group || 'draft' == $group || 'scheduled' == $group) {
                                            $obj = [
                                                'name'    => _l('mailbox_to'),
                                                'th_attrs'=> ['class'=>'toggleable text-left', 'id'=>'th-mailbox-to', 'style'=>'width: 15%; min-width: 115px; text-align: left;'],
                                            ];
                                        }
                                        $_table_data = [
                                            [
                                                'name'    => '<span class="hide"> - </span><div class="checkbox mass_select_all_wrap"><input type="checkbox" id="mass_select_all" data-to-table="mailbox"><label></label></div>',
                                                'th_attrs'=> ['class'=>'toggleable text-left', 'id'=>'th-mailbox-select', 'style'=>'width: 82px; min-width: 82px; max-width: 86px; text-align: left;'],
                                            ],
                                            [
                                                'name'    => _l('mailbox_tag_heading'),
                                                'th_attrs'=> ['class'=>'toggleable text-left', 'id'=>'th-mailbox-tag', 'style'=>'width: 72px; min-width: 65px; max-width: 85px; text-align: left;'],
                                            ],
                                            $obj, // From/To
                                            [
                                                'name'    => _l('mailbox_subject'),
                                                'th_attrs'=> ['class'=>'toggleable text-left', 'id'=>'th-mailbox-subject', 'style'=>'width: 26%; min-width: 150px; text-align: left;'],
                                            ],
                                            [
                                                'name'    => _l('mailbox_body'),
                                                'th_attrs'=> ['class'=>'toggleable text-left', 'id'=>'th-mailbox-body', 'style'=>'width: 24%; min-width: 130px; text-align: left;'],
                                            ],
                                            [
                                                'name'    => _l('assigned_customers'),
                                                'th_attrs'=> ['class'=>'toggleable text-left', 'id'=>'th-mailbox-template', 'style'=>'width: 10%; min-width: 85px; text-align: left;'],
                                            ],
                                        ];
                                        if ('sent' == $group || 'draft' == $group || 'scheduled' == $group) {
                                            $_table_data[] = [
                                                'name'    => _l('mailbox_scheduled_at'),
                                                'th_attrs'=> ['class'=>'toggleable text-left', 'id'=>'th-mailbox-scheduled-at', 'style'=>'width: 85px; min-width: 75px; text-align: left;'],
                                            ];
                                        }
                                        $_table_data[] = [
                                            'name'    => _l('mailbox_date'),
                                            'th_attrs'=> ['class'=>'toggleable text-right', 'id'=>'th-mailbox-date', 'style'=>'width: 90px; min-width: 82px; max-width: 105px; text-align: right;'],
                                        ];
                                        foreach ($_table_data as $_t) {
                                            array_push($table_data, $_t);
                                        }
                                        $table_data = hooks()->apply_filters('mailbox_table_columns', $table_data);
                                        
                                        $mb_order_id = 'mailbox-' . $group;
                                        render_datatable($table_data, 'mailbox', [], [
                                            'data-last-order-identifier' => $mb_order_id,
                                            'data-default-order'         => get_table_last_order($mb_order_id),
                                        ]);
                                        ?>
                                    </div>
                                <?php } ?>                          
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Snooze Modal -->
<div class="modal fade" id="snooze_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><?php echo _l('mailbox_snooze_email'); ?></h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="snooze_datetime"><?php echo _l('mailbox_snooze_until'); ?> <span class="text-danger">*</span></label>
                    <input type="text" id="snooze_datetime" name="snooze_datetime" class="form-control" required />
                    <input type="hidden" id="snooze_email_id" name="snooze_email_id" />
                </div>
                <div class="form-group">
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setSnoozeTime(1)"><?php echo _l('mailbox_snooze_1hour'); ?></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setSnoozeTime(24)"><?php echo _l('mailbox_snooze_1day'); ?></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setSnoozeTime(168)"><?php echo _l('mailbox_snooze_1week'); ?></button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
                <button type="button" class="btn btn-primary" onclick="snooze_email()"><?php echo _l('mailbox_snooze'); ?></button>
            </div>
        </div>
    </div>
</div>

<?php init_tail(); ?>
<script>
// Fix Export dropdown positioning and z-index
jQuery(document).ready(function() {
    // Create a MutationObserver to watch for dropdown creation
    var observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            mutation.addedNodes.forEach(function(node) {
                if (node.nodeType === 1) { // Element node
                    var $node = jQuery(node);
                    
                    // Check if this is the dropdown or contains the dropdown
                    if ($node.hasClass('dt-button-collection') || $node.find('.dt-button-collection').length > 0) {
                        var $dropdown = $node.hasClass('dt-button-collection') ? $node : $node.find('.dt-button-collection');
                        
                        // Wait a tiny bit for DataTables to finish positioning
                        setTimeout(function() {
                            fixDropdownPosition($dropdown);
                        }, 50);
                    }
                }
            });
        });
    });
    
    // Start observing the body for added nodes
    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
    
    function fixDropdownPosition($dropdown) {
        // Find the Export button
        var $exportButton = jQuery('.buttons-collection').first();
        
        // Move dropdown to body to escape all stacking contexts
        if (!$dropdown.parent().is('body')) {
            $dropdown.appendTo('body');
        }
        
        // Force maximum z-index and fixed positioning
        $dropdown.css({
            'z-index': '2147483647',
            'position': 'fixed'
        });
        
        // Calculate position relative to Export button
        var buttonOffset = $exportButton.offset();
        var buttonHeight = $exportButton.outerHeight();
        var dropdownLeft = buttonOffset.left;
        var dropdownTop = buttonOffset.top + buttonHeight + 2;
        
        $dropdown.css({
            'left': dropdownLeft + 'px',
            'top': dropdownTop + 'px'
        });
        
        // Remove any max-height restrictions
        $dropdown.css({
            'max-height': 'none',
            'height': 'auto',
            'overflow': 'visible',
            'overflow-y': 'visible'
        });
        $dropdown.find('ul, ul.dropdown-menu').css({
            'max-height': 'none',
            'height': 'auto',
            'overflow': 'visible',
            'overflow-y': 'visible'
        });
        
        // Check if dropdown would go off-screen and reposition if needed
        var dropdownHeight = $dropdown.outerHeight();
        var dropdownTop = parseInt($dropdown.css('top'));
        var viewportHeight = jQuery(window).height();
        var spaceBelow = viewportHeight - dropdownTop;
        
        // If dropdown is cut off at bottom, reposition or make scrollable
        if (spaceBelow < dropdownHeight) {
            var spaceAbove = dropdownTop;
            
            if (spaceAbove >= dropdownHeight + 10) {
                // Position above the button
                var newTop = dropdownTop - dropdownHeight - 10;
                $dropdown.css({
                    'top': newTop + 'px'
                });
            } else {
                // Make scrollable if doesn't fit above or below
                var maxHeight = Math.max(Math.min(spaceBelow, spaceAbove) - 20, 150);
                $dropdown.css({
                    'max-height': maxHeight + 'px',
                    'overflow-y': 'auto',
                    'overflow-x': 'hidden'
                });
            }
        }
    }
    
    // DataTables debugging removed - contact support if issues persist
});
</script>

<!-- Mailbox Diagnostics Modal -->
<div class="modal fade" id="mailboxTestModal" tabindex="-1" role="dialog" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="mailboxTestModalTitle"><i class="fa fa-stethoscope"></i> Connection & Sync Diagnostics</h4>
            </div>
            <div class="modal-body">
                <div id="mailboxTestStatus" class="alert alert-info" style="font-weight: 500; font-size: 14px;">
                    <i class="fa fa-spinner fa-spin"></i> Initializing diagnostic test...
                </div>
                <div id="mailboxTestRecommendations" class="alert alert-warning" style="display:none; font-size: 13px;"></div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                    <label class="control-label bold" style="margin: 0;"><i class="fa fa-terminal"></i> Step-by-Step Diagnostic Log:</label>
                    <span id="diagnosticCopyFeedback" class="text-success" style="display:none; font-size: 12px;"><i class="fa fa-check"></i> Copied to clipboard!</span>
                </div>
                <pre id="mailboxTestLog" style="background: #111827; color: #4ade80; font-family: 'Consolas', 'Courier New', monospace; font-size: 12.5px; padding: 16px; border-radius: 6px; max-height: 420px; overflow-y: auto; white-space: pre-wrap; word-break: break-all; line-height: 1.5; border: 1px solid #374151;"></pre>
            </div>
            <div class="modal-footer" style="display: flex; justify-content: space-between; align-items: center;">
                <button type="button" class="btn btn-default" onclick="copyDiagnosticLog()">
                    <i class="fa fa-copy"></i> Copy Diagnostic Log
                </button>
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Attachment Lightbox Preview Modal -->
<div class="modal fade" id="mailboxAttachmentPreviewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document" style="max-width: 920px;">
        <div class="modal-content" style="border-radius: 10px; overflow: hidden;">
            <div class="modal-header" style="display:flex; align-items:center; justify-content:space-between; padding: 12px 18px; background: #0f172a; color: #fff;">
                <h4 class="modal-title" id="mbPreviewModalTitle" style="color:#fff; font-size:15px; font-weight:600; margin:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"></h4>
                <div style="display:flex; align-items:center; gap:8px;">
                    <a id="mbPreviewModalDownload" href="#" download class="btn btn-xs btn-primary"><i class="fa fa-download"></i> Download</a>
                    <a id="mbPreviewModalOpen" href="#" target="_blank" class="btn btn-xs btn-default"><i class="fa fa-external-link"></i> Open</a>
                    <button type="button" class="close" data-dismiss="modal" style="color:#fff; opacity:0.85; margin-left:6px;">&times;</button>
                </div>
            </div>
            <div class="modal-body" id="mbPreviewModalBody" style="background:#1e293b; padding:16px; text-align:center; min-height:240px; max-height:78vh; overflow:auto;"></div>
        </div>
    </div>
</div>
</body>
</html>