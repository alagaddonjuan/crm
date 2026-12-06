<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Migration: 1-Click AI Lead & Support Ticket Creation for Q4I LTD
 * Version: 2.2.0
 */
class Migration_Version_220 extends App_module_migration
{
    public function up()
    {
        $CI = &get_instance();

        // Ensure lead copy attachments default option
        add_option('mailbox_lead_copy_attachments_default', '1');
        add_option('mailbox_ticket_copy_attachments_default', '1');

        log_activity('Mailbox Module updated to version 2.2.0 (1-Click AI Lead & Support Ticket Creation)');
    }

    public function down()
    {
        $CI = &get_instance();
        delete_option('mailbox_lead_copy_attachments_default');
        delete_option('mailbox_ticket_copy_attachments_default');
    }
}
