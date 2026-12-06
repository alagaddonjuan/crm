/**
 * Mail Actions - Click to Show/Hide
 * Handles three-dots menu click functionality
 */
jQuery(document).ready(function($) {
    // Close all popups when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.mail-actions-dropdown').length) {
            $('.mail-actions-popup').removeClass('show');
        }
    });
    
    // Toggle popup on trigger button click
    $(document).on('click', '.mail-actions-trigger', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        var $dropdown = $(this).closest('.mail-actions-dropdown');
        var $popup = $dropdown.find('.mail-actions-popup');
        
        // Close all other popups
        $('.mail-actions-popup').not($popup).removeClass('show');
        
        // Toggle this popup
        $popup.toggleClass('show');
    });
    
    // Prevent popup from closing when clicking inside it
    $(document).on('click', '.mail-actions-popup', function(e) {
        e.stopPropagation();
    });
    
    // Close popup after action is clicked
    $(document).on('click', '.mail-action-item', function() {
        $(this).closest('.mail-actions-popup').removeClass('show');
    });

    // 1-Click quick star toggle
    $(document).on('click', '.mail-star-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();

        var $btn = $(this);
        var emailId = $btn.data('email-id');
        var currentStared = parseInt($btn.data('stared')) || 0;
        var newStared = currentStared === 1 ? 0 : 1;
        var group = $btn.data('group') || 'inbox';
        var type = $btn.data('type') || 'inbox';

        // Immediate visual state toggle
        if (newStared === 1) {
            $btn.addClass('is-starred').data('stared', 1).attr('title', 'Remove star');
            $btn.find('i').removeClass('fa-star-o text-muted').addClass('fa-star text-warning');
            $btn.closest('tr').addClass('mailbox-row-starred');
        } else {
            $btn.removeClass('is-starred').data('stared', 0).attr('title', 'Add star');
            $btn.find('i').removeClass('fa-star text-warning').addClass('fa-star-o text-muted');
            $btn.closest('tr').removeClass('mailbox-row-starred');
        }

        // Silent AJAX update to server
        if (typeof update_field === 'function') {
            update_field(group, 'starred', currentStared, emailId, type, true);
        }
    });
});
