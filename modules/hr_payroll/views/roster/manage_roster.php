<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>

<div id="wrapper">
	<div class="content">
		<div class="row">
			<div class="col-md-12">
				<div class="panel_s">
					<div class="panel-body">

						<!-- Top Header -->
						<div class="row mb-5">
							<div class="col-md-6">
								<h4 class="no-margin" style="font-weight:700; color:#0f172a;">
									<i class="fa fa-calendar-check-o text-info"></i> <?php echo _l('hr_roster_timetable'); ?>
								</h4>
								<p class="text-muted" style="margin-top:4px; font-size:13px;">
									Working Hours: <strong>9:00 AM – 5:00 PM</strong> • Hybrid Dynamic Schedule • Open Access for Department Heads
								</p>
							</div>
							<div class="col-md-6 text-right">
								<div class="form-inline" style="display:inline-flex; align-items:center; gap:8px;">
									<label for="filter_roster_month" style="font-weight:600; margin-right:4px;">Month:</label>
									<input type="month" id="filter_roster_month" class="form-control input-sm" value="<?php echo html_escape($current_month); ?>" style="width:160px; font-weight:600;">
									
									<button type="button" class="btn btn-info btn-sm" id="btn_sync_timesheets" style="font-weight:600;">
										<i class="fa fa-refresh"></i> <?php echo _l('hr_sync_to_timesheets'); ?>
									</button>
								</div>
							</div>
							<div class="col-md-12"><hr class="hr" style="margin:15px 0;"></div>
						</div>

						<!-- Metric Summary Cards -->
						<div class="row">
							<div class="col-md-2 col-sm-4 col-xs-6">
								<div class="roster-summary-card">
									<div>
										<div class="card-value"><?php echo $summary['total_staff']; ?></div>
										<div class="card-label"><?php echo _l('hr_total_staff'); ?></div>
									</div>
									<div class="card-icon card-icon-blue"><i class="fa fa-users"></i></div>
								</div>
							</div>
							<div class="col-md-2 col-sm-4 col-xs-6">
								<div class="roster-summary-card">
									<div>
										<div class="card-value text-success"><?php echo $summary['today_clocked']; ?></div>
										<div class="card-label"><?php echo _l('hr_today_clocked_in'); ?></div>
									</div>
									<div class="card-icon card-icon-green"><i class="fa fa-check-circle"></i></div>
								</div>
							</div>
							<div class="col-md-2 col-sm-4 col-xs-6">
								<div class="roster-summary-card">
									<div>
										<div class="card-value" style="color:#047857;"><?php echo $summary['today_onsite']; ?></div>
										<div class="card-label"><?php echo _l('hr_today_onsite'); ?></div>
									</div>
									<div class="card-icon" style="background:#ecfdf5; color:#047857;"><i class="fa fa-building-o"></i></div>
								</div>
							</div>
							<div class="col-md-2 col-sm-4 col-xs-6">
								<div class="roster-summary-card">
									<div>
										<div class="card-value" style="color:#1d4ed8;"><?php echo $summary['today_remote']; ?></div>
										<div class="card-label"><?php echo _l('hr_today_remote'); ?></div>
									</div>
									<div class="card-icon" style="background:#eff6ff; color:#1d4ed8;"><i class="fa fa-home"></i></div>
								</div>
							</div>
							<div class="col-md-2 col-sm-4 col-xs-6">
								<div class="roster-summary-card">
									<div>
										<div class="card-value text-warning"><?php echo $summary['today_late']; ?></div>
										<div class="card-label"><?php echo _l('hr_today_late'); ?></div>
									</div>
									<div class="card-icon card-icon-orange"><i class="fa fa-exclamation-triangle"></i></div>
								</div>
							</div>
							<div class="col-md-2 col-sm-4 col-xs-6">
								<div class="roster-summary-card">
									<div>
										<div class="card-value" style="color:#7e22ce;"><?php echo $summary['today_flexible']; ?></div>
										<div class="card-label"><?php echo _l('hr_dept_head_flexible'); ?></div>
									</div>
									<div class="card-icon card-icon-purple"><i class="fa fa-star"></i></div>
								</div>
							</div>
						</div>

						<!-- Navigation Tabs -->
						<div class="horizontal-scrollable-tabs" style="margin-top:10px;">
							<div class="scroller arrow-left"><i class="fa fa-angle-left"></i></div>
							<div class="scroller arrow-right"><i class="fa fa-angle-right"></i></div>
							<div class="horizontal-tabs">
								<ul class="nav nav-tabs nav-tabs-horizontal" role="tablist">
									<li role="presentation" class="active">
										<a href="#tab_today_feed" aria-controls="tab_today_feed" role="tab" data-toggle="tab">
											<i class="fa fa-clock-o"></i> <?php echo _l('hr_today_attendance'); ?>
										</a>
									</li>
									<li role="presentation">
										<a href="#tab_monthly_roster" aria-controls="tab_monthly_roster" role="tab" data-toggle="tab">
											<i class="fa fa-calendar"></i> <?php echo _l('hr_monthly_roster'); ?>
										</a>
									</li>
									<?php if (is_admin() || has_permission('hrp_attendance', '', 'edit')) { ?>
									<li role="presentation">
										<a href="#tab_dept_heads" aria-controls="tab_dept_heads" role="tab" data-toggle="tab">
											<i class="fa fa-user-secret"></i> <?php echo _l('hr_dept_heads_settings'); ?>
										</a>
									</li>
									<li role="presentation">
										<a href="#tab_gps_geofence" aria-controls="tab_gps_geofence" role="tab" data-toggle="tab">
											<i class="fa fa-map-marker text-danger"></i> <?php echo _l('hr_office_gps_geofence'); ?>
										</a>
									</li>
									<li role="presentation">
										<a href="#tab_work_hours" aria-controls="tab_work_hours" role="tab" data-toggle="tab">
											<i class="fa fa-hourglass-half text-warning"></i> Working Hours & Auto Clock-Out
										</a>
									</li>
									<?php } ?>
								</ul>
							</div>
						</div>

						<!-- Tab Panes -->
						<div class="tab-content" style="padding-top:20px;">

							<!-- TAB 1: Today's Live Attendance Feed -->
							<div role="tabpanel" class="tab-pane active" id="tab_today_feed">
								<div class="row" style="margin-bottom:15px;">
									<div class="col-md-4">
										<input type="text" id="search_today_staff" class="form-control" placeholder="Search staff by name or email...">
									</div>
									<div class="col-md-3">
										<select id="filter_today_mode" class="form-control selectpicker" data-none-selected-text="All Work Modes">
											<option value="">All Work Modes</option>
											<option value="Onsite">🏢 Onsite</option>
											<option value="Remote">🏠 Remote</option>
											<option value="Flexible">👑 Flexible (Head)</option>
										</select>
									</div>
									<div class="col-md-3">
										<select id="filter_today_status" class="form-control selectpicker" data-none-selected-text="All Statuses">
											<option value="">All Statuses</option>
											<option value="On Time">On Time</option>
											<option value="Late">Late Arrivals</option>
											<option value="Flexible">Flexible (Head)</option>
											<option value="Not Clocked In">Not Clocked In</option>
										</select>
									</div>
									<div class="col-md-2 text-right">
										<span class="text-muted" style="font-size:12px; line-height:34px;">
											Total: <strong><?php echo count($daily_feed); ?></strong> staff
										</span>
									</div>
								</div>

								<div class="table-responsive">
									<table class="table table-hover table-striped" id="table_today_attendance">
										<thead>
											<tr>
												<th>Staff Member</th>
												<th>Department</th>
												<th>Work Location</th>
												<th>Clock In</th>
												<th>Clock Out</th>
												<th>Total Hours</th>
												<th>Session / Arrival Status</th>
												<th>Device & Location</th>
												<th>Notes</th>
											</tr>
										</thead>
										<tbody>
											<?php if (empty($daily_feed)) { ?>
												<tr><td colspan="9" class="text-center text-muted">No records found.</td></tr>
											<?php } else { ?>
												<?php foreach ($daily_feed as $feed) { ?>
													<tr class="feed-row" data-mode="<?php echo html_escape($feed['work_mode']); ?>" data-status="<?php echo html_escape($feed['status']); ?>">
														<td>
															<strong><?php echo html_escape($feed['staff_name']); ?></strong>
															<?php if ($feed['is_flexible']) { ?>
																<span class="badge" style="background:#7e22ce; color:#fff; font-size:10px; margin-left:4px;" title="Department Head / Open Schedule">
																	<i class="fa fa-star"></i> Head
																</span>
															<?php } ?>
															<div class="text-muted" style="font-size:11px;"><?php echo html_escape($feed['email']); ?></div>
														</td>
														<td><?php echo html_escape($feed['department'] ?: '—'); ?></td>
														<td>
															<?php if ($feed['work_mode'] === 'Onsite') { ?>
																<span class="roster-badge badge-onsite"><i class="fa fa-building-o"></i> Onsite</span>
															<?php } elseif ($feed['work_mode'] === 'Remote') { ?>
																<span class="roster-badge badge-remote"><i class="fa fa-home"></i> Remote</span>
															<?php } elseif ($feed['is_flexible']) { ?>
																<span class="roster-badge badge-flexible"><i class="fa fa-star"></i> Flexible (Head)</span>
															<?php } else { ?>
																<span class="roster-badge badge-off">Not Clocked</span>
															<?php } ?>
														</td>
														<td>
															<?php echo $feed['clock_in'] ? '<strong>' . html_escape($feed['clock_in']) . '</strong>' : '<span class="text-muted">—</span>'; ?>
														</td>
														<td>
															<?php if (!empty($feed['is_active_now'])) { ?>
																<span class="label label-info"><span class="pulse-indicator-inline"></span> In Progress</span>
															<?php } else { ?>
																<?php echo $feed['clock_out'] ? '<strong>' . html_escape($feed['clock_out']) . '</strong>' : '<span class="text-muted">—</span>'; ?>
															<?php } ?>
														</td>
														<td>
															<?php if (!empty($feed['is_active_now'])) { ?>
																<span class="text-info" style="font-weight:600;"><i class="fa fa-clock-o"></i> Timing...</span>
															<?php } else { ?>
																<?php echo $feed['total_hours'] > 0 ? '<strong>' . number_format($feed['total_hours'], 2) . ' hrs</strong>' : '<span class="text-muted">—</span>'; ?>
															<?php } ?>
														</td>
														<td>
															<?php if (!empty($feed['is_active_now'])) { ?>
																<span class="label label-info"><span class="pulse-indicator-inline"></span> <?php echo _l('hr_in_progress_clocked_in'); ?></span>
															<?php } elseif ($feed['status'] === 'On Time') { ?>
																<span class="label label-success"><?php echo _l('hr_on_time'); ?></span>
															<?php } elseif ($feed['status'] === 'Late') { ?>
																<span class="label label-warning" title="Arrived after 9:00 AM">
																	<?php echo _l('hr_late'); ?> (<?php echo $feed['late_minutes']; ?>m)
																</span>
															<?php } elseif ($feed['is_flexible']) { ?>
																<span class="label" style="background:#7e22ce; color:#fff;"><?php echo _l('hr_flexible_head'); ?></span>
															<?php } else { ?>
																<span class="label label-default">Pending</span>
															<?php } ?>
														
															<?php if (!empty($feed['auto_clocked_out'])) { ?>
																<span class="label label-danger" style="background:#dc2626; margin-left:3px;" title="Auto Clocked Out: <?php echo html_escape($feed['notes']); ?>"><i class="fa fa-power-off"></i> Auto Clocked Out</span>
															<?php } ?>
														</td>
														<td>
															<?php if (!empty($feed['device_type'])) { ?>
																<?php if (strpos(strtolower($feed['device_type']), 'mobile') !== false) { ?>
																	<span class="label" style="background:#0284c7; color:#fff; font-size:10px;" title="Smartphone Check-in"><i class="fa fa-mobile"></i> Mobile</span>
																<?php } else { ?>
																	<span class="label" style="background:#475569; color:#fff; font-size:10px;" title="Laptop / Desktop Check-in"><i class="fa fa-laptop"></i> Laptop</span>
																<?php } ?>
															<?php } ?>
															<?php if ($feed['work_mode'] === 'Onsite' && $feed['distance_meters'] !== null) { ?>
																<?php $dist_str = $feed['distance_meters'] >= 1000 ? round($feed['distance_meters'] / 1000, 2) . 'km' : $feed['distance_meters'] . 'm'; ?>
																<span class="badge" style="background:#e0f2fe; color:#0369a1; font-size:10px; margin-left:3px;" title="Distance from office: <?php echo $dist_str; ?>">📍 <?php echo $dist_str; ?></span>
															<?php } elseif ($feed['work_mode'] === 'Remote') { ?>
																<span class="badge" style="background:#f1f5f9; color:#64748b; font-size:10px; margin-left:3px;" title="Remote Work - Location exempt">🏠 Remote</span>
															<?php } ?>
															<?php if (empty($feed['device_type']) && $feed['distance_meters'] === null && $feed['work_mode'] !== 'Remote') { ?>
																<span class="text-muted">—</span>
															<?php } ?>
														</td>
														<td style="max-width:200px; font-size:12px; color:#475569;">
															<?php echo html_escape($feed['notes'] ?: '—'); ?>
														</td>
													</tr>
												<?php } ?>
											<?php } ?>
										</tbody>
									</table>
								</div>
							</div>

							<!-- TAB 2: Monthly Hybrid Roster Matrix -->
							<div role="tabpanel" class="tab-pane" id="tab_monthly_roster">
								<div class="alert alert-info" style="font-size:13px; line-height:1.6; border-radius:8px;">
									<i class="fa fa-info-circle"></i> <strong>Hybrid Roster Guide:</strong>
									Staff do not have fixed days reserved for remote or onsite — they can dynamically select their location upon daily check-in.
									HR can also pre-schedule or view planned days below. Click any cell to assign or update work location.
								</div>

								<?php
									$days_in_month = (int)date('t', strtotime($current_month . '-01'));
									$year = (int)date('Y', strtotime($current_month . '-01'));
									$month_num = (int)date('m', strtotime($current_month . '-01'));
									$today_date = date('Y-m-d');
								?>

								<div class="roster-table-responsive">
									<table class="table roster-grid-table">
										<thead>
											<tr>
												<th class="th-staff">Employee</th>
												<?php for ($d = 1; $d <= $days_in_month; $d++) { 
													$date_str = sprintf('%04d-%02d-%02d', $year, $month_num, $d);
													$day_of_week = date('D', strtotime($date_str));
													$is_wknd = ($day_of_week == 'Sat' || $day_of_week == 'Sun');
													$is_tdy = ($date_str == $today_date);
												?>
													<th class="<?php echo $is_wknd ? 'is-weekend' : ''; ?> <?php echo $is_tdy ? 'is-today' : ''; ?>" title="<?php echo $date_str; ?>">
														<div><?php echo $d; ?></div>
														<div style="font-size:10px; font-weight:normal;"><?php echo $day_of_week; ?></div>
													</th>
												<?php } ?>
											</tr>
										</thead>
										<tbody>
											<?php foreach ($staffs as $staff) { 
												$sid = $staff['staffid'];
												$is_flex = in_array($sid, $flexible_staff_ids);
											?>
												<tr>
													<td class="td-staff">
														<?php echo html_escape($staff['firstname'] . ' ' . $staff['lastname']); ?>
														<?php if ($is_flex) { ?>
															<i class="fa fa-star text-warning" title="Department Head / Flexible" style="font-size:11px;"></i>
														<?php } ?>
													</td>
													<?php for ($d = 1; $d <= $days_in_month; $d++) { 
														$date_str = sprintf('%04d-%02d-%02d', $year, $month_num, $d);
														$day_of_week = date('D', strtotime($date_str));
														$is_wknd = ($day_of_week == 'Sat' || $day_of_week == 'Sun');
														$is_tdy = ($date_str == $today_date);

														// Check if actual log exists
														$has_actual = isset($monthly_data['actual_logs'][$sid][$date_str]);
														$actual = $has_actual ? $monthly_data['actual_logs'][$sid][$date_str] : null;

														// Check if planned roster exists
														$has_planned = isset($monthly_data['roster'][$sid][$date_str]);
														$planned = $has_planned ? $monthly_data['roster'][$sid][$date_str] : null;
													?>
														<td class="<?php echo $is_wknd ? 'is-weekend' : ''; ?> <?php echo $is_tdy ? 'is-today' : ''; ?>" 
															data-staff-id="<?php echo $sid; ?>" 
															data-date="<?php echo $date_str; ?>" 
															data-staff-name="<?php echo html_escape($staff['firstname'] . ' ' . $staff['lastname']); ?>">
															
															<?php if ($has_actual) { ?>
																<?php if ($actual['work_mode'] == 'Onsite') { ?>
																	<span class="roster-cell-badge badge-onsite" title="Actual: Onsite (<?php echo $actual['clock_in']; ?>)">🏢 ON</span>
																<?php } else { ?>
																	<span class="roster-cell-badge badge-remote" title="Actual: Remote (<?php echo $actual['clock_in']; ?>)">🏠 RM</span>
																<?php } ?>
															<?php } elseif ($has_planned) { ?>
																<?php if ($planned == 'Onsite') { ?>
																	<span class="roster-cell-badge badge-onsite" title="Planned: Onsite">🏢</span>
																<?php } elseif ($planned == 'Remote') { ?>
																	<span class="roster-cell-badge badge-remote" title="Planned: Remote">🏠</span>
																<?php } elseif ($planned == 'Off') { ?>
																	<span class="roster-cell-badge badge-off" title="Day Off">OFF</span>
																<?php } else { ?>
																	<span class="roster-cell-badge badge-flexible" title="Flexible">👑</span>
																<?php } ?>
															<?php } elseif ($is_flex) { ?>
																<span class="roster-cell-badge badge-flexible" title="Department Head (Open)">👑</span>
															<?php } elseif ($is_wknd) { ?>
																<span style="color:#cbd5e1; font-size:10px;">—</span>
															<?php } else { ?>
																<span class="text-muted roster-cell-empty" style="cursor:pointer;" title="Click to assign">+</span>
															<?php } ?>
														</td>
													<?php } ?>
												</tr>
											<?php } ?>
										</tbody>
									</table>
								</div>
							</div>

							<!-- TAB 3: Department Heads & Flexible Hours Settings -->
							<?php if (is_admin() || has_permission('hrp_attendance', '', 'edit')) { ?>
							<div role="tabpanel" class="tab-pane" id="tab_dept_heads">
								<div class="alert alert-warning" style="font-size:13px; line-height:1.6; border-radius:8px;">
									<i class="fa fa-star"></i> <strong>Department Heads & Flexible Schedule Privilege:</strong>
									Staff members enabled below have open schedule access — they can come in any day, anytime without rigid day reservations or late arrival penalties.
								</div>

								<div class="table-responsive">
									<table class="table table-hover table-striped">
										<thead>
											<tr>
												<th>Staff Name</th>
												<th>Email</th>
												<th>Department</th>
												<th>Flexible / Department Head Status</th>
												<th>Privilege Details</th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ($staffs as $staff) { 
												$sid = $staff['staffid'];
												$is_flex = in_array($sid, $flexible_staff_ids);

												// Get departments
												$arr_dept = $this->hr_payroll_model->get_staff_departments($sid, true);
												$dept_names = [];
												foreach ($arr_dept as $did) {
													$d = $this->departments_model->get($did);
													if ($d) $dept_names[] = $d->name;
												}
											?>
												<tr>
													<td>
														<strong><?php echo html_escape($staff['firstname'] . ' ' . $staff['lastname']); ?></strong>
													</td>
													<td><?php echo html_escape($staff['email']); ?></td>
													<td><?php echo html_escape(implode(', ', $dept_names) ?: '—'); ?></td>
													<td>
														<button type="button" class="btn btn-sm btn-toggle-flexible <?php echo $is_flex ? 'btn-success' : 'btn-default'; ?>" data-staff-id="<?php echo $sid; ?>" style="font-weight:600; min-width:130px;">
															<?php if ($is_flex) { ?>
																<i class="fa fa-check-circle"></i> Flexible Head
															<?php } else { ?>
																<i class="fa fa-circle-o"></i> Regular Staff
															<?php } ?>
														</button>
													</td>
													<td style="font-size:12px; color:#64748b;">
														<?php if ($is_flex) { ?>
															<span class="text-success"><i class="fa fa-unlock"></i> Open Schedule • No Late Penalties • Flexible Days</span>
														<?php } else { ?>
															<span>Standard Hours: 9:00 AM – 5:00 PM • Dynamic Check-In</span>
														<?php } ?>
													</td>
												</tr>
											<?php } ?>
										</tbody>
									</table>
								</div>
							</div>
							<?php } ?>

							<!-- TAB 4: Office GPS Geofence & Location Pegging Settings -->
							<?php if (is_admin() || has_permission('hrp_attendance', '', 'edit')) { ?>
							<div role="tabpanel" class="tab-pane" id="tab_gps_geofence">
								<div class="row">
									<div class="col-md-7">
										<div class="panel_s" style="border:1px solid #e2e8f0; border-radius:8px; box-shadow:none;">
											<div class="panel-body">
												<h4 style="font-weight:700; color:#0f172a; margin-top:0;">
													<i class="fa fa-map-marker text-danger"></i> <?php echo _l('hr_office_gps_geofence'); ?>
												</h4>
												<p class="text-muted" style="font-size:13px; line-height:1.6;">
													Enforce physical presence verification for staff clocking in <strong>Onsite</strong>.
													Staff must have GPS/Location enabled on their mobile phone or laptop. If they are not within the configured office perimeter, Onsite clock-in is blocked.
													Staff working from home can select <strong>Remote</strong> to clock in without GPS restrictions.
												</p>
												<hr class="hr" style="margin:15px 0;">

												<form id="form_geofence_settings">
													<div class="row">
														<div class="col-md-6">
															<div class="form-group">
																<label for="geofence_lat" style="font-weight:600;"><?php echo _l('hr_office_latitude'); ?> <span class="text-danger">*</span></label>
																<input type="text" class="form-control" id="geofence_lat" name="office_latitude" value="<?php echo html_escape($geofence['latitude']); ?>" required placeholder="6.5512751">
																<span class="help-block text-muted" style="font-size:11px;">Target: 6.5512751</span>
															</div>
														</div>
														<div class="col-md-6">
															<div class="form-group">
																<label for="geofence_lng" style="font-weight:600;"><?php echo _l('hr_office_longitude'); ?> <span class="text-danger">*</span></label>
																<input type="text" class="form-control" id="geofence_lng" name="office_longitude" value="<?php echo html_escape($geofence['longitude']); ?>" required placeholder="3.3666564">
																<span class="help-block text-muted" style="font-size:11px;">Target: 3.3666564</span>
															</div>
														</div>
													</div>

													<div class="row">
														<div class="col-md-6">
															<div class="form-group">
																<label for="geofence_radius" style="font-weight:600;"><?php echo _l('hr_office_radius_meters'); ?> <span class="text-danger">*</span></label>
																<div class="input-group">
																	<input type="number" class="form-control" id="geofence_radius" name="office_radius_meters" value="<?php echo html_escape($geofence['radius_meters']); ?>" min="20" max="5000" required>
																	<span class="input-group-addon">meters</span>
																</div>
																<span class="help-block text-muted" style="font-size:11px;">Recommended: 200m (tolerates indoor smartphone GPS accuracy).</span>
															</div>
														</div>
														<div class="col-md-6" style="padding-top:25px;">
															<a href="https://www.google.com/maps?q=<?php echo html_escape($geofence['latitude']); ?>,<?php echo html_escape($geofence['longitude']); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-default" style="font-weight:600;" id="link_view_office_map">
																<i class="fa fa-external-link"></i> View Office on Google Maps
															</a>
														</div>
													</div>

													<div style="margin-top:20px;">
														<button type="button" id="btn_save_geofence" class="btn btn-info" style="font-weight:600; padding:8px 22px;">
															<i class="fa fa-save"></i> Save Geofence Settings
														</button>
													</div>
												</form>
											</div>
										</div>
									</div>

									<div class="col-md-5">
										<div class="panel_s" style="border:1px solid #e2e8f0; border-radius:8px; box-shadow:none; background:#f8fafc;">
											<div class="panel-body">
												<h5 style="font-weight:700; color:#0f172a; margin-top:0;">
													<i class="fa fa-info-circle text-info"></i> How GPS Location Pegging Works
												</h5>
												<ul style="padding-left:18px; font-size:13px; color:#475569; line-height:1.7;">
													<li><strong>Cross-Device Continuity:</strong> Staff who clock in on mobile phone when arriving at the office will immediately see their active timer continuing when they log into their laptop at their desk.</li>
													<li><strong>Location Pegging:</strong> When clicking "Onsite", the browser/phone verifies GPS coordinates using the Haversine formula against office coordinates (<code>6.5512751, 3.3666564</code>).</li>
													<li><strong>Rejection Outside Office:</strong> If the employee is further than <?php echo html_escape($geofence['radius_meters']); ?> meters away, Onsite check-in is blocked.</li>
													<li><strong>Remote Mode:</strong> Staff working from home choose "Remote", which is completely exempt from GPS restrictions.</li>
													<li><strong>Device Attribution:</strong> Attendance logs record whether the check-in occurred on Mobile or Laptop with the calculated distance from office center.</li>
												</ul>
											</div>
										</div>
									</div>
								</div>
							</div>
							<?php } ?>

							<!-- TAB 5: Working Hours, Overtime Prompt & Auto Clock-Out Rules -->
							<?php if (is_admin() || has_permission('hrp_attendance', '', 'edit')) { ?>
							<div role="tabpanel" class="tab-pane" id="tab_work_hours">
								<div class="row">
									<div class="col-md-7">
										<div class="panel_s" style="border:1px solid #e2e8f0; border-radius:8px; box-shadow:none;">
											<div class="panel-body">
												<h4 style="font-weight:700; color:#0f172a; margin-top:0;">
													<i class="fa fa-hourglass-half text-warning"></i> Working Hours & Auto Clock-Out Rules
												</h4>
												<p class="text-muted" style="font-size:13px; line-height:1.6;">
													Configure standard business hours, overtime prompts, and automated logout rules for staff working outside hours, leaving without logging out, or experiencing dead device batteries.
												</p>
												<hr class="hr" style="margin:15px 0;">

												<form id="form_work_hours_settings">
													<div class="row">
														<div class="col-md-6">
															<div class="form-group">
																<label for="work_start_time" style="font-weight:600;">Work Day Start Time <span class="text-danger">*</span></label>
																<input type="time" class="form-control" id="work_start_time" name="work_start_time" value="<?php echo html_escape(isset($work_hours_settings['work_start_time']) ? $work_hours_settings['work_start_time'] : '09:00'); ?>" required>
																<span class="help-block text-muted" style="font-size:11px;">Standard: 09:00 AM (Check-ins after this are marked Late)</span>
															</div>
														</div>
														<div class="col-md-6">
															<div class="form-group">
																<label for="work_end_time" style="font-weight:600;">Work Day End Time <span class="text-danger">*</span></label>
																<input type="time" class="form-control" id="work_end_time" name="work_end_time" value="<?php echo html_escape(isset($work_hours_settings['work_end_time']) ? $work_hours_settings['work_end_time'] : '17:00'); ?>" required>
																<span class="help-block text-muted" style="font-size:11px;">Standard: 17:00 (5:00 PM)</span>
															</div>
														</div>
													</div>

													<div class="row">
														<div class="col-md-6">
															<div class="form-group">
																<label for="overtime_prompt_seconds" style="font-weight:600;">Prompt Countdown (Seconds) <span class="text-danger">*</span></label>
																<div class="input-group">
																	<input type="number" class="form-control" id="overtime_prompt_seconds" name="overtime_prompt_seconds" value="<?php echo html_escape(isset($work_hours_settings['overtime_prompt_seconds']) ? $work_hours_settings['overtime_prompt_seconds'] : '60'); ?>" min="15" max="300" required>
																	<span class="input-group-addon">seconds</span>
																</div>
																<span class="help-block text-muted" style="font-size:11px;">Time given to confirm they are still working before auto-logout (default 60s).</span>
															</div>
														</div>
														<div class="col-md-6">
															<div class="form-group">
																<label for="overtime_extension_minutes" style="font-weight:600;">Extension Duration (Minutes) <span class="text-danger">*</span></label>
																<div class="input-group">
																	<input type="number" class="form-control" id="overtime_extension_minutes" name="overtime_extension_minutes" value="<?php echo html_escape(isset($work_hours_settings['overtime_extension_minutes']) ? $work_hours_settings['overtime_extension_minutes'] : '60'); ?>" min="15" max="240" required>
																	<span class="input-group-addon">minutes</span>
																</div>
																<span class="help-block text-muted" style="font-size:11px;">How long the session extends when staff clicks "Yes, Still Working" (default 60 mins).</span>
															</div>
														</div>
													</div>

													<div class="form-group">
														<div class="checkbox checkbox-primary">
															<input type="checkbox" id="auto_clock_out_enabled" name="auto_clock_out_enabled" value="1" <?php echo (!isset($work_hours_settings['auto_clock_out_enabled']) || $work_hours_settings['auto_clock_out_enabled']) ? 'checked' : ''; ?>>
															<label for="auto_clock_out_enabled" style="font-weight:600;">
																Enable Automated Clock-Out & Inactivity Cleanup
															</label>
														</div>
														<span class="help-block text-muted" style="font-size:11px; margin-top:-2px;">
															When enabled, the system automatically closes sessions if staff forgets to clock out, closes laptop, runs out of battery, or fails to respond to overtime prompts.
														</span>
													</div>

													<div style="margin-top:20px;">
														<button type="button" id="btn_save_work_hours" class="btn btn-info" style="font-weight:600; padding:8px 22px;">
															<i class="fa fa-save"></i> Save Work Hours & Overtime Rules
														</button>
													</div>
												</form>
											</div>
										</div>
									</div>

									<div class="col-md-5">
										<div class="panel_s" style="border:1px solid #e2e8f0; border-radius:8px; box-shadow:none; background:#f8fafc;">
											<div class="panel-body">
												<h5 style="font-weight:700; color:#0f172a; margin-top:0;">
													<i class="fa fa-shield text-info"></i> How Battery & Inactivity Protection Works
												</h5>
												<ul style="padding-left:18px; font-size:13px; color:#475569; line-height:1.7;">
													<li><strong>Dead Battery / Offline Cleanup:</strong> If a staff member leaves without clocking out, closes their laptop lid, or their phone battery dies, their browser stops sending heartbeats. Past 5:00 PM, their session is automatically finalized without phantom overtime.</li>
													<li><strong>Forgotten Logout from Previous Days:</strong> Open sessions from yesterday or earlier days are automatically detected and closed at 5:00 PM (or their last active time), syncing their timesheet accurately.</li>
													<li><strong>Active Overtime Prompt:</strong> Staff working outside working hours or continuing past 8 hours receive an audible notification and a 60-second countdown prompt: <em>"Are you still working?"</em></li>
													<li><strong>Auto-Logout on No Response:</strong> If the staff member does not respond before the countdown reaches 0, the system automatically logs them out and records the auto-logout reason.</li>
													<li><strong>Department Head Privilege:</strong> Department heads with flexible hours are exempt from daytime working hour limits.</li>
												</ul>
											</div>
										</div>
									</div>
								</div>
							</div>
							<?php } ?>

						</div>

					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- Modal to Assign Work Mode in Roster -->
<div class="modal fade" id="modal_assign_roster_cell" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-sm" style="max-width:380px;" role="document">
    <div class="modal-content" style="border-radius:10px;">
      <div class="modal-header" style="background:#f8fafc; border-bottom:1px solid #e2e8f0;">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title" style="font-weight:700;" id="roster_modal_title">Assign Work Mode</h4>
      </div>
      <div class="modal-body">
        <input type="hidden" id="cell_modal_staff_id">
        <input type="hidden" id="cell_modal_date">
        
        <div class="form-group">
          <label class="control-label" style="font-weight:600;">Work Mode:</label>
          <select id="cell_modal_mode" class="form-control selectpicker" data-width="100%">
            <option value="Onsite">🏢 Onsite (Office)</option>
            <option value="Remote">🏠 Remote (Home)</option>
            <option value="Flexible">👑 Flexible / Head</option>
            <option value="Off">🏖️ Day Off</option>
          </select>
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label class="control-label" style="font-weight:600;">Notes (Optional):</label>
          <input type="text" id="cell_modal_notes" class="form-control" placeholder="e.g. Approved remote day">
        </div>
      </div>
      <div class="modal-footer" style="background:#f8fafc;">
        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-info" id="btn_save_roster_cell">Save</button>
      </div>
    </div>
  </div>
</div>

<?php init_tail(); ?>
<?php require 'modules/hr_payroll/views/roster/roster_js.php'; ?>
</body>
</html>
