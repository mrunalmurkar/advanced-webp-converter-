/* Admin JavaScript for WebP Converter */
(function($) {
    'use strict';
    
    $(document).ready(function() {
        // Initialize any tooltips or interactive elements
        $('.awc-tooltip').each(function() {
            var text = $(this).data('tooltip');
            $(this).append('<span class="awc-tooltip-text">' + text + '</span>');
        });
        
        // Handle dismissible notices
        $(document).on('click', '.awc-notice .notice-dismiss', function() {
            $(this).closest('.awc-notice').fadeOut();
        });
        
        // Auto-refresh stats if on dashboard
        if ($('#awc-stats').length) {
            refreshStats();
            setInterval(refreshStats, 30000);
        }
    });
    
    function refreshStats() {
        $.post(awc_ajax.ajax_url, {
            action: 'awc_get_stats',
            nonce: awc_ajax.nonce
        }, function(response) {
            if (response.success) {
                $('#awc-total-images').text(response.data.total);
                $('#awc-converted-images').text(response.data.converted);
                $('#awc-pending-images').text(response.data.pending);
            }
        });
    }
    
    // Show notification
    window.awcNotify = function(message, type) {
        var className = 'awc-notice';
        if (type === 'success') className += ' awc-notice-success';
        if (type === 'error') className += ' awc-notice-error';
        if (type === 'warning') className += ' awc-notice-warning';
        
        var notice = $('<div class="' + className + '"><p>' + message + '</p><button type="button" class="notice-dismiss"><span class="screen-reader-text">Dismiss</span></button></div>');
        
        $('.awc-notice-area').prepend(notice);
        
        notice.find('.notice-dismiss').on('click', function() {
            notice.fadeOut(function() { $(this).remove(); });
        });
        
        setTimeout(function() {
            notice.fadeOut(function() { $(this).remove(); });
        }, 5000);
    };
    
})(jQuery);