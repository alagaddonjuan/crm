/**
 * Hybrid Roster & Check-In Widget (Q4I Ltd / HR Payroll)
 * Injects top navigation bar Check-In / Check-Out widget, live timer, and GPS geofence verification.
 * Supports cross-device sync (mobile -> laptop) and location pegging (Onsite within office premises).
 */
(function($) {
    'use strict';

    var checkInTimerInterval = null;
    var currentStatusData = null;
    var userGeoCoords = null; // { lat, lng, dist, accuracy }
    var officeCoords = {
        lat: 6.5512751,
        lng: 3.3666564,
        radius: 200,
        enabled: true
    };

    function safeAlert(type, message) {
        if (typeof alert_float === "function") {
            safeAlert(type, message);
        } else {
            console.log("[" + type + "] " + message);
        }
    }

    $(document).ready(function() {
        initCheckInWidget();

        // Cross-device synchronization listeners:
        // When user switches tabs or focuses the laptop window after clocking in on mobile,
        // automatically refresh status and sync the timer immediately.
        $(window).on('focus', function() {
            initCheckInWidget(true);
        });

        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                initCheckInWidget(true);
            }
        });

        // Periodic background poll every 60 seconds to ensure seamless multi-device sync
        setInterval(function() {
            initCheckInWidget(true);
        }, 60000);
    });

    /**
     * Fetch status from server with cache-busting
     */
    function initCheckInWidget(isSilent) {
        var statusUrl = admin_url + 'hr_payroll/get_check_in_status?_t=' + new Date().getTime();

        $.ajax({
            url: statusUrl,
            type: 'GET',
            dataType: 'text',
            cache: false,
            success: function(raw) {
                var data = null;
                try {
                    if (typeof raw === 'string') {
                        var cleaned = raw.replace(/^\uFEFF/, '').trim();
                        data = JSON.parse(cleaned);
                    } else {
                        data = raw;
                    }
                } catch(e) {
                    console.error('Check-in status parse error:', e, raw);
                }

                if (!data) {
                    data = { is_clocked_in: false, is_clocked_out: false };
                }
                currentStatusData = data;

                if (data.office_latitude) officeCoords.lat = parseFloat(data.office_latitude);
                if (data.office_longitude) officeCoords.lng = parseFloat(data.office_longitude);
                if (data.office_radius) officeCoords.radius = parseInt(data.office_radius, 10);
                if (typeof data.geofence_enabled !== 'undefined') officeCoords.enabled = !!data.geofence_enabled;

                renderNavbarWidget(data);
            },
            error: function() {
                // If network error or status call fails, still render default Clock In button so user has access
                if (!currentStatusData) {
                    renderNavbarWidget({ is_clocked_in: false, is_clocked_out: false });
                }
            }
        });
    }

    /**
     * Render or update navbar widget & mobile indicator
     */
    function renderNavbarWidget(data) {
        try {
        var $target = $('#header ul.navbar-right');
        if ($target.length === 0) {
            $target = $('ul.navbar-right');
        }
        if ($target.length === 0) {
            $target = $('.header-notifications').parent();
        }

        // Remove previous widgets
        $('#hrp_navbar_checkin_item').remove();
        $('#hrp_mobile_checkin_bar').remove();

        var html = '<li id="hrp_navbar_checkin_item" class="navbar-checkin-wrapper">';
        var mobileHtml = '';

        if (!data.is_clocked_in) {
            // Not Clocked In
            html += '<a href="javascript:void(0);" class="btn-checkin-trigger state-out" id="btn_open_checkin_modal" title="Click to Clock In">' +
                    '<i class="fa fa-clock-o"></i> <span>Clock In</span>' +
                    '</a>';

            mobileHtml = '<div id="hrp_mobile_checkin_bar" class="hrp-mobile-bar state-out">' +
                         '<div class="mobile-bar-inner">' +
                         '<div class="mobile-bar-status"><i class="fa fa-clock-o text-info"></i> <span>Not Clocked In</span></div>' +
                         '<button type="button" class="btn btn-info btn-xs btn-mobile-clockin" id="btn_mobile_clockin_trigger"><i class="fa fa-sign-in"></i> Clock In</button>' +
                         '</div></div>';
        } else if (data.is_clocked_in && !data.is_clocked_out) {
            // Currently Clocked In - Live Active Session
            var modeIcon = (data.log && data.log.work_mode === 'Remote') ? '🏠' : '🏢';
            var inTime = (data.log && data.log.clock_in) ? formatTimeStr(data.log.clock_in) : '';
            var modeText = (data.log && data.log.work_mode) ? data.log.work_mode : 'Onsite';

            html += '<div class="btn-checkin-trigger state-in">' +
                    '<span class="pulse-indicator"></span>' +
                    '<span class="checkin-mode-badge">' + modeIcon + ' ' + modeText + '</span>' +
                    '<span class="checkin-intime text-muted">(' + inTime + ')</span>' +
                    '<span id="live_checkin_timer" class="live-checkin-timer-display">00:00:00</span>' +
                    '<button type="button" class="btn-quick-clockout" id="btn_quick_clockout" title="End your work day">Clock Out</button>' +
                    '</div>';

            mobileHtml = '<div id="hrp_mobile_checkin_bar" class="hrp-mobile-bar state-in">' +
                         '<div class="mobile-bar-inner">' +
                         '<div class="mobile-bar-status">' +
                         '<span class="pulse-indicator"></span> ' + modeIcon + ' ' + modeText + ' ' +
                         '<strong class="live-checkin-timer-display" style="font-family:monospace; margin-left:4px; color:#065f46;">00:00:00</strong>' +
                         '</div>' +
                         '<button type="button" class="btn btn-danger btn-xs btn-mobile-clockout" id="btn_mobile_clockout_trigger">Clock Out</button>' +
                         '</div></div>';
        } else {
            // Clocked out of earlier session - but fully allow Clocking In again!
            var modeIcon = (data.log && data.log.work_mode === 'Remote') ? '🏠' : '🏢';
            var totalHrs = (typeof data.today_total_hours !== 'undefined') ? data.today_total_hours : (data.log ? data.log.total_hours : 0);

            html += '<div class="btn-checkin-trigger state-done" style="display:inline-flex; align-items:center; gap:6px; padding:3px 10px; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:20px;">' +
                    '<span style="color:#15803d; font-weight:600; font-size:12px; cursor:default;" title="Hours logged today"><i class="fa fa-check-circle"></i> ' + modeIcon + ' ' + totalHrs + 'h</span>' +
                    '<button type="button" class="btn btn-xs btn-success" id="btn_open_checkin_modal" style="font-weight:700; padding:2px 10px; border-radius:12px; font-size:11px; margin-left:2px; box-shadow:0 1px 2px rgba(0,0,0,0.08);"><i class="fa fa-sign-in"></i> Clock In</button>' +
                    '</div>';

            mobileHtml = '<div id="hrp_mobile_checkin_bar" class="hrp-mobile-bar state-done">' +
                         '<div class="mobile-bar-inner">' +
                         '<div class="mobile-bar-status"><i class="fa fa-check-circle text-success"></i> <span>Logged today: ' + modeIcon + ' ' + totalHrs + 'h</span></div>' +
                         '<button type="button" class="btn btn-success btn-xs btn-mobile-clockin" id="btn_mobile_clockin_trigger"><i class="fa fa-sign-in"></i> Clock In Again</button>' +
                         '</div></div>';
        }

        html += '</li>';

        if ($target.length > 0) {
            $target.prepend(html);
        }

        // On mobile viewports, attach floating action bar
        if (window.innerWidth <= 768 || /Mobi|Android|iPhone/i.test(navigator.userAgent)) {
            $('body').append(mobileHtml);
        }

        // Event bindings
        $('#btn_open_checkin_modal, #btn_mobile_clockin_trigger').off('click').on('click', function(e) {
            e.preventDefault();
            openCheckInModal(data);
        });

        // Also allow clicking anywhere on the status badge to open the check-in modal
        $('.btn-checkin-trigger.state-done').off('click').on('click', function(e) {
            if (!$(e.target).closest('#btn_open_checkin_modal').length) {
                openCheckInModal(data);
            }
        });

        $('#btn_quick_clockout, #btn_mobile_clockout_trigger').off('click').on('click', function(e) {
            e.preventDefault();
            handleClockOut(data);
        });

        // Start live timer if active
        if (data.is_clocked_in && !data.is_clocked_out && data.log && data.log.clock_in) {
            startTimer(data.log.clock_in, data.elapsed_seconds);
        } else {
            if (checkInTimerInterval) clearInterval(checkInTimerInterval);
        }

        // Overtime & Extended Hours Prompt Handling
        if (data.is_clocked_in && !data.is_clocked_out && data.should_prompt_overtime) {
            showOvertimePromptModal(data);
        } else {
            if ($('#modal_overtime_prompt').is(':visible') && (!data.is_clocked_in || data.is_clocked_out || !data.should_prompt_overtime)) {
                if (overtimeCountdownInterval) {
                    clearInterval(overtimeCountdownInterval);
                    overtimeCountdownInterval = null;
                }
                $('#modal_overtime_prompt').modal('hide');
            }
        }

        // Notify if user was auto-clocked out
        if (data.auto_clocked_out && data.log) {
            var notifKey = 'hrp_auto_clockout_' + (data.log.id || 'today');
            try {
                if (!sessionStorage.getItem(notifKey)) {
                    sessionStorage.setItem(notifKey, '1');
                    safeAlert('warning', 'Your work session was automatically clocked out due to inactivity / end of working hours.');
                }
            } catch(e) {}
        }
        } catch(err) {
            console.error("renderNavbarWidget error:", err);
        }
    }

    /**
     * Start live timer using elapsed seconds from server to avoid timezone/clock skew issues
     */
    function startTimer(clockInStr, serverElapsedSeconds) {
        if (checkInTimerInterval) clearInterval(checkInTimerInterval);

        var baseElapsed = (typeof serverElapsedSeconds === 'number') ? serverElapsedSeconds : 0;
        var startLocalMs = Date.now();

        function updateTimer() {
            var localDelta = Math.floor((Date.now() - startLocalMs) / 1000);
            var totalDiff = Math.max(0, baseElapsed + localDelta);

            var hours = Math.floor(totalDiff / 3600);
            var minutes = Math.floor((totalDiff % 3600) / 60);
            var seconds = totalDiff % 60;

            var str = (hours < 10 ? '0' : '') + hours + ':' +
                      (minutes < 10 ? '0' : '') + minutes + ':' +
                      (seconds < 10 ? '0' : '') + seconds;

            $('#live_checkin_timer').text(str);
            $('.live-checkin-timer-display').text(str);
        }

        updateTimer();
        checkInTimerInterval = setInterval(updateTimer, 1000);
    }

    /**
     * Calculate Haversine distance in meters
     */
    function calculateHaversineMeters(lat1, lon1, lat2, lon2) {
        var R = 6371000; // meters
        var toRad = function(n) { return n * Math.PI / 180; };
        var dLat = toRad(lat2 - lat1);
        var dLon = toRad(lon2 - lon1);
        var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
                Math.sin(dLon / 2) * Math.sin(dLon / 2);
        var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return Math.round(R * c);
    }

    /**
     * Verify GPS location against office coordinates
     */
    function verifyLocationForOnsite() {
        var $geoBox = $('#geo_status_container');
        var $btnSubmit = $('#btn_submit_clockin');

        $btnSubmit.prop('disabled', true);
        $geoBox.html(
            '<div class="geo-status-banner geo-loading">' +
            '<i class="fa fa-spinner fa-spin text-info"></i> ' +
            '<span>Acquiring GPS location... Please allow location access on your phone/browser.</span>' +
            '</div>'
        );

        if (!navigator.geolocation) {
            $geoBox.html(
                '<div class="geo-status-banner geo-error">' +
                '<i class="fa fa-times-circle text-danger"></i> ' +
                '<span>Geolocation is not supported by your browser. Please use Chrome, Safari, or a modern mobile browser.</span>' +
                '</div>'
            );
            return;
        }

        navigator.geolocation.getCurrentPosition(
            function(position) {
                var lat = position.coords.latitude;
                var lng = position.coords.longitude;
                var accuracy = Math.round(position.coords.accuracy);

                var distMeters = calculateHaversineMeters(lat, lng, officeCoords.lat, officeCoords.lng);
                userGeoCoords = {
                    latitude: lat,
                    longitude: lng,
                    distance: distMeters,
                    accuracy: accuracy
                };

                if (distMeters <= officeCoords.radius) {
                    // Verified Onsite
                    $geoBox.html(
                        '<div class="geo-status-banner geo-success">' +
                        '<i class="fa fa-check-circle text-success"></i> ' +
                        '<div><strong>Location Verified (Onsite):</strong> You are at the office (~' + distMeters + 'm from center point, accuracy ±' + accuracy + 'm).</div>' +
                        '</div>'
                    );
                    $btnSubmit.prop('disabled', false);
                } else {
                    // Outside premises
                    var distStr = distMeters >= 1000 ? (distMeters / 1000).toFixed(2) + ' km' : distMeters + ' meters';
                    $geoBox.html(
                        '<div class="geo-status-banner geo-error">' +
                        '<i class="fa fa-map-marker text-danger"></i> ' +
                        '<div>' +
                        '<strong>Outside Office Premises:</strong> You are currently <strong>' + distStr + '</strong> away from the office. ' +
                        'Onsite check-in is restricted to within ' + officeCoords.radius + 'm. ' +
                        '<div style="margin-top:6px; font-size:11px; color:#475569;">' +
                        'Working remotely today? Tap <strong>Remote</strong> above to clock in without location pegging.' +
                        '</div>' +
                        '</div>' +
                        '</div>'
                    );
                    $btnSubmit.prop('disabled', true);
                }
            },
            function(err) {
                var errMsg = 'Unable to acquire location.';
                if (err.code === 1) {
                    errMsg = 'Location permission was denied. Please allow location access in your device/browser settings so we can verify you are onsite.';
                } else if (err.code === 2) {
                    errMsg = 'GPS signal unavailable. Please ensure your device location/GPS is turned ON.';
                } else if (err.code === 3) {
                    errMsg = 'Location request timed out. Please tap Retry.';
                }

                $geoBox.html(
                    '<div class="geo-status-banner geo-error">' +
                    '<i class="fa fa-exclamation-triangle text-danger"></i> ' +
                    '<div>' +
                    '<strong>GPS Required for Onsite:</strong> ' + errMsg +
                    '<div style="margin-top:6px;">' +
                    '<button type="button" class="btn btn-xs btn-default" id="btn_retry_gps"><i class="fa fa-refresh"></i> Retry GPS</button> ' +
                    '<span style="font-size:11px; color:#64748b; margin-left:6px;">or switch to Remote mode</span>' +
                    '</div>' +
                    '</div>' +
                    '</div>'
                );
                $btnSubmit.prop('disabled', true);

                $('#btn_retry_gps').on('click', function(e) {
                    e.preventDefault();
                    verifyLocationForOnsite();
                });
            },
            {
                enableHighAccuracy: true,
                timeout: 12000,
                maximumAge: 0
            }
        );
    }

    /**
     * Dismiss Check-In Modal with complete DOM and state cleanup
     */
    function dismissCheckInModal() {
        try {
            $('#modal_check_in').modal('hide');
        } catch(e) {}
        $('#modal_check_in').removeClass('in show').css('display', 'none').attr('aria-hidden', 'true');
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open').css('padding-right', '');
        var bsData = $('#modal_check_in').data('bs.modal');
        if (bsData) {
            bsData.isShown = false;
            bsData.isTransitioning = false;
        }
    }

    /**
     * Open Check In Modal
     */
    function openCheckInModal(statusData) {
        if ($('#modal_check_in').length === 0) {
            var modalHtml = 
            '<div class="modal" id="modal_check_in" tabindex="-1" role="dialog">' +
              '<div class="modal-dialog modal-sm" style="max-width:440px;" role="document">' +
                '<div class="modal-content" style="border-radius:12px; overflow:hidden;">' +
                  '<div class="modal-header" style="background:#f8fafc; border-bottom:1px solid #e2e8f0; padding:16px 20px;">' +
                    '<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>' +
                    '<h4 class="modal-title" style="font-weight:700; color:#0f172a;"><i class="fa fa-clock-o text-info"></i> Daily Work Check-In</h4>' +
                  '</div>' +
                  '<div class="modal-body" style="padding:20px;">' +
                    '<div id="checkin_status_banner" style="margin-bottom:14px;"></div>' +
                    '<label class="control-label" style="font-weight:600; font-size:13px; color:#334155;">Where are you working today?</label>' +
                    '<div class="mode-selector-grid">' +
                      '<div class="mode-card-option selected" data-mode="Onsite">' +
                        '<span class="mode-icon">🏢</span>' +
                        '<div class="mode-title">Onsite</div>' +
                        '<div class="mode-desc">Working at the office (GPS Pegged)</div>' +
                      '</div>' +
                      '<div class="mode-card-option" data-mode="Remote">' +
                        '<span class="mode-icon">🏠</span>' +
                        '<div class="mode-title">Remote</div>' +
                        '<div class="mode-desc">Working from home</div>' +
                      '</div>' +
                    '</div>' +
                    '<div id="geo_status_container" style="margin-bottom:14px;"></div>' +
                    '<div class="form-group" style="margin-bottom:0;">' +
                      '<label for="checkin_notes" class="control-label" style="font-weight:600; font-size:12px; color:#475569;">Daily Note / Focus (Optional)</label>' +
                      '<textarea id="checkin_notes" class="form-control" rows="2" placeholder="e.g. Preparing client reports..."></textarea>' +
                    '</div>' +
                  '</div>' +
                  '<div class="modal-footer" style="background:#f8fafc; border-top:1px solid #e2e8f0; padding:14px 20px;">' +
                    '<button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>' +
                    '<button type="button" class="btn btn-info" id="btn_submit_clockin" style="font-weight:600;"><i class="fa fa-check"></i> Confirm Check In</button>' +
                  '</div>' +
                '</div>' +
              '</div>' +
            '</div>';
            $('body').append(modalHtml);

            // Force close on Cancel or X button
            $(document).on('click', '#modal_check_in .close, #modal_check_in [data-dismiss="modal"]', function(e) {
                e.preventDefault();
                dismissCheckInModal();
            });

            // Card selection logic
            $(document).on('click', '.mode-card-option', function() {
                $('.mode-card-option').removeClass('selected');
                $(this).addClass('selected');

                var mode = $(this).data('mode');
                if (mode === 'Onsite') {
                    verifyLocationForOnsite();
                } else {
                    // Remote mode bypasses GPS geofencing
                    $('#geo_status_container').html(
                        '<div class="geo-status-banner geo-info">' +
                        '<i class="fa fa-home text-info"></i> ' +
                        '<div><strong>Remote Work Mode:</strong> You are working from home. Location pegging is not required.</div>' +
                        '</div>'
                    );
                    $('#btn_submit_clockin').prop('disabled', false);
                }
            });

            // Submit logic
            $(document).on('click', '#btn_submit_clockin', function() {
                var selectedMode = $('.mode-card-option.selected').data('mode') || 'Onsite';
                var notes = $('#checkin_notes').val();
                var $btn = $(this);

                $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Clocking in...');

                var postData = {
                    action: 'clock_in',
                    work_mode: selectedMode,
                    notes: notes
                };

                if (selectedMode === 'Onsite' && userGeoCoords) {
                    postData.latitude = userGeoCoords.latitude;
                    postData.longitude = userGeoCoords.longitude;
                }

                // Attach CSRF
                var csrf = getCsrfTokenData();
                $.extend(postData, csrf);

                $.post(admin_url + 'hr_payroll/check_in_out_action', postData, function(res) {
                    $btn.prop('disabled', false).html('<i class="fa fa-check"></i> Confirm Check In');
                    var response = null;
                    try {
                        if (typeof res === 'string') {
                            response = JSON.parse(res.replace(/^\uFEFF/, '').trim());
                        } else {
                            response = res;
                        }
                    } catch(e) {
                        console.error('Clock-in parse error:', e, res);
                    }

                    if (response && response.status) {
                        dismissCheckInModal();
                        safeAlert('success', response.message || 'Clocked in successfully!');
                        initCheckInWidget();
                    } else {
                        var msg = (response && response.message) ? response.message : 'Unable to clock in.';
                        safeAlert('warning', msg);
                    }
                }).fail(function() {
                    $btn.prop('disabled', false).html('<i class="fa fa-check"></i> Confirm Check In');
                    safeAlert('danger', 'Server error occurred while clocking in.');
                });
            });
        }

        // Configure banner
        var bannerHtml = '<div style="background:#f1f5f9; border-radius:8px; padding:10px 14px; font-size:12px; color:#334155;">';
        bannerHtml += '<div style="margin-bottom:4px;"><i class="fa fa-calendar-check-o text-info"></i> <strong>Hours:</strong> 9:00 AM – 5:00 PM</div>';

        var now = new Date();
        var currentHours = now.getHours();
        var currentMins = now.getMinutes();

        if (statusData.is_flexible) {
            bannerHtml += '<div><span class="badge" style="background:#7e22ce; color:#fff; font-size:11px; padding:3px 8px;"><i class="fa fa-crown"></i> Department Head (Flexible Hours)</span></div>';
        } else if (currentHours < 9 || (currentHours === 9 && currentMins === 0)) {
            bannerHtml += '<div><span class="badge" style="background:#10b981; color:#fff; font-size:11px; padding:3px 8px;"><i class="fa fa-check"></i> On Time</span></div>';
        } else {
            var lateMinutes = ((currentHours - 9) * 60) + currentMins;
            bannerHtml += '<div><span class="badge" style="background:#ea580c; color:#fff; font-size:11px; padding:3px 8px;"><i class="fa fa-clock-o"></i> Late Arrival (' + lateMinutes + ' mins)</span></div>';
        }

        if (statusData.is_clocked_out && statusData.today_total_hours) {
            bannerHtml += '<div style="margin-top:6px; color:#15803d; font-size:12px; font-weight:600;"><i class="fa fa-info-circle"></i> Earlier session: ' + statusData.today_total_hours + ' hrs logged today. Starting a new work session.</div>';
        }
        bannerHtml += '</div>';

        $('#checkin_status_banner').html(bannerHtml);

        // Reset state and trigger location check for default Onsite mode
        $('.mode-card-option').removeClass('selected');
        $('.mode-card-option[data-mode="Onsite"]').addClass('selected');
        verifyLocationForOnsite();

        $('#modal_check_in').modal('show');
    }

    /**
     * Handle Clock Out
     */
    function handleClockOut(statusData) {
        if (!confirm('Are you ready to clock out for today? Total working hours will be calculated and saved.')) {
            return;
        }

        var postData = {
            action: 'clock_out'
        };

        var csrf = getCsrfTokenData();
        $.extend(postData, csrf);

        $.post(admin_url + 'hr_payroll/check_in_out_action', postData, function(res) {
            var response = typeof res === 'string' ? JSON.parse(res) : res;
            if (response.status) {
                safeAlert('success', response.message || 'Clocked out successfully!');
                if (checkInTimerInterval) clearInterval(checkInTimerInterval);
                initCheckInWidget();
            } else {
                safeAlert('warning', response.message || 'Unable to clock out.');
            }
        }).fail(function() {
            safeAlert('danger', 'Error connecting to server.');
        });
    }

    /**
     * Get CSRF Token Helper
     */
    function getCsrfTokenData() {
        var data = {};
        if (typeof csrfData !== 'undefined') {
            data[csrfData.token_name] = csrfData.hash;
        } else {
            var $token = $('input[name="csrf_token_name"]');
            if ($token.length > 0) {
                data[$token.attr('name')] = $token.val();
            }
        }
        return data;
    }

    var overtimeCountdownInterval = null;

    /**
     * Web Audio API Chime for Overtime Prompt
     */
    function playOvertimeNotificationChime() {
        try {
            var AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            var ctx = new AudioCtx();
            var now = ctx.currentTime;

            var osc1 = ctx.createOscillator();
            var gain1 = ctx.createGain();
            osc1.type = 'sine';
            osc1.frequency.setValueAtTime(587.33, now); // D5
            gain1.gain.setValueAtTime(0.15, now);
            gain1.gain.exponentialRampToValueAtTime(0.01, now + 0.25);
            osc1.connect(gain1);
            gain1.connect(ctx.destination);
            osc1.start(now);
            osc1.stop(now + 0.25);

            var osc2 = ctx.createOscillator();
            var gain2 = ctx.createGain();
            osc2.type = 'sine';
            osc2.frequency.setValueAtTime(880, now + 0.18); // A5
            gain2.gain.setValueAtTime(0.2, now + 0.18);
            gain2.gain.exponentialRampToValueAtTime(0.01, now + 0.5);
            osc2.connect(gain2);
            gain2.connect(ctx.destination);
            osc2.start(now + 0.18);
            osc2.stop(now + 0.5);
        } catch(e) {
            // Audio context not allowed before user gesture or unsupported
        }
    }

    /**
     * Show Overtime Prompt Modal with Countdown
     */
    function showOvertimePromptModal(data) {
        if ($('#modal_overtime_prompt').is(':visible')) {
            return;
        }

        if ($('#modal_overtime_prompt').length === 0) {
            var modalHtml = 
            '<div class="modal" id="modal_overtime_prompt" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">' +
              '<div class="modal-dialog modal-sm" style="max-width:440px; margin-top:12vh;" role="document">' +
                '<div class="modal-content" style="border-radius:12px; overflow:hidden; box-shadow:0 20px 25px -5px rgba(0,0,0,0.2), 0 10px 10px -5px rgba(0,0,0,0.1);">' +
                  '<div class="modal-header" style="background:#fffbeb; border-bottom:1px solid #fef3c7; padding:16px 20px;">' +
                    '<h4 class="modal-title" style="font-weight:700; color:#b45309; display:flex; align-items:center; gap:8px; margin:0;">' +
                      '<i class="fa fa-hourglass-half" style="font-size:18px; color:#d97706;"></i> ' +
                      '<span>Working Hours Notice</span>' +
                    '</h4>' +
                  '</div>' +
                  '<div class="modal-body" style="padding:22px; text-align:center;">' +
                    '<div style="width:60px; height:60px; border-radius:50%; background:#fef3c7; display:inline-flex; align-items:center; justify-content:center; margin-bottom:14px;">' +
                      '<i class="fa fa-question-circle" style="font-size:32px; color:#d97706;"></i>' +
                    '</div>' +
                    '<h4 style="font-weight:700; color:#0f172a; margin:0 0 10px 0;">Are you still working?</h4>' +
                    '<p style="color:#475569; font-size:13px; line-height:1.5; margin:0 0 18px 0;" id="overtime_prompt_text">' +
                      'Standard working hours have ended. If you are still working, click below to extend your session. If there is no response, you will be logged out automatically.' +
                    '</p>' +
                    '<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 16px; margin-bottom:8px;">' +
                      '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">' +
                        '<span style="font-size:12px; font-weight:600; color:#64748b;">Auto Clock-Out Countdown:</span>' +
                        '<span id="overtime_countdown_text" style="font-weight:700; font-family:monospace; font-size:16px; color:#dc2626;">60s</span>' +
                      '</div>' +
                      '<div class="progress" style="height:8px; margin:0; background:#e2e8f0; border-radius:4px; overflow:hidden;">' +
                        '<div id="overtime_countdown_bar" class="progress-bar progress-bar-danger" role="progressbar" style="width:100%; transition:width 1s linear;"></div>' +
                      '</div>' +
                    '</div>' +
                  '</div>' +
                  '<div class="modal-footer" style="background:#f8fafc; border-top:1px solid #e2e8f0; padding:14px 20px; display:flex; justify-content:space-between; gap:10px;">' +
                    '<button type="button" class="btn btn-default" id="btn_prompt_clockout" style="font-weight:600; flex:1;">' +
                      '<i class="fa fa-sign-out"></i> Clock Out Now' +
                    '</button>' +
                    '<button type="button" class="btn btn-primary" id="btn_confirm_overtime" style="font-weight:600; flex:1; background:#2563eb; border-color:#1d4ed8;">' +
                      '<i class="fa fa-check"></i> Yes, Still Working' +
                    '</button>' +
                  '</div>' +
                '</div>' +
              '</div>' +
            '</div>';
            $('body').append(modalHtml);

            // Force close on Cancel or X button
            $(document).on('click', '#modal_check_in .close, #modal_check_in [data-dismiss="modal"]', function(e) {
                e.preventDefault();
                dismissCheckInModal();
            });

            // Button actions
            $(document).on('click', '#btn_confirm_overtime', function() {
                if (overtimeCountdownInterval) {
                    clearInterval(overtimeCountdownInterval);
                    overtimeCountdownInterval = null;
                }
                $('#modal_overtime_prompt').modal('hide');

                var postData = {
                    action: 'confirm_overtime',
                    extension_minutes: 60
                };
                var csrf = getCsrfTokenData();
                $.extend(postData, csrf);

                $.post(admin_url + 'hr_payroll/check_in_out_action', postData, function(res) {
                    var response = typeof res === 'string' ? JSON.parse(res) : res;
                    if (response.status) {
                        safeAlert('success', response.message || 'Work extended by 60 minutes.');
                        initCheckInWidget(true);
                    } else {
                        safeAlert('warning', response.message || 'Unable to extend work session.');
                    }
                });
            });

            $(document).on('click', '#btn_prompt_clockout', function() {
                if (overtimeCountdownInterval) {
                    clearInterval(overtimeCountdownInterval);
                    overtimeCountdownInterval = null;
                }
                $('#modal_overtime_prompt').modal('hide');
                handleClockOut(currentStatusData);
            });
        }

        playOvertimeNotificationChime();

        var promptSeconds = parseInt(data.prompt_seconds, 10) || 60;
        var remaining = promptSeconds;

        $('#overtime_countdown_text').text(remaining + 's');
        $('#overtime_countdown_bar').css('width', '100%');

        if (data.prompt_reason === 'duration') {
            $('#overtime_prompt_text').text('You have been clocked in for over 8 continuous hours today. If you are still working, click below to extend your session. Otherwise, you will be clocked out automatically.');
        } else {
            var endStr = data.work_end_time || '5:00 PM';
            $('#overtime_prompt_text').text('Standard working hours (' + endStr + ') have ended. If you are still working, click below to extend your session. Otherwise, you will be clocked out automatically.');
        }

        if (overtimeCountdownInterval) clearInterval(overtimeCountdownInterval);

        overtimeCountdownInterval = setInterval(function() {
            remaining--;
            if (remaining <= 0) {
                clearInterval(overtimeCountdownInterval);
                overtimeCountdownInterval = null;
                $('#modal_overtime_prompt').modal('hide');

                var postData = {
                    action: 'auto_clock_out',
                    reason: 'No response to working hours prompt'
                };
                var csrf = getCsrfTokenData();
                $.extend(postData, csrf);

                $.post(admin_url + 'hr_payroll/check_in_out_action', postData, function(res) {
                    var response = typeof res === 'string' ? JSON.parse(res) : res;
                    safeAlert('warning', 'You were automatically clocked out due to no response to the prompt.');
                    if (checkInTimerInterval) clearInterval(checkInTimerInterval);
                    initCheckInWidget(true);
                });
            } else {
                $('#overtime_countdown_text').text(remaining + 's');
                var pct = Math.max(0, Math.round((remaining / promptSeconds) * 100));
                $('#overtime_countdown_bar').css('width', pct + '%');
            }
        }, 1000);

        $('#modal_overtime_prompt').modal({
            backdrop: 'static',
            keyboard: false,
            show: true
        });
    }

    /**
     * Format time string HH:mm AM/PM
     */
    function formatTimeStr(dtStr) {
        if (!dtStr) return '';
        var parts = dtStr.split(' ');
        if (parts.length > 1) {
            var timeParts = parts[1].split(':');
            var hours = parseInt(timeParts[0], 10);
            var minutes = timeParts[1];
            var ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            hours = hours ? hours : 12;
            return (hours < 10 ? '0' : '') + hours + ':' + minutes + ' ' + ampm;
        }
        return dtStr;
    }

})(jQuery);
