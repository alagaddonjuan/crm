<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>

<div id="wrapper">
	<div class="content">
		<div class="row">
			<div class="col-md-12">
				<div class="panel_s">
					<div class="panel-body">

						<!-- Top Header -->
						<div class="row" style="margin-bottom:15px;">
							<div class="col-md-7">
								<h4 class="no-margin" style="font-weight:700; color:#0f172a;">
									<i class="fa fa-handshake-o text-info"></i> <?php echo _l('hr_manage_ious'); ?>
								</h4>
								<p class="text-muted" style="margin-top:4px; font-size:13px;">
									Employee salary advances capped at <strong>20% monthly salary</strong> • Window opens on the <strong>15th</strong> • 4-Stage Approval Workflow
								</p>
							</div>
							<div class="col-md-5 text-right">
								<button type="button" class="btn btn-info" id="btn_open_apply_modal" style="font-weight:600; padding:7px 18px; border-radius:6px; box-shadow:0 2px 6px rgba(14,165,233,0.3);">
									<i class="fa fa-plus"></i> <?php echo _l('hr_apply_iou'); ?>
								</button>
							</div>
							<div class="col-md-12"><hr class="hr" style="margin:12px 0 18px 0;"></div>
						</div>

						<!-- Metric KPI Summary Cards -->
						<div class="row">
							<div class="col-md-3 col-sm-6">
								<div class="iou-kpi-card">
									<div>
										<div class="kpi-label"><?php echo _l('hr_iou_amount_borrowed'); ?></div>
										<div class="kpi-value text-info"><?php echo app_format_money($kpis['total_disbursed'], ''); ?></div>
										<div class="kpi-sub"><?php echo $kpis['active_repaying'] + $kpis['completed']; ?> Disbursed IOUs</div>
									</div>
									<div class="iou-kpi-icon iou-icon-blue"><i class="fa fa-money"></i></div>
								</div>
							</div>
							<div class="col-md-3 col-sm-6">
								<div class="iou-kpi-card">
									<div>
										<div class="kpi-label"><?php echo _l('hr_iou_amount_repaid'); ?></div>
										<div class="kpi-value text-success"><?php echo app_format_money($kpis['total_repaid'], ''); ?></div>
										<div class="kpi-sub"><?php echo $kpis['completed']; ?> Fully Repaid</div>
									</div>
									<div class="iou-kpi-icon iou-icon-green"><i class="fa fa-check-circle"></i></div>
								</div>
							</div>
							<div class="col-md-3 col-sm-6">
								<div class="iou-kpi-card">
									<div>
										<div class="kpi-label"><?php echo _l('hr_iou_outstanding_balance'); ?></div>
										<div class="kpi-value <?php echo $kpis['total_outstanding'] > 0 ? 'text-danger' : 'text-muted'; ?>">
											<?php echo app_format_money($kpis['total_outstanding'], ''); ?>
										</div>
										<div class="kpi-sub"><?php echo $kpis['active_repaying']; ?> Active Repaying</div>
									</div>
									<div class="iou-kpi-icon iou-icon-amber"><i class="fa fa-clock-o"></i></div>
								</div>
							</div>
							<div class="col-md-3 col-sm-6">
								<div class="iou-kpi-card">
									<div>
										<div class="kpi-label"><?php echo _l('hr_iou_pending_approvals'); ?></div>
										<div class="kpi-value text-warning"><?php echo $kpis['pending_total']; ?></div>
										<div class="kpi-sub">
											HR: <?php echo $kpis['pending_hr']; ?> • Mgmt: <?php echo $kpis['pending_mgmt']; ?> • Fin: <?php echo $kpis['pending_fin']; ?>
										</div>
									</div>
									<div class="iou-kpi-icon iou-icon-purple"><i class="fa fa-hourglass-half"></i></div>
								</div>
							</div>
						</div>

						<!-- Status Filter Tabs -->
						<div class="iou-filter-tabs">
							<a href="javascript:void(0)" class="iou-filter-tab active" data-status="all">All IOUs</a>
							<a href="javascript:void(0)" class="iou-filter-tab" data-status="pending_hr">
								Pending HR <span class="badge" style="background:#d97706;"><?php echo $kpis['pending_hr']; ?></span>
							</a>
							<a href="javascript:void(0)" class="iou-filter-tab" data-status="pending_management">
								Pending Management <span class="badge" style="background:#4f46e5;"><?php echo $kpis['pending_mgmt']; ?></span>
							</a>
							<a href="javascript:void(0)" class="iou-filter-tab" data-status="pending_finance">
								Pending Disbursement <span class="badge" style="background:#9333ea;"><?php echo $kpis['pending_fin']; ?></span>
							</a>
							<a href="javascript:void(0)" class="iou-filter-tab" data-status="repaying">
								Repaying <span class="badge" style="background:#0284c7;"><?php echo $kpis['active_repaying']; ?></span>
							</a>
							<a href="javascript:void(0)" class="iou-filter-tab" data-status="completed">Completed</a>
							<a href="javascript:void(0)" class="iou-filter-tab" data-status="declined">Declined / Cancelled</a>
						</div>

						<!-- Table of IOUs -->
						<div class="table-responsive">
							<table class="table table-bordered table-striped" id="table_hr_ious" style="width:100%;">
								<thead style="background:#f8fafc; font-weight:700; color:#334155;">
									<tr>
										<th>Staff & Reference</th>
										<th>Applied On</th>
										<th>Monthly Salary</th>
										<th>Amount Requested</th>
										<th>Approved / Terms</th>
										<th>Repaid / Outstanding</th>
										<th>Status</th>
										<th class="not-export" style="width:110px;">Options</th>
									</tr>
								</thead>
								<tbody></tbody>
							</table>
						</div>

					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- ========================================================================= -->
<!-- 1. MODAL: APPLY FOR IOU                                                  -->
<!-- ========================================================================= -->
<div class="modal fade" id="apply_iou_modal" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-md" role="document">
		<div class="modal-content" style="border-radius:8px; overflow:hidden;">
			<div class="modal-header" style="background:#f8fafc; border-bottom:1px solid #e2e8f0; padding:15px 20px;">
				<button type="button" class="close" data-dismiss="modal">&times;</button>
				<h4 class="modal-title" style="font-weight:700; color:#0f172a;">
					<i class="fa fa-handshake-o text-info"></i> <?php echo _l('hr_apply_iou'); ?>
				</h4>
			</div>
			<?php echo form_open(admin_url('hr_payroll/apply_iou'), ['id' => 'form_apply_iou']); ?>
			<div class="modal-body" style="padding:20px;">

				<!-- Window Status Alert -->
				<div id="apply_window_alert" class="alert <?php echo $my_eligibility['is_window_open'] ? 'alert-info' : 'alert-warning'; ?>" style="font-size:12px; margin-bottom:15px;">
					<i class="fa <?php echo $my_eligibility['is_window_open'] ? 'fa-check-circle' : 'fa-calendar-times-o'; ?>"></i>
					<strong>Application Window:</strong> 
					<?php if ($my_eligibility['is_window_open']): ?>
						The monthly IOU window is currently <strong>OPEN</strong> (Available from the 15th onwards).
					<?php else: ?>
						IOU applications open on the <strong>15th of every month</strong>. (Today is <?php echo date('M j'); ?>).
						<?php if ($can_manage): ?>
							<span class="label label-danger pull-right">Admin/HR Override Available</span>
						<?php endif; ?>
					<?php endif; ?>
				</div>

				<!-- Staff Selection -->
				<?php if ($can_view_all): ?>
					<div class="form-group">
						<label class="control-label" style="font-weight:600;">Staff Member <span class="text-danger">*</span></label>
						<select name="staff_id" id="apply_staff_id" class="form-control selectpicker" data-live-search="true" data-width="100%">
							<?php foreach ($staffs as $s): ?>
								<option value="<?php echo $s['staffid']; ?>" <?php echo ($s['staffid'] == $my_id) ? 'selected' : ''; ?>>
									<?php echo html_escape($s['firstname'] . ' ' . $s['lastname']); ?> (<?php echo html_escape($s['email']); ?>)
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				<?php else: ?>
					<input type="hidden" name="staff_id" id="apply_staff_id" value="<?php echo $my_id; ?>">
					<div class="form-group">
						<label class="control-label" style="font-weight:600;">Applicant</label>
						<p class="form-control-static" style="font-weight:700; color:#0f172a;">
							<?php echo get_staff_full_name($my_id); ?>
						</p>
					</div>
				<?php endif; ?>

				<!-- Live Salary & 20% Calculation Box -->
				<div class="iou-calc-box">
					<div class="iou-calc-item">
						<span class="text-muted">Monthly Salary:</span>
						<span id="apply_disp_salary" style="font-weight:700; color:#0f172a;">
							<?php echo app_format_money($my_eligibility['monthly_salary'], ''); ?>
						</span>
					</div>
					<div class="iou-calc-item highlight">
						<span>Maximum Allowed (20% Limit):</span>
						<span id="apply_disp_max" style="color:#0284c7;">
							<?php echo app_format_money($my_eligibility['max_allowed'], ''); ?>
						</span>
					</div>
					<input type="hidden" id="apply_monthly_salary" name="monthly_salary" value="<?php echo $my_eligibility['monthly_salary']; ?>">
					<input type="hidden" id="apply_max_allowed" value="<?php echo $my_eligibility['max_allowed']; ?>">
				</div>

				<!-- Amount Requested -->
				<div class="form-group">
					<label class="control-label" style="font-weight:600;">Amount Requested (₦) <span class="text-danger">*</span></label>
					<div class="input-group">
						<span class="input-group-addon" style="font-weight:700;">₦</span>
						<input type="number" step="0.01" min="100" name="amount_requested" id="apply_amount_requested" class="form-control" placeholder="e.g. 20000" required>
					</div>
					<span id="amount_warning_text" class="text-danger" style="display:none; font-size:11px; margin-top:4px; font-weight:600;"></span>
				</div>

				<!-- Repayment Duration -->
				<div class="row">
					<div class="col-md-6">
						<div class="form-group">
							<label class="control-label" style="font-weight:600;">Repayment Duration <span class="text-danger">*</span></label>
							<select name="repayment_months" id="apply_repayment_months" class="form-control selectpicker" data-width="100%">
								<option value="1">1 Month (Lump sum)</option>
								<option value="2">2 Months (Installments)</option>
								<option value="3">3 Months (Installments)</option>
							</select>
						</div>
					</div>
					<div class="col-md-6">
						<div class="form-group">
							<label class="control-label" style="font-weight:600;">Est. Monthly Deduction</label>
							<input type="text" id="apply_est_deduction" class="form-control" value="₦ 0.00" readonly style="font-weight:700; background:#f1f5f9; color:#0f172a;">
						</div>
					</div>
				</div>

				<!-- Reason for Request -->
				<div class="form-group">
					<label class="control-label" style="font-weight:600;">Reason for Request <span class="text-danger">*</span></label>
					<textarea name="reason" id="apply_reason" class="form-control" rows="3" placeholder="Provide detailed justification for the salary advance request..." required></textarea>
				</div>

				<!-- Application Date -->
				<div class="form-group" style="margin-bottom:0;">
					<label class="control-label" style="font-weight:600;">Application Date</label>
					<input type="date" name="application_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" style="font-weight:600;">
				</div>

			</div>
			<div class="modal-footer" style="background:#f8fafc; border-top:1px solid #e2e8f0; padding:12px 20px;">
				<button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
				<button type="submit" class="btn btn-info" id="btn_submit_apply" style="font-weight:600;">
					<i class="fa fa-paper-plane"></i> Submit Request
				</button>
			</div>
			<?php echo form_close(); ?>
		</div>
	</div>
</div>

<!-- ========================================================================= -->
<!-- 2. MODAL: HR REVIEW                                                       -->
<!-- ========================================================================= -->
<div class="modal fade" id="hr_review_modal" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-md" role="document">
		<div class="modal-content" style="border-radius:8px; overflow:hidden;">
			<div class="modal-header" style="background:#fffbeb; border-bottom:1px solid #fef3c7; padding:15px 20px;">
				<button type="button" class="close" data-dismiss="modal">&times;</button>
				<h4 class="modal-title" style="font-weight:700; color:#92400e;">
					<i class="fa fa-user-check"></i> Stage 2: HR Review & Eligibility Check
				</h4>
			</div>
			<?php echo form_open(admin_url('hr_payroll/iou_action'), ['id' => 'form_hr_review']); ?>
			<input type="hidden" name="action_type" value="hr_review">
			<input type="hidden" name="iou_id" id="hr_iou_id">
			<div class="modal-body" style="padding:20px;">
				<div class="iou-calc-box">
					<div class="iou-calc-item">
						<span class="text-muted">Staff Name:</span>
						<span id="hr_staff_name" style="font-weight:700;"></span>
					</div>
					<div class="iou-calc-item">
						<span class="text-muted">Monthly Salary:</span>
						<span id="hr_salary" style="font-weight:600;"></span>
					</div>
					<div class="iou-calc-item">
						<span class="text-muted">Requested Amount:</span>
						<span id="hr_requested" style="font-weight:700; color:#0284c7;"></span>
					</div>
					<div class="iou-calc-item">
						<span class="text-muted">Reason:</span>
						<span id="hr_reason" style="font-style:italic;"></span>
					</div>
				</div>

				<div class="form-group">
					<label class="control-label" style="font-weight:600;">HR Recommendation Decision <span class="text-danger">*</span></label>
					<select name="decision" class="form-control selectpicker" data-width="100%" required>
						<option value="forward">Forward to Management (Recommended for Approval)</option>
						<option value="reject">Reject Request (Ineligible / Disapproved by HR)</option>
					</select>
				</div>

				<div class="form-group" style="margin-bottom:0;">
					<label class="control-label" style="font-weight:600;">HR Notes & Verification Comments</label>
					<textarea name="hr_notes" class="form-control" rows="3" placeholder="Enter HR verification details, salary check notes, or rejection reason..."></textarea>
				</div>
			</div>
			<div class="modal-footer" style="background:#f8fafc; border-top:1px solid #e2e8f0;">
				<button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
				<button type="submit" class="btn btn-warning" style="font-weight:600;">Save HR Review</button>
			</div>
			<?php echo form_close(); ?>
		</div>
	</div>
</div>

<!-- ========================================================================= -->
<!-- 3. MODAL: MANAGEMENT APPROVAL                                             -->
<!-- ========================================================================= -->
<div class="modal fade" id="mgmt_review_modal" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-md" role="document">
		<div class="modal-content" style="border-radius:8px; overflow:hidden;">
			<div class="modal-header" style="background:#e0e7ff; border-bottom:1px solid #c7d2fe; padding:15px 20px;">
				<button type="button" class="close" data-dismiss="modal">&times;</button>
				<h4 class="modal-title" style="font-weight:700; color:#3730a3;">
					<i class="fa fa-gavel"></i> Stage 3: Management Approval
				</h4>
			</div>
			<?php echo form_open(admin_url('hr_payroll/iou_action'), ['id' => 'form_mgmt_review']); ?>
			<input type="hidden" name="action_type" value="mgmt_review">
			<input type="hidden" name="iou_id" id="mgmt_iou_id">
			<div class="modal-body" style="padding:20px;">
				<div class="iou-calc-box">
					<div class="iou-calc-item">
						<span class="text-muted">Staff Name:</span>
						<span id="mgmt_staff_name" style="font-weight:700;"></span>
					</div>
					<div class="iou-calc-item">
						<span class="text-muted">Requested Amount:</span>
						<span id="mgmt_requested" style="font-weight:700; color:#0284c7;"></span>
					</div>
					<div class="iou-calc-item">
						<span class="text-muted">HR Verification:</span>
						<span id="mgmt_hr_notes" style="font-style:italic;"></span>
					</div>
				</div>

				<div class="form-group">
					<label class="control-label" style="font-weight:600;">Management Decision <span class="text-danger">*</span></label>
					<select name="decision" id="mgmt_decision" class="form-control selectpicker" data-width="100%" required>
						<option value="approve">Approve Request (Forward to Finance)</option>
						<option value="decline">Decline Request</option>
					</select>
				</div>

				<div id="mgmt_approval_details">
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label" style="font-weight:600;">Approved Amount (₦) <span class="text-danger">*</span></label>
								<input type="number" step="0.01" name="amount_approved" id="mgmt_amount_approved" class="form-control" style="font-weight:700;" required>
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label" style="font-weight:600;">Repayment Period <span class="text-danger">*</span></label>
								<select name="repayment_months" id="mgmt_repayment_months" class="form-control selectpicker" data-width="100%">
									<option value="1">1 Month</option>
									<option value="2">2 Months</option>
									<option value="3">3 Months</option>
								</select>
							</div>
						</div>
					</div>
				</div>

				<div class="form-group" style="margin-bottom:0;">
					<label class="control-label" style="font-weight:600;">Management Comments / Approval Terms</label>
					<textarea name="mgmt_notes" class="form-control" rows="3" placeholder="Enter terms of approval or reasons for decline..."></textarea>
				</div>
			</div>
			<div class="modal-footer" style="background:#f8fafc; border-top:1px solid #e2e8f0;">
				<button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
				<button type="submit" class="btn btn-info" style="font-weight:600;">Confirm Management Decision</button>
			</div>
			<?php echo form_close(); ?>
		</div>
	</div>
</div>

<!-- ========================================================================= -->
<!-- 4. MODAL: FINANCE DISBURSEMENT                                            -->
<!-- ========================================================================= -->
<div class="modal fade" id="finance_disburse_modal" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-md" role="document">
		<div class="modal-content" style="border-radius:8px; overflow:hidden;">
			<div class="modal-header" style="background:#fae8ff; border-bottom:1px solid #f5d0fe; padding:15px 20px;">
				<button type="button" class="close" data-dismiss="modal">&times;</button>
				<h4 class="modal-title" style="font-weight:700; color:#86198f;">
					<i class="fa fa-money"></i> Stage 4: Finance Disbursement & Payment Execution
				</h4>
			</div>
			<?php echo form_open(admin_url('hr_payroll/iou_action'), ['id' => 'form_finance_disburse']); ?>
			<input type="hidden" name="action_type" value="finance_disbursement">
			<input type="hidden" name="iou_id" id="disb_iou_id">
			<div class="modal-body" style="padding:20px;">
				<div class="iou-calc-box">
					<div class="iou-calc-item">
						<span class="text-muted">Staff Name:</span>
						<span id="disb_staff_name" style="font-weight:700;"></span>
					</div>
					<div class="iou-calc-item highlight">
						<span>Approved Amount to Disburse:</span>
						<span id="disb_approved_amount" style="color:#059669;"></span>
					</div>
					<div class="iou-calc-item">
						<span class="text-muted">Repayment Schedule:</span>
						<span id="disb_repayment_terms" style="font-weight:600;"></span>
					</div>
				</div>

				<div class="alert alert-info" style="font-size:12px; margin-bottom:15px;">
					<i class="fa fa-info-circle"></i> Once payment is recorded, this IOU will transition to <strong>Repaying</strong> status and the monthly deduction will be scheduled into the staff's salary deductions.
				</div>

				<div class="row">
					<div class="col-md-6">
						<div class="form-group">
							<label class="control-label" style="font-weight:600;">Disbursement Date <span class="text-danger">*</span></label>
							<input type="date" name="disbursement_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
						</div>
					</div>
					<div class="col-md-6">
						<div class="form-group">
							<label class="control-label" style="font-weight:600;">Payment Method <span class="text-danger">*</span></label>
							<select name="disbursement_method" class="form-control selectpicker" data-width="100%" required>
								<option value="Bank Transfer">Bank Transfer (Direct)</option>
								<option value="Cash">Cash</option>
								<option value="Cheque">Cheque</option>
							</select>
						</div>
					</div>
				</div>

				<div class="form-group">
					<label class="control-label" style="font-weight:600;">Transaction / Bank Reference No.</label>
					<input type="text" name="disbursement_reference" class="form-control" placeholder="e.g. TRF-20261120-001 or Cheque #">
				</div>

				<div class="form-group" style="margin-bottom:0;">
					<label class="control-label" style="font-weight:600;">Finance Payment Notes</label>
					<textarea name="finance_notes" class="form-control" rows="2" placeholder="Bank details, voucher reference or disbursement notes..."></textarea>
				</div>
			</div>
			<div class="modal-footer" style="background:#f8fafc; border-top:1px solid #e2e8f0;">
				<button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
				<button type="submit" class="btn btn-success" style="font-weight:600;">Confirm Disbursement</button>
			</div>
			<?php echo form_close(); ?>
		</div>
	</div>
</div>

<!-- ========================================================================= -->
<!-- 5. MODAL: RECORD REPAYMENT                                                -->
<!-- ========================================================================= -->
<div class="modal fade" id="record_repayment_modal" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-md" role="document">
		<div class="modal-content" style="border-radius:8px; overflow:hidden;">
			<div class="modal-header" style="background:#ecfdf5; border-bottom:1px solid #d1fae5; padding:15px 20px;">
				<button type="button" class="close" data-dismiss="modal">&times;</button>
				<h4 class="modal-title" style="font-weight:700; color:#065f46;">
					<i class="fa fa-plus-circle"></i> Record IOU Repayment
				</h4>
			</div>
			<?php echo form_open(admin_url('hr_payroll/iou_action'), ['id' => 'form_record_repayment']); ?>
			<input type="hidden" name="action_type" value="record_repayment">
			<input type="hidden" name="iou_id" id="repay_iou_id">
			<div class="modal-body" style="padding:20px;">
				<div class="iou-calc-box">
					<div class="iou-calc-item">
						<span class="text-muted">Staff:</span>
						<span id="repay_staff_name" style="font-weight:700;"></span>
					</div>
					<div class="iou-calc-item">
						<span class="text-muted">Total Approved:</span>
						<span id="repay_approved_amount" style="font-weight:600;"></span>
					</div>
					<div class="iou-calc-item highlight">
						<span>Current Outstanding Balance:</span>
						<span id="repay_outstanding_balance" style="color:#dc2626;"></span>
					</div>
				</div>

				<div class="row">
					<div class="col-md-6">
						<div class="form-group">
							<label class="control-label" style="font-weight:600;">Repayment Amount (₦) <span class="text-danger">*</span></label>
							<input type="number" step="0.01" min="1" name="amount" id="repay_amount_input" class="form-control" style="font-weight:700;" required>
						</div>
					</div>
					<div class="col-md-6">
						<div class="form-group">
							<label class="control-label" style="font-weight:600;">Repayment Date <span class="text-danger">*</span></label>
							<input type="date" name="repayment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
						</div>
					</div>
				</div>

				<div class="row">
					<div class="col-md-6">
						<div class="form-group">
							<label class="control-label" style="font-weight:600;">Payment Method <span class="text-danger">*</span></label>
							<select name="payment_method" class="form-control selectpicker" data-width="100%">
								<option value="Payroll Deduction">Payroll Deduction</option>
								<option value="Direct Transfer">Direct Bank Transfer</option>
								<option value="Cash">Cash</option>
							</select>
						</div>
					</div>
					<div class="col-md-6">
						<div class="form-group">
							<label class="control-label" style="font-weight:600;">Reference / Payslip #</label>
							<input type="text" name="reference" class="form-control" placeholder="e.g. Nov 2026 Payroll / Slip #">
						</div>
					</div>
				</div>

				<div class="form-group" style="margin-bottom:0;">
					<label class="control-label" style="font-weight:600;">Notes (Optional)</label>
					<textarea name="notes" class="form-control" rows="2" placeholder="Repayment description or notes..."></textarea>
				</div>
			</div>
			<div class="modal-footer" style="background:#f8fafc; border-top:1px solid #e2e8f0;">
				<button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
				<button type="submit" class="btn btn-primary" style="font-weight:600;">Save Repayment</button>
			</div>
			<?php echo form_close(); ?>
		</div>
	</div>
</div>

<!-- ========================================================================= -->
<!-- 6. MODAL: IOU LEDGER & AUDIT TIMELINE                                     -->
<!-- ========================================================================= -->
<div class="modal fade" id="iou_ledger_modal" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content" style="border-radius:8px; overflow:hidden;">
			<div class="modal-header" style="background:#f8fafc; border-bottom:1px solid #e2e8f0; padding:15px 20px;">
				<button type="button" class="close" data-dismiss="modal">&times;</button>
				<h4 class="modal-title" style="font-weight:700; color:#0f172a;">
					<i class="fa fa-book text-info"></i> IOU Ledger, Audit Trail & Repayment History
				</h4>
			</div>
			<div class="modal-body" style="padding:20px;">
				<!-- Staff Summary Header -->
				<div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:15px 20px; margin-bottom:20px;">
					<div class="row">
						<div class="col-md-6">
							<h4 id="ledger_staff_name" style="margin:0 0 5px 0; font-weight:800; color:#0f172a;"></h4>
							<p class="text-muted" style="margin:0; font-size:12px;">
								<span id="ledger_dept"></span> • Reference: <strong id="ledger_ref"></strong>
							</p>
						</div>
						<div class="col-md-6 text-right">
							<div id="ledger_status_badge"></div>
						</div>
					</div>

					<hr style="margin:12px 0;">

					<div class="row text-center">
						<div class="col-xs-3" style="border-right:1px solid #e2e8f0;">
							<div class="text-muted" style="font-size:11px; text-transform:uppercase;">Requested</div>
							<div id="ledger_requested" style="font-size:16px; font-weight:700; color:#0284c7;"></div>
						</div>
						<div class="col-xs-3" style="border-right:1px solid #e2e8f0;">
							<div class="text-muted" style="font-size:11px; text-transform:uppercase;">Approved</div>
							<div id="ledger_approved" style="font-size:16px; font-weight:700; color:#059669;"></div>
						</div>
						<div class="col-xs-3" style="border-right:1px solid #e2e8f0;">
							<div class="text-muted" style="font-size:11px; text-transform:uppercase;">Repaid</div>
							<div id="ledger_repaid" style="font-size:16px; font-weight:700; color:#10b981;"></div>
						</div>
						<div class="col-xs-3">
							<div class="text-muted" style="font-size:11px; text-transform:uppercase;">Outstanding</div>
							<div id="ledger_outstanding" style="font-size:16px; font-weight:700; color:#dc2626;"></div>
						</div>
					</div>
				</div>

				<!-- Visual Multi-Stage Progress Stepper -->
				<h5 style="font-weight:700; margin-bottom:12px; color:#334155;">Approval & Disbursement Workflow</h5>
				<div class="iou-timeline" id="ledger_timeline">
					<!-- Injected dynamically via JS -->
				</div>

				<!-- Repayment History Table -->
				<h5 style="font-weight:700; margin-top:25px; margin-bottom:12px; color:#334155;">Repayment Transaction History</h5>
				<div class="table-responsive">
					<table class="table table-bordered table-striped" id="ledger_repayments_table" style="width:100%; font-size:13px;">
						<thead style="background:#f8fafc;">
							<tr>
								<th>Date</th>
								<th>Month</th>
								<th>Amount Repaid</th>
								<th>Method</th>
								<th>Reference</th>
								<th>Logged By</th>
							</tr>
						</thead>
						<tbody id="ledger_repayments_body"></tbody>
					</table>
				</div>
			</div>
			<div class="modal-footer" style="background:#f8fafc; border-top:1px solid #e2e8f0;">
				<button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
			</div>
		</div>
	</div>
</div>

<?php init_tail(); ?>
<?php require 'modules/hr_payroll/views/ious/iou_js.php'; ?>
</body>
</html>
