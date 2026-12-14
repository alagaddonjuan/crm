/**
 * Update email status 
 * @param {boolean} silent - If true, no message/reload (for auto-mark as read in preview)
 */
function update_field(group, action, value, mail_id, type='inbox', silent=false) {
    var data = {};
    data.group = group;
    data.action = action;
    data.value = value;
    data.id = mail_id;
    data.type = type;
    if (group == 'detail') {
        data.type = mailtype; 
    }
    
    // Ensure CSRF setup is called before making request
    if (typeof window.csrf_jquery_ajax_setup === 'function') {
        window.csrf_jquery_ajax_setup();
    }
    
    // Use $.ajax to have better control and ensure ajaxSetup is respected
    $.ajax({
        url: admin_url + 'mailbox/update_field',
        type: 'POST',
        data: data,
        dataType: 'json',
        success: function(response) {
            try {
                if (typeof response === 'string') {
                    response = JSON.parse(response);
                }
                if (response.success === true || response.success == 'true') {
                    if (!silent) {
                        alert_float('success', response.message);
                        // Reload page for all groups to ensure UI updates correctly
                        setTimeout(function() {
                            window.location.reload();
                        }, 500);
                    } else {
                        // Silent mode: just reload the table, no message or page refresh
                        if ($.fn.DataTable && $.fn.DataTable.isDataTable('.table-mailbox')) {
                            $('.table-mailbox').DataTable().ajax.reload(null, false);
                        }
                        if ($.fn.DataTable && $.fn.DataTable.isDataTable('.table-mailbox-preview')) {
                            $('.table-mailbox-preview').DataTable().ajax.reload(null, false);
                        }
                    }
                } else {
                    if (!silent) {
                        alert_float('warning', response.message || 'Operation failed');
                    }
                }
            } catch (e) {
                console.error('Error parsing response:', e, response);
                if (!silent) {
                    alert_float('danger', 'Error processing response');
                }
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', status, error, xhr);
            if (xhr.status === 419 || xhr.status === 403) {
                // CSRF error - refresh page to get new token
                alert_float('warning', 'Session expired. Refreshing page...');
                setTimeout(function() {
                    window.location.reload();
                }, 1000);
            } else {
                if (!silent) {
                    alert_float('danger', 'Failed to update: ' + (error || 'Unknown error'));
                }
            }
        }
    });
}

/**
 * Reload mailbox datagrid
 * @return 
 */
function reload_mailbox_tables() {
    var av_tasks_tables = ['.table-mailbox'];
    $.each(av_tasks_tables, function(i, selector) {
        if ($.fn.DataTable.isDataTable(selector)) {
            $(selector).DataTable().ajax.reload(null, false);
        }
    });
}

/**
 * Update multi-email 
 */
function update_mass(group, action, value, type = "inbox") {
    if (group == 'detail') {
        update_field(group, action, value, mailid, type);
    } else {
        // Check if action requires confirmation
        var needsConfirm = (action === 'trash' || action === 'delete');
        if (needsConfirm && !confirm_delete()) {
            return;
        }
        
        var table_mailbox = $('.table-mailbox');
        var checkboxes = table_mailbox.find('.mail-checkbox:checked');
        
        if (checkboxes.length === 0) {
            alert_float('warning', 'Please select at least one email');
            return;
        }
        
        var lstid = '';
        checkboxes.each(function() {
            lstid = lstid + $(this).val() + ',';
        });
        
        // Handle snooze action specially
        if (action === 'snooze') {
            alert_float('info', 'Snooze action is only available for individual emails. Please use the snooze button in the email detail view.');
            return;
        }
        
        update_field(group, action, value, lstid, type);
    }
}

function enable_email_autocomplete() {
    /**
     * Auto Complete for the receipt email
     */
    
    // Track clicked submit button intent (e.g., Send vs Save Draft) without disabling on click
    $(document).off('click.mbSendMode', '#mailbox-compose-form [data-sendmail-val]').on('click.mbSendMode', '#mailbox-compose-form [data-sendmail-val]', function() {
        var $btn = $(this);
        var val = $btn.attr('data-sendmail-val');
        if (val && $('#mb_compose_sendmail').length) {
            $('#mb_compose_sendmail').val(val);
        }
        $btn.closest('form').data('clicked-btn', this);
    });

    // Clean trailing separators, validate recipient, merge quoted payload, and defer visual loading state
    $(document).off('submit.mbCompose', '#mailbox-compose-form').on('submit.mbCompose', '#mailbox-compose-form', function(e) {
        var $form = $(this);
        $form.find('input[name="to"], input[name="cc"], input[name="bcc"]').each(function() {
            var v = ($(this).val() || '').trim().replace(/[,;]\s*$/, '');
            $(this).val(v);
        });

        var toVal = ($form.find('input[name="to"]').val() || '').trim();
        if (!toVal) {
            e.preventDefault();
            if (typeof alert_float === 'function') {
                alert_float('warning', 'Please enter at least one recipient in the To field.');
            }
            $form.find('input[name="to"]').focus();
            return false;
        }

        if (typeof tinymce !== 'undefined' && tinymce.get('body')) {
            tinymce.triggerSave();
            var ed = tinymce.get('body');
            var html = ed.getContent();
            var $inc = $('#mailbox_include_quoted');
            var $qPayload = $('#mailbox_quoted_html_payload');
            if ($inc.length && $inc.is(':checked') && $qPayload.length && !$form.data('quoted-merged')) {
                var qHtml = ($qPayload.val() || '').trim();
                if (qHtml !== '' && html.indexOf('gmail_quote') === -1) {
                    var combined = html + '<br>' + qHtml;
                    ed.setContent(combined);
                    ed.save();
                    tinymce.triggerSave();
                    $('#body').val(combined);
                    $form.data('quoted-merged', '1');
                }
            }
        } else if ($('#body').length) {
            var plainHtml = $('#body').val() || '';
            var $incPlain = $('#mailbox_include_quoted');
            var $qPayloadPlain = $('#mailbox_quoted_html_payload');
            if ($incPlain.length && $incPlain.is(':checked') && $qPayloadPlain.length && !$form.data('quoted-merged')) {
                var qPlain = ($qPayloadPlain.val() || '').trim();
                if (qPlain !== '' && plainHtml.indexOf('gmail_quote') === -1) {
                    $('#body').val(plainHtml + '<br>' + qPlain);
                    $form.data('quoted-merged', '1');
                }
            }
        }

        var btn = $form.data('clicked-btn') || $form.find('button[type="submit"][data-loading-text]').last()[0];
        if (btn) {
            setTimeout(function() {
                try { $(btn).button('loading'); } catch (err) {}
            }, 10);
        }
    });

    $(document).off('submit.mbQuickReply', '#mailbox-quick-reply-form').on('submit.mbQuickReply', '#mailbox-quick-reply-form', function(e) {
        var $form = $(this);
        $form.find('input[name="to"], input[name="cc"], input[name="bcc"]').each(function() {
            var v = ($(this).val() || '').trim().replace(/[,;]\s*$/, '');
            $(this).val(v);
        });

        var toVal = ($form.find('input[name="to"]').val() || '').trim();
        if (!toVal) {
            e.preventDefault();
            if (typeof alert_float === 'function') {
                alert_float('warning', 'Please enter at least one recipient in the To field.');
            }
            $form.find('input[name="to"]').focus();
            return false;
        }

        var editorHtml = $('#quick_reply_editor').html() || '';
        var parts = [editorHtml];
        var $sigCb = $('#qr_include_sig');
        var sigHtml = ($('#qr_signature_payload').val() || '').trim();
        if ((!$sigCb.length || $sigCb.is(':checked')) && sigHtml !== '') {
            parts.push('<div class="mailbox-sig-wrap">' + sigHtml + '</div>');
        }
        var $qCb = $('#qr_include_quote');
        var qHtml = ($('#qr_quote_payload').val() || '').trim();
        if ($qCb.length && $qCb.is(':checked') && qHtml !== '') {
            parts.push(qHtml);
        }
        $('#qr_body_input').val(parts.join('<br>'));

        var btn = $form.find('button[type="submit"][data-loading-text]').last()[0];
        if (btn) {
            setTimeout(function() {
                try { $(btn).button('loading'); } catch (err) {}
            }, 10);
        }
    });

    $(document).off('keyup.mbAc', '.email-autocomplete input').on('keyup.mbAc', '.email-autocomplete input', function() {
        let receipt_el = this;
        let fullValue = $(receipt_el).val() || '';

        let lastSepIndex = Math.max(fullValue.lastIndexOf(','), fullValue.lastIndexOf(';'));
        let receipt_keyword = lastSepIndex !== -1 ? fullValue.substring(lastSepIndex + 1).trim() : fullValue.trim();

        var $wrap = $(receipt_el).closest('.email-autocomplete');
        if (receipt_keyword) {
            $.ajax({
                type: "POST",
                url: admin_url + "mailbox/get_recipients/",
                data: { keyword: receipt_keyword },
                success: function(response) {
                    let receipts = JSON.parse(response);
                    let recipients_html = '';
                    for (let receipt_index = 0; receipt_index < receipts.length; receipt_index++) {
                        recipients_html += '<div class="receipt" data-email="' + receipts[receipt_index].email + '">' + receipts[receipt_index].email + ' (' + receipts[receipt_index].firstname + ' ' + receipts[receipt_index].lastname + ' - ' + receipts[receipt_index].company + ')</div>';
                    }
                    if ($wrap.find('.receipts').length) {
                        $wrap.find('.receipts').html(recipients_html);
                        if (recipients_html) {
                            $wrap.find('.receipts').addClass('active');
                        } else {
                            $wrap.find('.receipts').removeClass('active');
                        }
                    } else {
                        $wrap.append('<div class="receipts' + (recipients_html ? ' active' : '') + '">' + recipients_html + '</div>');
                    }
                    $wrap.find('.receipts .receipt').off('click.mbAc').on('click.mbAc', function() {
                        var $targetInput = $(this).closest('.email-autocomplete').find('input').first();
                        var currentVal = $targetInput.val() || '';
                        var selectedEmail = $(this).data('email');

                        var lastIdx = Math.max(currentVal.lastIndexOf(','), currentVal.lastIndexOf(';'));
                        var newValue = lastIdx !== -1
                            ? (currentVal.substring(0, lastIdx + 1) + ' ' + selectedEmail + ', ')
                            : (selectedEmail + ', ');

                        $targetInput.val(newValue).focus();
                        $wrap.find('.receipts').html('').removeClass('active');
                    });
                }
            });
        } else {
            if ($wrap.find('.receipts').length) {
                $wrap.find('.receipts').html('').removeClass('active');
            }
        }
    });
    $(document).off('focus.mbAc', '.email-autocomplete input').on('focus.mbAc', '.email-autocomplete input', function() {
        var $r = $(this).closest('.email-autocomplete').find('.receipts');
        if ($r.length && $r.html().trim() !== '') {
            $r.addClass('active');
        }
    });
    $(document).off('blur.mbAc', '.email-autocomplete input').on('blur.mbAc', '.email-autocomplete input', function() {
        var $r = $(this).closest('.email-autocomplete').find('.receipts');
        if ($r.length) {
            setTimeout(function() {
                $r.removeClass('active');
            }, 300);
        }
    });
}

function view_contact(contact_id) {
    if (!contact_id || typeof contact_id == 'undefined') {
        contact_id = '';
    }
    requestGet('mailbox/form_contact/' + contact_id).done(function(response) {
        $('#contactModal .modal-content').html(response);
        $('#contactModal').modal({
            show: true,
            backdrop: 'static'
        });

        $('body').on('shown.bs.modal', '#contact', function() {
            if (contact_id == '') {
                $('#contact').find('input[name="firstname"]').focus();
            }
        });

        init_selectpicker();
        init_datepicker();
        custom_fields_hyperlink();
        validate_contact_form();
    }).fail(function(error) {
        var response = JSON.parse(error.responseText);

        alert_float('danger', response.message);
    });
}

function mailboxTagFormHandler(form) {
    var formURL = $(form).attr("action");

    var formData = new FormData($(form)[0]);

    $.ajax({
        type: 'POST',
        data: formData,
        mimeType: "multipart/form-data",
        contentType: false,
        cache: false,
        processData: false,
        url: formURL
    }).done(function(response) {
        response = JSON.parse(response);
        if (response.success) {
            alert_float('success', response.message);
        }

        if ($.fn.DataTable.isDataTable('.table-mailbox-tags')) {
            $('.table-mailbox-tags').DataTable().ajax.reload(null, false);
        }

        $('#tagModal').modal('hide');
    }).fail(function(error) {
        alert_float('danger', JSON.parse(error.responseText));
    });

    return false;
}

function validate_mailbox_tag_form() {
    appValidateForm('#mailbox-tag-form', {
        name: 'required',
    }, mailboxTagFormHandler);
}

function view_mailbox_tag(tag_id) {
    if (!tag_id || typeof tag_id == 'undefined') {
        tag_id = '';
    }
    requestGet('mailbox/form_tag/' + tag_id).done(function(response) {
        $('#tagModal .modal-content').html(response);
        $('#tagModal').modal({
            show: true,
            backdrop: 'static'
        });

        $('body').on('shown.bs.modal', '#mailbox-tag-form', function() {
            if (tag_id == '') {
                $('#mailbox-tag-form').find('input[name="name"]').focus();
            }
        });

        init_selectpicker();
        init_datepicker();
        init_color_pickers();
        custom_fields_hyperlink();
        validate_mailbox_tag_form();
    }).fail(function(error) {
        var response = JSON.parse(error.responseText);

        alert_float('danger', response.message);
    });
}

function mailboxEmailTemplateFormHandler(form) {
    var formURL = $(form).attr("action");

    var formData = new FormData($(form)[0]);

    $.ajax({
        type: 'POST',
        data: formData,
        mimeType: "multipart/form-data",
        contentType: false,
        cache: false,
        processData: false,
        url: formURL
    }).done(function(response) {
        response = JSON.parse(response);
        if (response.success) {
            alert_float('success', response.message);
        }

        if ($.fn.DataTable.isDataTable('.table-mailbox-email-templates')) {
            $('.table-mailbox-email-templates').DataTable().ajax.reload(null, false);
        }

        $('#emailTemplateModal').modal('hide');
    }).fail(function(error) {
        alert_float('danger', JSON.parse(error.responseText));
    });

    return false;
}

function validate_mailbox_email_template_form() {
    appValidateForm('#mailbox-email-template-form', {
        name: 'required',
    }, mailboxEmailTemplateFormHandler);
}

function view_mailbox_email_template(template_id) {
    if (!template_id || typeof template_id == 'undefined') {
        template_id = '';
    }
    requestGet('mailbox/form_email_template/' + template_id).done(function(response) {
        $('#emailTemplateModal .modal-content').html(response);
        $('#emailTemplateModal').modal({
            show: true,
            backdrop: 'static'
        });

        $('body').on('shown.bs.modal', '#mailbox-email-template-form', function() {
            if (template_id == '') {
                $('#mailbox-email-template-form').find('input[name="name"]').focus();
            }
        });

        init_selectpicker();
        init_datepicker();
        custom_fields_hyperlink();
        validate_mailbox_email_template_form();
        enable_email_autocomplete();
    }).fail(function(error) {
        var response = JSON.parse(error.responseText);

        alert_float('danger', response.message);
    });
}

/**
 * Dynamic Merge Tag Evaluator for Q4I LTD Mailbox Templates
 * Replaces tags like {contact_name}, {staff_name}, {company_name}, {date}, etc.
 */
function mailboxReplaceMergeTags(text) {
    if (!text) return '';

    var config = window.mailboxConfig || {};
    var staffName = config.staffName || '';
    var staffEmail = config.staffEmail || '';
    var staffPhone = config.staffPhone || config.companyPhone || '';
    var companyName = config.companyName || 'Q4I LTD';
    var companyWeb = config.companyWeb || 'https://www.q4iltd.com';
    var companyPhone = config.companyPhone || '';

    // Extract recipient name if available in 'to' input
    var toVal = $('#mailbox-compose-form [name="to"], #to').val() || '';
    var contactName = '';
    if (toVal) {
        // Example: "John Doe <john@domain.com>" or "John Doe" or "john.doe@company.com"
        var emailMatch = toVal.match(/^([^<@,;]+)(?:<.*>)?$/);
        if (emailMatch && emailMatch[1] && !emailMatch[1].includes('@')) {
            contactName = emailMatch[1].trim();
        } else if (toVal.indexOf('@') !== -1) {
            var firstEmail = toVal.split(/[,;]/)[0].trim();
            var emailUser = firstEmail.split('@')[0].replace(/[^a-zA-Z0-9._-]/g, '');
            var nameParts = emailUser.split(/[._-]/).filter(Boolean);
            if (nameParts.length > 0) {
                contactName = nameParts.map(function(p) {
                    return p.charAt(0).toUpperCase() + p.slice(1).toLowerCase();
                }).join(' ');
            }
        }
    }
    if (!contactName) {
        contactName = 'Valued Client';
    }

    var today = new Date();
    var formattedDate = today.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });

    return text
        .replace(/\{contact_name\}/gi, contactName)
        .replace(/\{client_name\}/gi, contactName)
        .replace(/\{customer_name\}/gi, contactName)
        .replace(/\{staff_name\}/gi, staffName)
        .replace(/\{company_name\}/gi, companyName)
        .replace(/\{company_website\}/gi, companyWeb)
        .replace(/\{website\}/gi, companyWeb)
        .replace(/\{company_phone\}/gi, companyPhone)
        .replace(/\{company_logo\}/gi, config.companyLogo || '')
        .replace(/\{logo\}/gi, config.companyLogo || '')
        .replace(/\{banner_gif\}/gi, config.bannerGif || '')
        .replace(/\{banner_url\}/gi, config.bannerUrl || companyWeb)
        .replace(/\{staff_email\}/gi, staffEmail)
        .replace(/\{staff_phone\}/gi, staffPhone)
        .replace(/\{date\}/gi, formattedDate)
        .replace(/\{invoice_number\}/gi, '[Invoice #]');
}

function check_email_template() {
    let mailbox_templateid = $('#mailbox-compose-form [name="templateid"]').val() ? $('#mailbox-compose-form [name="templateid"]').val() : '';
    if (mailbox_templateid) {
        $.ajax({
            type: 'GET',
            url: admin_url + 'mailbox/get_email_template/' + mailbox_templateid,
        }).done(function(response) {
            response = JSON.parse(response);

            var subject = response.subject ? mailboxReplaceMergeTags(response.subject) : '';
            var message = response.message ? mailboxReplaceMergeTags(response.message) : '';

            if (subject) {
                $('#mailbox-compose-form [name="subject"]').val(subject);
            }

            var editor = (typeof tinymce !== 'undefined') ? tinymce.get('body') : null;
            var staffSig = (typeof mailboxStaffSignature !== 'undefined' && mailboxStaffSignature) ? mailboxStaffSignature : ((window.mailboxConfig && window.mailboxConfig.staffSignature) ? window.mailboxConfig.staffSignature : '');

            if (editor) {
                var currentContent = editor.getContent();
                var sigIdx = currentContent.indexOf('<div class="mailbox-sig-wrap"');
                var quoteIndex = currentContent.indexOf('---');
                if (sigIdx !== -1) {
                    editor.setContent(message + currentContent.substring(sigIdx));
                } else if (quoteIndex !== -1) {
                    editor.setContent(message + '<br><br>' + currentContent.substring(quoteIndex));
                } else if (staffSig) {
                    editor.setContent(message + '<div class="mailbox-sig-wrap">' + staffSig + '</div>');
                } else {
                    editor.setContent(message);
                }
            } else {
                $('#mailbox-compose-form [name="body"]').val(message);
            }
        }).fail(function(error) {
            alert_float('danger', JSON.parse(error.responseText));
        });
    }
}

$(document).on('change', '#mailbox-compose-form [name="templateid"], #templateid', function() {
    check_email_template();
});

function check_auto_reply_template() {
    let mailbox_templateid = $('#mailbox-auto-reply-form [name="replyid"]').val() ? $('#mailbox-auto-reply-form [name="replyid"]').val() : '';
    if (mailbox_templateid) {
        $.ajax({
            type: 'GET',
            url: admin_url + 'mailbox/get_email_template/' + mailbox_templateid,
        }).done(function(response) {
            response = JSON.parse(response);

            var subject = response.subject ? mailboxReplaceMergeTags(response.subject) : '';
            var message = response.message ? mailboxReplaceMergeTags(response.message) : '';

            $('#mailbox-auto-reply-form [name="subject"]').val(subject);
            if (typeof tinymce !== 'undefined' && tinymce.get('body')) {
                tinymce.get('body').setContent(message);
            } else {
                $('#mailbox-auto-reply-form [name="body"]').val(message);
            }
        }).fail(function(error) {
            alert_float('danger', JSON.parse(error.responseText));
        });
    }
}

function mailboxAutoReplyFormHandler(form) {
    var formURL = $(form).attr("action");

    var formData = new FormData($(form)[0]);
    formData.set("body", tinymce.get('body').getContent());

    $.ajax({
        type: 'POST',
        data: formData,
        mimeType: "multipart/form-data",
        contentType: false,
        cache: false,
        processData: false,
        url: formURL
    }).done(function(response) {
        response = JSON.parse(response);
        if (response.success) {
            alert_float('success', response.message);
        }

        if ($.fn.DataTable.isDataTable('.table-mailbox-auto-replies')) {
            $('.table-mailbox-auto-replies').DataTable().ajax.reload(null, false);
        }

        $('#autoReplyModal').modal('hide');
    }).fail(function(error) {
        alert_float('danger', JSON.parse(error.responseText));
    });

    return false;
}

function validate_mailbox_auto_reply_form() {
    appValidateForm('#mailbox-auto-reply-form', {
        name: 'required',
        pattern: 'required',
    }, mailboxAutoReplyFormHandler);
}

function view_mailbox_auto_reply(auto_reply_id) {
    if (!auto_reply_id || typeof auto_reply_id == 'undefined') {
        auto_reply_id = '';
    }
    requestGet('mailbox/form_auto_reply/' + auto_reply_id).done(function(response) {
        $('#autoReplyModal .modal-content').html(response);
        $('#autoReplyModal').modal({
            show: true,
            backdrop: 'static'
        });

        $('body').on('shown.bs.modal', '#mailbox-auto-reply-form', function() {
            if (auto_reply_id == '') {
                $('#mailbox-auto-reply-form').find('input[name="name"]').focus();
            }
        });

        init_selectpicker();
        init_datepicker();
        custom_fields_hyperlink();
        validate_mailbox_auto_reply_form();
        tinymce.remove('#mailbox-auto-reply-form [name="body"]');
        init_editor('#mailbox-auto-reply-form [name="body"]');

        $('#mailbox-auto-reply-form [name="replyid"]').change(function() {
            check_auto_reply_template();
        });
        check_auto_reply_template();
    }).fail(function(error) {
        var response = JSON.parse(error.responseText);

        alert_float('danger', response.message);
    });
}

function unassgin_customer(client_id, mail_id, type='inbox') {
    var data = {};
    data.client_id = client_id;
    data.mail_id = mail_id;
    data.type = type;
    $.post(admin_url + 'mailbox/unassign_customers', data).done(function(response) {
        response = JSON.parse(response);
        if (response.success === true || response.success == 'true') {
            alert_float('success', response.message);
            window.location.reload();
        } else {
            alert_float('warning', response.message);
        }
    });
}

/**
 * Snooze email
 */
function snooze_email() {
    var email_id = $('#snooze_email_id').val();
    var snooze_datetime = $('#snooze_datetime').val();
    
    if (!snooze_datetime) {
        alert_float('warning', 'Please select a date and time');
        return;
    }
    
    var data = {
        group: 'detail',
        action: 'snooze',
        value: 1,
        id: email_id,
        type: 'inbox',
        snooze_datetime: snooze_datetime
    };
    
    $.post(admin_url + 'mailbox/update_field', data).done(function(response) {
        response = JSON.parse(response);
        if (response.success === true || response.success == 'true') {
            alert_float('success', response.message);
            $('#snooze_modal').modal('hide');
            window.location.reload();
        } else {
            alert_float('warning', response.message);
        }
    });
}

/**
 * Un-snooze email
 */
function unsnooze_email(email_id) {
    if (!confirm('Are you sure you want to un-snooze this email?')) {
        return;
    }
    
    var data = {
        group: 'detail',
        action: 'snooze',
        value: 0,
        id: email_id,
        type: 'inbox',
        snooze_datetime: ''
    };
    
    $.post(admin_url + 'mailbox/update_field', data).done(function(response) {
        response = JSON.parse(response);
        if (response.success === true || response.success == 'true') {
            alert_float('success', response.message);
            window.location.reload();
        } else {
            alert_float('warning', response.message);
        }
    });
}

/**
 * Set quick snooze (hours) - alias for setSnoozeTime
 */
function setSnoozeQuick(hours) {
    setSnoozeTime(hours);
}

/**
 * Set quick snooze time (hours)
 */
function setSnoozeTime(hours) {
    var now = new Date();
    now.setHours(now.getHours() + hours);
    var year = now.getFullYear();
    var month = String(now.getMonth() + 1).padStart(2, '0');
    var day = String(now.getDate()).padStart(2, '0');
    var hour = String(now.getHours()).padStart(2, '0');
    var minute = String(now.getMinutes()).padStart(2, '0');
    var datetime = year + '-' + month + '-' + day + ' ' + hour + ':' + minute;
    $('#snooze_datetime').val(datetime);
    // Trigger change to update the datepicker
    $('#snooze_datetime').trigger('change');
}

/**
 * Select All checkbox functionality
 */
function initSelectAll() {
    // Use the checkbox from render_datatable (mass_select_all) or add our own
    if ($('.table-mailbox thead tr').length) {
        var firstTh = $('.table-mailbox thead tr th').first();
        var existingCheckbox = firstTh.find('#mass_select_all, .select-all-checkbox');
        
        if (existingCheckbox.length) {
            // Use existing checkbox - add our class if it doesn't have it
            if (!existingCheckbox.hasClass('select-all-checkbox')) {
                existingCheckbox.addClass('select-all-checkbox');
            }
        } else {
            // Add our own checkbox if none exists
            firstTh.prepend('<div class="checkbox select-all-wrapper"><input type="checkbox" class="select-all-checkbox" id="select-all-mails"><label for="select-all-mails"></label></div>');
        }
    }
    
    // Handle select all checkbox (works with both mass_select_all and select-all-checkbox and preview pane checkbox)
    $(document).off('change', '#mass_select_all, #mass_select_all_preview, .select-all-checkbox').on('change', '#mass_select_all, #mass_select_all_preview, .select-all-checkbox', function() {
        var isChecked = $(this).prop('checked');
        $('.mail-checkbox').prop('checked', isChecked);
        // Sync all checkboxes if they exist
        $('#mass_select_all, #mass_select_all_preview, .select-all-checkbox').not(this).prop('checked', isChecked);
    });
    
    // Handle individual checkbox changes
    $(document).off('change', '.mail-checkbox').on('change', '.mail-checkbox', function() {
        var totalCheckboxes = $('.mail-checkbox').length;
        var checkedCheckboxes = $('.mail-checkbox:checked').length;
        var allChecked = totalCheckboxes > 0 && checkedCheckboxes === totalCheckboxes;
        $('#mass_select_all, #mass_select_all_preview, .select-all-checkbox').prop('checked', allChecked);
    });

    // Handle 1-click Star toggle button in table rows
    $(document).off('click', '.mail-star-btn').on('click', '.mail-star-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var $btn = $(this);
        var emailId = $btn.data('email-id');
        var curStared = parseInt($btn.attr('data-stared')) || 0;
        var group = $btn.data('group') || 'inbox';
        var type = $btn.data('type') || ((group === 'sent' || group === 'draft' || group === 'scheduled') ? 'outbox' : 'inbox');

        // Optimistically toggle UI state
        var newStared = curStared === 1 ? 0 : 1;
        $btn.attr('data-stared', newStared);
        $btn.toggleClass('is-starred', newStared === 1);
        var $icon = $btn.find('i.fa-star');
        if (newStared === 1) {
            $icon.removeClass('mail-star-unstarred text-muted').addClass('text-warning');
            $btn.closest('tr').addClass('mailbox-row-starred');
        } else {
            $icon.removeClass('text-warning').addClass('mail-star-unstarred');
            $btn.closest('tr').removeClass('mailbox-row-starred');
        }

        update_field(group, 'starred', curStared, emailId, type, true);
    });
}

/**
 * Keyboard shortcuts
 */
function initKeyboardShortcuts() {
    $(document).on('keydown', function(e) {
        // Don't trigger shortcuts when typing in inputs, textareas, or contenteditable
        if ($(e.target).is('input, textarea, [contenteditable="true"]')) {
            return;
        }
        
        // Ctrl/Cmd + A: Select all emails
        if ((e.ctrlKey || e.metaKey) && e.keyCode === 65) {
            e.preventDefault();
            $('.select-all-checkbox').prop('checked', true).trigger('change');
            return false;
        }
        
        // Delete: Delete selected emails
        if (e.keyCode === 46) {
            var checked = $('.mail-checkbox:checked');
            if (checked.length > 0) {
                e.preventDefault();
                var ids = [];
                checked.each(function() {
                    ids.push($(this).val());
                });
                if (confirm('Delete ' + ids.length + ' email(s)?')) {
                    update_field('inbox', 'trash', 1, ids.join(','));
                }
                return false;
            }
        }
        
        // 'r' key: Reply to first selected email
        if (e.keyCode === 82 && !e.ctrlKey && !e.metaKey) {
            var firstChecked = $('.mail-checkbox:checked').first();
            if (firstChecked.length) {
                var emailId = firstChecked.val();
                window.location.href = admin_url + 'mailbox/reply/' + emailId + '/reply/inbox';
                return false;
            }
        }
        
        // 'a' key: Archive selected emails
        if (e.keyCode === 65 && !e.ctrlKey && !e.metaKey) {
            var checked = $('.mail-checkbox:checked');
            if (checked.length > 0) {
                e.preventDefault();
                var ids = [];
                checked.each(function() {
                    ids.push($(this).val());
                });
                update_field('inbox', 'archived', 0, ids.join(','));
                return false;
            }
        }
    });
}

/**
 * Apply advanced search filters
 */
function applyAdvancedSearch() {
    var params = {};
    
    if ($('#search_from').val()) {
        params.search_from = $('#search_from').val();
    }
    if ($('#search_subject').val()) {
        params.search_subject = $('#search_subject').val();
    }
    if ($('#search_body').val()) {
        params.search_body = $('#search_body').val();
    }
    if ($('#search_tag').val()) {
        params.search_tag = $('#search_tag').val();
    }
    if ($('#search_date_from').val()) {
        params.search_date_from = $('#search_date_from').val();
    }
    if ($('#search_date_to').val()) {
        params.search_date_to = $('#search_date_to').val();
    }
    if ($('#search_has_attachment').val() !== '') {
        params.search_has_attachment = $('#search_has_attachment').val();
    }
    if ($('#search_read').val() !== '') {
        params.search_read = $('#search_read').val();
    }
    
    // Reload table with search parameters
    if ($.fn.DataTable && $.fn.DataTable.isDataTable('.table-mailbox')) {
        var table = $('.table-mailbox').DataTable();
        table.ajax.url(buildTableUrl(params)).load();
    } else {
        // If table not initialized yet, store params in sessionStorage
        sessionStorage.setItem('mailbox_search_params', JSON.stringify(params));
        window.location.href = buildTableUrl(params);
    }
}

/**
 * Clear advanced search filters
 */
/**
 * Toggle advanced search panel with one click
 */
function toggleAdvancedSearch() {
    var panel = $('#advanced_search_panel');
    var chevron = $('#advanced_search_chevron');
    
    if (panel.is(':visible')) {
        panel.slideUp(300);
        chevron.removeClass('fa-chevron-up').addClass('fa-chevron-down');
    } else {
        panel.slideDown(300);
        chevron.removeClass('fa-chevron-down').addClass('fa-chevron-up');
    }
}

function clearAdvancedSearch() {
    $('#advanced_search_form')[0].reset();
    $('.selectpicker').selectpicker('refresh');
    
    // Reload table without search parameters
    if ($.fn.DataTable && $.fn.DataTable.isDataTable('.table-mailbox')) {
        var table = $('.table-mailbox').DataTable();
        table.ajax.url(buildTableUrl({})).load();
    } else {
        sessionStorage.removeItem('mailbox_search_params');
        var currentUrl = window.location.href.split('?')[0];
        window.location.href = currentUrl;
    }
}

/**
 * Build table URL with search parameters
 */
function buildTableUrl(params) {
    var baseUrl = admin_url + 'mailbox/table/' + (typeof mailbox_group !== 'undefined' ? mailbox_group : 'inbox');
    var queryParams = [];
    
    for (var key in params) {
        if (params.hasOwnProperty(key) && params[key] !== '') {
            queryParams.push(key + '=' + encodeURIComponent(params[key]));
        }
    }
    
    if (queryParams.length > 0) {
        return baseUrl + '?' + queryParams.join('&');
    }
    
    return baseUrl;
}

$(document).ready(function() {
    enable_email_autocomplete();
    
    // Initialize select all
    initSelectAll();
    
    // Initialize keyboard shortcuts only if enabled (default: enabled)
    var keyboardShortcutsEnabled = typeof mailbox_keyboard_shortcuts_enabled !== 'undefined' ? mailbox_keyboard_shortcuts_enabled : '1';
    if (keyboardShortcutsEnabled === '1' || keyboardShortcutsEnabled === 1) {
        initKeyboardShortcuts();
    }
    
    // Initialize datetime picker for snooze modal when modal opens
    $(document).on('shown.bs.modal', '#snooze_modal', function() {
        if ($('#snooze_datetime').length) {
            init_datepicker('#snooze_datetime', {
                timepicker: true,
                format: 'Y-m-d H:i',
                minDate: new Date() // Prevent selecting past dates
            });
        }
    });
    
    // Initialize date pickers for advanced search
    if ($('#search_date_from').length) {
        init_datepicker($('#search_date_from'));
    }
    if ($('#search_date_to').length) {
        init_datepicker($('#search_date_to'));
    }
    
    // Re-initialize select all after table reload
    if ($.fn.DataTable && $.fn.DataTable.isDataTable('.table-mailbox')) {
        $('.table-mailbox').on('draw.dt', function() {
            initSelectAll();
        });
    }

    if ($('.table-mailbox-clients').length) {
       initDataTable('.table-mailbox-clients', admin_url + 'mailbox/table_client_emails/' + mailbox_client_id, undefined, [0], 'undefined', [2, 'asc']);
    }
});

/**
 * Manual Email Sync function for Mailbox toolbar and settings
 */
function runManualEmailSync(btn) {
    var $btn = $(btn);
    var origHtml = $btn.html();
    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Syncing...');

    if (typeof window.csrf_jquery_ajax_setup === 'function') {
        window.csrf_jquery_ajax_setup();
    }

    $.ajax({
        url: admin_url + 'mailbox/manual_sync',
        type: 'GET',
        dataType: 'json',
        timeout: 180000
    }).done(function(response) {
        if (typeof response === 'string') {
            try { response = JSON.parse(response); } catch(e) {}
        }
        if (response && response.success) {
            alert_float('success', response.message || 'Emails imported and synced successfully!');
            if ($.fn.DataTable && $.fn.DataTable.isDataTable('.table-mailbox')) {
                $('.table-mailbox').DataTable().ajax.reload(null, false);
            }
            if ($.fn.DataTable && $.fn.DataTable.isDataTable('.table-mailbox-preview')) {
                $('.table-mailbox-preview').DataTable().ajax.reload(null, false);
            }
        } else {
            alert_float('danger', (response && response.message) ? response.message : 'Sync failed. Please check your IMAP settings.');
        }
    }).fail(function(xhr, status, error) {
        var msg = 'Failed to connect to email sync endpoint.';
        if (xhr.responseJSON && xhr.responseJSON.message) {
            msg = xhr.responseJSON.message;
        } else if (xhr.responseText && xhr.responseText.trim().length > 0) {
            try {
                var parsed = JSON.parse(xhr.responseText);
                if (parsed.message) {
                    msg = parsed.message;
                } else if (typeof parsed === 'string') {
                    msg = parsed;
                }
            } catch(e) {
                var temp = document.createElement('div');
                temp.innerHTML = xhr.responseText;
                var errText = temp.innerText || temp.textContent || '';
                errText = errText.replace(/\s+/g, ' ').trim();
                if (errText.length > 0) {
                    msg = errText.substring(0, 300);
                } else {
                    msg = 'Server Error (HTTP ' + xhr.status + ')';
                }
            }
        }
        if (status === 'timeout') {
            msg = 'Email sync timed out. Please verify that your IMAP Port is 993 and Encryption is SSL in Mailbox -> Configuration.';
        } else if (xhr.status === 500 && msg === 'Failed to connect to email sync endpoint.') {
            msg = 'Server Error (HTTP 500). Click "Debug Sync" to run full pipeline diagnostics.';
        }
        alert_float('danger', msg);
    }).always(function() {
        $btn.prop('disabled', false).html(origHtml);
    });
}
window.runManualEmailSync = runManualEmailSync;

/**
 * Import all emails (including read ones) from mail server
 */
function runImportAllEmails(btn) {
    var $btn = $(btn);
    var origHtml = $btn.html();
    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Importing All...');

    if (typeof window.csrf_jquery_ajax_setup === 'function') {
        window.csrf_jquery_ajax_setup();
    }

    var baseAdmin = typeof admin_url !== 'undefined' ? admin_url : '';
    if (baseAdmin.length > 0 && baseAdmin.slice(-1) !== '/') {
        baseAdmin += '/';
    }

    var totalImported = 0;
    var batchSize = 25;
    var batchNum = 1;

    function executeBatch() {
        $.ajax({
            url: baseAdmin + 'mailbox/manual_sync?import_all=1&limit=' + batchSize,
            type: 'GET',
            dataType: 'json',
            timeout: 60000
        }).done(function(response) {
            if (typeof response === 'string') {
                try { response = JSON.parse(response); } catch(e) {}
            }
            if (response && response.success) {
                var imported = parseInt(response.imported_count) || 0;
                var remaining = parseInt(response.remaining) || 0;
                totalImported += imported;

                if (response.has_more) {
                    alert_float('info', 'Imported ' + totalImported + ' emails (' + remaining + ' remaining)...');
                    $btn.html('<i class="fa fa-spinner fa-spin"></i> Importing (' + totalImported + ')...');
                    batchNum++;
                    executeBatch();
                } else {
                    var finishMsg = totalImported > 0 
                        ? 'All emails imported successfully! (' + totalImported + ' total)' 
                        : (response.message || 'All emails on the server have already been imported.');
                    alert_float('success', finishMsg);
                    if ($.fn.DataTable && $.fn.DataTable.isDataTable('.table-mailbox')) {
                        $('.table-mailbox').DataTable().ajax.reload(null, false);
                    }
                    if ($.fn.DataTable && $.fn.DataTable.isDataTable('.table-mailbox-preview')) {
                        $('.table-mailbox-preview').DataTable().ajax.reload(null, false);
                    }
                    $btn.prop('disabled', false).html(origHtml);
                }
            } else {
                alert_float('danger', (response && response.message) ? response.message : 'Import failed. Please check your IMAP settings.');
                $btn.prop('disabled', false).html(origHtml);
            }
        }).fail(function(xhr, status, error) {
            var msg = 'Failed to connect to email import endpoint.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            } else if (xhr.responseText && xhr.responseText.trim().length > 0) {
                try {
                    var parsed = JSON.parse(xhr.responseText);
                    if (parsed.message) {
                        msg = parsed.message;
                    } else if (typeof parsed === 'string') {
                        msg = parsed;
                    }
                } catch(e) {
                    var temp = document.createElement('div');
                    temp.innerHTML = xhr.responseText;
                    var errText = temp.innerText || temp.textContent || '';
                    errText = errText.replace(/\s+/g, ' ').trim();
                    if (errText.length > 0) {
                        msg = errText.substring(0, 300);
                    } else {
                        msg = 'Server Error (HTTP ' + xhr.status + ')';
                    }
                }
            }
            if (status === 'timeout') {
                msg = 'Batch request timed out. Click "Import All Emails" again to resume where it left off.';
            } else if (xhr.status === 500 && msg === 'Failed to connect to email import endpoint.') {
                msg = 'Server Error (HTTP 500). Click "Debug Sync" to run full pipeline diagnostics.';
            }
            alert_float('danger', (xhr.status ? 'HTTP ' + xhr.status + ': ' : '') + msg);
            $btn.prop('disabled', false).html(origHtml);
        });
    }

    executeBatch();
}
window.runImportAllEmails = runImportAllEmails;

/**
 * Run Step-by-Step Email Sync & Import Diagnostics
 */
function runSyncDiagnostics(btn) {
    var $btn = btn ? $(btn) : $('#btn_debug_sync');
    var origHtml = $btn.length ? $btn.html() : '';
    if ($btn.length) {
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Running Diagnostics...');
    }

    var baseAdmin = typeof admin_url !== 'undefined' ? admin_url : '';
    if (baseAdmin.length > 0 && baseAdmin.slice(-1) !== '/') {
        baseAdmin += '/';
    }

    if ($('#mailboxTestModal').length > 0) {
        $('#mailboxTestModalTitle').html('<i class="fa fa-stethoscope text-primary"></i> Email Sync & Import Diagnostic Test');
        $('#mailboxTestRecommendations').hide().empty();
        $('#mailboxTestStatus').removeClass('alert-success alert-danger alert-warning').addClass('alert-info')
            .html('<i class="fa fa-spinner fa-spin"></i> Running 10-step sync diagnostic test... Please wait.');
        $('#mailboxTestLog').text('Connecting to sync diagnostic endpoint...\nRunning step-by-step pipeline test...\n');
        $('#mailboxTestModal').modal('show');
    }

    var postData = {};
    if (typeof csrfData !== 'undefined') {
        postData[csrfData.formatted.csrf_token_name] = csrfData.formatted.csrf_hash;
    } else {
        var token = $('input[name="csrf_token_name"]').val() || $('meta[name="csrf-token"]').attr('content');
        if (token) {
            postData.csrf_token_name = token;
        }
    }

    $.ajax({
        url: baseAdmin + 'mailbox/test_sync_debug',
        type: 'GET',
        dataType: 'json',
        timeout: 120000
    }).done(function(response) {
        if (typeof response === 'string') {
            try { response = JSON.parse(response); } catch(e) {}
        }

        if (response && response.log && Array.isArray(response.log)) {
            $('#mailboxTestLog').text(response.log.join('\n'));
        }

        if (response && response.success) {
            $('#mailboxTestStatus').removeClass('alert-info alert-danger').addClass('alert-success')
                .html('<i class="fa fa-check-circle"></i> <strong>SUCCESS:</strong> ' + (response.message || 'All diagnostic checks passed!'));
            alert_float('success', 'Diagnostic passed! Check the detailed log in the modal.');
        } else {
            var errMsg = (response && response.message) ? response.message : 'Diagnostic test failed.';
            $('#mailboxTestStatus').removeClass('alert-info alert-success').addClass('alert-danger')
                .html('<i class="fa fa-times-circle"></i> <strong>DIAGNOSTIC FAILED:</strong> ' + errMsg);
            alert_float('danger', errMsg);
        }
    }).fail(function(xhr, status, error) {
        var msg = 'Failed to communicate with diagnostic endpoint.';
        if (xhr.responseJSON && xhr.responseJSON.message) {
            msg = xhr.responseJSON.message;
        } else if (xhr.responseText && xhr.responseText.trim().length > 0) {
            try {
                var parsed = JSON.parse(xhr.responseText);
                if (parsed.message) { msg = parsed.message; }
            } catch(e) {
                var temp = document.createElement('div');
                temp.innerHTML = xhr.responseText;
                var errText = temp.innerText || temp.textContent || '';
                errText = errText.replace(/\s+/g, ' ').trim();
                if (errText.length > 0) { msg = errText.substring(0, 300); }
            }
        }
        $('#mailboxTestStatus').removeClass('alert-info alert-success').addClass('alert-danger')
            .html('<i class="fa fa-exclamation-triangle"></i> <strong>HTTP ' + xhr.status + ':</strong> ' + (status === 'timeout' ? 'Diagnostic request timed out.' : (xhr.statusText || 'Request failed')));
        $('#mailboxTestLog').append('\nHTTP Error ' + xhr.status + ' (' + status + '):\n' + msg);
        alert_float('danger', 'HTTP ' + xhr.status + ': ' + msg);
    }).always(function() {
        if ($btn.length) {
            $btn.prop('disabled', false).html(origHtml);
        }
    });
}
window.runSyncDiagnostics = runSyncDiagnostics;

function copyDiagnosticLog() {
    var logText = $('#mailboxTestLog').text();
    if (!logText) {
        alert("Diagnostic log is empty.");
        return;
    }
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(logText).then(function() {
            showCopyFeedback();
        }).catch(function() {
            fallbackCopyText(logText);
        });
    } else {
        fallbackCopyText(logText);
    }
}
window.copyDiagnosticLog = copyDiagnosticLog;

function fallbackCopyText(text) {
    var textArea = document.createElement("textarea");
    textArea.value = text;
    textArea.style.position = "fixed";
    textArea.style.left = "-999999px";
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    try {
        document.execCommand('copy');
        showCopyFeedback();
    } catch (err) {
        alert("Could not copy log automatically. Please select the text in the log and press Ctrl+C.");
    }
    document.body.removeChild(textArea);
}
window.fallbackCopyText = fallbackCopyText;

function showCopyFeedback() {
    $('#diagnosticCopyFeedback').fadeIn(200);
    setTimeout(function() {
        $('#diagnosticCopyFeedback').fadeOut(400);
    }, 2500);
}
window.showCopyFeedback = showCopyFeedback;

/**
 * Auto-resize an isolated email body iframe to fit its rendered height without cutting off content.
 */
function mailboxResizeEmailFrame(iframe) {
    if (!iframe) {
        return;
    }
    try {
        var doc = iframe.contentDocument || (iframe.contentWindow && iframe.contentWindow.document);
        if (!doc) {
            return;
        }
        var html = doc.documentElement;
        var body = doc.body;
        var updateHeight = function() {
            if (!iframe.isConnected) {
                return;
            }
            var rawHeight = Math.max(
                html ? html.scrollHeight : 0,
                body ? body.scrollHeight : 0,
                140
            );
            var hasHorizontalOverflow = !!(html && iframe.clientWidth > 0 && html.scrollWidth > (iframe.clientWidth + 2));
            iframe.style.height = (rawHeight + (hasHorizontalOverflow ? 20 : 8)) + 'px';
        };

        updateHeight();

        if (!iframe._mbObsBound && typeof ResizeObserver === 'function' && (body || html)) {
            iframe._mbObsBound = true;
            var obs = new ResizeObserver(function() {
                updateHeight();
            });
            if (body) { obs.observe(body); }
            if (html && html !== body) { obs.observe(html); }
            iframe._mbResizeObs = obs;
            setTimeout(updateHeight, 120);
            setTimeout(updateHeight, 450);
        }

        if (doc.querySelectorAll) {
            var imgs = doc.querySelectorAll('img');
            for (var i = 0; i < imgs.length; i++) {
                (function(imgEl) {
                    var handleBrokenImg = function() {
                        if (imgEl.getAttribute('data-mb-img-blocked') === '1' || imgEl.getAttribute('data-mb-fallback-done') === '1') {
                            return;
                        }
                        imgEl.setAttribute('data-mb-fallback-done', '1');
                        var wAttr = parseInt(imgEl.getAttribute('width') || '0', 10);
                        var hAttr = parseInt(imgEl.getAttribute('height') || '0', 10);
                        // Silently hide tiny 1x1 tracking pixels; render compact pill for visible broken images
                        if ((wAttr > 0 && wAttr <= 3) || (hAttr > 0 && hAttr <= 3)) {
                            imgEl.style.display = 'none';
                        } else {
                            var badge = doc.createElement('span');
                            badge.className = 'mb-broken-img-badge';
                            var alt = (imgEl.getAttribute('alt') || '').trim();
                            badge.textContent = alt ? ('Image: ' + alt) : 'Image unavailable';
                            if (imgEl.parentNode) {
                                imgEl.parentNode.replaceChild(badge, imgEl);
                            }
                        }
                        updateHeight();
                    };

                    if (imgEl.complete) {
                        if (imgEl.naturalWidth === 0 && imgEl.getAttribute('data-mb-img-blocked') !== '1') {
                            handleBrokenImg();
                        }
                    } else if (imgEl.getAttribute('data-mb-img-bound') !== '1') {
                        imgEl.setAttribute('data-mb-img-bound', '1');
                        imgEl.addEventListener('load', updateHeight, { once: true });
                        imgEl.addEventListener('error', handleBrokenImg, { once: true });
                    }
                })(imgs[i]);
            }

            // Auto-collapse quoted thread history once document is ready inside email reader frames
            if (body && doc.readyState === 'complete' && (!iframe.id || iframe.id.indexOf('mb_reply_quote_preview') !== 0)) {
                mailboxCollapseQuotedInDoc(doc, updateHeight);
            }
        }
    } catch (e) {
        // Ignore cross-origin or detached frame errors
    }
}
window.mailboxResizeEmailFrame = mailboxResizeEmailFrame;

/**
 * Detect quoted email chains inside an isolated iframe document and collapse them behind a Gmail "..." toggle.
 */
function mailboxCollapseQuotedInDoc(doc, onToggle) {
    if (!doc || !doc.body || doc.body.getAttribute('data-mb-quote-collapsed') === '1') {
        return;
    }
    doc.body.setAttribute('data-mb-quote-collapsed', '1');

    var candidates = doc.body.querySelectorAll('.gmail_quote, blockquote[type="cite"], #divRplyFwdMsg, #appendonsend');
    var targetQuote = null;
    for (var i = 0; i < candidates.length; i++) {
        var el = candidates[i];
        // Skip nested quotes inside an already matched container
        if (el.parentElement && el.parentElement.closest && el.parentElement.closest('.gmail_quote, blockquote[type="cite"], #divRplyFwdMsg')) {
            continue;
        }
        // Only collapse if meaningful message content precedes the quote
        var bodyTextLen = (doc.body.textContent || '').trim().length;
        var quoteTextLen = (el.textContent || '').trim().length;
        if (bodyTextLen - quoteTextLen >= 15 && quoteTextLen >= 30) {
            targetQuote = el;
            break;
        }
    }

    if (!targetQuote || !targetQuote.parentNode) {
        return;
    }

    targetQuote.style.display = 'none';
    var btn = doc.createElement('button');
    btn.type = 'button';
    btn.className = 'mb-quote-toggle-btn';
    btn.title = 'Show trimmed content';
    btn.textContent = '\u2022\u2022\u2022';
    btn.addEventListener('click', function() {
        var isHidden = (targetQuote.style.display === 'none');
        targetQuote.style.display = isHidden ? '' : 'none';
        btn.title = isHidden ? 'Hide quoted content' : 'Show trimmed content';
        if (typeof onToggle === 'function') {
            setTimeout(onToggle, 30);
        }
    });
    targetQuote.parentNode.insertBefore(btn, targetQuote);
}

/**
 * Unblock external images in a specific isolated email frame.
 */
function mailboxShowImagesInFrame(frameId, btn) {
    var iframe = document.getElementById(frameId);
    if (!iframe) {
        return;
    }
    try {
        var doc = iframe.contentDocument || (iframe.contentWindow && iframe.contentWindow.document);
        if (doc) {
            var blocked = doc.querySelectorAll('img[data-mb-img-blocked="1"]');
            for (var i = 0; i < blocked.length; i++) {
                var img = blocked[i];
                var realSrc = img.getAttribute('data-mb-blocked-src');
                if (realSrc) {
                    img.setAttribute('src', realSrc);
                }
                img.removeAttribute('data-mb-img-blocked');
                img.removeAttribute('data-mb-img-bound');
                img.style.display = '';
                img.addEventListener('load', function() { mailboxResizeEmailFrame(iframe); }, { once: true });
            }
            mailboxResizeEmailFrame(iframe);
        }
    } catch (e) {}

    var bar = document.getElementById('trust_bar_' + frameId);
    if (bar) {
        bar.style.display = 'none';
    }
}
window.mailboxShowImagesInFrame = mailboxShowImagesInFrame;

/**
 * Persist trusted sender allowlist via AJAX and display blocked images immediately.
 */
function mailboxTrustSenderAndShow(frameId, senderEmail, btn) {
    mailboxShowImagesInFrame(frameId, btn);
    if (!senderEmail) {
        return;
    }
    if (typeof window.csrf_jquery_ajax_setup === 'function') {
        window.csrf_jquery_ajax_setup();
    }
    $.post(admin_url + 'mailbox/trust_sender_images', { sender_email: senderEmail }, function(res) {
        try {
            var data = typeof res === 'object' ? res : JSON.parse(res);
            if (data && data.success && typeof alert_float === 'function') {
                alert_float('success', data.message || 'Sender images trusted.');
            }
        } catch (e) {}
    });
}
window.mailboxTrustSenderAndShow = mailboxTrustSenderAndShow;

/**
 * Open Gmail-style Attachment Lightbox modal for images and PDFs.
 */
function mailboxOpenAttachmentModal(url, name, type) {
    var $modal = $('#mailboxAttachmentPreviewModal');
    if (!$modal.length) {
        window.open(url, '_blank');
        return;
    }
    $('#mbPreviewModalTitle').text(name || 'Attachment Preview');
    $('#mbPreviewModalDownload').attr('href', url).attr('download', name || '');
    $('#mbPreviewModalOpen').attr('href', url);

    var $body = $('#mbPreviewModalBody').empty();
    if (type === 'image') {
        var $img = $('<img>').attr('src', url).attr('alt', name || '').css({
            'max-width': '100%',
            'max-height': '70vh',
            'border-radius': '6px',
            'box-shadow': '0 4px 20px rgba(0,0,0,0.4)'
        });
        $body.append($img);
    } else if (type === 'pdf') {
        var $iframe = $('<iframe>').attr('src', url).css({
            'width': '100%',
            'height': '70vh',
            'border': '0',
            'border-radius': '6px',
            'background': '#fff'
        });
        $body.append($iframe);
    } else {
        $body.html('<p style="color:#e2e8f0;padding:30px;">Preview is not available for this file type. Use Download or Open above.</p>');
    }
    $modal.modal('show');
}
window.mailboxOpenAttachmentModal = mailboxOpenAttachmentModal;

/**
 * Expand inline Gmail Quick Reply card in Reply or Reply All mode.
 */
function mailboxOpenQuickReply(mode) {
    var $card = $('#mailbox_quick_reply_card');
    var $bar  = $('#mailbox_bottom_actions_bar');
    if (!$card.length) {
        return;
    }
    var isAll = (mode === 'replyall');
    var toVal = isAll ? ($card.attr('data-replyall-to') || '') : ($card.attr('data-reply-to') || '');
    var ccVal = isAll ? ($card.attr('data-replyall-cc') || '') : ($card.attr('data-reply-cc') || '');
    var subj  = isAll ? ($card.attr('data-replyall-subject') || '') : ($card.attr('data-reply-subject') || '');
    var act   = isAll ? ($card.attr('data-replyall-action') || '') : ($card.attr('data-reply-action') || '');
    var pop   = act;

    $('#qr_mode_label').text(isAll ? 'Reply All' : 'Reply');
    $('#qr_to').val(toVal);
    $('#qr_cc').val(ccVal);
    $('#qr_subject').val(subj);
    if (act) {
        $('#mailbox-quick-reply-form').attr('action', act);
    }
    if (pop) {
        $('#qr_popout_link').attr('href', pop);
    }
    if (ccVal.trim() !== '') {
        $('#qr_cc_row').show();
    } else {
        $('#qr_cc_row').hide();
    }

    $bar.hide();
    $card.slideDown(160, function() {
        $('#quick_reply_editor').focus();
    });
}
window.mailboxOpenQuickReply = mailboxOpenQuickReply;

/**
 * Pull hidden quoted message into TinyMCE on Reply/Forward if user clicks "Edit quoted text inline".
 */
function mailboxPullQuoteIntoEditor(btn) {
    var $payload = $('#mailbox_quoted_html_payload');
    var qHtml = $payload.length ? ($payload.val() || '').trim() : '';
    if (!qHtml) {
        return;
    }
    if (typeof tinymce !== 'undefined' && tinymce.get('body')) {
        var ed = tinymce.get('body');
        ed.setContent(ed.getContent() + '<br>' + qHtml);
    } else {
        var $ta = $('#body');
        $ta.val(($ta.val() || '') + '<br>' + qHtml);
    }
    $('#mailbox-compose-form').data('quoted-merged', '1');
    $('#mailbox-quoted-section').slideUp(150);
    if (typeof alert_float === 'function') {
        alert_float('info', 'Quoted message inserted into the editor.');
    }
}
window.mailboxPullQuoteIntoEditor = mailboxPullQuoteIntoEditor;

/**
 * Initialize clean TinyMCE editor without dashed table grid borders and multi-file attachment chips.
 */
function mailboxInitRichEditorsAndChips() {
    if ($('.mailbox-tinymce').length && typeof init_editor === 'function') {
        if (typeof tinymce !== 'undefined') {
            tinymce.remove('.mailbox-tinymce');
        }
        init_editor('.mailbox-tinymce', {
            plugins: ['advlist', 'autoresize', 'autosave', 'lists', 'link', 'image', 'codesample', 'code', 'fullscreen', 'media', 'table'],
            toolbar: 'fontfamily fontsize | forecolor backcolor | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image table | code',
            height: 260,
            min_height: 240,
            autoresize_max_height: 440,
            relative_urls: false,
            remove_script_host: false,
            convert_urls: false,
            content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; font-size: 14px; line-height: 1.6; color: #1e293b; } table, td, th { border-style: none !important; }'
        });
    }

    $(document).off('change.mbFiles', '.gmail-multi-file-input').on('change.mbFiles', '.gmail-multi-file-input', function() {
        var input = this;
        var $container = $(input).closest('[data-attach-container]');
        var $chips = $container.find('.gmail-attach-chips');
        if (!input._mbDt && typeof DataTransfer === 'function') {
            input._mbDt = new DataTransfer();
        }
        if (input._mbDt && input.files && input.files.length) {
            for (var i = 0; i < input.files.length; i++) {
                var f = input.files[i];
                var dup = false;
                for (var j = 0; j < input._mbDt.files.length; j++) {
                    if (input._mbDt.files[j].name === f.name && input._mbDt.files[j].size === f.size) {
                        dup = true;
                        break;
                    }
                }
                if (!dup) {
                    input._mbDt.items.add(f);
                }
            }
            input.files = input._mbDt.files;
        }
        mailboxRenderAttachmentChips($container, input);
    });
}

function mailboxRenderAttachmentChips($container, input) {
    var $chips = $container.find('.gmail-attach-chips').empty();
    if (!input.files || !input.files.length) {
        return;
    }
    var formatSz = function(bytes) {
        if (!bytes) return '';
        var kb = bytes / 1024;
        return kb >= 1024 ? (kb / 1024).toFixed(1) + ' MB' : Math.max(1, Math.round(kb)) + ' KB';
    };
    for (var i = 0; i < input.files.length; i++) {
        (function(idx, file) {
            var $chip = $('<div class="gmail-attach-chip"></div>');
            $chip.append($('<i class="fa fa-paperclip"></i>'));
            $chip.append($('<span class="chip-name"></span>').text(file.name));
            var sz = formatSz(file.size);
            if (sz) {
                $chip.append($('<span class="chip-size"></span>').text(sz));
            }
            var $rm = $('<button type="button" class="chip-remove" title="Remove">&times;</button>');
            $rm.on('click', function() {
                if (input._mbDt && typeof DataTransfer === 'function') {
                    var nextDt = new DataTransfer();
                    for (var k = 0; k < input._mbDt.files.length; k++) {
                        if (k !== idx) { nextDt.items.add(input._mbDt.files[k]); }
                    }
                    input._mbDt = nextDt;
                    input.files = nextDt.files;
                } else {
                    input.value = '';
                }
                mailboxRenderAttachmentChips($container, input);
            });
            $chip.append($rm);
            $chips.append($chip);
        })(i, input.files[i]);
    }
}

function mailboxResizeAllEmailFrames(root) {
    var scope = root ? document.querySelector(root) : document;
    if (!scope || !scope.querySelectorAll) {
        return;
    }
    var frames = scope.querySelectorAll('iframe.mailbox-email-frame');
    for (var i = 0; i < frames.length; i++) {
        mailboxResizeEmailFrame(frames[i]);
    }
}
window.mailboxResizeAllEmailFrames = mailboxResizeAllEmailFrames;

/**
 * Wrap raw email HTML for isolated iframe srcdoc rendering in JS modals.
 */
function mailboxBuildIsolatedEmailDoc(rawHtml) {
    var clean = String(rawHtml || '');
    clean = clean.replace(/<(script|iframe|object|embed|applet)\b[^>]*>[\s\S]*?<\/\1>/gi, '');
    clean = clean.replace(/<(script|iframe|object|embed|applet)\b[^>]*\/?>/gi, '');
    clean = clean.replace(/<meta\b[^>]*http-equiv\s*=\s*["']?refresh["']?[^>]*>/gi, '');
    clean = clean.replace(/\son\w+\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi, '');
    clean = clean.replace(/javascript\s*:/gi, '');

    var styleMatches = clean.match(/<style\b[^>]*>[\s\S]*?<\/style>/gi) || [];
    var extractedStyles = styleMatches.join('\n');
    clean = clean.replace(/<style\b[^>]*>[\s\S]*?<\/style>/gi, '');

    clean = clean.replace(/<!DOCTYPE[^>]*>/gi, '');
    clean = clean.replace(/<\/?(?:html|head)\b[^>]*>/gi, '');
    clean = clean.replace(/<(title|base|link|meta|xml)\b[^>]*>(?:[\s\S]*?<\/\1>)?/gi, '');
    // Only unwrap <body> if it wraps the entire email; convert nested quoted <body> tags into <div> without discarding reply text above them
    var bodyMatch = clean.match(/^\s*<body\b[^>]*>([\s\S]*)<\/body>\s*$/i);
    if (bodyMatch) {
        clean = bodyMatch[1];
    } else {
        clean = clean.replace(/<body\b([^>]*)>/gi, '<div$1>').replace(/<\/body\s*>/gi, '</div>');
    }
    // Unwrap Google Image Proxy fragments pointing back to local CRM / corporate module images
    clean = clean.replace(/(<img\b[^>]*\bsrc\s*=\s*["'])https?:\/\/ci\d*\.googleusercontent\.com\/[^"'#]+#(https?:\/\/[^"']*?\/modules\/(?:mailbox|si_custom_theme)\/assets\/images\/[^"']*)(["'])/gi, '$1$2$3');

    return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><base target="_blank">'
        + '<style>html, body { margin: 0; padding: 0; background: transparent; color: #1e293b; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; font-size: 14px; line-height: 1.6; overflow-wrap: break-word; word-wrap: break-word; } img, video, svg { max-width: 100%; height: auto; } table { max-width: 100%; } pre, code { white-space: pre-wrap; word-break: break-word; max-width: 100%; } a { color: #2563eb; }</style>'
        + extractedStyles
        + '<style>html { height: auto !important; min-height: 0 !important; overflow-x: auto !important; overflow-y: hidden !important; } body { height: auto !important; min-height: 0 !important; width: 100% !important; box-sizing: border-box !important; overflow-x: auto !important; overflow-y: hidden !important; }</style>'
        + '</head><body>' + clean + '</body></html>';
}
window.mailboxBuildIsolatedEmailDoc = mailboxBuildIsolatedEmailDoc;

function mailboxRenderIsolatedFrame(iframe, rawHtml) {
    if (!iframe) {
        return;
    }
    iframe._mbObsBound = false;
    iframe.onload = function() {
        mailboxResizeEmailFrame(iframe);
    };
    iframe.srcdoc = mailboxBuildIsolatedEmailDoc(rawHtml);
}
window.mailboxRenderIsolatedFrame = mailboxRenderIsolatedFrame;

(function() {
    var bindFrameResizeHooks = function() {
        mailboxResizeAllEmailFrames();
        if (typeof jQuery !== 'undefined') {
            mailboxInitRichEditorsAndChips();
        }
        window.addEventListener('resize', function() {
            mailboxResizeAllEmailFrames();
        });
        if (typeof jQuery !== 'undefined') {
            jQuery(document).on('shown.bs.modal', function(e) {
                if (e && e.target) {
                    var frames = e.target.querySelectorAll('iframe.mailbox-email-frame');
                    for (var i = 0; i < frames.length; i++) {
                        mailboxResizeEmailFrame(frames[i]);
                    }
                }
            });
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindFrameResizeHooks);
    } else {
        bindFrameResizeHooks();
    }
})();