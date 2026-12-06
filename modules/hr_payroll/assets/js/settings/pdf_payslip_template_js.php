<script>
	
	$(function() {
		'use strict';
		
		appValidateForm($('.pdf-payslip-template-form'), {
			'name': 'required',
			'payslip_template_id': 'required',
		});
	});

	var savedRange = null;

	function save_editor_selection() {
		var sel = window.getSelection();
		if (sel && sel.rangeCount > 0) {
			var range = sel.getRangeAt(0);
			var editorEl = document.getElementById('payslip_template_editor');
			if (editorEl && editorEl.contains(range.commonAncestorContainer)) {
				savedRange = range.cloneRange();
			}
		}
	}

	function get_payslip_editor() {
		if (typeof tinymce === 'undefined') {
			return null;
		}
		var ed = tinymce.get('payslip_template_editor');
		if (ed && ed.initialized && !ed.destroyed) {
			return ed;
		}
		return null;
	}

	function sync_editor_to_inputs() {
		var content = '';
		var $textarea = $('#payslip_template_content');

		if (!$textarea.hasClass('hide') && $textarea.is(':visible')) {
			content = $textarea.val();
			$('#payslip_template_editor').html(content);
		} else {
			var editor = get_payslip_editor();
			if (editor) {
				content = editor.getContent();
			} else {
				content = $('#payslip_template_editor').html();
			}
		}

		if (content && content.indexOf('editor-add-content-notice') !== -1) {
			content = '';
		}

		$('#payslip_template_content').val(content);
		$('#payslip_template_mce_0').val(content);
	}

	var predefined_payslip_templates = {
		corporate: '<div style="font-family: Arial, Helvetica, sans-serif; color: #1e293b; max-width: 800px; margin: 0 auto; padding: 20px;">' +
			'<table style="width: 100%; border-bottom: 2px solid #2563eb; padding-bottom: 12px; margin-bottom: 18px;">' +
			'<tr>' +
			'<td style="width: 60%; vertical-align: middle;">' +
			'<h2 style="margin: 0; color: #1e40af; font-size: 22px;">{companyname}</h2>' +
			'<p style="margin: 4px 0 0; color: #64748b; font-size: 13px;">Official Monthly Payslip</p>' +
			'</td>' +
			'<td style="width: 40%; text-align: right; vertical-align: middle;">' +
			'<p style="margin: 0; font-size: 13px;"><strong>Pay Period:</strong> {payslip_range}</p>' +
			'<p style="margin: 4px 0 0; font-size: 13px;"><strong>Payment Date:</strong> {payment_run_date}</p>' +
			'<p style="margin: 4px 0 0; font-size: 13px;"><strong>Payslip No:</strong> #{pay_slip_number}</p>' +
			'</td>' +
			'</tr>' +
			'</table>' +
			'<table style="width: 100%; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; margin-bottom: 18px; font-size: 13px;">' +
			'<tr>' +
			'<td style="width: 50%; padding: 4px 8px;"><strong>Employee Name:</strong> {employee_name}</td>' +
			'<td style="width: 50%; padding: 4px 8px;"><strong>Employee ID:</strong> {employee_number}</td>' +
			'</tr>' +
			'<tr>' +
			'<td style="padding: 4px 8px;"><strong>Department:</strong> {dept_name}</td>' +
			'<td style="padding: 4px 8px;"><strong>Workdays (Std / Actual):</strong> {standard_workday} / {actual_workday}</td>' +
			'</tr>' +
			'<tr>' +
			'<td style="padding: 4px 8px;"><strong>Paid / Unpaid Leave:</strong> {paid_leave} / {unpaid_leave}</td>' +
			'<td style="padding: 4px 8px;"><strong>Onsite Hours:</strong> {total_onsite_hours} hrs</td>' +
			'<td style="padding: 4px 8px;"><strong>Remote Hours:</strong> {total_remote_hours} hrs</td>' +
			'</tr>' +
			'<tr>' +
			'<td style="padding: 4px 8px;"><strong>Total Work Hours:</strong> <strong style="color: #2563eb;">{total_work_hours} hrs</strong></td>' +
			'<td style="padding: 4px 8px;"><strong>Tax Code:</strong> {income_tax_code}</td>' +
			'</tr>' +
			'</table>' +
			'<table style="width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 13px;">' +
			'<thead>' +
			'<tr style="background: #1e40af; color: #ffffff;">' +
			'<th style="padding: 10px; text-align: left; width: 35%; border: 1px solid #1e40af;">Earnings & Additions</th>' +
			'<th style="padding: 10px; text-align: right; width: 15%; border: 1px solid #1e40af;">Amount</th>' +
			'<th style="padding: 10px; text-align: left; width: 35%; border: 1px solid #1e40af;">Deductions</th>' +
			'<th style="padding: 10px; text-align: right; width: 15%; border: 1px solid #1e40af;">Amount</th>' +
			'</tr>' +
			'</thead>' +
			'<tbody>' +
			'<tr>' +
			'<td style="padding: 8px 10px; border: 1px solid #e2e8f0;">Basic Formal Salary</td>' +
			'<td style="padding: 8px 10px; text-align: right; border: 1px solid #e2e8f0;">{salary_of_the_formal_contract}</td>' +
			'<td style="padding: 8px 10px; border: 1px solid #e2e8f0;">PAYE Income Tax</td>' +
			'<td style="padding: 8px 10px; text-align: right; border: 1px solid #e2e8f0;">{income_tax_paye}</td>' +
			'</tr>' +
			'<tr>' +
			'<td style="padding: 8px 10px; border: 1px solid #e2e8f0;">Performance & KPI Bonus</td>' +
			'<td style="padding: 8px 10px; text-align: right; border: 1px solid #e2e8f0;">{bonus_kpi}</td>' +
			'<td style="padding: 8px 10px; border: 1px solid #e2e8f0;">Statutory Insurance & Pension</td>' +
			'<td style="padding: 8px 10px; text-align: right; border: 1px solid #e2e8f0;">{total_insurance}</td>' +
			'</tr>' +
			'<tr>' +
			'<td style="padding: 8px 10px; border: 1px solid #e2e8f0;">Sales Commissions</td>' +
			'<td style="padding: 8px 10px; text-align: right; border: 1px solid #e2e8f0;">{commission_amount}</td>' +
			'<td style="padding: 8px 10px; border: 1px solid #e2e8f0;">Other Deductions</td>' +
			'<td style="padding: 8px 10px; text-align: right; border: 1px solid #e2e8f0;">{total_deductions}</td>' +
			'</tr>' +
			'<tr>' +
			'<td style="padding: 8px 10px; border: 1px solid #e2e8f0;">Task / Overtime Salary</td>' +
			'<td style="padding: 8px 10px; text-align: right; border: 1px solid #e2e8f0;">{salary_from_tasks}</td>' +
			'<td style="padding: 8px 10px; border: 1px solid #e2e8f0;">-</td>' +
			'<td style="padding: 8px 10px; text-align: right; border: 1px solid #e2e8f0;">-</td>' +
			'</tr>' +
			'<tr style="background: #f1f5f9; font-weight: bold;">' +
			'<td style="padding: 9px 10px; border: 1px solid #cbd5e1;">TOTAL GROSS EARNINGS</td>' +
			'<td style="padding: 9px 10px; text-align: right; border: 1px solid #cbd5e1; color: #15803d;">{gross_pay}</td>' +
			'<td style="padding: 9px 10px; border: 1px solid #cbd5e1;">TOTAL DEDUCTIONS</td>' +
			'<td style="padding: 9px 10px; text-align: right; border: 1px solid #cbd5e1; color: #b91c1c;">{total_deductions}</td>' +
			'</tr>' +
			'</tbody>' +
			'</table>' +
			'<table style="width: 100%; border: 2px solid #2563eb; border-radius: 6px; background: #eff6ff; margin-bottom: 20px;">' +
			'<tr>' +
			'<td style="padding: 12px 18px; font-size: 14px; font-weight: bold; color: #1e40af;">' +
			'NET TAKE-HOME PAY:' +
			'</td>' +
			'<td style="padding: 12px 18px; text-align: right; font-size: 20px; font-weight: bold; color: #1d4ed8;">' +
			'{net_pay}' +
			'</td>' +
			'</tr>' +
			'</table>' +
			'<p style="text-align: center; font-size: 11px; color: #94a3b8; margin-top: 25px; border-top: 1px solid #e2e8f0; padding-top: 10px;">' +
			'This is a computer-generated payslip issued by {companyname}. No physical signature is required.' +
			'</p>' +
			'</div>',

		detailed: '<div style="font-family: Arial, Helvetica, sans-serif; color: #1e293b; max-width: 800px; margin: 0 auto; padding: 20px;">' +
			'<table style="width: 100%; margin-bottom: 18px;">' +
			'<tr>' +
			'<td style="vertical-align: top;">' +
			'<h2 style="margin: 0; color: #0f172a; font-size: 22px; font-weight: 800;">{companyname}</h2>' +
			'<p style="margin: 2px 0; color: #64748b; font-size: 12px;">Executive Payroll & Hybrid Attendance Statement</p>' +
			'</td>' +
			'<td style="text-align: right; vertical-align: top;">' +
			'<span style="display: inline-block; background: #0f172a; color: #ffffff; padding: 5px 12px; border-radius: 4px; font-weight: bold; font-size: 12px;">PAYSLIP #{pay_slip_number}</span>' +
			'<p style="margin: 6px 0 0; color: #475569; font-size: 12px;"><strong>Pay Period:</strong> {payslip_range}</p>' +
			'</td>' +
			'</tr>' +
			'</table>' +
			'<table style="width: 100%; border: 1px solid #cbd5e1; border-collapse: collapse; margin-bottom: 18px; font-size: 12px;">' +
			'<tr style="background: #f8fafc;">' +
			'<th colspan="2" style="padding: 8px 12px; text-align: left; border: 1px solid #cbd5e1; color: #334155;">EMPLOYEE PROFILE</th>' +
			'<th colspan="2" style="padding: 8px 12px; text-align: left; border: 1px solid #cbd5e1; color: #334155;">HYBRID ATTENDANCE & HOURS</th>' +
			'</tr>' +
			'<tr>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1; width: 25%;"><strong>Employee:</strong></td>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1; width: 25%;">{employee_name} ({employee_number})</td>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1; width: 25%;"><strong>Onsite Task Hours:</strong></td>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1; width: 25%;">{total_onsite_task_hours} hrs</td>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1; width: 25%;"><strong>Total Onsite Hours:</strong></td>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1; width: 25%;"><strong>{total_onsite_hours} hrs</strong></td>' +
			'</tr>' +
			'<tr>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1;"><strong>Department:</strong></td>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1;">{dept_name}</td>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1;"><strong>Remote Task Hours:</strong></td>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1;">{total_remote_task_hours} hrs</td>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1;"><strong>Total Remote Hours:</strong></td>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1;"><strong>{total_remote_hours} hrs</strong></td>' +
			'</tr>' +
			'<tr>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1;"><strong>Days (Std / Actual):</strong></td>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1;">{standard_workday} / {actual_workday}</td>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1;"><strong>Total Productive Hours:</strong></td>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1;">{total_hours_by_tasks} hrs</td>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1;"><strong>Total Work Hours:</strong></td>' +
			'<td style="padding: 6px 12px; border: 1px solid #cbd5e1;"><strong style="color: #2563eb;">{total_work_hours} hrs</strong></td>' +
			'</tr>' +
			'</table>' +
			'<table style="width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 12px;">' +
			'<thead>' +
			'<tr style="background: #334155; color: #ffffff;">' +
			'<th style="padding: 8px 10px; text-align: left; border: 1px solid #334155;">Line Item Description</th>' +
			'<th style="padding: 8px 10px; text-align: center; border: 1px solid #334155;">Category</th>' +
			'<th style="padding: 8px 10px; text-align: right; border: 1px solid #334155;">Earnings (+)</th>' +
			'<th style="padding: 8px 10px; text-align: right; border: 1px solid #334155;">Deductions (-)</th>' +
			'</tr>' +
			'</thead>' +
			'<tbody>' +
			'<tr>' +
			'<td style="padding: 7px 10px; border: 1px solid #e2e8f0;">Base Monthly Salary</td>' +
			'<td style="padding: 7px 10px; text-align: center; border: 1px solid #e2e8f0; color: #64748b;">Contract</td>' +
			'<td style="padding: 7px 10px; text-align: right; border: 1px solid #e2e8f0;">{salary_of_the_formal_contract}</td>' +
			'<td style="padding: 7px 10px; text-align: right; border: 1px solid #e2e8f0;">-</td>' +
			'</tr>' +
			'<tr>' +
			'<td style="padding: 7px 10px; border: 1px solid #e2e8f0;">Task Work / Production Pay</td>' +
			'<td style="padding: 7px 10px; text-align: center; border: 1px solid #e2e8f0; color: #64748b;">Hourly/Task</td>' +
			'<td style="padding: 7px 10px; text-align: right; border: 1px solid #e2e8f0;">{salary_from_tasks}</td>' +
			'<td style="padding: 7px 10px; text-align: right; border: 1px solid #e2e8f0;">-</td>' +
			'</tr>' +
			'<tr>' +
			'<td style="padding: 7px 10px; border: 1px solid #e2e8f0;">Sales Commission</td>' +
			'<td style="padding: 7px 10px; text-align: center; border: 1px solid #e2e8f0; color: #64748b;">Commission</td>' +
			'<td style="padding: 7px 10px; text-align: right; border: 1px solid #e2e8f0;">{commission_amount}</td>' +
			'<td style="padding: 7px 10px; text-align: right; border: 1px solid #e2e8f0;">-</td>' +
			'</tr>' +
			'<tr>' +
			'<td style="padding: 7px 10px; border: 1px solid #e2e8f0;">Performance KPI Bonus</td>' +
			'<td style="padding: 7px 10px; text-align: center; border: 1px solid #e2e8f0; color: #64748b;">Bonus</td>' +
			'<td style="padding: 7px 10px; text-align: right; border: 1px solid #e2e8f0;">{bonus_kpi}</td>' +
			'<td style="padding: 7px 10px; text-align: right; border: 1px solid #e2e8f0;">-</td>' +
			'</tr>' +
			'<tr>' +
			'<td style="padding: 7px 10px; border: 1px solid #e2e8f0;">PAYE Income Tax Withholding</td>' +
			'<td style="padding: 7px 10px; text-align: center; border: 1px solid #e2e8f0; color: #64748b;">Statutory</td>' +
			'<td style="padding: 7px 10px; text-align: right; border: 1px solid #e2e8f0;">-</td>' +
			'<td style="padding: 7px 10px; text-align: right; border: 1px solid #e2e8f0;">{income_tax_paye}</td>' +
			'</tr>' +
			'<tr>' +
			'<td style="padding: 7px 10px; border: 1px solid #e2e8f0;">Health & Social Insurance</td>' +
			'<td style="padding: 7px 10px; text-align: center; border: 1px solid #e2e8f0; color: #64748b;">Statutory</td>' +
			'<td style="padding: 7px 10px; text-align: right; border: 1px solid #e2e8f0;">-</td>' +
			'<td style="padding: 7px 10px; text-align: right; border: 1px solid #e2e8f0;">{total_insurance}</td>' +
			'</tr>' +
			'<tr>' +
			'<td style="padding: 7px 10px; border: 1px solid #e2e8f0;">Other Payroll Deductions</td>' +
			'<td style="padding: 7px 10px; text-align: center; border: 1px solid #e2e8f0; color: #64748b;">General</td>' +
			'<td style="padding: 7px 10px; text-align: right; border: 1px solid #e2e8f0;">-</td>' +
			'<td style="padding: 7px 10px; text-align: right; border: 1px solid #e2e8f0;">{total_deductions}</td>' +
			'</tr>' +
			'<tr style="background: #f1f5f9; font-weight: bold;">' +
			'<td colspan="2" style="padding: 9px 10px; border: 1px solid #cbd5e1;">TOTALS</td>' +
			'<td style="padding: 9px 10px; text-align: right; border: 1px solid #cbd5e1; color: #15803d;">{gross_pay}</td>' +
			'<td style="padding: 9px 10px; text-align: right; border: 1px solid #cbd5e1; color: #b91c1c;">{total_deductions}</td>' +
			'</tr>' +
			'</tbody>' +
			'</table>' +
			'<table style="width: 100%; border: 2px solid #0f172a; background: #f8fafc; margin-bottom: 25px;">' +
			'<tr>' +
			'<td style="padding: 12px 18px;">' +
			'<div style="font-size: 11px; text-transform: uppercase; color: #64748b;">Total Net Remittance</div>' +
			'<div style="font-size: 20px; font-weight: 800; color: #0f172a;">{net_pay}</div>' +
			'</td>' +
			'<td style="padding: 12px 18px; text-align: right; font-size: 12px; color: #475569;">' +
			'Disbursement Date: <strong>{payment_run_date}</strong>' +
			'</td>' +
			'</tr>' +
			'</table>' +
			'<table style="width: 100%; margin-top: 35px; font-size: 12px;">' +
			'<tr>' +
			'<td style="width: 50%; padding-right: 35px;">' +
			'<div style="border-bottom: 1px solid #94a3b8; height: 30px;"></div>' +
			'<p style="margin: 6px 0 0; color: #64748b;">Authorized Signatory (HR / Finance)</p>' +
			'</td>' +
			'<td style="width: 50%; padding-left: 35px;">' +
			'<div style="border-bottom: 1px solid #94a3b8; height: 30px;"></div>' +
			'<p style="margin: 6px 0 0; color: #64748b;">Employee Acknowledgment / Date</p>' +
			'</td>' +
			'</tr>' +
			'</table>' +
			'</div>',

		minimalist: '<div style="font-family: Arial, Helvetica, sans-serif; color: #333; max-width: 700px; margin: 0 auto; padding: 15px;">' +
			'<div style="text-align: center; margin-bottom: 18px;">' +
			'<h3 style="margin: 0; color: #111; font-size: 20px;">{companyname}</h3>' +
			'<p style="margin: 3px 0; font-size: 13px; color: #666;">Salary Payslip: <strong>{payslip_range}</strong></p>' +
			'</div>' +
			'<table style="width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 13px;">' +
			'<tr style="border-bottom: 1px solid #ddd;">' +
			'<td style="padding: 7px 0;"><strong>Employee:</strong> {employee_name} ({employee_number})</td>' +
			'<td style="padding: 7px 0; text-align: right;"><strong>Department:</strong> {dept_name}</td>' +
			'</tr>' +
			'<tr style="border-bottom: 1px solid #ddd;">' +
			'<td style="padding: 7px 0;"><strong>Days Worked:</strong> {actual_workday} of {standard_workday}</td>' +
			'<td style="padding: 7px 0; text-align: right;"><strong>Payment Date:</strong> {payment_run_date}</td>' +
			'</tr>' +
			'</table>' +
			'<table style="width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 13px;">' +
			'<tr style="border-bottom: 1px solid #eee;">' +
			'<td style="padding: 9px 0;">Gross Earnings</td>' +
			'<td style="padding: 9px 0; text-align: right; font-weight: bold; color: #15803d;">{gross_pay}</td>' +
			'</tr>' +
			'<tr style="border-bottom: 1px solid #eee;">' +
			'<td style="padding: 9px 0;">Total Deductions (PAYE & Insurance)</td>' +
			'<td style="padding: 9px 0; text-align: right; color: #b91c1c;">-{total_deductions}</td>' +
			'</tr>' +
			'<tr style="border-top: 2px solid #333; font-size: 16px;">' +
			'<td style="padding: 11px 0; font-weight: bold;">Net Take-Home Pay</td>' +
			'<td style="padding: 11px 0; text-align: right; font-weight: bold; color: #1d4ed8;">{net_pay}</td>' +
			'</tr>' +
			'</table>' +
			'<p style="text-align: center; font-size: 11px; color: #888; margin-top: 25px;">' +
			'Confidential payslip generated automatically by {companyname}.' +
			'</p>' +
			'</div>'
	};

	function load_predefined_template(type) {
		type = type || 'corporate';
		var templateHtml = predefined_payslip_templates[type] || predefined_payslip_templates['corporate'];

		var currentContent = ($('#payslip_template_content').val() || '').trim();
		if (currentContent !== '' && currentContent.indexOf('template-starter-card') === -1 && currentContent.indexOf('editor-add-content-notice') === -1) {
			if (!confirm('Loading a predefined template will replace your current editor content. Do you want to proceed?')) {
				return;
			}
		}

		// Remove starter cards and notices
		$('.template-starter-card, .editor-add-content-notice').remove();

		var editor = get_payslip_editor();
		if (editor) {
			editor.setContent(templateHtml);
			editor.focus();
		} else {
			var $editor = $('#payslip_template_editor');
			$editor.html(templateHtml).focus();
		}

		$('#payslip_template_content').val(templateHtml);
		$('#payslip_template_mce_0').val(templateHtml);
		sync_editor_to_inputs();

		if (typeof alert_float === 'function') {
			alert_float('success', 'Predefined template loaded successfully!');
		}
	}

	function format_editor(command, value) {
		value = value || null;
		var editor = get_payslip_editor();
		if (editor) {
			editor.focus();
			editor.execCommand(command, false, value);
		} else {
			var el = document.getElementById('payslip_template_editor');
			if (el) {
				el.focus();
			}
			if (savedRange) {
				try {
					var sel = window.getSelection();
					sel.removeAllRanges();
					sel.addRange(savedRange);
				} catch(e) {}
			}
			document.execCommand(command, false, value);
			save_editor_selection();
		}
		sync_editor_to_inputs();
	}

	function insert_raw_html_at_cursor(html) {
		$('.editor-add-content-notice').remove();
		var editor = get_payslip_editor();
		if (editor) {
			editor.focus();
			editor.execCommand('mceInsertContent', false, html);
		} else {
			var $editor = $('#payslip_template_editor');
			$editor.focus();
			var inserted = false;
			var sel = window.getSelection();

			if (savedRange) {
				try {
					sel.removeAllRanges();
					sel.addRange(savedRange);
				} catch(e) {}
			}

			if (sel && sel.rangeCount > 0) {
				var range = sel.getRangeAt(0);
				if ($editor[0].contains(range.commonAncestorContainer)) {
					range.deleteContents();
					var el = document.createElement('div');
					el.innerHTML = html;
					var frag = document.createDocumentFragment(), node, lastNode;
					while ((node = el.firstChild)) {
						lastNode = frag.appendChild(node);
					}
					range.insertNode(frag);
					if (lastNode) {
						range = range.cloneRange();
						range.setStartAfter(lastNode);
						range.collapse(true);
						sel.removeAllRanges();
						sel.addRange(range);
						savedRange = range.cloneRange();
					}
					inserted = true;
				}
			}

			if (!inserted) {
				$editor.append(html);
			}
		}
		sync_editor_to_inputs();
	}

	function insert_editor_table() {
		var tableHtml = '<table border="1" cellpadding="6" cellspacing="0" style="width: 100%; border-collapse: collapse; margin: 12px 0;"><thead><tr style="background:#f2f4f7;"><th style="padding:6px 10px; border:1px solid #ddd;">Description</th><th style="padding:6px 10px; border:1px solid #ddd; text-align:right;">Earnings</th><th style="padding:6px 10px; border:1px solid #ddd; text-align:right;">Deductions</th></tr></thead><tbody><tr><td style="padding:6px 10px; border:1px solid #ddd;">Basic Salary</td><td style="padding:6px 10px; border:1px solid #ddd; text-align:right;">{gross_pay}</td><td style="padding:6px 10px; border:1px solid #ddd; text-align:right;"></td></tr><tr><td style="padding:6px 10px; border:1px solid #ddd;">PAYE Tax</td><td style="padding:6px 10px; border:1px solid #ddd; text-align:right;"></td><td style="padding:6px 10px; border:1px solid #ddd; text-align:right;">{income_tax}</td></tr></tbody></table><p><br></p>';
		insert_raw_html_at_cursor(tableHtml);
	}

	function toggle_editor_code_view() {
		var $div = $('#payslip_template_editor');
		var $textarea = $('#payslip_template_content');
		var $btn = $('#toggle_code_view_btn');

		if ($textarea.hasClass('hide')) {
			sync_editor_to_inputs();
			$div.hide();
			$textarea.removeClass('hide').show().focus();
			$btn.addClass('btn-info').removeClass('btn-default').html('<i class="fa fa-eye"></i> Visual');
		} else {
			var html = $textarea.val();
			$div.html(html).show();
			$textarea.addClass('hide').hide();
			$btn.addClass('btn-default').removeClass('btn-info').html('<i class="fa fa-code"></i> HTML');
			sync_editor_to_inputs();
		}
	}

	function insert_merge_field(field, clickedElement) {
		var key = '';
		if (typeof field === 'string') {
			key = field.trim();
		} else if (field) {
			key = $(field).attr('data-key') || $(field).data('key') || $(field).text().trim();
		}
		if (!key) {
			return;
		}

		if (key.indexOf('{') === -1) {
			key = '{' + key + '}';
		}

		// Remove notice placeholder
		$('.editor-add-content-notice').remove();
		var $editor = $('#payslip_template_editor');
		if ($editor.find('.editor-add-content-notice').length > 0) {
			$editor.html('');
		}

		var $textarea = $('#payslip_template_content');
		if (!$textarea.hasClass('hide') && $textarea.is(':visible')) {
			var ta = $textarea[0];
			var start = ta.selectionStart || 0;
			var end = ta.selectionEnd || 0;
			var val = ta.value;
			ta.value = val.substring(0, start) + key + val.substring(end);
			ta.selectionStart = ta.selectionEnd = start + key.length;
			ta.focus();
			$editor.html(ta.value);
			$('#payslip_template_mce_0').val(ta.value);
		} else {
			var editor = get_payslip_editor();
			if (editor) {
				editor.focus();
				editor.execCommand('mceInsertContent', false, key);
			} else {
				$editor.focus();
				var inserted = false;
				var sel = window.getSelection();

				if (savedRange) {
					try {
						sel.removeAllRanges();
						sel.addRange(savedRange);
					} catch(e) {}
				}

				if (sel && sel.rangeCount > 0) {
					var range = sel.getRangeAt(0);
					if ($editor[0].contains(range.commonAncestorContainer)) {
						range.deleteContents();
						var textNode = document.createTextNode(key);
						range.insertNode(textNode);
						range.setStartAfter(textNode);
						range.setEndAfter(textNode);
						sel.removeAllRanges();
						sel.addRange(range);
						savedRange = range.cloneRange();
						inserted = true;
					}
				}

				if (!inserted) {
					$editor.append(document.createTextNode(' ' + key + ' '));
				}
			}
			sync_editor_to_inputs();
		}

		// Instant visual feedback on clicked row
		var targetItem = clickedElement ? $(clickedElement) : $('.merge-field-item[data-key="' + key + '"]');
		if (targetItem.length) {
			targetItem.css('background-color', '#dff0d8');
			setTimeout(function() {
				targetItem.css('background-color', '');
			}, 350);
		}

		if (typeof alert_float === 'function') {
			alert_float('success', 'Inserted ' + key);
		}
	}

	// Safe TinyMCE initialization
	if (typeof tinymce !== 'undefined') {
		try {
			tinymce.init({
				selector: '#payslip_template_editor',
				inline: true,
				menubar: false,
				plugins: 'advlist autolink lists link image table hr pagebreak code paste',
				plugins: 'autolink lists link table code',
				toolbar: false,
				setup: function (editor) {
					editor.on('init', function () {
						editor.initialized = true;
						$('.tox-notification, .mce-notification').remove();
					});
					editor.on('change keyup paste NodeChange blur', function () {
						sync_editor_to_inputs();
					});
					editor.on('focus', function () {
						if (typeof $.Shortcuts !== 'undefined') {
							$.Shortcuts.stop();
						}
					});
					editor.on('blur', function () {
						if (typeof $.Shortcuts !== 'undefined') {
							$.Shortcuts.start();
						}
					});
				}
			});
		} catch (e) {
			console.warn('TinyMCE init error, falling back to native editor:', e);
		}
	}

	$(document).ready(function() {
		// Clean up any stray notification toasts from missing legacy plugins
		$('.tox-notification, .mce-notification').remove();
		setTimeout(function() {
			$('.tox-notification, .mce-notification').remove();
		}, 300);
		// Track cursor position in native editor
		$('#payslip_template_editor').on('keyup mouseup focus blur input paste', function() {
			save_editor_selection();
			sync_editor_to_inputs();
		});

		// Merge field click handler
		$(document).on('click', '.merge-field-item', function(e) {
			e.preventDefault();
			var key = $(this).attr('data-key');
			insert_merge_field(key, this);
		});

		// Merge fields search filter
		$('#search_merge_fields').on('keyup input', function() {
			var q = $(this).val().toLowerCase().trim();
			$('#merge_fields_list .merge-field-item').each(function() {
				var name = $(this).find('.merge-field-name').text().toLowerCase();
				var key = ($(this).attr('data-key') || '').toLowerCase();
				if (q === '' || name.indexOf(q) !== -1 || key.indexOf(q) !== -1) {
					$(this).show();
				} else {
					$(this).hide();
				}
			});
		});

		// Clear notice when clicking "click to add content"
		$('body').on('click', '.editor-add-content-notice', function() {
			var editor = get_payslip_editor();
			if (editor) {
				editor.setContent('');
				editor.focus();
			} else {
				$(this).remove();
				$('#payslip_template_editor').focus();
			}
		});

		// Ensure editor content is synced to hidden inputs before form submit
		$('.pdf-payslip-template-form').on('submit', function() {
			sync_editor_to_inputs();
		});

		$('button[type="submit"]').on('click', function() {
			sync_editor_to_inputs();
		});
	});

</script>
