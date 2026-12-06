<?php defined('BASEPATH') or exit('No direct script access allowed');
$q4StaffId = function_exists('get_staff_user_id') ? (int) get_staff_user_id() : 0;
$q4StaffName = function_exists('get_staff_full_name') ? get_staff_full_name($q4StaffId) : 'Team Member';
$q4IsAdmin = function_exists('is_admin') && is_admin();
?>
<style>
  #q4WhatsNewModal .modal-dialog {
    width: 94%;
    max-width: 780px;
    margin: 36px auto;
  }
  #q4WhatsNewModal .modal-content {
    border-radius: 14px;
    border: 1px solid rgba(30, 64, 175, 0.25);
    overflow: hidden;
    box-shadow: 0 24px 60px rgba(15, 23, 42, 0.35);
    background: #ffffff;
    color: #1e293b;
  }
  #q4WhatsNewModal .q4-wn-header {
    background: linear-gradient(135deg, #0f2957 0%, #1d4ed8 100%);
    color: #ffffff;
    padding: 22px 26px 18px;
    position: relative;
  }
  #q4WhatsNewModal .q4-wn-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255, 255, 255, 0.16);
    color: #e0f2fe;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.7px;
    padding: 4px 11px;
    border-radius: 999px;
    margin-bottom: 8px;
  }
  #q4WhatsNewModal .q4-wn-title {
    margin: 0 0 6px;
    font-size: 21px;
    font-weight: 700;
    color: #ffffff;
    line-height: 1.3;
  }
  #q4WhatsNewModal .q4-wn-subtitle {
    margin: 0;
    font-size: 13.5px;
    color: rgba(255, 255, 255, 0.88);
    line-height: 1.5;
  }
  #q4WhatsNewModal .q4-wn-close {
    position: absolute;
    top: 18px;
    right: 20px;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    border: none;
    background: rgba(255, 255, 255, 0.14);
    color: #ffffff;
    font-size: 16px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: background 0.18s ease;
  }
  #q4WhatsNewModal .q4-wn-close:hover {
    background: rgba(255, 255, 255, 0.28);
  }
  #q4WhatsNewModal .q4-wn-tabs {
    display: flex;
    background: #f1f5f9;
    border-bottom: 1px solid #e2e8f0;
    padding: 0 18px;
    gap: 6px;
    overflow-x: auto;
  }
  #q4WhatsNewModal .q4-wn-tab {
    border: none;
    background: transparent;
    color: #475569;
    font-size: 13.5px;
    font-weight: 600;
    padding: 13px 16px;
    border-bottom: 3px solid transparent;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
    transition: all 0.18s ease;
  }
  #q4WhatsNewModal .q4-wn-tab:hover {
    color: #1d4ed8;
  }
  #q4WhatsNewModal .q4-wn-tab.active {
    color: #1d4ed8;
    border-bottom-color: #1d4ed8;
    background: rgba(29, 78, 216, 0.05);
  }
  #q4WhatsNewModal .q4-wn-body {
    padding: 22px 26px;
    max-height: 62vh;
    overflow-y: auto;
  }
  #q4WhatsNewModal .q4-wn-pane {
    display: none;
  }
  #q4WhatsNewModal .q4-wn-pane.active {
    display: block;
  }
  #q4WhatsNewModal .q4-wn-lead {
    font-size: 14px;
    line-height: 1.6;
    color: #334155;
    background: #f8fafc;
    border-left: 4px solid #1d4ed8;
    padding: 12px 15px;
    border-radius: 0 8px 8px 0;
    margin-bottom: 18px;
  }
  #q4WhatsNewModal .q4-wn-section-heading {
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    color: #1d4ed8;
    margin: 18px 0 12px;
    display: flex;
    align-items: center;
    gap: 8px;
  }
  #q4WhatsNewModal .q4-wn-section-heading::after {
    content: "";
    flex: 1;
    height: 1px;
    background: #e2e8f0;
  }
  #q4WhatsNewModal .q4-wn-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
    gap: 12px;
    margin-bottom: 16px;
  }
  #q4WhatsNewModal .q4-wn-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 13px 15px;
    display: flex;
    gap: 12px;
    align-items: flex-start;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
  }
  #q4WhatsNewModal .q4-wn-card-icon {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: #eff6ff;
    color: #1d4ed8;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex-shrink: 0;
    margin-top: 2px;
  }
  #q4WhatsNewModal .q4-wn-card h5 {
    margin: 0 0 4px;
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
  }
  #q4WhatsNewModal .q4-wn-card p {
    margin: 0;
    font-size: 12.8px;
    line-height: 1.48;
    color: #475569;
  }
  #q4WhatsNewModal .q4-wn-steps {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px 18px;
    margin-bottom: 14px;
  }
  #q4WhatsNewModal .q4-wn-step {
    display: flex;
    gap: 11px;
    align-items: flex-start;
    padding: 7px 0;
    font-size: 13.2px;
    line-height: 1.5;
    color: #1e293b;
  }
  #q4WhatsNewModal .q4-wn-step + .q4-wn-step {
    border-top: 1px dashed #e2e8f0;
  }
  #q4WhatsNewModal .q4-wn-step-num {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: #1d4ed8;
    color: #ffffff;
    font-size: 11.5px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-top: 1px;
  }
  #q4WhatsNewModal .q4-wn-actions-row {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 14px;
  }
  #q4WhatsNewModal .q4-wn-action-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 15px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none !important;
    transition: all 0.18s ease;
    cursor: pointer;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #1e293b;
  }
  #q4WhatsNewModal .q4-wn-action-btn.primary {
    background: #1d4ed8;
    border-color: #1d4ed8;
    color: #ffffff;
  }
  #q4WhatsNewModal .q4-wn-action-btn.primary:hover {
    background: #1e40af;
    color: #ffffff;
  }
  #q4WhatsNewModal .q4-wn-action-btn:hover {
    border-color: #94a3b8;
    background: #f8fafc;
  }
  #q4WhatsNewModal .q4-wn-footer {
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    padding: 14px 26px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
  }
  #q4WhatsNewModal .q4-wn-brand {
    font-size: 12px;
    color: #64748b;
    display: flex;
    align-items: center;
    gap: 6px;
  }
  #q4WhatsNewModal .q4-wn-footer-btns {
    display: flex;
    align-items: center;
    gap: 8px;
  }
  /* Header quick pill button */
  #q4-whats-new-header-item {
    display: inline-flex !important;
    align-items: center !important;
    height: 58px !important;
    vertical-align: middle !important;
  }
  #q4-whats-new-header-item > a {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 6px;
    background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%) !important;
    color: #ffffff !important;
    height: 32px !important;
    min-height: 32px !important;
    max-height: 32px !important;
    padding: 0 12px !important;
    border-radius: 16px !important;
    font-size: 12px !important;
    font-weight: 600 !important;
    margin: 0 6px !important;
    line-height: 32px !important;
    white-space: nowrap !important;
    width: auto !important;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
  }
  #q4-whats-new-header-item > a:hover {
    background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%) !important;
    color: #ffffff !important;
  }
</style>

<div class="modal fade" id="q4WhatsNewModal" tabindex="-1" role="dialog" aria-labelledby="q4WhatsNewModalTitle">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="q4-wn-header">
        <button type="button" class="q4-wn-close" data-dismiss="modal" aria-label="Close">
          <i class="fa fa-times"></i>
        </button>
        <div class="q4-wn-badge">
          <i class="fa fa-bolt"></i> Official Q4I CRM Upgrade Guide
        </div>
        <h4 class="q4-wn-title" id="q4WhatsNewModalTitle">
          Welcome, <?= htmlspecialchars($q4StaffName, ENT_QUOTES, 'UTF-8'); ?>! Here Is What's New in Your CRM
        </h4>
        <p class="q4-wn-subtitle">
          Explore the new Corporate Email System, Q4 Chat &amp; Gemini AI Chatbot, and Hybrid Attendance tools built to make your daily work faster right inside the CRM.
        </p>
      </div>

      <div class="q4-wn-tabs" role="tablist">
        <button type="button" class="q4-wn-tab active" data-q4-tab="email">
          <i class="fa fa-envelope"></i> 1. Corporate Email (Mailbox)
        </button>
        <button type="button" class="q4-wn-tab" data-q4-tab="chat">
          <i class="fa fa-comments"></i> 2. Q4 Chat &amp; AI Chatbot
        </button>
        <button type="button" class="q4-wn-tab" data-q4-tab="attendance">
          <i class="fa fa-clock-o"></i> 3. Hybrid Roster &amp; Attendance
        </button>
      </div>

      <div class="q4-wn-body">
        <!-- TAB 1: CORPORATE EMAIL SYSTEM -->
        <div class="q4-wn-pane active" id="q4-wn-pane-email">
          <div class="q4-wn-lead">
            Our official corporate email system is now integrated directly into the CRM. You can now manage your inbox, send emails, access pre-approved company templates, and convert communications into CRM leads without leaving your dashboard.
          </div>

          <div class="q4-wn-section-heading"><i class="fa fa-star"></i> What Is New?</div>
          <div class="q4-wn-grid">
            <div class="q4-wn-card">
              <div class="q4-wn-card-icon"><i class="fa fa-inbox"></i></div>
              <div>
                <h5>1. CRM Mailbox</h5>
                <p>Send, receive, and reply to client emails directly inside the CRM without switching browser tabs.</p>
              </div>
            </div>
            <div class="q4-wn-card">
              <div class="q4-wn-card-icon"><i class="fa fa-id-card-o"></i></div>
              <div>
                <h5>2. Official Q4I Signature</h5>
                <p>Standardized corporate signature with company logo, name, title, contact bar, services GIF banner, and confidentiality notice.</p>
              </div>
            </div>
            <div class="q4-wn-card">
              <div class="q4-wn-card-icon"><i class="fa fa-file-text-o"></i></div>
              <div>
                <h5>3. Built-in Templates</h5>
                <p>Fast pre-written templates for Quotations, Inquiries, Audit Kick-offs, and Reports with auto-filled client names.</p>
              </div>
            </div>
            <div class="q4-wn-card">
              <div class="q4-wn-card-icon"><i class="fa fa-random"></i></div>
              <div>
                <h5>4. 1-Click Conversion</h5>
                <p>Convert any incoming email into a CRM Lead, Task, or Support Ticket with a single click.</p>
              </div>
            </div>
            <div class="q4-wn-card">
              <div class="q4-wn-card-icon"><i class="fa fa-magic"></i></div>
              <div>
                <h5>5. AI Summary</h5>
                <p>Get an instant 10-second AI summary on long client email threads.</p>
              </div>
            </div>
          </div>

          <div class="q4-wn-section-heading"><i class="fa fa-wrench"></i> How To Set It Up (One-Time Action — 2 Minutes)</div>
          <div class="q4-wn-steps">
            <div class="q4-wn-step">
              <span class="q4-wn-step-num">1</span>
              <div>Navigate to <strong>Mailbox &gt; Config</strong> tab in the left CRM sidebar.</div>
            </div>
            <div class="q4-wn-step">
              <span class="q4-wn-step-num">2</span>
              <div>In the <strong>"Email Password"</strong> field, enter your official <code>@q4iltd.com</code> email password, then click <strong>"Test IMAP Connection"</strong>.</div>
            </div>
            <div class="q4-wn-step">
              <span class="q4-wn-step-num">3</span>
              <div>Scroll down to <strong>Section 3 (Email Signature)</strong>, click <strong>"Generate Q4I Corporate Signature"</strong>, enter your <strong>Job Title</strong>, and click <strong>"Save Settings"</strong> at the bottom. Once saved, your official signature will automatically attach to all new emails and replies you send.</div>
            </div>
          </div>

          <div class="q4-wn-actions-row">
            <a href="<?= admin_url('mailbox'); ?>" class="q4-wn-action-btn primary">
              <i class="fa fa-envelope-open"></i> Open CRM Mailbox
            </a>
            <button type="button" class="q4-wn-action-btn" data-q4-next-tab="chat">
              Next: Q4 Chat &amp; AI Chatbot <i class="fa fa-arrow-right"></i>
            </button>
          </div>
        </div>

        <!-- TAB 2: Q4 CHAT & GEMINI AI CHATBOT -->
        <div class="q4-wn-pane" id="q4-wn-pane-chat">
          <div class="q4-wn-lead">
            Our real-time internal communication hub (<strong>Q4 Chat</strong>) and Google Gemini-powered <strong>AI Chatbot</strong> (built by Alaga Michael for Q4) are now live in the CRM. Message colleagues, create department groups, hop on instant voice/video calls, and manage live website inquiries directly from your screen.
          </div>

          <div class="q4-wn-section-heading"><i class="fa fa-star"></i> What Is New?</div>
          <div class="q4-wn-grid">
            <div class="q4-wn-card">
              <div class="q4-wn-card-icon"><i class="fa fa-commenting"></i></div>
              <div>
                <h5>1. 1-on-1 &amp; Client Messaging</h5>
                <p>Instant real-time chat with any staff member or client with "Seen" read receipts, typing indicators, @mentions, file sharing, and voice notes.</p>
              </div>
            </div>
            <div class="q4-wn-card">
              <div class="q4-wn-card-icon"><i class="fa fa-users"></i></div>
              <div>
                <h5>2. Department &amp; Project Groups</h5>
                <p>Create dedicated chat groups for your department or active projects using the <strong>Groups</strong> tab or the <strong>+</strong> button.</p>
              </div>
            </div>
            <div class="q4-wn-card">
              <div class="q4-wn-card-icon"><i class="fa fa-video-camera"></i></div>
              <div>
                <h5>3. Instant Audio &amp; Video Calls</h5>
                <p>Start a 1-on-1 voice or video call with any colleague right inside the chat window using the Phone and Camera icons.</p>
              </div>
            </div>
            <div class="q4-wn-card">
              <div class="q4-wn-card-icon"><i class="fa fa-ticket"></i></div>
              <div>
                <h5>4. 1-Click Ticket &amp; Task Creation</h5>
                <p>Turn any client or staff chat message into a CRM Support Ticket or Task directly from the conversation.</p>
              </div>
            </div>
            <div class="q4-wn-card">
              <div class="q4-wn-card-icon"><i class="fa fa-bolt"></i></div>
              <div>
                <h5>5. 24/7 Gemini AI Chatbot &amp; Live Handover</h5>
                <p>Trained on our websites &amp; documents to answer visitor questions 24/7, capture CRM leads, and hand over live chats when a customer requests a human agent.</p>
              </div>
            </div>
          </div>

          <div class="q4-wn-section-heading"><i class="fa fa-rocket"></i> How To Get Started (1 Minute)</div>
          <div class="q4-wn-steps">
            <div class="q4-wn-step">
              <span class="q4-wn-step-num">1</span>
              <div>In the left sidebar, click <strong>Q4 Chat &gt; Conversations</strong> (or use the floating chat bubble at the bottom-right of any CRM page).</div>
            </div>
            <div class="q4-wn-step">
              <span class="q4-wn-step-num">2</span>
              <div>Click the status badge under your name at the top-left to set your availability (<strong>Online, Away, Busy</strong>), and switch between <strong>Staff</strong>, <strong>Groups</strong>, and <strong>Clients</strong> tabs.</div>
            </div>
            <div class="q4-wn-step">
              <span class="q4-wn-step-num">3</span>
              <div>To create a team group, click the <strong>"+"</strong> icon at the top of the Q4 Chat panel, name your group, and select members.</div>
            </div>
            <div class="q4-wn-step">
              <span class="q4-wn-step-num">4</span>
              <div>For Support &amp; Sales teams: Open <strong>AI Chatbot &gt; Support</strong> in the left menu to monitor live website chats, take over conversations from the AI, and follow up on captured leads.</div>
            </div>
          </div>

          <div class="q4-wn-actions-row">
            <a href="<?= admin_url('prchat/Prchat_Controller/chat_full_view'); ?>" class="q4-wn-action-btn primary">
              <i class="fa fa-comments"></i> Open Q4 Chat
            </a>
            <?php if (staff_can('chatbot_support', PR_CHAT_MODULE_NAME) || staff_can('chatbot_manage', PR_CHAT_MODULE_NAME)) : ?>
              <a href="<?= admin_url('prchat/Chatbot_Admin/live_chat'); ?>" class="q4-wn-action-btn">
                <i class="fa fa-headphones"></i> Open AI Chatbot Support
              </a>
            <?php endif; ?>
            <button type="button" class="q4-wn-action-btn" data-q4-next-tab="attendance">
              Next: Hybrid Roster &amp; Attendance <i class="fa fa-arrow-right"></i>
            </button>
          </div>
        </div>

        <!-- TAB 3: HYBRID ROSTER & ATTENDANCE -->
        <div class="q4-wn-pane" id="q4-wn-pane-attendance">
          <div class="q4-wn-lead">
            Track your daily work hours and work-mode status seamlessly whether you are scheduled as <strong>Remote</strong> or <strong>On-Site</strong> right from the top navigation bar of the CRM.
          </div>

          <div class="q4-wn-section-heading"><i class="fa fa-star"></i> What Is New?</div>
          <div class="q4-wn-grid">
            <div class="q4-wn-card">
              <div class="q4-wn-card-icon"><i class="fa fa-play-circle"></i></div>
              <div>
                <h5>1. Top-Bar Clock In / Clock Out</h5>
                <p>Live shift timer and work-mode badge (Remote / Office) always visible in the top CRM navigation bar.</p>
              </div>
            </div>
            <div class="q4-wn-card">
              <div class="q4-wn-card-icon"><i class="fa fa-calendar-check-o"></i></div>
              <div>
                <h5>2. Hybrid Roster Visibility</h5>
                <p>Clear visibility into team schedules and who is working remotely or on-site each day.</p>
              </div>
            </div>
          </div>

          <div class="q4-wn-section-heading"><i class="fa fa-check-circle"></i> How To Use It Daily</div>
          <div class="q4-wn-steps">
            <div class="q4-wn-step">
              <span class="q4-wn-step-num">1</span>
              <div>When starting your workday, use the <strong>Attendance widget in the top header bar</strong> to Clock In according to your assigned roster (Remote or On-Site).</div>
            </div>
            <div class="q4-wn-step">
              <span class="q4-wn-step-num">2</span>
              <div>Your active work mode and elapsed shift timer will stay visible in the top bar while you work across the CRM.</div>
            </div>
            <div class="q4-wn-step">
              <span class="q4-wn-step-num">3</span>
              <div>When finishing for the day, click the red <strong>"Clock Out"</strong> button in the top bar to log your completed shift hours.</div>
            </div>
          </div>

          <p style="font-size: 12.5px; color: #64748b; margin: 12px 0 0;">
            <i class="fa fa-info-circle"></i> For assistance with any of these features, please reach out to the <strong>IT / Operations team</strong> via <strong>Q4 Chat</strong>.
          </p>
        </div>
      </div>

      <div class="q4-wn-footer">
        <div class="q4-wn-brand">
          <i class="fa fa-shield"></i> Built by <strong>Alaga Michael for Q4</strong>
        </div>
        <div class="q4-wn-footer-btns">
          <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">
            Remind Me Later
          </button>
          <button type="button" class="btn btn-primary btn-sm" id="q4WhatsNewDismissBtn" style="background:#1d4ed8;border-color:#1d4ed8;">
            <i class="fa fa-check"></i> Got It, Don't Show Automatically
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  (function() {
    function initQ4WhatsNew() {
      if (typeof window.jQuery === 'undefined') {
        return;
      }
      var $ = window.jQuery;
      var storageKey = 'q4_crm_whats_new_v2_seen_staff_<?= $q4StaffId; ?>';

      // Global helper so any button or menu item can open the modal
      window.openQ4WhatsNewModal = function(initialTab) {
        if (initialTab) {
          $('#q4WhatsNewModal .q4-wn-tab[data-q4-tab="' + initialTab + '"]').trigger('click');
        }
        $('#q4WhatsNewModal').modal('show');
      };

      // Tab switching inside modal
      $(document).on('click', '#q4WhatsNewModal .q4-wn-tab', function() {
        var tab = $(this).attr('data-q4-tab');
        $('#q4WhatsNewModal .q4-wn-tab').removeClass('active');
        $(this).addClass('active');
        $('#q4WhatsNewModal .q4-wn-pane').removeClass('active');
        $('#q4-wn-pane-' + tab).addClass('active');
      });

      // Next-tab buttons inside panes
      $(document).on('click', '#q4WhatsNewModal [data-q4-next-tab]', function() {
        var nextTab = $(this).attr('data-q4-next-tab');
        $('#q4WhatsNewModal .q4-wn-tab[data-q4-tab="' + nextTab + '"]').trigger('click');
      });

      // Dismiss permanently button
      $(document).on('click', '#q4WhatsNewDismissBtn', function() {
        try {
          localStorage.setItem(storageKey, '1');
        } catch (e) {}
        $('#q4WhatsNewModal').modal('hide');
      });

      // Inject "What's New" quick button in top CRM #header navbar so staff can open the guide anytime
      var $headerNav = $('#header ul.nav.navbar-nav.navbar-right');
      if ($headerNav.length && $('#q4-whats-new-header-item').length === 0) {
        var $pill = $(
          '<li id="q4-whats-new-header-item" data-toggle="tooltip" data-placement="bottom" title="View Q4I CRM What\'s New & Setup Guide">' +
            '<a href="#" onclick="window.openQ4WhatsNewModal(); return false;">' +
              '<i class="fa fa-bullhorn"></i> <span>What\'s New</span>' +
            '</a>' +
          '</li>'
        );
        $headerNav.prepend($pill);
      }

      // Bind sidebar menu item if clicked
      $(document).on('click', 'a[href*="#q4-whats-new"]', function(e) {
        e.preventDefault();
        window.openQ4WhatsNewModal();
      });

      // Auto-open once per staff member until they click "Got It, Don't Show Automatically"
      try {
        if (localStorage.getItem(storageKey) !== '1') {
          setTimeout(function() {
            if ($('.modal.in, .modal.show').length === 0) {
              $('#q4WhatsNewModal').modal('show');
            }
          }, 1200);
        }
      } catch (e) {}
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', initQ4WhatsNew);
    } else {
      initQ4WhatsNew();
    }
  })();
</script>

