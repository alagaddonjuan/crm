<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Migration: Add Q4I Corporate Branding, Signature Options, and Preloaded Business Templates
 * Version: 2.1.9
 */
class Migration_Version_219 extends App_module_migration
{
    public function up()
    {
        $CI = &get_instance();

        // 1. Add Q4I branding options
        add_option('mailbox_q4i_company_name', 'Q4I LTD');
        add_option('mailbox_q4i_website', 'https://www.q4iltd.com');
        add_option('mailbox_q4i_office_phone', '+44 (0) 20 8000 0000');
        add_option('mailbox_q4i_disclaimer', 'CONFIDENTIALITY NOTICE: This transmission is intended only for the use of the addressee and may contain confidential or legally privileged information. If you are not the intended recipient, any disclosure, copying, distribution or use of the contents is strictly prohibited. If you have received this transmission in error, please immediately notify the sender and delete this message from your system. Q4I LTD accepts no liability for any damage caused by viruses transmitted by this email.');

        // 2. Pre-load Q4I Business Email Templates
        $templates = [
            [
                'name'      => 'Q4I - Introduction & Service Overview',
                'slug'      => 'q4i-intro-service-overview',
                'subject'   => 'Introduction to Q4I LTD | Professional Quality, Inspection & Technical Solutions',
                'message'   => '<p>Dear {contact_name},</p><p>I hope this email finds you well.</p><p>I am reaching out on behalf of <strong>Q4I LTD</strong> to introduce our comprehensive range of quality assurance, technical inspection, and consulting services. We partner with organizations across industries to ensure rigorous compliance, risk reduction, and operational excellence.</p><p>Our core capabilities include:</p><ul><li>Quality Control & Vendor Audits</li><li>Technical Inspection & Verification Services</li><li>Compliance, Safety & Certification Support</li><li>Project Quality Management & Oversight</li></ul><p>We would welcome the opportunity to discuss how Q4I LTD can support your upcoming projects and operational objectives. Could we schedule a brief 10-minute introductory call this week?</p><p>Thank you for your time and consideration.</p><p>Kind regards,</p>',
                'plaintext' => 0,
                'active'    => 1,
                'type'      => 'mailbox',
                'language'  => 'english',
            ],
            [
                'name'      => 'Q4I - Quotation & Proposal Follow-up',
                'slug'      => 'q4i-quotation-followup',
                'subject'   => 'Follow-up: Q4I LTD Proposal & Commercial Quotation',
                'message'   => '<p>Dear {contact_name},</p><p>I hope you are having a productive week.</p><p>I am following up on the commercial proposal and quotation we recently provided for your review. We are keen to ensure all project specifications and scope details align with your expectations.</p><p>Should you have any questions, require adjustments to the scope of work, or wish to review the timeline, I would be delighted to assist.</p><p>Please let us know if you require any further information or when you would like to proceed with the next steps.</p><p>Best regards,</p>',
                'plaintext' => 0,
                'active'    => 1,
                'type'      => 'mailbox',
                'language'  => 'english',
            ],
            [
                'name'      => 'Q4I - Meeting & Technical Discovery Call Request',
                'slug'      => 'q4i-meeting-discovery-call',
                'subject'   => 'Meeting Request: Q4I LTD Discovery & Technical Consultation',
                'message'   => '<p>Dear {contact_name},</p><p>Thank you for your interest in Q4I LTD\'s services.</p><p>To ensure we fully understand your project requirements and can tailor our technical approach to your exact needs, I would like to propose a short discovery meeting (in person or via video conference).</p><p>Would any of the following time slots work for you?</p><ul><li>Option 1: [Day, Date] at [Time]</li><li>Option 2: [Day, Date] at [Time]</li></ul><p>If another time is more convenient, please feel free to suggest an alternative. Looking forward to our conversation.</p><p>Warm regards,</p>',
                'plaintext' => 0,
                'active'    => 1,
                'type'      => 'mailbox',
                'language'  => 'english',
            ],
            [
                'name'      => 'Q4I - Client Onboarding & Project Kick-Off',
                'slug'      => 'q4i-client-onboarding-kickoff',
                'subject'   => 'Welcome to Q4I LTD | Project Onboarding & Next Steps',
                'message'   => '<p>Dear {contact_name},</p><p>On behalf of the entire team at <strong>Q4I LTD</strong>, we are thrilled to welcome you as a valued client.</p><p>We are committed to delivering the highest level of quality, precision, and responsive service throughout our collaboration. To ensure a seamless start, here is an outline of our immediate next steps:</p><ul><li><strong>Project Coordination:</strong> Your designated project lead will reach out to confirm operational timelines and key milestones.</li><li><strong>Documentation & Requirements:</strong> Any required preliminary site or project documentation will be reviewed and logged.</li><li><strong>Communication Channels:</strong> You may reach our support and project desks directly through this email or via our CRM portal.</li></ul><p>Please feel free to reach out at any point if you have questions as we get underway.</p><p>Kind regards,</p>',
                'plaintext' => 0,
                'active'    => 1,
                'type'      => 'mailbox',
                'language'  => 'english',
            ],
            [
                'name'      => 'Q4I - Deliverables & Inspection Report Handover',
                'slug'      => 'q4i-inspection-report-handover',
                'subject'   => 'Deliverable Handover: Inspection & Quality Assurance Report - Q4I LTD',
                'message'   => '<p>Dear {contact_name},</p><p>Please find attached the completed technical documentation and inspection report for your recent project assessment, carried out by Q4I LTD.</p><p>Our inspection team has carefully reviewed all observations, compliance standards, and test findings as detailed in the attached report. A summary of key highlights and verification checkpoints has also been included for your immediate reference.</p><p>Please review the attached findings. If you require any clarification or a technical review walkthrough with our inspection team, please do not hesitate to contact us.</p><p>Sincerely,</p>',
                'plaintext' => 0,
                'active'    => 1,
                'type'      => 'mailbox',
                'language'  => 'english',
            ],
            [
                'name'      => 'Q4I - Courteous Invoice & Payment Reminder',
                'slug'      => 'q4i-invoice-payment-reminder',
                'subject'   => 'Statement of Account & Invoice Notice - Q4I LTD',
                'message'   => '<p>Dear {contact_name},</p><p>I hope this email finds you well.</p><p>This is a polite reminder regarding invoice <strong>{invoice_number}</strong> issued for services rendered by Q4I LTD, which is currently due for payment.</p><p>If payment has already been initiated, please disregard this notice with our sincere thanks. If you require another copy of the invoice, updated payment details, or have any billing inquiries, please let us know and we will assist promptly.</p><p>We greatly appreciate your continued partnership and timely cooperation.</p><p>Best regards,</p>',
                'plaintext' => 0,
                'active'    => 1,
                'type'      => 'mailbox',
                'language'  => 'english',
            ],
        ];

        foreach ($templates as $tmpl) {
            $existing = $CI->db->where('slug', $tmpl['slug'])->where('type', 'mailbox')->get(db_prefix() . 'emailtemplates')->row();
            if (!$existing) {
                $CI->db->insert(db_prefix() . 'emailtemplates', $tmpl);
            }
        }
    }

    public function down()
    {
        $CI = &get_instance();
        delete_option('mailbox_q4i_company_name');
        delete_option('mailbox_q4i_website');
        delete_option('mailbox_q4i_office_phone');
        delete_option('mailbox_q4i_disclaimer');

        $slugs = [
            'q4i-intro-service-overview',
            'q4i-quotation-followup',
            'q4i-meeting-discovery-call',
            'q4i-client-onboarding-kickoff',
            'q4i-inspection-report-handover',
            'q4i-invoice-payment-reminder',
        ];

        foreach ($slugs as $slug) {
            $CI->db->where('slug', $slug)->where('type', 'mailbox')->delete(db_prefix() . 'emailtemplates');
        }
    }
}
