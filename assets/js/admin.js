/**
 * Arvan CDN Reseller - Admin Panel JavaScript
 */
(function($) {
    'use strict';

    // ==================== Toast Notification ====================
    const Toast = {
        show: function(message, type = 'info', duration = 3500) {
            $('.acr-toast').remove();
            const $toast = $(`<div class="acr-toast ${type}">${message}</div>`);
            $('body').append($toast);
            setTimeout(() => $toast.addClass('show'), 10);
            setTimeout(() => {
                $toast.removeClass('show');
                setTimeout(() => $toast.remove(), 400);
            }, duration);
        },
        success: function(msg) { this.show(msg, 'success'); },
        error:   function(msg) { this.show(msg, 'error'); },
    };

    // ==================== AJAX Helper ====================
    function ajax(action, data = {}) {
        data.action = action;
        data.nonce = ACR_ADMIN.nonce;
        return $.ajax({
            url: ACR_ADMIN.ajax_url,
            method: 'POST',
            data: data,
            dataType: 'json'
        });
    }

    // ==================== Setup Wizard ====================
    const Wizard = {
        currentStep: 1,
        totalSteps: 4,

        init: function() {
            if (!$('.acr-wizard').length) return;
            this.bindEvents();
            this.updateUI();
        },

        bindEvents: function() {
            $(document).on('click', '.acr-wizard-next', (e) => this.handleNext(e));
            $(document).on('click', '.acr-wizard-prev', (e) => this.handlePrev(e));
            $(document).on('click', '.acr-upload-logo', (e) => this.uploadLogo(e));
            $(document).on('click', '.acr-remove-logo', (e) => this.removeLogo(e));
        },

        handleNext: function(e) {
            e.preventDefault();
            const $btn = $(e.currentTarget);
            const step = this.currentStep;

            if (step === 1) this.validateApiKey($btn);
            else if (step === 2) this.validateToken($btn);
            else if (step === 3) this.saveBusinessInfo($btn);
            else if (step === 4) this.completeWizard($btn);
        },

        handlePrev: function(e) {
            e.preventDefault();
            if (this.currentStep > 1) {
                this.currentStep--;
                this.updateUI();
            }
        },

        validateApiKey: function($btn) {
            const apiKey = $('#acr-api-key').val().trim();
            if (!apiKey) {
                Toast.error('لطفاً API Key را وارد کنید');
                return;
            }
            this.setLoading($btn, true);
            ajax('acr_wizard_validate_apikey', { api_key: apiKey })
                .done((res) => {
                    if (res.success) {
                        Toast.success(res.data.message);
                        this.nextStep();
                    } else {
                        Toast.error(res.data.message);
                    }
                })
                .fail(() => Toast.error('خطای شبکه'))
                .always(() => this.setLoading($btn, false));
        },

        validateToken: function($btn) {
            const token = $('#acr-access-token').val().trim();
            if (!token) {
                Toast.error('لطفاً Access Token را وارد کنید');
                return;
            }
            this.setLoading($btn, true);
            ajax('acr_wizard_validate_token', { access_token: token })
                .done((res) => {
                    if (res.success) {
                        Toast.success(res.data.message);
                        this.nextStep();
                    } else {
                        Toast.error(res.data.message);
                    }
                })
                .fail(() => Toast.error('خطای شبکه'))
                .always(() => this.setLoading($btn, false));
        },

        saveBusinessInfo: function($btn) {
            const data = {
                site_name:      $('#acr-site-name').val().trim(),
                owner_name:     $('#acr-owner-name').val().trim(),
                contact_email:  $('#acr-contact-email').val().trim(),
                contact_phone:  $('#acr-contact-phone').val().trim(),
                about_us:       $('#acr-about-us').val().trim(),
                logo_url:       $('#acr-logo-url').val().trim(),
                reseller_profit:$('#acr-reseller-profit').val() || 15,
                cashback_percent:$('#acr-cashback-percent').val() || 0,
            };

            if (!data.site_name || !data.owner_name || !data.contact_email) {
                Toast.error('لطفاً فیلدهای ضروری را پر کنید');
                return;
            }

            this.setLoading($btn, true);
            ajax('acr_wizard_save_business', data)
                .done((res) => {
                    if (res.success) {
                        Toast.success(res.data.message);
                        this.nextStep();
                    } else {
                        Toast.error(res.data.message);
                    }
                })
                .fail(() => Toast.error('خطای شبکه'))
                .always(() => this.setLoading($btn, false));
        },

        completeWizard: function($btn) {
            this.setLoading($btn, true);
            ajax('acr_wizard_complete', {})
                .done((res) => {
                    if (res.success) {
                        Toast.success(res.data.message);
                        setTimeout(() => { window.location.href = res.data.redirect; }, 1200);
                    } else {
                        Toast.error(res.data.message);
                    }
                })
                .fail(() => Toast.error('خطای شبکه'))
                .always(() => this.setLoading($btn, false));
        },

        nextStep: function() {
            if (this.currentStep < this.totalSteps) {
                this.currentStep++;
                this.updateUI();
            }
        },

        updateUI: function() {
            $('.acr-wizard-panel').removeClass('active');
            $('.acr-wizard-panel[data-step="' + this.currentStep + '"]').addClass('active');

            $('.acr-step-item').each(function(i) {
                const stepNum = i + 1;
                const $item = $(this);
                $item.removeClass('active completed');
                if (stepNum < Wizard.currentStep) $item.addClass('completed');
                else if (stepNum === Wizard.currentStep) $item.addClass('active');
            });

            $('.acr-wizard-prev').toggle(this.currentStep > 1);
            $('.acr-wizard-next').text(this.currentStep === this.totalSteps ? 'اتمام و ورود به داشبورد' : 'مرحله بعد');
        },

        setLoading: function($btn, loading) {
            if (loading) {
                $btn.data('original-text', $btn.text()).prop('disabled', true).html('<span class="acr-loader"></span> در حال بررسی...');
            } else {
                $btn.prop('disabled', false).text($btn.data('original-text') || 'مرحله بعد');
            }
        },

        uploadLogo: function(e) {
            e.preventDefault();
            const frame = wp.media({
                title: 'انتخاب لوگو',
                button: { text: 'استفاده از این تصویر' },
                library: { type: 'image' },
                multiple: false
            });

            frame.on('select', function() {
                const attachment = frame.state().get('selection').first().toJSON();
                $('#acr-logo-url').val(attachment.url);
                $('.acr-logo-preview').html('<img src="' + attachment.url + '" alt="لوگو">');
                $('.acr-remove-logo').show();
            });
            frame.open();
        },

        removeLogo: function(e) {
            e.preventDefault();
            $('#acr-logo-url').val('');
            $('.acr-logo-preview').html('<span>بدون لوگو</span>');
            $(e.currentTarget).hide();
        },
    };

    // ==================== Tabs ====================
    const Tabs = {
        init: function() {
            $(document).on('click', '.acr-tab', function(e) {
                e.preventDefault();
                const $tab = $(this);
                const target = $tab.data('tab');
                $tab.siblings().removeClass('active');
                $tab.addClass('active');
                $tab.closest('.acr-wrap').find('.acr-tab-panel').removeClass('active');
                $tab.closest('.acr-wrap').find('.acr-tab-panel[data-panel="' + target + '"]').addClass('active');
            });
        }
    };

    // ==================== Update Pricing ====================
    const Pricing = {
        init: function() {
            $(document).on('click', '.acr-update-pricing-btn', function(e) {
                e.preventDefault();
                const $btn = $(this);
                const originalText = $btn.text();
                $btn.prop('disabled', true).html('<span class="acr-loader"></span> در حال بروزرسانی...');

                ajax('acr_update_pricing', {})
                    .done((res) => {
                        if (res.success) {
                            Toast.success(res.data.message);
                            $('.acr-pricing-last-update').text('آخرین بروزرسانی: ' + res.data.updated_at);
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Toast.error(res.data.message);
                        }
                    })
                    .fail(() => Toast.error('خطای شبکه در بروزرسانی'))
                    .always(() => $btn.prop('disabled', false).text(originalText));
            });
        }
    };

    // ==================== Settings Save ====================
    const Settings = {
        init: function() {
            $(document).on('submit', '.acr-settings-form', function(e) {
                e.preventDefault();
                const $form = $(this);
                const $btn = $form.find('button[type=submit]');
                const originalText = $btn.text();

                $btn.prop('disabled', true).html('<span class="acr-loader"></span> در حال ذخیره...');

                const formData = {};
                $form.serializeArray().forEach(item => { formData[item.name] = item.value; });

                ajax('acr_save_settings', formData)
                    .done((res) => {
                        if (res.success) Toast.success(res.data.message);
                        else Toast.error(res.data.message);
                    })
                    .fail(() => Toast.error('خطای شبکه'))
                    .always(() => $btn.prop('disabled', false).text(originalText));
            });
        }
    };

    // ==================== Customer Delete ====================
    const Customers = {
        init: function() {
            $(document).on('click', '.acr-delete-customer', function(e) {
                e.preventDefault();
                if (!confirm(ACR_ADMIN.i18n.confirm_delete)) return;

                const $btn = $(this);
                const customerId = $btn.data('id');

                ajax('acr_delete_customer', { customer_id: customerId })
                    .done((res) => {
                        if (res.success) {
                            Toast.success(res.data.message);
                            $btn.closest('tr').fadeOut(300, function() { $(this).remove(); });
                        } else {
                            Toast.error(res.data.message);
                        }
                    })
                    .fail(() => Toast.error('خطای شبکه'));
            });
        }
    };

    // ==================== Copy to Clipboard ====================
    const Clipboard = {
        init: function() {
            $(document).on('click', '.acr-copy-btn', function(e) {
                e.preventDefault();
                const text = $(this).data('copy') || $(this).prev().text();
                const $temp = $('<textarea>').val(text).appendTo('body').select();
                document.execCommand('copy');
                $temp.remove();
                Toast.success('کپی شد');
            });
        }
    };

    // ==================== Init on Ready ====================
    $(document).ready(function() {
        Wizard.init();
        Tabs.init();
        Pricing.init();
        Settings.init();
        Customers.init();
        Clipboard.init();
    });

})(jQuery);