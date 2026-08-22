/**
 * Arvan CDN Reseller - Frontend JavaScript
 */
(function($) {
    'use strict';

    // ==================== Toast Notification ====================
    const Toast = {
        show: function(message, type = 'info', duration = 3500) {
            $('.acr-toast').remove();
            const $toast = $(`<div class="acr-toast ${type}">${message}</div>`);
            $('body').append($toast);
            setTimeout(() => { $toast.fadeOut(400, () => $toast.remove()); }, duration);
        },
        success: function(msg) { this.show(msg, 'success'); },
        error:   function(msg) { this.show(msg, 'error'); },
    };

    // ==================== AJAX Helper ====================
    function ajax(action, data = {}) {
        data.action = action;
        data.nonce = ACR_FRONT.nonce;
        return $.ajax({
            url: ACR_FRONT.ajax_url,
            method: 'POST',
            data: data,
            dataType: 'json'
        });
    }

    // ==================== Modal Manager ====================
    const Modal = {
        open: function(html) {
            $('.acr-modal-overlay').remove();
            const $overlay = $(`
                <div class="acr-modal-overlay">
                    <div class="acr-modal">${html}</div>
                </div>
            `);
            $('body').append($overlay).css('overflow', 'hidden');
            setTimeout(() => $overlay.addClass('show'), 10);

            // بستن با کلیک روی overlay
            $overlay.on('click', function(e) {
                if (e.target === this) Modal.close();
            });
            // بستن با دکمه X
            $overlay.on('click', '.acr-modal-close', function(e) {
                e.preventDefault();
                Modal.close();
            });
        },
        close: function() {
            $('.acr-modal-overlay').removeClass('show');
            $('body').css('overflow', '');
            setTimeout(() => $('.acr-modal-overlay').remove(), 300);
        }
    };

    // ==================== Selected Plan Data ====================
    let selectedPlan = null;

    // ==================== Choose Plan ====================
    $(document).on('click', '.acr-plan-btn[data-plan-level]', function(e) {
        e.preventDefault();
        const $btn = $(this);

        // چک لاگین
        if (!ACR_FRONT.is_user_logged_in) {
            if (confirm('برای خرید سرویس ابتدا باید وارد شوید. آیا مایل به ورود هستید؟')) {
                window.location.href = ACR_FRONT.login_url;
            }
            return;
        }

        selectedPlan = {
            level: parseInt($btn.data('plan-level')),
            name:  $btn.data('plan-name'),
            price: parseInt($btn.data('plan-price')) || 0,
        };

        openDomainModal();
    });

    // ==================== مرحله ۱: فرم دامنه ====================
    function openDomainModal() {
        const isFree = selectedPlan.price === 0;
        const priceText = isFree
            ? '<span style="color:#009595;font-weight:700">رایگان</span>'
            : selectedPlan.price.toLocaleString('fa-IR') + ' تومان / ماهانه';

        Modal.open(`
            <div class="acr-modal-header">
                <h3>ثبت دامنه برای پلن ${selectedPlan.name}</h3>
                <button class="acr-modal-close" type="button">×</button>
            </div>
            <div class="acr-modal-body">
                <div class="acr-front-form">
                    <div>
                        <label>دامنه خود را وارد کنید</label>
                        <input type="text" id="acr-domain-input" placeholder="example.com" autofocus>
                        <small class="acr-modal-hint">
                            دامنه بدون http:// و www وارد شود
                        </small>
                    </div>
                    <div class="acr-order-summary">
                        <div class="acr-order-summary-row">
                            <span>پلن انتخابی:</span>
                            <strong>${selectedPlan.name}</strong>
                        </div>
                        <div class="acr-order-summary-row total">
                            <span>مبلغ قابل پرداخت:</span>
                            <span>${priceText}</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="acr-modal-footer">
                <button class="acr-plan-btn" style="max-width:200px;" id="acr-register-domain-btn">
                    ادامه
                </button>
            </div>
        `);

        $('#acr-register-domain-btn').on('click', handleDomainSubmit);
        $('#acr-domain-input').on('keypress', function(e) {
            if (e.which === 13) handleDomainSubmit();
        });
    }

    function handleDomainSubmit() {
        const domain = $('#acr-domain-input').val().trim().toLowerCase().replace(/^https?:\/\//, '').replace(/^www\./, '').replace(/\/$/, '');
        if (!/^[a-z0-9.-]+\.[a-z]{2,}$/i.test(domain)) {
            Toast.error('لطفاً یک دامنه معتبر وارد کنید');
            return;
        }

        const $btn = $('#acr-register-domain-btn');
        const originalText = $btn.text();
        $btn.prop('disabled', true).html('در حال ثبت دامنه <span class="acr-front-loader"></span>');

        ajax('acr_register_domain', {
            domain: domain,
            plan_level: selectedPlan.level,
        })
        .done((res) => {
            if (res.success) {
                selectedPlan.domain = domain;
                if (selectedPlan.price === 0) {
                    // پلن رایگان → مستقیم فعال‌سازی بدون پرداخت
                    processPayment('success', 0);
                } else {
                    openPaymentModal();
                }
            } else {
                Toast.error(res.data.message);
                $btn.prop('disabled', false).text(originalText);
            }
        })
        .fail(() => {
            Toast.error('خطای شبکه');
            $btn.prop('disabled', false).text(originalText);
        });
    }

    // ==================== مرحله ۲: پاپ‌آپ پرداخت Mock ====================
    function openPaymentModal() {
        const walletBalance = parseFloat(ACR_FRONT.wallet_balance) || 0;
        const canUseWallet = walletBalance >= selectedPlan.price && selectedPlan.price > 0;
        Modal.open(`
            <div class="acr-modal-header">
                <h3>پرداخت</h3>
                <button class="acr-modal-close" type="button">×</button>
            </div>
            <div class="acr-modal-body">
                <div class="acr-order-summary">
                    <div class="acr-order-summary-row">
                        <span>دامنه:</span>
                        <strong class="acr-ltr">${selectedPlan.domain}</strong>
                    </div>
                    <div class="acr-order-summary-row">
                        <span>پلن:</span>
                        <strong>${selectedPlan.name}</strong>
                    </div>
                    <div class="acr-order-summary-row total">
                        <span>مبلغ قابل پرداخت:</span>
                        <strong>${selectedPlan.price.toLocaleString('fa-IR')} تومان</strong>
                    </div>
                </div>

                ${selectedPlan.price > 0 ? `
                    <label class="acr-wallet-payment-option">
                        <input type="checkbox" id="acr-use-wallet" ${canUseWallet ? '' : 'disabled'}>
                        <span>
                            <strong>پرداخت از کیف پول</strong>
                            <small>موجودی: ${walletBalance.toLocaleString('fa-IR')} تومان${canUseWallet ? '' : ' (کافی نیست)'}</small>
                        </span>
                    </label>
                    <div class="acr-wallet-payment-note" id="acr-wallet-payment-note">با انتخاب این گزینه، مبلغ کامل سفارش از موجودی شما کسر می‌شود.</div>
                ` : ''}

                <p style="text-align:center;color:#6b7280;margin:20px 0 10px;font-size:13px;">
                    این یک پرداخت شبیه‌سازی شده است. یکی از حالت‌های زیر را انتخاب کنید:
                </p>

                <div class="acr-payment-buttons">
                    <button class="acr-payment-btn acr-payment-btn-success" data-status="success">
                        ✓ پرداخت موفق
                    </button>
                    <button class="acr-payment-btn acr-payment-btn-fail" data-status="failed">
                        ✕ پرداخت ناموفق
                    </button>
                </div>
            </div>
        `);

        $('.acr-payment-btn').on('click', function() {
            const status = $(this).data('status');
            processPayment(status, selectedPlan.price, $('#acr-use-wallet').is(':checked'));
        });

        $('#acr-use-wallet').on('change', function() {
            $('#acr-wallet-payment-note').toggleClass('is-selected', this.checked);
        });
    }

    // ==================== مرحله ۳: پردازش پرداخت ====================
    function processPayment(status, amount, useWallet = false) {
        Modal.open(`
            <div class="acr-modal-body acr-processing-state">
                <div class="acr-processing-spinner"></div>
                <h3>در حال پردازش پرداخت و فعال‌سازی سرویس...</h3>
                <p style="color:#6b7280;margin-top:10px;">لطفاً چند لحظه صبر کنید</p>
            </div>
        `);

        ajax('acr_process_payment', {
            status:     status,
            domain:     selectedPlan.domain,
            plan_level: selectedPlan.level,
            amount:     amount,
            use_wallet: useWallet ? 1 : 0,
        })
        .done((res) => {
            if (res.success) {
                if (typeof res.data.balance !== 'undefined') {
                    ACR_FRONT.wallet_balance = res.data.balance;
                }
                showSuccessResult(res.data);
            } else {
                showFailResult(res.data.message || 'پرداخت ناموفق بود');
            }
        })
        .fail(() => showFailResult('خطای شبکه'));
    }

    // ==================== نمایش نتیجه موفق ====================
    function showSuccessResult(data) {
        const nsHtml = (data.ns_keys || []).map(ns => `
            <div class="acr-ns-item">
                <span>${ns}</span>
                <button class="acr-ns-copy" data-copy="${ns}">کپی</button>
            </div>
        `).join('');

        Modal.open(`
            <div class="acr-modal-body acr-result-body">
                <div class="acr-result-icon success">✓</div>
                <h3 class="acr-result-title">پرداخت با موفقیت انجام شد</h3>
                <p class="acr-result-message">سرویس شما برای دامنه <strong>${data.domain}</strong> فعال شد.</p>

                ${parseFloat(data.cashback) > 0 ? `<div class="acr-cashback-notice">${parseFloat(data.cashback).toLocaleString('fa-IR')} تومان اعتبار به کیف پول شما برگشت داده شد.</div>` : ''}

                <div class="acr-ns-box">
                    <h4>🌐 NS Servers را روی دامنه خود ست کنید:</h4>
                    ${nsHtml}
                    <p class="acr-modal-hint acr-modal-hint-centered">
                        پس از تنظیم NS ها، ممکن است تا ۲۴ ساعت طول بکشد تا تغییرات اعمال شود.
                    </p>
                </div>
            </div>
            <div class="acr-modal-footer">
                <button class="acr-plan-btn acr-modal-close" style="max-width:200px;" type="button">تایید و بستن</button>
            </div>
        `);

        $('.acr-ns-copy').on('click', function() {
            const text = $(this).data('copy');
            const $temp = $('<textarea>').val(text).appendTo('body').select();
            document.execCommand('copy');
            $temp.remove();
            $(this).text('کپی شد ✓');
            setTimeout(() => $(this).text('کپی'), 2000);
        });
    }

    // ==================== نمایش نتیجه ناموفق ====================
    function showFailResult(message) {
        Modal.open(`
            <div class="acr-modal-body acr-result-body">
                <div class="acr-result-icon fail">✕</div>
                <h3 class="acr-result-title">پرداخت ناموفق</h3>
                <p class="acr-result-message">${message}</p>
            </div>
            <div class="acr-modal-footer">
                <button class="acr-plan-btn acr-modal-close acr-modal-secondary-button" type="button">
                    بستن
                </button>
            </div>
        `);
    }

    // ==================== Customer Panel Menu ====================
    $(document).on('click', '.acr-customer-menu a', function(e) {
        e.preventDefault();
        const $link = $(this);
        const target = $link.data('section');
        if (!target) return;

        $link.closest('.acr-customer-menu').find('a').removeClass('active');
        $link.addClass('active');
        $('.acr-panel-section').hide();
        $('.acr-panel-section[data-section="' + target + '"]').show();
    });

    // ==================== Check NS Status ====================
    $(document).on('click', '.acr-check-ns-btn', function(e) {
        e.preventDefault();
        const $btn = $(this);
        const domain = $btn.data('domain');
        const originalText = $btn.text();
        $btn.prop('disabled', true).html('در حال بررسی <span class="acr-front-loader"></span>');

        ajax('acr_check_ns', { domain: domain })
            .done((res) => {
                if (res.success) {
                    const status = res.data.ns_status;
                    if (status) {
                        Toast.success('NS ها با موفقیت تنظیم شده‌اند ✓');
                        $btn.closest('.acr-service-item').find('.ns-status-badge')
                            .removeClass('acr-badge-warning').addClass('acr-badge-success').text('فعال');
                    } else {
                        Toast.error('NS ها هنوز تنظیم نشده‌اند. لطفاً چند دقیقه صبر کنید.');
                    }
                }
            })
            .fail(() => Toast.error('خطای شبکه'))
            .always(() => $btn.prop('disabled', false).text(originalText));
    });

    // ==================== ESC to close modal ====================
    $(document).on('keydown', function(e) {
        if (e.which === 27) Modal.close();
    });

})(jQuery);