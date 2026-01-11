/**
 * Harmony Events - Public JavaScript
 */

(function($) {
    'use strict';
    
    // Main Registration Handler
    var HarmonyRegistration = {
        
        eventData: null,
        currentStep: 'phone',
        registrationId: null,
        
        init: function() {
            if (typeof harmonyEventData !== 'undefined') {
                this.eventData = harmonyEventData;
            }
            
            this.bindEvents();
            this.initFloatingCTA();
        },
        
        bindEvents: function() {
            var self = this;
            
            // Phone check
            $('#harmony-check-phone').on('click', function() {
                self.checkPhone();
            });
            
            $('#harmony-phone-input').on('keypress', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    self.checkPhone();
                }
            });
            
            // Registration form
            $('#harmony-registration-form').on('submit', function(e) {
                e.preventDefault();
                self.submitRegistration();
            });
            
            // Coupon
            $('#toggle-coupon').on('click', function(e) {
                e.preventDefault();
                $('#coupon-input-wrapper').slideToggle();
            });
            
            $('#apply-coupon').on('click', function() {
                self.applyCoupon();
            });
            
            // Ticket type change
            $('input[name="ticket_type_id"]').on('change', function() {
                self.updatePrice();
            });
            
            // Quantity change
            $('#quantity').on('change', function() {
                self.updatePrice();
            });
            
            // Cancel payment
            $('#cancel-payment').on('click', function() {
                self.showStep('form');
            });
            
            // Waiting list
            $('#harmony-check-waiting-phone').on('click', function() {
                self.checkWaitingPhone();
            });
            
            $('#harmony-waiting-form').on('submit', function(e) {
                e.preventDefault();
                self.submitWaitingList();
            });
            
            // Scroll to register
            $('#scroll-to-register').on('click', function() {
                $('html, body').animate({
                    scrollTop: $('#registration-section').offset().top - 100
                }, 500);
            });
        },
        
        checkPhone: function() {
            var phone = $('#harmony-phone-input').val().trim();
            
            if (!phone) {
                this.showNotice(harmonyEvents.strings.phone_required, 'error');
                return;
            }
            
            var self = this;
            var $btn = $('#harmony-check-phone');
            
            $btn.prop('disabled', true).text(harmonyEvents.strings.loading);
            
            $.ajax({
                url: harmonyEvents.ajaxurl,
                type: 'POST',
                data: {
                    action: 'harmony_events_check_phone',
                    phone: phone,
                    nonce: harmonyEvents.nonce
                },
                success: function(response) {
                    $btn.prop('disabled', false).text('تحقق');
                    
                    if (response.success) {
                        self.showStep('form');
                        
                        if (response.data.found) {
                            // User found in interested
                            $('#form-greeting').html('مرحباً ' + response.data.name + '! 👋');
                            $('#full_name').val(response.data.name);
                            $('#email').val(response.data.email);
                            $('#phone').val(response.data.phone);
                            if (response.data.gender) {
                                $('#gender').val(response.data.gender);
                            }
                            $('#interested_id').val(response.data.interested_id);
                            $('#is_from_interested').val('1');
                        } else {
                            // New user
                            $('#form-greeting').html('أهلاً بك! 👋 أكمل بياناتك');
                            $('#phone').val(phone);
                            $('#is_from_interested').val('0');
                        }
                        
                        self.updatePrice();
                    } else {
                        self.showNotice(response.data.message || harmonyEvents.strings.error, 'error');
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).text('تحقق');
                    self.showNotice(harmonyEvents.strings.error, 'error');
                }
            });
        },
        
        submitRegistration: function() {
            var self = this;
            var $form = $('#harmony-registration-form');
            var $btn = $('#submit-registration');
            
            // Validate
            var errors = this.validateForm($form);
            if (errors.length > 0) {
                this.showNotice(errors.join('<br>'), 'error');
                return;
            }
            
            $btn.prop('disabled', true).text(harmonyEvents.strings.processing);
            
            var formData = $form.serialize();
            formData += '&action=harmony_events_register&nonce=' + harmonyEvents.nonce;
            
            $.ajax({
                url: harmonyEvents.ajaxurl,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        self.registrationId = response.data.registration_id;
                        
                        if (response.data.is_free) {
                            // Free event - show success directly
                            self.showSuccess(response.data);
                        } else {
                            // Show payment iframe
                            self.showPayment(response.data.payment_url);
                        }
                    } else {
                        $btn.prop('disabled', false).text(self.eventData.is_free ? '✓ سجّل الآن' : '💳 احجز الآن');
                        self.showNotice(response.data.message || harmonyEvents.strings.error, 'error');
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).text(self.eventData.is_free ? '✓ سجّل الآن' : '💳 احجز الآن');
                    self.showNotice(harmonyEvents.strings.error, 'error');
                }
            });
        },
        
        validateForm: function($form) {
            var errors = [];
            
            if (!$form.find('#full_name').val().trim()) {
                errors.push('الاسم مطلوب');
            }
            
            var email = $form.find('#email').val().trim();
            if (!email || !this.isValidEmail(email)) {
                errors.push('البريد الإلكتروني غير صالح');
            }
            
            if (!$form.find('#phone').val().trim()) {
                errors.push('رقم الهاتف مطلوب');
            }
            
            if (!$form.find('#gender').val()) {
                errors.push('الجنس مطلوب');
            }
            
            return errors;
        },
        
        isValidEmail: function(email) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        },
        
        applyCoupon: function() {
            var code = $('#coupon_code').val().trim().toUpperCase();
            
            if (!code) {
                return;
            }
            
            var self = this;
            var $btn = $('#apply-coupon');
            var subtotal = this.getSubtotal();
            
            $btn.prop('disabled', true).text('...');
            
            $.ajax({
                url: harmonyEvents.ajaxurl,
                type: 'POST',
                data: {
                    action: 'harmony_events_validate_coupon',
                    code: code,
                    event_id: this.eventData.id,
                    subtotal: subtotal,
                    nonce: harmonyEvents.nonce
                },
                success: function(response) {
                    $btn.prop('disabled', false).text('تطبيق');
                    
                    var $result = $('#coupon-result');
                    
                    if (response.success) {
                        $result.html('✓ ' + response.data.message).removeClass('error').addClass('success').show();
                        $('#discount_amount').val(response.data.discount);
                        self.updatePrice();
                    } else {
                        $result.html('✗ ' + response.data.message).removeClass('success').addClass('error').show();
                        $('#discount_amount').val(0);
                        self.updatePrice();
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).text('تطبيق');
                }
            });
        },
        
        getSubtotal: function() {
            var unitPrice = parseFloat(this.eventData.price);
            
            // Check if ticket types are enabled
            if (this.eventData.enable_ticket_types) {
                var selectedTicket = $('input[name="ticket_type_id"]:checked');
                if (selectedTicket.length) {
                    unitPrice = parseFloat(selectedTicket.data('price'));
                }
            }
            
            var quantity = parseInt($('#quantity').val()) || 1;
            
            return unitPrice * quantity;
        },
        
        updatePrice: function() {
            var subtotal = this.getSubtotal();
            var discount = parseFloat($('#discount_amount').val()) || 0;
            var total = Math.max(0, subtotal - discount);
            
            var unitPrice = subtotal / (parseInt($('#quantity').val()) || 1);
            
            $('#unit_price').val(unitPrice);
            $('#total_amount').val(total);
            
            $('#subtotal-display').text(subtotal.toFixed(0) + ' ₪');
            
            if (discount > 0) {
                $('#discount-row').show();
                $('#discount-display').text('-' + discount.toFixed(0) + ' ₪');
            } else {
                $('#discount-row').hide();
            }
            
            $('#total-display').text(total.toFixed(0) + ' ₪');
            
            // Update floating CTA
            $('.harmony-floating-price .price-amount').text(total.toFixed(0) + ' ₪');
        },
        
        showPayment: function(paymentUrl) {
            this.showStep('payment');
            $('#harmony-payment-iframe').attr('src', paymentUrl);
        },
        
        showSuccess: function(data) {
            this.showStep('success');
            
            var html = '<div class="harmony-success-details">';
            if (data.transaction_id) {
                html += '<p><strong>رقم المعاملة:</strong> ' + data.transaction_id + '</p>';
            }
            html += '</div>';
            
            $('#success-details').html(html);
            
            // Hide floating CTA
            $('#floating-cta').hide();
        },
        
        showStep: function(step) {
            this.currentStep = step;
            
            $('#step-phone, #step-form, #step-payment, #step-success').hide();
            $('#step-' + step).show();
            
            // Scroll to top of registration section
            if (step !== 'phone') {
                $('html, body').animate({
                    scrollTop: $('#registration-section').offset().top - 50
                }, 300);
            }
        },
        
        showNotice: function(message, type) {
            var $notice = $('<div class="harmony-notice harmony-notice-' + type + '">' + message + '</div>');
            
            $('.harmony-notice').remove();
            
            if (this.currentStep === 'phone') {
                $('#step-phone').prepend($notice);
            } else {
                $('#step-form').prepend($notice);
            }
            
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);
        },
        
        // Waiting List Methods
        checkWaitingPhone: function() {
            var phone = $('#harmony-waiting-phone').val().trim();
            
            if (!phone) {
                return;
            }
            
            var self = this;
            var $btn = $('#harmony-check-waiting-phone');
            
            $btn.prop('disabled', true).text(harmonyEvents.strings.loading);
            
            $.ajax({
                url: harmonyEvents.ajaxurl,
                type: 'POST',
                data: {
                    action: 'harmony_events_check_phone',
                    phone: phone,
                    nonce: harmonyEvents.nonce
                },
                success: function(response) {
                    $btn.prop('disabled', false).text('تحقق');
                    
                    if (response.success) {
                        $('#step-waiting-phone').hide();
                        $('#step-waiting-form').show();
                        
                        if (response.data.found) {
                            $('#waiting_full_name').val(response.data.name);
                            $('#waiting_email').val(response.data.email);
                            $('#waiting_phone').val(response.data.phone);
                            if (response.data.gender) {
                                $('#waiting_gender').val(response.data.gender);
                            }
                            $('#waiting_interested_id').val(response.data.interested_id);
                            $('#waiting_is_from_interested').val('1');
                        } else {
                            $('#waiting_phone').val(phone);
                            $('#waiting_is_from_interested').val('0');
                        }
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).text('تحقق');
                }
            });
        },
        
        submitWaitingList: function() {
            var self = this;
            var $form = $('#harmony-waiting-form');
            var $btn = $form.find('button[type="submit"]');
            
            $btn.prop('disabled', true).text(harmonyEvents.strings.processing);
            
            var formData = $form.serialize();
            formData += '&action=harmony_events_join_waiting_list&nonce=' + harmonyEvents.nonce;
            
            $.ajax({
                url: harmonyEvents.ajaxurl,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        $('#step-waiting-form').hide();
                        $('#step-waiting-success').show();
                    } else {
                        $btn.prop('disabled', false).text('سجّل في قائمة الانتظار');
                        self.showNotice(response.data.message || harmonyEvents.strings.error, 'error');
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).text('سجّل في قائمة الانتظار');
                }
            });
        },
        
        initFloatingCTA: function() {
            var $cta = $('#floating-cta');
            var $section = $('#registration-section');
            
            if (!$cta.length || !$section.length) {
                return;
            }
            
            $(window).on('scroll', function() {
                var sectionTop = $section.offset().top;
                var scrollTop = $(window).scrollTop();
                var windowHeight = $(window).height();
                
                if (scrollTop + windowHeight < sectionTop + 200) {
                    $cta.addClass('visible');
                } else {
                    $cta.removeClass('visible');
                }
            });
        }
    };
    
    // Global payment callbacks
    window.harmonyEventsPaymentSuccess = function(data) {
        HarmonyRegistration.showSuccess(data);
    };
    
    window.harmonyEventsPaymentFailed = function() {
        HarmonyRegistration.showStep('form');
        HarmonyRegistration.showNotice('فشل الدفع، حاول مرة أخرى', 'error');
        $('#submit-registration').prop('disabled', false).text('💳 احجز الآن');
    };
    
    // Initialize on document ready
    $(document).ready(function() {
        HarmonyRegistration.init();
    });
    
})(jQuery);
