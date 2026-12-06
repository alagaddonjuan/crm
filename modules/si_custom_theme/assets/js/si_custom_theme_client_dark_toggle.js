$(function() {
    "use strict";

    $(document).ready(function() {
        $('.customers-nav-item-si_ct_dark_toggle > a').attr('data-toggle','tooltip');
        $('.customers-nav-item-si_ct_dark_toggle > a').attr('data-title',si_ct_dark_mode_title);  

        $('.customers-nav-item-si_ct_dark_toggle > a').on('click', function(e) {
            e.preventDefault(); // Prevents page reload or window jump
            
            var $toggleLink = $(this);
            var $icon = $toggleLink.find('i');

            // Remove the focus ring/highlight immediately once clicked
            $toggleLink.blur();
            
            var currentTheme = $toggleLink.data('theme');
            if (!currentTheme) {
                currentTheme = $icon.hasClass('fa-moon') ? 'dark' : 'light';
            }
            
            var newTheme = 'light';
            var dbValue = 0;
            
            if (currentTheme === 'light') {
                newTheme = 'dark';
                dbValue = 1;
            }

            $toggleLink.data('theme', newTheme);
            
            if (newTheme === 'dark') {
                $icon.removeClass('fa-sun fa-sun-o').addClass('fa-moon fa-moon-o');
                $('body').addClass('dark-theme');
            } else {
                $icon.removeClass('fa-moon fa-moon-o').addClass('fa-sun fa-sun-o');
                $('body').removeClass('dark-theme');
            }

            $.post(site_url + 'si_custom_theme/client_theme/toggle_dark_theme', {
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