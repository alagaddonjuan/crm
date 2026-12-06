<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Migration: Add AI Assistant configuration options
 * Version: 2.1.8
 * 
 * Adds settings for AI smart replies, email drafting, and summarization
 * supporting Google Gemini and OpenAI for Q4I LTD.
 */
class Migration_Version_218 extends App_module_migration
{
    public function up()
    {
        add_option('mailbox_ai_enabled', 0);
        add_option('mailbox_ai_provider', 'gemini');
        add_option('mailbox_ai_api_key', '');
        add_option('mailbox_ai_model', 'gemini-1.5-flash');
        add_option('mailbox_ai_company_context', 'Q4I LTD is a professional international enterprise. Maintain high standards of professionalism, clarity, courtesy, and commercial acumen in all business communications.');
    }

    public function down()
    {
        delete_option('mailbox_ai_enabled');
        delete_option('mailbox_ai_provider');
        delete_option('mailbox_ai_api_key');
        delete_option('mailbox_ai_model');
        delete_option('mailbox_ai_company_context');
    }
}
