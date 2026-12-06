$(function() {
    "use strict";

    $(document).ready(function() {
        $('#si-custom-theme-dark-toggle').on('click', function(e) {
            e.preventDefault();
            
            var $toggleLink = $(this);
            var $icon = $toggleLink.find('.theme-icon');
            
            // Remove the focus ring/highlight immediately once clicked
            $toggleLink.blur();

            var currentTheme = $toggleLink.attr('data-theme');
            
            var newTheme = 'light';
            var dbValue = 0;
            
            if (currentTheme === 'light') {
                newTheme = 'dark';
                dbValue = 1;
            }

            $toggleLink.attr('data-theme', newTheme);
            
            if (newTheme === 'dark') {
                $icon.removeClass('fa-sun fa-sun-o').addClass('fa-moon fa-moon-o');
                $('body').addClass('dark-theme');
            } else {
                $icon.removeClass('fa-moon fa-moon-o').addClass('fa-sun fa-sun-o');
                $('body').removeClass('dark-theme');
            }

            $.post(admin_url + 'si_custom_theme/staff_theme/toggle_dark_theme', {
                dark_theme: dbValue,
            }).done(function(append_data) {
                $('.si_ct_temp_loaded').remove();
                $('.si_ct_loaded').remove();
                
                $("<style />", {
                    class: 'si_ct_temp_loaded',
                    type: 'text/css',
                    html: append_data
                }).appendTo("head");
            });
        });
    });
});