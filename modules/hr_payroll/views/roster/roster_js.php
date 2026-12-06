<script>
(function($) {
    'use strict';

    $(document).ready(function() {

        // Month selector change
        $('#filter_roster_month').on('change', function() {
            var selectedMonth = $(this).val();
            if (selectedMonth) {
                window.location.href = admin_url + 'hr_payroll/manage_roster?month=' + selectedMonth;
            }
        });

        // Sync checkins to payroll timesheets
        $('#btn_sync_timesheets').on('click', function() {
            var $btn = $(this);
            var month = $('#filter_roster_month').val();

            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Syncing...');

            var postData = { month: month };
            var csrfName = $('input[name="csrf_token_name"]').attr('name') || (typeof csrfData !== 'undefined' ? csrfData.token_name : '');
            var csrfHash = $('input[name="csrf_token_name"]').val() || (typeof csrfData !== 'undefined' ? csrfData.hash : '');
            if (csrfName && csrfHash) {
                postData[csrfName] = csrfHash;
            }

            $.post(admin_url + 'hr_payroll/sync_checkins_to_timesheets', postData, function(res) {
                $btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> <?php echo _l("hr_sync_to_timesheets"); ?>');
                var response = typeof res === 'string' ? JSON.parse(res) : res;

                if (response.status) {
                    alert_float('success', response.message);
                } else {
                    alert_float('warning', response.message || 'Sync failed.');
                }
            }).fail(function() {
                $btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> <?php echo _l("hr_sync_to_timesheets"); ?>');
                alert_float('danger', 'Error connecting to server.');
            });
        });

        // Filter Today's Attendance Table
        function filterTodayFeed() {
            var searchTxt = $('#search_today_staff').val().toLowerCase().trim();
            var modeFilter = $('#filter_today_mode').val();
            var statusFilter = $('#filter_today_status').val();

            $('#table_today_attendance tbody tr.feed-row').each(function() {
                var $row = $(this);
                var rowText = $row.text().toLowerCase();
                var rowMode = $row.data('mode') || '';
                var rowStatus = $row.data('status') || '';

                var matchSearch = (!searchTxt || rowText.indexOf(searchTxt) > -1);
                var matchMode = (!modeFilter || rowMode === modeFilter);
                var matchStatus = true;

                if (statusFilter === 'On Time') {
                    matchStatus = (rowStatus === 'On Time');
                } else if (statusFilter === 'Late') {
                    matchStatus = (rowStatus === 'Late');
                } else if (statusFilter === 'Flexible') {
                    matchStatus = (rowStatus.indexOf('Flexible') > -1);
                } else if (statusFilter === 'Not Clocked In') {
                    matchStatus = (rowStatus === 'Pending' || rowMode === 'Not Clocked In');
                }

                if (matchSearch && matchMode && matchStatus) {
                    $row.show();
                } else {
                    $row.hide();
                }
            });
        }

        $('#search_today_staff').on('keyup', filterTodayFeed);
        $('#filter_today_mode, #filter_today_status').on('change', filterTodayFeed);

        // Click cell in matrix to assign work mode
        $('.roster-grid-table td[data-staff-id]').on('click', function() {
            var staffId = $(this).data('staff-id');
            var date = $(this).data('date');
            var staffName = $(this).data('staff-name');

            $('#cell_modal_staff_id').val(staffId);
            $('#cell_modal_date').val(date);
            $('#roster_modal_title').html('<i class="fa fa-calendar-check-o text-info"></i> ' + staffName + '<br><small class="text-muted">' + date + '</small>');

            $('#modal_assign_roster_cell').modal('show');
        });

        // Save roster cell assignment
        $('#btn_save_roster_cell').on('click', function() {
            var staffId = $('#cell_modal_staff_id').val();
            var date = $('#cell_modal_date').val();
            var mode = $('#cell_modal_mode').val();
            var notes = $('#cell_modal_notes').val();
            var $btn = $(this);

            $btn.prop('disabled', true).text('Saving...');

            var postData = {
                staff_id: staffId,
                date: date,
                work_mode: mode,
                notes: notes
            };

            var csrfName = $('input[name="csrf_token_name"]').attr('name') || (typeof csrfData !== 'undefined' ? csrfData.token_name : '');
            var csrfHash = $('input[name="csrf_token_name"]').val() || (typeof csrfData !== 'undefined' ? csrfData.hash : '');
            if (csrfName && csrfHash) {
                postData[csrfName] = csrfHash;
            }

            $.post(admin_url + 'hr_payroll/save_roster_entry', postData, function(res) {
                $btn.prop('disabled', false).text('Save');
                var response = typeof res === 'string' ? JSON.parse(res) : res;

                if (response.status) {
                    $('#modal_assign_roster_cell').modal('hide');
                    alert_float('success', 'Roster updated successfully');

                    // Update UI cell immediately
                    var $cell = $('.roster-grid-table td[data-staff-id="' + staffId + '"][data-date="' + date + '"]');
                    var badgeHtml = '';
                    if (mode === 'Onsite') {
                        badgeHtml = '<span class="roster-cell-badge badge-onsite" title="Planned: Onsite">🏢</span>';
                    } else if (mode === 'Remote') {
                        badgeHtml = '<span class="roster-cell-badge badge-remote" title="Planned: Remote">🏠</span>';
                    } else if (mode === 'Off') {
                        badgeHtml = '<span class="roster-cell-badge badge-off" title="Day Off">OFF</span>';
                    } else {
                        badgeHtml = '<span class="roster-cell-badge badge-flexible" title="Flexible">👑</span>';
                    }
                    $cell.html(badgeHtml);
                } else {
                    alert_float('warning', response.message || 'Failed to update roster.');
                }
            }).fail(function() {
                $btn.prop('disabled', false).text('Save');
                alert_float('danger', 'Server error while updating roster.');
            });
        });

        // Toggle Department Head / Flexible Staff Privilege
        $('.btn-toggle-flexible').on('click', function() {
            var $btn = $(this);
            var staffId = $btn.data('staff-id');

            $btn.prop('disabled', true);

            var postData = { staff_id: staffId, is_head: 1 };
            var csrfName = $('input[name="csrf_token_name"]').attr('name') || (typeof csrfData !== 'undefined' ? csrfData.token_name : '');
            var csrfHash = $('input[name="csrf_token_name"]').val() || (typeof csrfData !== 'undefined' ? csrfData.hash : '');
            if (csrfName && csrfHash) {
                postData[csrfName] = csrfHash;
            }

            $.post(admin_url + 'hr_payroll/toggle_flexible_staff', postData, function(res) {
                $btn.prop('disabled', false);
                var response = typeof res === 'string' ? JSON.parse(res) : res;

                if (response.status) {
                    alert_float('success', response.message);
                    if (response.is_flexible) {
                        $btn.removeClass('btn-default').addClass('btn-success').html('<i class="fa fa-check-circle"></i> Flexible Head');
                    } else {
                        $btn.removeClass('btn-success').addClass('btn-default').html('<i class="fa fa-circle-o"></i> Regular Staff');
                    }
                } else {
                    alert_float('warning', response.message || 'Operation failed.');
                }
            }).fail(function() {
                $btn.prop('disabled', false);
                alert_float('danger', 'Error contacting server.');
            });
        });

        // Save Office GPS Geofence Settings
        $('#btn_save_geofence').on('click', function() {
            var $btn = $(this);
            var lat = $('#geofence_lat').val().trim();
            var lng = $('#geofence_lng').val().trim();
            var radius = $('#geofence_radius').val().trim();

            if (!lat || !lng || !radius) {
                alert_float('warning', 'Please provide valid latitude, longitude, and radius values.');
                return;
            }

            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');

            var postData = {
                office_latitude: lat,
                office_longitude: lng,
                office_radius_meters: radius
            };

            var csrfName = $('input[name="csrf_token_name"]').attr('name') || (typeof csrfData !== 'undefined' ? csrfData.token_name : '');
            var csrfHash = $('input[name="csrf_token_name"]').val() || (typeof csrfData !== 'undefined' ? csrfData.hash : '');
            if (csrfName && csrfHash) {
                postData[csrfName] = csrfHash;
            }

            $.post(admin_url + 'hr_payroll/save_geofence_settings', postData, function(res) {
                $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Save Geofence Settings');
                var response = typeof res === 'string' ? JSON.parse(res) : res;

                if (response.status) {
                    alert_float('success', response.message);
                    $('#link_view_office_map').attr('href', 'https://www.google.com/maps?q=' + lat + ',' + lng);
                } else {
                    alert_float('warning', response.message || 'Failed to save geofence settings.');
                }
            }).fail(function() {
                $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Save Geofence Settings');
                alert_float('danger', 'Server error while saving geofence settings.');
            });
        });

        // Save Work Hours & Overtime / Auto Clock-Out Settings
        $('#btn_save_work_hours').on('click', function() {
            var $btn = $(this);
            var startTime = $('#work_start_time').val().trim();
            var endTime = $('#work_end_time').val().trim();
            var promptSecs = $('#overtime_prompt_seconds').val().trim();
            var extensionMins = $('#overtime_extension_minutes').val().trim();
            var autoClockOut = $('#auto_clock_out_enabled').is(':checked') ? 1 : 0;

            if (!startTime || !endTime) {
                alert_float('warning', 'Please provide valid start and end times.');
                return;
            }

            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');

            var postData = {
                work_start_time: startTime,
                work_end_time: endTime,
                overtime_prompt_seconds: promptSecs,
                overtime_extension_minutes: extensionMins,
                auto_clock_out_enabled: autoClockOut
            };

            var csrfName = $('input[name="csrf_token_name"]').attr('name') || (typeof csrfData !== 'undefined' ? csrfData.token_name : '');
            var csrfHash = $('input[name="csrf_token_name"]').val() || (typeof csrfData !== 'undefined' ? csrfData.hash : '');
            if (csrfName && csrfHash) {
                postData[csrfName] = csrfHash;
            }

            $.post(admin_url + 'hr_payroll/save_work_hours_settings', postData, function(res) {
                $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Save Work Hours & Overtime Rules');
                var response = typeof res === 'string' ? JSON.parse(res) : res;

                if (response.status) {
                    alert_float('success', response.message);
                } else {
                    alert_float('warning', response.message || 'Failed to save settings.');
                }
            }).fail(function() {
                $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Save Work Hours & Overtime Rules');
                alert_float('danger', 'Server error while saving settings.');
            });
        });

    });
})(jQuery);
</script>
