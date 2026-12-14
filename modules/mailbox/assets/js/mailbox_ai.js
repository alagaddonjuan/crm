/**
 * Q4I LTD AI Assistant for Mailbox Module
 * Smart Replies, Email Drafting, and Thread Summarization
 */

(function($) {
    'use strict';

    window.mailboxAi = {
        /**
         * Insert content into TinyMCE while preserving user signature
         */
        insertPreservingSignature: function(editorId, newHtml, targetSelector) {
            if (targetSelector) {
                var $target = $(targetSelector);
                if ($target.length && $target.is('[contenteditable="true"]')) {
                    $target.html(newHtml).focus();
                    return;
                }
            }

            var editor = (typeof tinymce !== 'undefined') ? tinymce.get(editorId) : null;
            var staffSig = (typeof mailboxStaffSignature !== 'undefined' && mailboxStaffSignature) ? mailboxStaffSignature : ((window.mailboxConfig && window.mailboxConfig.staffSignature) ? window.mailboxConfig.staffSignature : '');
            if (!editor) {
                // Fallback to textarea
                var textarea = $('#' + editorId);
                if (textarea.length) {
                    textarea.val(newHtml + "\n\n" + textarea.val());
                }
                return;
            }

            var currentContent = editor.getContent();
            var sigIdx = currentContent.indexOf('<div class="mailbox-sig-wrap"');
            var quoteIndex = currentContent.indexOf('---');
            if (sigIdx !== -1) {
                editor.setContent(newHtml + currentContent.substring(sigIdx));
            } else if (quoteIndex !== -1) {
                editor.setContent(newHtml + '<br><br>' + currentContent.substring(quoteIndex));
            } else if (staffSig) {
                editor.setContent(newHtml + '<div class="mailbox-sig-wrap">' + staffSig + '</div>');
            } else {
                editor.setContent(newHtml);
            }
        },

        /**
         * Open AI Reply Dialog
         */
        openReplyModal: function(emailId, type, targetSelector) {
            $('#mailbox-ai-reply-modal').remove();

            var modalHtml = `
            <div class="modal fade" id="mailbox-ai-reply-modal" tabindex="-1" role="dialog">
                <div class="modal-dialog" role="document">
                    <div class="modal-content" style="border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
                        <div class="modal-header" style="background: linear-gradient(135deg, #0288d1, #005b9f); color: #fff; border-top-left-radius: 8px; border-top-right-radius: 8px;">
                            <button type="button" class="close" data-dismiss="modal" style="color: #fff; opacity: 0.8;">&times;</button>
                            <h4 class="modal-title" style="color: #fff; font-weight: 600;">
                                <i class="fa fa-magic"></i> Q4I AI Smart Reply
                            </h4>
                        </div>
                        <div class="modal-body" style="padding: 20px;">
                            <div class="form-group">
                                <label class="control-label" style="font-weight: 600;">Select Tone</label>
                                <select id="ai-reply-tone" class="form-control">
                                    <option value="professional" selected>Professional & Polished</option>
                                    <option value="friendly">Friendly & Approachable</option>
                                    <option value="concise">Concise & Direct (Brief)</option>
                                    <option value="detailed">Comprehensive & Detailed</option>
                                    <option value="urgent">Urgent Follow-up</option>
                                    <option value="formal">Executive Formal</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="control-label" style="font-weight: 600;">Custom Instructions or Key Points (Optional)</label>
                                <textarea id="ai-reply-instructions" class="form-control" rows="3" placeholder="E.g., Confirm meeting for Friday at 3pm, decline the discount, or attach the Q4I LTD brochure."></textarea>
                                <small class="text-muted">Leave empty for an automatic intelligent response based on the email.</small>
                            </div>
                            <div id="ai-reply-loading" style="display:none; text-align: center; padding: 15px;">
                                <i class="fa fa-spinner fa-spin fa-2x text-info"></i>
                                <p style="margin-top: 10px; font-weight: 500;" class="text-info">Drafting response with Q4I AI Assistant...</p>
                            </div>
                            <div id="ai-reply-preview-container" style="display:none; margin-top: 15px;">
                                <label style="font-weight: 600;">Generated Draft Preview:</label>
                                <div id="ai-reply-preview" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; max-height: 200px; overflow-y: auto;"></div>
                            </div>
                        </div>
                        <div class="modal-footer" style="background: #f8fafc;">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-info" id="btn-ai-generate-reply">
                                <i class="fa fa-magic"></i> Generate Draft
                            </button>
                            <button type="button" class="btn btn-success" id="btn-ai-insert-reply" style="display:none;">
                                <i class="fa fa-check"></i> Insert into Reply
                            </button>
                        </div>
                    </div>
                </div>
            </div>`;

            $('body').append(modalHtml);
            var modal = $('#mailbox-ai-reply-modal');
            modal.modal('show');

            var generatedHtml = '';

            $('#btn-ai-generate-reply').on('click', function() {
                var tone = $('#ai-reply-tone').val();
                var instructions = $('#ai-reply-instructions').val();
                var btn = $(this);

                btn.prop('disabled', true);
                $('#ai-reply-loading').slideDown();
                $('#ai-reply-preview-container').slideUp();
                $('#btn-ai-insert-reply').hide();

                $.post(admin_url + 'mailbox/ai_generate_reply', {
                    email_id: emailId,
                    type: type,
                    tone: tone,
                    instructions: instructions
                }, function(res) {
                    btn.prop('disabled', false);
                    $('#ai-reply-loading').slideUp();

                    try {
                        var data = typeof res === 'object' ? res : JSON.parse(res);
                        if (data.success && data.reply_html) {
                            generatedHtml = data.reply_html;
                            $('#ai-reply-preview').html(generatedHtml);
                            $('#ai-reply-preview-container').slideDown();
                            $('#btn-ai-insert-reply').show();
                            alert_float('success', 'AI draft generated successfully!');
                        } else {
                            alert_float('danger', data.message || 'Failed to generate draft.');
                        }
                    } catch(e) {
                        alert_float('danger', 'Error processing AI response.');
                    }
                }).fail(function() {
                    btn.prop('disabled', false);
                    $('#ai-reply-loading').slideUp();
                    alert_float('danger', 'Network error while contacting AI service.');
                });
            });

            $('#btn-ai-insert-reply').on('click', function() {
                if (generatedHtml) {
                    mailboxAi.insertPreservingSignature('body', generatedHtml, targetSelector);
                    modal.modal('hide');
                    alert_float('success', 'AI response inserted into email editor.');
                }
            });
        },

        /**
         * Open AI Compose / Draft Modal
         */
        openDraftModal: function() {
            $('#mailbox-ai-draft-modal').remove();

            var modalHtml = `
            <div class="modal fade" id="mailbox-ai-draft-modal" tabindex="-1" role="dialog">
                <div class="modal-dialog" role="document">
                    <div class="modal-content" style="border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
                        <div class="modal-header" style="background: linear-gradient(135deg, #0288d1, #005b9f); color: #fff; border-top-left-radius: 8px; border-top-right-radius: 8px;">
                            <button type="button" class="close" data-dismiss="modal" style="color: #fff; opacity: 0.8;">&times;</button>
                            <h4 class="modal-title" style="color: #fff; font-weight: 600;">
                                <i class="fa fa-pencil-square-o"></i> Q4I AI Email Drafter
                            </h4>
                        </div>
                        <div class="modal-body" style="padding: 20px;">
                            <div class="form-group">
                                <label class="control-label" style="font-weight: 600;">What is this email about? <span class="text-danger">*</span></label>
                                <textarea id="ai-draft-topic" class="form-control" rows="3" placeholder="E.g., Write an introductory email to Apex Industries introducing Q4I LTD quality inspection services and proposing a brief discovery call next week."></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="control-label" style="font-weight: 600;">Tone</label>
                                        <select id="ai-draft-tone" class="form-control">
                                            <option value="professional" selected>Professional & Polished</option>
                                            <option value="friendly">Friendly & Engaging</option>
                                            <option value="concise">Concise & Direct</option>
                                            <option value="detailed">Comprehensive & Detailed</option>
                                            <option value="urgent">Urgent / Priority Follow-up</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="control-label" style="font-weight: 600;">Recipient Name / Company (Optional)</label>
                                        <input type="text" id="ai-draft-recipient" class="form-control" placeholder="E.g. Mr. John Smith / Apex Corp">
                                    </div>
                                </div>
                            </div>
                            <div id="ai-draft-loading" style="display:none; text-align: center; padding: 15px;">
                                <i class="fa fa-spinner fa-spin fa-2x text-info"></i>
                                <p style="margin-top: 10px; font-weight: 500;" class="text-info">Creating draft with Q4I AI...</p>
                            </div>
                            <div id="ai-draft-preview-container" style="display:none; margin-top: 15px;">
                                <div class="form-group">
                                    <label style="font-weight: 600;">Generated Subject:</label>
                                    <input type="text" id="ai-draft-subject-preview" class="form-control" readonly style="background: #fff; font-weight: 600;">
                                </div>
                                <label style="font-weight: 600;">Generated Body Preview:</label>
                                <div id="ai-draft-body-preview" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; max-height: 200px; overflow-y: auto;"></div>
                            </div>
                        </div>
                        <div class="modal-footer" style="background: #f8fafc;">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-info" id="btn-ai-generate-draft">
                                <i class="fa fa-magic"></i> Generate Email
                            </button>
                            <button type="button" class="btn btn-success" id="btn-ai-insert-draft" style="display:none;">
                                <i class="fa fa-check"></i> Use this Draft
                            </button>
                        </div>
                    </div>
                </div>
            </div>`;

            $('body').append(modalHtml);
            var modal = $('#mailbox-ai-draft-modal');
            modal.modal('show');

            var generatedSubject = '';
            var generatedBody = '';

            $('#btn-ai-generate-draft').on('click', function() {
                var topic = $('#ai-draft-topic').val();
                var tone = $('#ai-draft-tone').val();
                var recipient = $('#ai-draft-recipient').val();
                var btn = $(this);

                if (!topic) {
                    alert_float('warning', 'Please provide a topic or prompt for the email.');
                    return;
                }

                btn.prop('disabled', true);
                $('#ai-draft-loading').slideDown();
                $('#ai-draft-preview-container').slideUp();
                $('#btn-ai-insert-draft').hide();

                $.post(admin_url + 'mailbox/ai_draft_email', {
                    topic: topic,
                    tone: tone,
                    recipient: recipient
                }, function(res) {
                    btn.prop('disabled', false);
                    $('#ai-draft-loading').slideUp();

                    try {
                        var data = typeof res === 'object' ? res : JSON.parse(res);
                        if (data.success && data.body_html) {
                            generatedSubject = data.subject || '';
                            generatedBody = data.body_html;
                            $('#ai-draft-subject-preview').val(generatedSubject);
                            $('#ai-draft-body-preview').html(generatedBody);
                            $('#ai-draft-preview-container').slideDown();
                            $('#btn-ai-insert-draft').show();
                            alert_float('success', 'Email generated successfully!');
                        } else {
                            alert_float('danger', data.message || 'Failed to draft email.');
                        }
                    } catch(e) {
                        alert_float('danger', 'Error processing AI response.');
                    }
                }).fail(function() {
                    btn.prop('disabled', false);
                    $('#ai-draft-loading').slideUp();
                    alert_float('danger', 'Network error while contacting AI service.');
                });
            });

            $('#btn-ai-insert-draft').on('click', function() {
                if (generatedSubject) {
                    $('#mailbox-compose-form [name="subject"]').val(generatedSubject);
                }
                if (generatedBody) {
                    var editor = (typeof tinymce !== 'undefined') ? tinymce.get('body') : null;
                    var staffSig = (typeof mailboxStaffSignature !== 'undefined' && mailboxStaffSignature) ? mailboxStaffSignature : ((window.mailboxConfig && window.mailboxConfig.staffSignature) ? window.mailboxConfig.staffSignature : '');
                    if (editor) {
                        if (staffSig) {
                            editor.setContent(generatedBody + '<div class="mailbox-sig-wrap">' + staffSig + '</div>');
                        } else {
                            editor.setContent(generatedBody);
                        }
                    } else {
                        var bodyInput = $('#mailbox-compose-form [name="body"], #body');
                        if (staffSig) {
                            bodyInput.val(generatedBody + "\n\n" + staffSig);
                        } else {
                            bodyInput.val(generatedBody);
                        }
                    }
                    modal.modal('hide');
                    alert_float('success', 'Subject and Body inserted into composer.');
                }
            });
        },

        /**
         * Fetch and display AI Summary of an email
         */
        summarizeEmail: function(emailId, type, containerSelector) {
            var container = $(containerSelector || '#ai-summary-container');
            if (!container.length) return;

            container.html(`
                <div class="alert alert-info" style="background-color: #f0f9ff; border-color: #b9e6fe; color: #026aa7; padding: 15px; border-radius: 6px;">
                    <i class="fa fa-spinner fa-spin"></i> <strong>Q4I AI Assistant</strong> is analyzing this email thread...
                </div>
            `).show();

            $.post(admin_url + 'mailbox/ai_summarize', {
                email_id: emailId,
                type: type
            }, function(res) {
                try {
                    var data = typeof res === 'object' ? res : JSON.parse(res);
                    if (data.success) {
                        var urgencyClass = data.urgency === 'High' || data.urgency === 'Critical' ? 'label-danger' : (data.urgency === 'Medium' ? 'label-warning' : 'label-info');
                        var sentimentClass = data.sentiment === 'Positive' ? 'label-success' : (data.sentiment === 'Concern / Complaint' ? 'label-danger' : 'label-default');

                        var keyPointsHtml = '';
                        if (data.key_points && data.key_points.length) {
                            keyPointsHtml = '<div style="margin-top: 10px;"><strong>Key Points:</strong><ul style="margin-top: 4px; padding-left: 20px;">';
                            $.each(data.key_points, function(i, pt) {
                                keyPointsHtml += '<li>' + pt + '</li>';
                            });
                            keyPointsHtml += '</ul></div>';
                        }

                        var actionItemsHtml = '';
                        if (data.action_items && data.action_items.length) {
                            actionItemsHtml = '<div style="margin-top: 8px;"><strong>Action Items:</strong><ul style="margin-top: 4px; padding-left: 20px;">';
                            $.each(data.action_items, function(i, ai) {
                                actionItemsHtml += '<li>' + ai + '</li>';
                            });
                            actionItemsHtml += '</ul></div>';
                        }

                        var summaryCard = `
                        <div class="panel panel-default" style="border: 1px solid #bae6fd; background: #f0f9ff; border-radius: 6px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.04);">
                            <div class="panel-heading" style="background: transparent; border-bottom: 1px solid #e0f2fe; padding: 10px 15px; display: flex; justify-content: space-between; align-items: center;">
                                <span style="font-weight: 600; color: #0369a1;">
                                    <i class="fa fa-magic"></i> Q4I AI Executive Summary
                                </span>
                                <div>
                                    <span class="label ${sentimentClass}" style="margin-right: 5px;">Sentiment: ${data.sentiment || 'Neutral'}</span>
                                    <span class="label ${urgencyClass}">Urgency: ${data.urgency || 'Normal'}</span>
                                </div>
                            </div>
                            <div class="panel-body" style="padding: 15px; color: #334155; font-size: 13px;">
                                <p style="margin-bottom: 8px; font-weight: 500;">${data.summary}</p>
                                ${keyPointsHtml}
                                ${actionItemsHtml}
                            </div>
                        </div>`;

                        container.html(summaryCard);
                    } else {
                        container.html('<div class="alert alert-warning"><i class="fa fa-exclamation-circle"></i> ' + (data.message || 'Could not generate summary.') + '</div>');
                    }
                } catch(e) {
                    container.html('<div class="alert alert-danger"><i class="fa fa-times-circle"></i> Error displaying AI summary.</div>');
                }
            }).fail(function() {
                container.html('<div class="alert alert-danger"><i class="fa fa-times-circle"></i> Failed to communicate with AI service.</div>');
            });
        },

        /**
         * Open AI Convert to Lead Modal
         */
        openConvertLeadModal: function(emailId, type) {
            $('#mailbox-convert-lead-modal').remove();

            var modalHtml = `
            <div class="modal fade" id="mailbox-convert-lead-modal" tabindex="-1" role="dialog">
                <div class="modal-dialog modal-lg" role="document">
                    <div class="modal-content" style="border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
                        <div class="modal-header" style="background: linear-gradient(135deg, #10b981, #059669); color: #fff; border-top-left-radius: 8px; border-top-right-radius: 8px;">
                            <button type="button" class="close" data-dismiss="modal" style="color: #fff; opacity: 0.8;">&times;</button>
                            <h4 class="modal-title" style="color: #fff; font-weight: 600;">
                                <i class="fa fa-user-plus"></i> Convert Email to Perfex CRM Lead (AI Powered)
                            </h4>
                        </div>
                        <div class="modal-body" style="padding: 22px;">
                            <div id="ai-lead-loading" style="text-align: center; padding: 35px 20px;">
                                <i class="fa fa-spinner fa-spin fa-3x fa-fw" style="color: #10b981;"></i>
                                <h5 style="margin-top: 15px; font-weight: 600; color: #047857;">AI is analyzing email and extracting prospect intelligence...</h5>
                                <p class="text-muted" style="font-size: 13px;">Extracting contact person, company, phone, service requirements, and project scope.</p>
                            </div>

                            <form id="mailbox-convert-lead-form" style="display: none;">
                                <input type="hidden" name="mailbox_id" value="${emailId}">
                                <input type="hidden" name="type" value="${type || 'inbox'}">

                                <div class="alert alert-info" id="ai-lead-badge-info" style="display: none; background: #ecfdf5; border-color: #a7f3d0; color: #065f46; font-size: 13px;">
                                    <i class="fa fa-magic"></i> <strong>AI Extraction Active:</strong> Contact details, company information, and requirements summary were automatically extracted from the email. Review and adjust any fields before saving.
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Lead / Contact Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="name" id="lead-name" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Company / Organization</label>
                                            <input type="text" class="form-control" name="company" id="lead-company">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Primary Email Address <span class="text-danger">*</span></label>
                                            <input type="email" class="form-control" name="email" id="lead-email" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Phone Number</label>
                                            <input type="text" class="form-control" name="phonenumber" id="lead-phone">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Job Title / Position</label>
                                            <input type="text" class="form-control" name="title" id="lead-title" placeholder="e.g. Quality Manager">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Website</label>
                                            <input type="text" class="form-control" name="website" id="lead-website" placeholder="https://...">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Estimated Value</label>
                                            <input type="number" step="any" class="form-control" name="lead_value" id="lead-value" placeholder="Budget / Quote Amount">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Lead Status</label>
                                            <select class="form-control" name="status" id="lead-status"></select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Lead Source</label>
                                            <select class="form-control" name="source" id="lead-source"></select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Assigned Staff</label>
                                            <select class="form-control" name="assigned" id="lead-assigned"></select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">City</label>
                                            <input type="text" class="form-control" name="city" id="lead-city">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Country</label>
                                            <select class="form-control" name="country" id="lead-country">
                                                <option value="0">-- Select Country --</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Address</label>
                                            <input type="text" class="form-control" name="address" id="lead-address">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="control-label" style="font-weight: 600;">Inquiry Summary / Project Scope</label>
                                    <textarea class="form-control" name="description" id="lead-description" rows="4"></textarea>
                                </div>

                                <div class="form-group" id="lead-attachments-wrapper" style="display: none; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 15px;">
                                    <div class="checkbox checkbox-primary" style="margin: 0;">
                                        <input type="checkbox" name="copy_attachments" id="lead-copy-attachments" value="1" checked>
                                        <label for="lead-copy-attachments" style="font-weight: 500;">
                                            <i class="fa fa-paperclip"></i> Copy email attachments (<span id="lead-attachment-count">0</span> files) into new Lead's files
                                        </label>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer" style="border-top: 1px solid #e2e8f0;">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-success" id="btn-submit-convert-lead" style="display: none; background: linear-gradient(135deg, #10b981, #059669); border: none; font-weight: 500;">
                                <i class="fa fa-check"></i> Create CRM Lead
                            </button>
                        </div>
                    </div>
                </div>
            </div>`;

            $('body').append(modalHtml);
            var modal = $('#mailbox-convert-lead-modal');
            modal.modal('show');

            $.post(admin_url + 'mailbox/ai_extract_lead', {
                email_id: emailId,
                type: type
            }, function(res) {
                $('#ai-lead-loading').hide();

                try {
                    var data = typeof res === 'object' ? res : JSON.parse(res);
                    if (data.success && data.data) {
                        var d = data.data;
                        $('#lead-name').val(d.name || '');
                        $('#lead-company').val(d.company || '');
                        $('#lead-email').val(d.email || '');
                        $('#lead-phone').val(d.phonenumber || '');
                        $('#lead-title').val(d.title || '');
                        $('#lead-website').val(d.website || '');
                        $('#lead-value').val(d.lead_value || '');
                        $('#lead-city').val(d.city || '');
                        $('#lead-address').val(d.address || '');
                        $('#lead-description').val(d.description || '');

                        if (d.ai_extracted) {
                            $('#ai-lead-badge-info').show();
                        }

                        // Populate statuses
                        var statusSelect = $('#lead-status').empty();
                        if (data.statuses && data.statuses.length) {
                            $.each(data.statuses, function(i, s) {
                                statusSelect.append($('<option>', { value: s.id, text: s.name }));
                            });
                        }

                        // Populate sources
                        var sourceSelect = $('#lead-source').empty();
                        var emailSourceFound = false;
                        if (data.sources && data.sources.length) {
                            $.each(data.sources, function(i, s) {
                                var opt = $('<option>', { value: s.id, text: s.name });
                                if (s.name.toLowerCase().indexOf('email') !== -1) {
                                    opt.prop('selected', true);
                                    emailSourceFound = true;
                                }
                                sourceSelect.append(opt);
                            });
                        }

                        // Populate staff
                        var staffSelect = $('#lead-assigned').empty();
                        var currentStaff = (window.mailboxConfig && window.mailboxConfig.staffId) ? window.mailboxConfig.staffId : '';
                        if (data.staff && data.staff.length) {
                            $.each(data.staff, function(i, st) {
                                var opt = $('<option>', { value: st.staffid, text: st.firstname + ' ' + st.lastname });
                                if (st.staffid == currentStaff) {
                                    opt.prop('selected', true);
                                }
                                staffSelect.append(opt);
                            });
                        }

                        // Populate countries
                        var countrySelect = $('#lead-country');
                        if (data.countries && data.countries.length) {
                            $.each(data.countries, function(i, c) {
                                countrySelect.append($('<option>', { value: c.country_id, text: c.short_name }));
                            });
                        }

                        if (data.has_attachments) {
                            $('#lead-attachment-count').text(data.attachment_count);
                            $('#lead-attachments-wrapper').show();
                        }

                        $('#mailbox-convert-lead-form').show();
                        $('#btn-submit-convert-lead').show();
                    } else {
                        alert_float('danger', data.message || 'Failed to extract lead details.');
                    }
                } catch(e) {
                    alert_float('danger', 'Error processing lead extraction response.');
                }
            }).fail(function() {
                $('#ai-lead-loading').html('<div class="alert alert-danger"><i class="fa fa-times-circle"></i> Failed to communicate with server.</div>');
            });

            $('#btn-submit-convert-lead').on('click', function() {
                var form = $('#mailbox-convert-lead-form');
                if (!form[0].checkValidity()) {
                    form[0].reportValidity();
                    return;
                }

                var btn = $(this);
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Creating Lead...');

                $.post(admin_url + 'mailbox/create_lead_from_email', form.serialize(), function(res) {
                    btn.prop('disabled', false).html('<i class="fa fa-check"></i> Create CRM Lead');
                    try {
                        var data = typeof res === 'object' ? res : JSON.parse(res);
                        if (data.success) {
                            modal.modal('hide');
                            alert_float('success', data.message || 'Lead created successfully!');
                            if (data.lead_url) {
                                setTimeout(function() {
                                    if (confirm('Lead #' + data.lead_id + ' was created! Would you like to open it now?')) {
                                        window.open(data.lead_url, '_blank');
                                    }
                                }, 300);
                            }
                        } else {
                            alert_float('danger', data.message || 'Failed to create lead.');
                        }
                    } catch(e) {
                        alert_float('danger', 'Error processing lead response.');
                    }
                }).fail(function() {
                    btn.prop('disabled', false).html('<i class="fa fa-check"></i> Create CRM Lead');
                    alert_float('danger', 'Network error while creating lead.');
                });
            });
        },

        /**
         * Open AI Convert to Ticket Modal
         */
        openConvertTicketModal: function(emailId, type) {
            $('#mailbox-convert-ticket-modal').remove();

            var modalHtml = `
            <div class="modal fade" id="mailbox-convert-ticket-modal" tabindex="-1" role="dialog">
                <div class="modal-dialog modal-lg" role="document">
                    <div class="modal-content" style="border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
                        <div class="modal-header" style="background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff; border-top-left-radius: 8px; border-top-right-radius: 8px;">
                            <button type="button" class="close" data-dismiss="modal" style="color: #fff; opacity: 0.8;">&times;</button>
                            <h4 class="modal-title" style="color: #fff; font-weight: 600;">
                                <i class="fa fa-ticket"></i> Convert Email to Support Ticket (AI Powered)
                            </h4>
                        </div>
                        <div class="modal-body" style="padding: 22px;">
                            <div id="ai-ticket-loading" style="text-align: center; padding: 35px 20px;">
                                <i class="fa fa-spinner fa-spin fa-3x fa-fw" style="color: #f59e0b;"></i>
                                <h5 style="margin-top: 15px; font-weight: 600; color: #b45309;">AI is analyzing client request & ticket parameters...</h5>
                                <p class="text-muted" style="font-size: 13px;">Classifying issue, matching customer contact, and preparing support ticket.</p>
                            </div>

                            <form id="mailbox-convert-ticket-form" style="display: none;">
                                <input type="hidden" name="mailbox_id" value="${emailId}">
                                <input type="hidden" name="type" value="${type || 'inbox'}">
                                <input type="hidden" name="userid" id="ticket-userid" value="0">
                                <input type="hidden" name="contactid" id="ticket-contactid" value="0">

                                <div class="alert alert-success" id="ticket-matched-contact-badge" style="display: none; background: #ecfdf5; border-color: #a7f3d0; color: #065f46; font-size: 13px;">
                                    <i class="fa fa-check-circle"></i> <strong>Matched Registered Client:</strong> <span id="ticket-matched-name"></span>
                                </div>

                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Ticket Subject <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="subject" id="ticket-subject" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Department <span class="text-danger">*</span></label>
                                            <select class="form-control" name="department" id="ticket-department" required></select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Priority <span class="text-danger">*</span></label>
                                            <select class="form-control" name="priority" id="ticket-priority" required></select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Service (Optional)</label>
                                            <select class="form-control" name="service" id="ticket-service">
                                                <option value="">-- None --</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Submitter Name</label>
                                            <input type="text" class="form-control" name="name" id="ticket-name">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Submitter Email <span class="text-danger">*</span></label>
                                            <input type="email" class="form-control" name="email" id="ticket-email" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="control-label" style="font-weight: 600;">Assign to Staff</label>
                                            <select class="form-control" name="assigned" id="ticket-assigned"></select>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="control-label" style="font-weight: 600;">Ticket Message / Issue Details <span class="text-danger">*</span></label>
                                    <textarea class="form-control" name="message" id="ticket-message" rows="5" required></textarea>
                                </div>

                                <div class="form-group" id="ticket-attachments-wrapper" style="display: none; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 15px;">
                                    <div class="checkbox checkbox-primary" style="margin: 0;">
                                        <input type="checkbox" name="copy_attachments" id="ticket-copy-attachments" value="1" checked>
                                        <label for="ticket-copy-attachments" style="font-weight: 500;">
                                            <i class="fa fa-paperclip"></i> Copy email attachments (<span id="ticket-attachment-count">0</span> files) into Support Ticket
                                        </label>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer" style="border-top: 1px solid #e2e8f0;">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-warning" id="btn-submit-convert-ticket" style="display: none; background: linear-gradient(135deg, #f59e0b, #d97706); border: none; font-weight: 500; color: #fff;">
                                <i class="fa fa-ticket"></i> Create Support Ticket
                            </button>
                        </div>
                    </div>
                </div>
            </div>`;

            $('body').append(modalHtml);
            var modal = $('#mailbox-convert-ticket-modal');
            modal.modal('show');

            $.post(admin_url + 'mailbox/ai_extract_ticket', {
                email_id: emailId,
                type: type
            }, function(res) {
                $('#ai-ticket-loading').hide();

                try {
                    var data = typeof res === 'object' ? res : JSON.parse(res);
                    if (data.success && data.data) {
                        var d = data.data;
                        $('#ticket-subject').val(d.subject || '');
                        $('#ticket-message').val(d.message || '');
                        $('#ticket-name').val(d.name || '');
                        $('#ticket-email').val(d.email || '');

                        // Departments
                        var deptSelect = $('#ticket-department').empty();
                        if (data.departments && data.departments.length) {
                            $.each(data.departments, function(i, dp) {
                                deptSelect.append($('<option>', { value: dp.departmentid, text: dp.name }));
                            });
                        }

                        // Priorities
                        var prioSelect = $('#ticket-priority').empty();
                        if (data.priorities && data.priorities.length) {
                            $.each(data.priorities, function(i, pr) {
                                var opt = $('<option>', { value: pr.priorityid, text: pr.name });
                                if (pr.priorityid == d.priority) {
                                    opt.prop('selected', true);
                                }
                                prioSelect.append(opt);
                            });
                        }

                        // Services
                        var srvSelect = $('#ticket-service');
                        if (data.services && data.services.length) {
                            $.each(data.services, function(i, sv) {
                                srvSelect.append($('<option>', { value: sv.serviceid, text: sv.name }));
                            });
                        }

                        // Assigned Staff
                        var staffSelect = $('#ticket-assigned').empty();
                        var currentStaff = (window.mailboxConfig && window.mailboxConfig.staffId) ? window.mailboxConfig.staffId : '';
                        if (data.staff && data.staff.length) {
                            $.each(data.staff, function(i, st) {
                                var opt = $('<option>', { value: st.staffid, text: st.firstname + ' ' + st.lastname });
                                if (st.staffid == currentStaff) {
                                    opt.prop('selected', true);
                                }
                                staffSelect.append(opt);
                            });
                        }

                        // Matched contact check
                        if (data.matched_contact) {
                            $('#ticket-userid').val(data.matched_contact.user_id);
                            $('#ticket-contactid').val(data.matched_contact.contact_id);
                            var infoText = data.matched_contact.contact_name;
                            if (data.matched_contact.company) {
                                infoText += ' (' + data.matched_contact.company + ')';
                            }
                            $('#ticket-matched-name').text(infoText);
                            $('#ticket-matched-contact-badge').show();
                        }

                        if (data.has_attachments) {
                            $('#ticket-attachment-count').text(data.attachment_count);
                            $('#ticket-attachments-wrapper').show();
                        }

                        $('#mailbox-convert-ticket-form').show();
                        $('#btn-submit-convert-ticket').show();
                    } else {
                        alert_float('danger', data.message || 'Failed to extract ticket details.');
                    }
                } catch(e) {
                    alert_float('danger', 'Error processing ticket extraction response.');
                }
            }).fail(function() {
                $('#ai-ticket-loading').html('<div class="alert alert-danger"><i class="fa fa-times-circle"></i> Failed to communicate with server.</div>');
            });

            $('#btn-submit-convert-ticket').on('click', function() {
                var form = $('#mailbox-convert-ticket-form');
                if (!form[0].checkValidity()) {
                    form[0].reportValidity();
                    return;
                }

                var btn = $(this);
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Creating Ticket...');

                $.post(admin_url + 'mailbox/create_ticket_from_email', form.serialize(), function(res) {
                    btn.prop('disabled', false).html('<i class="fa fa-ticket"></i> Create Support Ticket');
                    try {
                        var data = typeof res === 'object' ? res : JSON.parse(res);
                        if (data.success) {
                            modal.modal('hide');
                            alert_float('success', data.message || 'Ticket created successfully!');
                            if (data.ticket_url) {
                                setTimeout(function() {
                                    if (confirm('Ticket #' + data.ticket_id + ' was created! Would you like to open it now?')) {
                                        window.open(data.ticket_url, '_blank');
                                    }
                                }, 300);
                            }
                        } else {
                            alert_float('danger', data.message || 'Failed to create ticket.');
                        }
                    } catch(e) {
                        alert_float('danger', 'Error processing ticket response.');
                    }
                }).fail(function() {
                    btn.prop('disabled', false).html('<i class="fa fa-ticket"></i> Create Support Ticket');
                    alert_float('danger', 'Network error while creating ticket.');
                });
            });
        }
    };

    // Global helper access
    window.openConvertLeadModal = function(id, type) {
        window.mailboxAi.openConvertLeadModal(id, type);
    };
    window.openConvertTicketModal = function(id, type) {
        window.mailboxAi.openConvertTicketModal(id, type);
    };

})(jQuery);
