$(document).ready(function() {
    // Watch for the task modal or timesheet form being added to the DOM dynamically by Perfex CRM AJAX
    var observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.addedNodes && mutation.addedNodes.length > 0) {
                // Scenario 1: User opens the manual "Log Time" modal (timesheet_form)
                var $timesheetForm = $('#timesheet_form');
                if ($timesheetForm.length > 0 && $('#work_location_select').length === 0) {
                    injectWorkLocationDropdown($timesheetForm);
                }
                
                // Scenario 2: User opens the Task Modal which contains the "Start Timer" button
                var $taskModal = $('#task-modal');
                if ($taskModal.length > 0 && $('#work_location_task_select').length === 0) {
                    injectWorkLocationDropdownTaskModal($taskModal);
                }
            }
        });
    });

    observer.observe(document.body, { childList: true, subtree: true });

    // Inject into manual timesheet form
    function injectWorkLocationDropdown($form) {
        var html = '<div class="form-group" id="work_location_select">' +
                   '<label for="work_location" class="control-label">Work Location</label>' +
                   '<select name="work_location" id="work_location" class="form-control selectpicker">' +
                   '<option value="Onsite">Onsite</option>' +
                   '<option value="Remote">Remote</option>' +
                   '</select>' +
                   '</div>';
        
        var $submitBtn = $form.find('button[type="submit"]');
        if ($submitBtn.length > 0) {
            $submitBtn.closest('.modal-body').append(html);
        } else {
            $form.prepend(html);
        }
        
        if ($.fn.selectpicker) {
            $('#work_location').selectpicker('refresh');
        }
    }

    // Inject next to the "Start Timer" button
    function injectWorkLocationDropdownTaskModal($modal) {
        var $startTimerBtn = $modal.find('.btn-success[onclick*="timer_action"]');
        if ($startTimerBtn.length > 0 && $('#work_location_task_select').length === 0) {
            var selectHtml = '<select id="work_location_task_select" class="form-control pull-right" style="width:120px; margin-right:10px; display:inline-block; margin-top:5px;">' +
                             '<option value="Onsite">Onsite</option>' +
                             '<option value="Remote">Remote</option>' +
                             '</select>';
            $startTimerBtn.before(selectHtml);
        }
    }
    
    // Globally intercept AJAX requests to append the work_location when starting/stopping the timer
    $(document).ajaxSend(function(event, jqXHR, ajaxOptions) {
        if (ajaxOptions.url && (ajaxOptions.url.includes('tasks/timer_tracking') || ajaxOptions.url.includes('tasks/log_time'))) {
            var loc = $('#work_location_task_select').val() || $('#work_location').val() || 'Onsite';
            if (ajaxOptions.data) {
                if (typeof ajaxOptions.data === 'string') {
                    ajaxOptions.data += '&work_location=' + encodeURIComponent(loc);
                } else if (typeof ajaxOptions.data === 'object' && ajaxOptions.data instanceof FormData) {
                    ajaxOptions.data.append('work_location', loc);
                } else if (typeof ajaxOptions.data === 'object') {
                    ajaxOptions.data.work_location = loc;
                }
            } else {
                ajaxOptions.data = 'work_location=' + encodeURIComponent(loc);
            }
        }
    });
});
