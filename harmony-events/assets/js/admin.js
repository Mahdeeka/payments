/**
 * Harmony Events - Admin JavaScript
 */

(function($) {
    'use strict';
    
    // Admin Handler
    var HarmonyEventsAdmin = {
        
        init: function() {
            this.bindEvents();
            this.initNotifications();
            this.initCharts();
        },
        
        bindEvents: function() {
            var self = this;
            
            // Cancel registration
            $(document).on('click', '.he-cancel-registration', function(e) {
                e.preventDefault();
                var id = $(this).data('id');
                if (confirm('هل تريد إلغاء هذا التسجيل؟')) {
                    self.cancelRegistration(id, false);
                }
            });
            
            // Refund registration
            $(document).on('click', '.he-refund-registration', function(e) {
                e.preventDefault();
                var id = $(this).data('id');
                if (confirm('هل تريد إلغاء واسترداد مبلغ هذا التسجيل؟')) {
                    self.cancelRegistration(id, true);
                }
            });
            
            // Check-in
            $(document).on('click', '.he-checkin-btn', function(e) {
                e.preventDefault();
                var id = $(this).data('id');
                self.checkIn(id);
            });
            
            // QR Check-in
            $('#he-checkin-form').on('submit', function(e) {
                e.preventDefault();
                var qrCode = $('#he-qr-input').val().trim();
                if (qrCode) {
                    self.checkInByQR(qrCode);
                }
            });
            
            // Send invite
            $(document).on('click', '.he-send-invite', function(e) {
                e.preventDefault();
                var id = $(this).data('id');
                self.sendInvite(id);
            });
            
            // Send email modal
            $(document).on('click', '.he-send-email', function(e) {
                e.preventDefault();
                var email = $(this).data('email');
                var name = $(this).data('name');
                self.openEmailModal(email, name);
            });
            
            // Modal close
            $(document).on('click', '.he-modal-close, .he-modal', function(e) {
                if (e.target === this) {
                    $('.he-modal').removeClass('active');
                }
            });
            
            // Send email form
            $('#he-email-form').on('submit', function(e) {
                e.preventDefault();
                self.sendEmail();
            });
            
            // Mark notifications as read
            $(document).on('click', '.he-notification-item.unread', function() {
                var id = $(this).data('id');
                self.markNotificationRead(id);
                $(this).removeClass('unread');
            });
            
            // Mark all notifications as read
            $(document).on('click', '.he-mark-all-read', function(e) {
                e.preventDefault();
                self.markAllNotificationsRead();
            });
            
            // Export CSV
            $(document).on('click', '.he-export-csv', function(e) {
                var eventId = $(this).data('event-id');
                var status = $('#filter-status').val() || '';
                window.location.href = ajaxurl + '?action=harmony_events_admin_export_csv&event_id=' + eventId + '&status=' + status + '&nonce=' + harmonyEventsAdmin.nonce;
            });
            
            // Coupon form - toggle fields
            $('#discount_type').on('change', function() {
                var type = $(this).val();
                if (type === 'percentage') {
                    $('#max_discount_row').show();
                } else {
                    $('#max_discount_row').hide();
                }
            });
            
            // Generate coupon code
            $(document).on('click', '.he-generate-code', function(e) {
                e.preventDefault();
                var code = self.generateCouponCode();
                $('#coupon_code').val(code);
            });
        },
        
        cancelRegistration: function(id, refund) {
            var self = this;
            var action = refund ? 'harmony_events_admin_refund_registration' : 'harmony_events_admin_cancel_registration';
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: action,
                    registration_id: id,
                    nonce: harmonyEventsAdmin.nonce
                },
                beforeSend: function() {
                    self.showLoading();
                },
                success: function(response) {
                    self.hideLoading();
                    if (response.success) {
                        self.showNotice(response.data.message, 'success');
                        location.reload();
                    } else {
                        self.showNotice(response.data.message, 'error');
                    }
                },
                error: function() {
                    self.hideLoading();
                    self.showNotice('حدث خطأ', 'error');
                }
            });
        },
        
        checkIn: function(id) {
            var self = this;
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'harmony_events_admin_check_in',
                    registration_id: id,
                    nonce: harmonyEventsAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        self.showNotice(response.data.message, 'success');
                        location.reload();
                    } else {
                        self.showNotice(response.data.message, 'error');
                    }
                }
            });
        },
        
        checkInByQR: function(qrCode) {
            var self = this;
            var $result = $('#he-checkin-result');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'harmony_events_admin_check_in',
                    qr_code: qrCode,
                    nonce: harmonyEventsAdmin.nonce
                },
                beforeSend: function() {
                    $result.html('<div class="he-loading"><span class="he-spinner"></span> جاري التحقق...</div>');
                },
                success: function(response) {
                    if (response.success) {
                        $result.html('<div class="he-checkin-result success"><span style="font-size:48px;">✓</span><h3>' + response.data.message + '</h3></div>');
                        $('#he-qr-input').val('').focus();
                    } else {
                        var cssClass = response.data.message.indexOf('مسبقاً') > -1 ? 'already' : 'error';
                        $result.html('<div class="he-checkin-result ' + cssClass + '"><span style="font-size:48px;">' + (cssClass === 'already' ? '⚠️' : '✗') + '</span><h3>' + response.data.message + '</h3></div>');
                    }
                },
                error: function() {
                    $result.html('<div class="he-checkin-result error"><span style="font-size:48px;">✗</span><h3>حدث خطأ</h3></div>');
                }
            });
        },
        
        sendInvite: function(id) {
            var self = this;
            var $btn = $('.he-send-invite[data-id="' + id + '"]');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'harmony_events_admin_send_invite',
                    waiting_id: id,
                    nonce: harmonyEventsAdmin.nonce
                },
                beforeSend: function() {
                    $btn.prop('disabled', true).text('إرسال...');
                },
                success: function(response) {
                    if (response.success) {
                        self.showNotice(response.data.message, 'success');
                        location.reload();
                    } else {
                        $btn.prop('disabled', false).text('إرسال دعوة');
                        self.showNotice(response.data.message, 'error');
                    }
                }
            });
        },
        
        openEmailModal: function(email, name) {
            $('#email_to').val(email);
            $('#email_subject').val('');
            $('#email_message').val('');
            $('#he-email-modal').addClass('active');
        },
        
        sendEmail: function() {
            var self = this;
            var $btn = $('#he-email-form button[type="submit"]');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'harmony_events_admin_send_email',
                    to: $('#email_to').val(),
                    subject: $('#email_subject').val(),
                    message: $('#email_message').val(),
                    nonce: harmonyEventsAdmin.nonce
                },
                beforeSend: function() {
                    $btn.prop('disabled', true).text('إرسال...');
                },
                success: function(response) {
                    $btn.prop('disabled', false).text('إرسال');
                    if (response.success) {
                        self.showNotice(response.data.message, 'success');
                        $('#he-email-modal').removeClass('active');
                    } else {
                        self.showNotice(response.data.message, 'error');
                    }
                }
            });
        },
        
        markNotificationRead: function(id) {
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'harmony_events_admin_mark_notifications_read',
                    notification_id: id,
                    nonce: harmonyEventsAdmin.nonce
                }
            });
        },
        
        markAllNotificationsRead: function() {
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'harmony_events_admin_mark_notifications_read',
                    nonce: harmonyEventsAdmin.nonce
                },
                success: function() {
                    $('.he-notification-item').removeClass('unread');
                    $('.awaiting-mod').remove();
                }
            });
        },
        
        generateCouponCode: function() {
            var chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            var code = '';
            for (var i = 0; i < 8; i++) {
                code += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            return code;
        },
        
        initNotifications: function() {
            // Auto-refresh notifications every 30 seconds
            if ($('.he-notifications-list').length) {
                setInterval(function() {
                    // Could implement AJAX refresh here
                }, 30000);
            }
        },
        
        initCharts: function() {
            if (typeof Chart === 'undefined' || !$('#revenueChart').length) {
                return;
            }
            
            var chartData = window.harmonyChartData || { labels: [], counts: [], revenues: [] };
            
            var ctx = document.getElementById('revenueChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [
                        {
                            label: 'التسجيلات',
                            data: chartData.counts,
                            borderColor: '#016D47',
                            backgroundColor: 'rgba(1, 109, 71, 0.1)',
                            fill: true,
                            tension: 0.4,
                            yAxisID: 'y'
                        },
                        {
                            label: 'الإيرادات (₪)',
                            data: chartData.revenues,
                            borderColor: '#17a2b8',
                            backgroundColor: 'rgba(23, 162, 184, 0.1)',
                            fill: true,
                            tension: 0.4,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            rtl: true
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            }
                        },
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: 'التسجيلات'
                            }
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            title: {
                                display: true,
                                text: 'الإيرادات (₪)'
                            },
                            grid: {
                                drawOnChartArea: false,
                            }
                        }
                    }
                }
            });
        },
        
        showNotice: function(message, type) {
            var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
            $('.wrap h1').after($notice);
            
            setTimeout(function() {
                $notice.fadeOut();
            }, 5000);
        },
        
        showLoading: function() {
            if (!$('.he-loading-overlay').length) {
                $('body').append('<div class="he-loading-overlay"><span class="he-spinner"></span></div>');
            }
            $('.he-loading-overlay').show();
        },
        
        hideLoading: function() {
            $('.he-loading-overlay').hide();
        }
    };
    
    // Initialize on document ready
    $(document).ready(function() {
        HarmonyEventsAdmin.init();
    });
    
})(jQuery);

// Add loading overlay styles
(function() {
    var style = document.createElement('style');
    style.textContent = `
        .he-loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255,255,255,0.8);
            z-index: 100000;
            justify-content: center;
            align-items: center;
        }
        .he-loading-overlay .he-spinner {
            width: 40px;
            height: 40px;
        }
    `;
    document.head.appendChild(style);
})();
