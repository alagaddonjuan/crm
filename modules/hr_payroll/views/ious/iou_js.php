<script>
$(function(){
    "use strict";

    var current_status_filter = 'all';

    // Initialize DataTable
    var IouServerParams = {
        'status_filter': '[name="status_filter_val"]'
    };

    $('body').append('<input type="hidden" name="status_filter_val" value="all">');

    var iouTable = $('#table_hr_ious').DataTable({
        "processing": true,
        "serverSide": true,
        "autoWidth": false,
        "order": [[1, "desc"]],
        "ajax": {
            "url": admin_url + 'hr_payroll/iou_table',
            "type": "POST",
            "data": function(d) {
                d.status_filter = $('input[name="status_filter_val"]').val();
                if (typeof(csrfData) !== 'undefined') {
                    d[csrfData.token_name] = csrfData.hash;
                }
            }
        },
        "columnDefs": [
            { "targets": [7], "orderable": false, "className": "text-center" }
        ],
        "language": {
            "emptyTable": "No IOU requests found matching the current criteria."
        }
    });

    // Status Filter Tabs click
    $('.iou-filter-tab').on('click', function(){
        $('.iou-filter-tab').removeClass('active');
        $(this).addClass('active');
        var st = $(this).data('status');
        $('input[name="status_filter_val"]').val(st);
        iouTable.ajax.reload();
    });

    // Open Apply Modal
    $('#btn_open_apply_modal').on('click', function(){
        $('#apply_iou_modal').modal('show');
        checkStaffEligibility($('#apply_staff_id').val());
    });

    // Staff Change in Apply Modal
    $('#apply_staff_id').on('change', function(){
        checkStaffEligibility($(this).val());
    });

    function checkStaffEligibility(staffId) {
        if (!staffId) return;
        $.getJSON(admin_url + 'hr_payroll/get_staff_iou_info/' + staffId, function(data){
            $('#apply_disp_salary').text(formatMoney(data.monthly_salary));
            $('#apply_disp_max').text(formatMoney(data.max_allowed));
            $('#apply_monthly_salary').val(data.monthly_salary);
            $('#apply_max_allowed').val(data.max_allowed);

            if (data.has_active_iou) {
                $('#amount_warning_text').text(data.reason).show();
                $('#btn_submit_apply').prop('disabled', true);
            } else if (!data.is_window_open && <?php echo is_admin() ? 'false' : 'true'; ?>) {
                $('#amount_warning_text').text('Application window opens on the 15th of the month.').show();
                $('#btn_submit_apply').prop('disabled', true);
            } else {
                $('#amount_warning_text').hide();
                $('#btn_submit_apply').prop('disabled', false);
            }

            calculateEstDeduction();
        });
    }

    // Live calculation & 20% limit check
    $('#apply_amount_requested, #apply_repayment_months').on('input change', function(){
        calculateEstDeduction();
    });

    function calculateEstDeduction() {
        var requested = parseFloat($('#apply_amount_requested').val()) || 0;
        var max_allowed = parseFloat($('#apply_max_allowed').val()) || 0;
        var months = parseInt($('#apply_repayment_months').val()) || 1;

        if (max_allowed > 0 && requested > max_allowed) {
            $('#amount_warning_text').text('Amount exceeds maximum allowed limit of 20% (' + formatMoney(max_allowed) + ')').show();
            $('#btn_submit_apply').prop('disabled', true);
        } else {
            $('#amount_warning_text').hide();
            $('#btn_submit_apply').prop('disabled', false);
        }

        var monthly = requested > 0 ? (requested / months).toFixed(2) : '0.00';
        $('#apply_est_deduction').val(formatMoney(monthly));
    }

    // Submit Apply Form
    $('#form_apply_iou').on('submit', function(e){
        e.preventDefault();
        var form = $(this);
        var submitBtn = $('#btn_submit_apply');
        submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Submitting...');

        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: form.serialize(),
            dataType: 'json'
        }).done(function(res){
            if (res.status) {
                alert_float('success', res.message);
                $('#apply_iou_modal').modal('hide');
                form[0].reset();
                iouTable.ajax.reload();
                setTimeout(function(){ location.reload(); }, 1200);
            } else {
                alert_float('danger', res.message);
                submitBtn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Submit Request');
            }
        }).fail(function(){
            alert_float('danger', 'An error occurred while submitting the request.');
            submitBtn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Submit Request');
        });
    });

    // 1. Open HR Review Modal
    $('body').on('click', '.btn-iou-hr', function(){
        var id = $(this).data('id');
        $.getJSON(admin_url + 'hr_payroll/get_iou_details/' + id, function(res){
            if (res.status) {
                var iou = res.iou;
                $('#hr_iou_id').val(iou.id);
                $('#hr_staff_name').text(iou.firstname + ' ' + iou.lastname + ' (' + (iou.department_name || 'General') + ')');
                $('#hr_salary').text(formatMoney(iou.monthly_salary));
                $('#hr_requested').text(formatMoney(iou.amount_requested));
                $('#hr_reason').text(iou.reason);
                $('#hr_review_modal').modal('show');
            }
        });
    });

    // Submit HR Review
    $('#form_hr_review').on('submit', function(e){
        e.preventDefault();
        handleIouAction($(this), $('#hr_review_modal'));
    });

    // 2. Open Management Modal
    $('body').on('click', '.btn-iou-mgmt', function(){
        var id = $(this).data('id');
        $.getJSON(admin_url + 'hr_payroll/get_iou_details/' + id, function(res){
            if (res.status) {
                var iou = res.iou;
                $('#mgmt_iou_id').val(iou.id);
                $('#mgmt_staff_name').text(iou.firstname + ' ' + iou.lastname);
                $('#mgmt_requested').text(formatMoney(iou.amount_requested));
                $('#mgmt_amount_approved').val(iou.amount_requested);
                $('#mgmt_hr_notes').text(iou.hr_notes || 'Recommended by HR');
                $('#mgmt_repayment_months').selectpicker('val', iou.repayment_months || '1');
                $('#mgmt_review_modal').modal('show');
            }
        });
    });

    // Submit Management Review
    $('#form_mgmt_review').on('submit', function(e){
        e.preventDefault();
        handleIouAction($(this), $('#mgmt_review_modal'));
    });

    // 3. Open Finance Disbursement Modal
    $('body').on('click', '.btn-iou-disburse', function(){
        var id = $(this).data('id');
        $.getJSON(admin_url + 'hr_payroll/get_iou_details/' + id, function(res){
            if (res.status) {
                var iou = res.iou;
                $('#disb_iou_id').val(iou.id);
                $('#disb_staff_name').text(iou.firstname + ' ' + iou.lastname);
                $('#disb_approved_amount').text(formatMoney(iou.amount_approved));
                $('#disb_repayment_terms').text(iou.repayment_months + ' Month(s) @ ' + formatMoney(iou.monthly_deduction) + ' / mo');
                $('#finance_disburse_modal').modal('show');
            }
        });
    });

    // Submit Finance Disbursement
    $('#form_finance_disburse').on('submit', function(e){
        e.preventDefault();
        handleIouAction($(this), $('#finance_disburse_modal'));
    });

    // 4. Open Record Repayment Modal
    $('body').on('click', '.btn-iou-repay', function(){
        var id = $(this).data('id');
        $.getJSON(admin_url + 'hr_payroll/get_iou_details/' + id, function(res){
            if (res.status) {
                var iou = res.iou;
                $('#repay_iou_id').val(iou.id);
                $('#repay_staff_name').text(iou.firstname + ' ' + iou.lastname);
                $('#repay_approved_amount').text(formatMoney(iou.amount_approved));
                $('#repay_outstanding_balance').text(formatMoney(iou.outstanding_balance));
                var defaultAmount = parseFloat(iou.monthly_deduction) || parseFloat(iou.outstanding_balance);
                if (defaultAmount > parseFloat(iou.outstanding_balance)) {
                    defaultAmount = parseFloat(iou.outstanding_balance);
                }
                $('#repay_amount_input').val(defaultAmount.toFixed(2));
                $('#record_repayment_modal').modal('show');
            }
        });
    });

    // Submit Repayment
    $('#form_record_repayment').on('submit', function(e){
        e.preventDefault();
        handleIouAction($(this), $('#record_repayment_modal'));
    });

    // 5. Cancel Request
    $('body').on('click', '.btn-iou-cancel', function(){
        var id = $(this).data('id');
        if (confirm('Are you sure you want to cancel this IOU request?')) {
            $.post(admin_url + 'hr_payroll/iou_action', {
                'iou_id': id,
                'action_type': 'cancel'
            }, function(res){
                if (res.status) {
                    alert_float('success', res.message);
                    iouTable.ajax.reload();
                    setTimeout(function(){ location.reload(); }, 1200);
                } else {
                    alert_float('danger', res.message);
                }
            }, 'json');
        }
    });

    // Generic Action Handler
    function handleIouAction(form, modal) {
        var submitBtn = form.find('button[type="submit"]');
        submitBtn.prop('disabled', true);

        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: form.serialize(),
            dataType: 'json'
        }).done(function(res){
            if (res.status) {
                alert_float('success', res.message);
                modal.modal('hide');
                form[0].reset();
                iouTable.ajax.reload();
                setTimeout(function(){ location.reload(); }, 1200);
            } else {
                alert_float('danger', res.message);
                submitBtn.prop('disabled', false);
            }
        }).fail(function(){
            alert_float('danger', 'An error occurred while processing the request.');
            submitBtn.prop('disabled', false);
        });
    }

    // 6. View Ledger & Timeline Modal
    $('body').on('click', '.btn-iou-view', function(){
        var id = $(this).data('id');
        $.getJSON(admin_url + 'hr_payroll/get_iou_details/' + id, function(res){
            if (res.status) {
                var iou = res.iou;
                $('#ledger_staff_name').text(iou.firstname + ' ' + iou.lastname);
                $('#ledger_dept').text(iou.department_name || 'General Staff');
                $('#ledger_ref').text('#IOU-' + iou.id);
                $('#ledger_requested').text(formatMoney(iou.amount_requested));
                $('#ledger_approved').text(iou.amount_approved ? formatMoney(iou.amount_approved) : '—');
                $('#ledger_repaid').text(formatMoney(iou.amount_repaid));
                $('#ledger_outstanding').text(formatMoney(iou.outstanding_balance));

                // Status Badge
                var statusLabels = {
                    'pending_hr': '<span class="iou-badge iou-badge-pending_hr">Pending HR Review</span>',
                    'pending_management': '<span class="iou-badge iou-badge-pending_management">Pending Management</span>',
                    'pending_finance': '<span class="iou-badge iou-badge-pending_finance">Pending Finance</span>',
                    'repaying': '<span class="iou-badge iou-badge-repaying">Active Repaying</span>',
                    'completed': '<span class="iou-badge iou-badge-completed">Fully Repaid</span>',
                    'rejected_hr': '<span class="iou-badge iou-badge-rejected_hr">Rejected by HR</span>',
                    'declined_management': '<span class="iou-badge iou-badge-declined_management">Declined by Management</span>',
                    'cancelled': '<span class="iou-badge iou-badge-cancelled">Cancelled</span>'
                };
                $('#ledger_status_badge').html(statusLabels[iou.status] || iou.status);

                // Build Timeline
                var timelineHtml = '';

                // Step 1: Request
                timelineHtml += '<div class="iou-timeline-item">';
                timelineHtml += '<div class="iou-timeline-point done"><i class="fa fa-check"></i></div>';
                timelineHtml += '<div class="iou-timeline-content">';
                timelineHtml += '<div class="iou-timeline-header"><span class="iou-timeline-title">Stage 1: Application Submitted</span><span class="iou-timeline-date">' + (iou.application_date || iou.created_at) + '</span></div>';
                timelineHtml += '<div class="iou-timeline-body">Requested: <strong>' + formatMoney(iou.amount_requested) + '</strong> (' + iou.repayment_months + ' mo term). Reason: ' + (iou.reason || 'N/A') + '</div>';
                timelineHtml += '</div></div>';

                // Step 2: HR Review
                var hrDone = iou.hr_review_date ? true : false;
                var hrRejected = (iou.status === 'rejected_hr');
                timelineHtml += '<div class="iou-timeline-item">';
                timelineHtml += '<div class="iou-timeline-point ' + (hrDone ? (hrRejected ? 'danger' : 'done') : (iou.status === 'pending_hr' ? 'active' : '')) + '"><i class="fa ' + (hrDone ? (hrRejected ? 'fa-times' : 'fa-check') : 'fa-circle') + '"></i></div>';
                timelineHtml += '<div class="iou-timeline-content">';
                timelineHtml += '<div class="iou-timeline-header"><span class="iou-timeline-title">Stage 2: HR Review</span><span class="iou-timeline-date">' + (iou.hr_review_date || 'Pending') + '</span></div>';
                timelineHtml += '<div class="iou-timeline-body">' + (hrDone ? ('Reviewer: <strong>' + (iou.hr_firstname ? (iou.hr_firstname + ' ' + iou.hr_lastname) : 'HR Admin') + '</strong>. Notes: ' + (iou.hr_notes || 'Approved/Forwarded')) : 'Awaiting HR verification of staff eligibility.') + '</div>';
                timelineHtml += '</div></div>';

                // Step 3: Management Approval
                var mgmtDone = iou.mgmt_review_date ? true : false;
                var mgmtDeclined = (iou.status === 'declined_management');
                timelineHtml += '<div class="iou-timeline-item">';
                timelineHtml += '<div class="iou-timeline-point ' + (mgmtDone ? (mgmtDeclined ? 'danger' : 'done') : (iou.status === 'pending_management' ? 'active' : '')) + '"><i class="fa ' + (mgmtDone ? (mgmtDeclined ? 'fa-times' : 'fa-check') : 'fa-circle') + '"></i></div>';
                timelineHtml += '<div class="iou-timeline-content">';
                timelineHtml += '<div class="iou-timeline-header"><span class="iou-timeline-title">Stage 3: Management Approval</span><span class="iou-timeline-date">' + (iou.mgmt_review_date || 'Pending') + '</span></div>';
                timelineHtml += '<div class="iou-timeline-body">' + (mgmtDone ? ('Approved Amount: <strong>' + formatMoney(iou.amount_approved) + '</strong> (' + iou.repayment_months + ' mo @ ' + formatMoney(iou.monthly_deduction) + '/mo). Notes: ' + (iou.mgmt_notes || 'Approved')) : 'Awaiting Management final decision.') + '</div>';
                timelineHtml += '</div></div>';

                // Step 4: Finance Disbursement
                var finDone = iou.disbursement_date ? true : false;
                timelineHtml += '<div class="iou-timeline-item">';
                timelineHtml += '<div class="iou-timeline-point ' + (finDone ? 'done' : (iou.status === 'pending_finance' ? 'active' : '')) + '"><i class="fa ' + (finDone ? 'fa-check' : 'fa-circle') + '"></i></div>';
                timelineHtml += '<div class="iou-timeline-content">';
                timelineHtml += '<div class="iou-timeline-header"><span class="iou-timeline-title">Stage 4: Finance Disbursement</span><span class="iou-timeline-date">' + (iou.disbursement_date || 'Pending') + '</span></div>';
                timelineHtml += '<div class="iou-timeline-body">' + (finDone ? ('Disbursed via <strong>' + (iou.disbursement_method || 'Bank Transfer') + '</strong>. Ref: <strong>' + (iou.disbursement_reference || 'N/A') + '</strong>. Disbursed by: ' + (iou.fin_firstname ? (iou.fin_firstname + ' ' + iou.fin_lastname) : 'Finance Admin')) : 'Awaiting payment release.') + '</div>';
                timelineHtml += '</div></div>';

                // Step 5: Repayments
                var compDone = (iou.status === 'completed');
                timelineHtml += '<div class="iou-timeline-item">';
                timelineHtml += '<div class="iou-timeline-point ' + (compDone ? 'done' : (iou.status === 'repaying' ? 'active' : '')) + '"><i class="fa ' + (compDone ? 'fa-check' : 'fa-refresh') + '"></i></div>';
                timelineHtml += '<div class="iou-timeline-content">';
                timelineHtml += '<div class="iou-timeline-header"><span class="iou-timeline-title">Stage 5: Repayment Status</span><span class="iou-timeline-date">' + (compDone ? 'Completed' : 'In Progress') + '</span></div>';
                timelineHtml += '<div class="iou-timeline-body">Total Repaid: <strong class="text-success">' + formatMoney(iou.amount_repaid) + '</strong> • Remaining Balance: <strong class="' + (parseFloat(iou.outstanding_balance) > 0 ? 'text-danger' : 'text-success') + '">' + formatMoney(iou.outstanding_balance) + '</strong></div>';
                timelineHtml += '</div></div>';

                $('#ledger_timeline').html(timelineHtml);

                // Build Repayments Table
                var repayRows = '';
                if (res.repayments && res.repayments.length > 0) {
                    $.each(res.repayments, function(i, r){
                        repayRows += '<tr>';
                        repayRows += '<td>' + r.repayment_date + '</td>';
                        repayRows += '<td>' + (r.deduction_month || '—') + '</td>';
                        repayRows += '<td style="font-weight:700; color:#059669;">' + formatMoney(r.amount) + '</td>';
                        repayRows += '<td>' + r.payment_method + '</td>';
                        repayRows += '<td>' + (r.reference || '—') + '</td>';
                        repayRows += '<td>' + (r.created_by_firstname ? (r.created_by_firstname + ' ' + r.created_by_lastname) : 'System') + '</td>';
                        repayRows += '</tr>';
                    });
                } else {
                    repayRows = '<tr><td colspan="6" class="text-center text-muted">No repayment transactions recorded yet.</td></tr>';
                }
                $('#ledger_repayments_body').html(repayRows);

                $('#iou_ledger_modal').modal('show');
            }
        });
    });

    function formatMoney(amount) {
        var num = parseFloat(amount) || 0;
        return '₦ ' + num.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    }

});
</script>
