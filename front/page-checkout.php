<?php
/**
 * صفحه Checkout - فرم ثبت دامنه و انتخاب پلن + پاپ‌آپ پرداخت Mock
 * این فایل به‌عنوان یک ماژول مستقل کار می‌کند و در page-cdn-products.php از طریق JS فراخوانی می‌شود.
 * می‌توان به‌صورت جداگانه با شورت‌کد یا لینک مستقیم نیز فراخوانی کرد.
 */
if (!defined('ABSPATH')) exit;

// اگر کاربر لاگین نیست
if (!is_user_logged_in()) {
    echo '<div class="acr-alert">
        برای خرید سرویس، ابتدا <a href="' . esc_url(wp_login_url(get_permalink())) . '">وارد شوید</a>
        یا <a href="' . esc_url(wp_registration_url()) . '">ثبت‌نام کنید</a>.
    </div>';
    return;
}

$scraper = new ACR_Scraper();
$pricing = $scraper->get_pricing();
$plans   = $pricing['cdn_plans'] ?? [];

$business = get_option('acr_business_info', []);
$site_name = $business['site_name'] ?: get_bloginfo('name');

// دریافت پلن از پارامتر GET (اگه از صفحه محصولات لینک شده باشه)
$preselected_level = isset($_GET['plan']) ? intval($_GET['plan']) : null;
$user = wp_get_current_user();
$user_balance = ACR_Wallet::get_balance($user->ID);
?>

<div class="acr-front-wrapper">
    <div class="acr-checkout-shell">

        <!-- عنوان -->
        <div class="acr-section-heading acr-checkout-heading">
            <h1>🛒 خرید سرویس CDN</h1>
            <p>در چند قدم ساده، سرویس CDN خود را فعال کنید</p>
        </div>

        <!-- مراحل خرید -->
        <div class="acr-checkout-card">

            <!-- خوش‌آمدگویی -->
            <div class="acr-checkout-account">
                <div>
                    <strong>👋 سلام <?php echo esc_html($user->display_name); ?></strong>
                    <div class="acr-checkout-email">
                        <?php echo esc_html($user->user_email); ?>
                    </div>
                </div>
                <div class="acr-checkout-balance">
                    <div>💰 موجودی کیف پول:</div>
                    <strong>
                        <?php echo ACR_Wallet::format_amount($user_balance); ?>
                    </strong>
                </div>
            </div>

            <!-- مرحله ۱: انتخاب پلن -->
            <div class="acr-checkout-step" data-step="1">
                <h3 class="acr-step-title">
                    <span>۱</span>
                    انتخاب پلن
                </h3>

                <div class="acr-checkout-plans">
                    <?php foreach ($plans as $plan):
                        $base_price = intval($plan['monthly'] ?? 0);
                        $final_price = $scraper->calculate_price($base_price);
                        $is_free = $base_price === 0;
                        $is_selected = ($preselected_level !== null && $preselected_level == $plan['level']);
                    ?>
                           <label class="acr-plan-radio <?php echo $is_selected ? 'selected' : ''; ?>">
                            <input type="radio" name="checkout_plan"
                                value="<?php echo esc_attr($plan['level']); ?>"
                                data-price="<?php echo esc_attr($final_price); ?>"
                                data-name="<?php echo esc_attr($plan['name']); ?>"
                                style="display:none;"
                                <?php echo $is_selected ? 'checked' : ''; ?>>
                            <div class="acr-checkout-plan-head">
                                <strong><?php echo esc_html($plan['name']); ?></strong>
                                <?php if ($is_free): ?>
                                    <span class="acr-badge acr-badge-success">رایگان</span>
                                <?php endif; ?>
                            </div>
                            <div class="acr-checkout-plan-price">
                                <?php echo $is_free ? 'رایگان' : number_format($final_price) . ' <small>تومان/ماه</small>'; ?>
                            </div>
                            <div class="acr-checkout-plan-description">
                                <?php echo esc_html($plan['description'] ?? ''); ?>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- مرحله ۲: وارد کردن دامنه -->
            <div class="acr-checkout-step" data-step="2" style="margin-top:30px;">
                <h3 class="acr-step-title">
                    <span>۲</span>
                    ثبت دامنه
                </h3>

                <div class="acr-form-group">
                    <label>دامنه خود را وارد کنید</label>
                    <input class="acr-domain-input" type="text" id="checkout-domain-input"
                        placeholder="example.com"
                        >
                    <span class="description acr-field-hint">
                        ⚠️ دامنه را بدون http:// و www وارد کنید. مثال: <code>example.com</code>
                    </span>
                </div>

                <div class="acr-info-box">
                    <strong>ℹ️ توجه:</strong> پس از فعال‌سازی، NS های اختصاصی به شما داده می‌شود که باید در پنل مدیریت دامنه‌تان تنظیم کنید.
                </div>
            </div>

            <!-- مرحله ۳: خلاصه سفارش -->
            <div class="acr-checkout-step" data-step="3" style="margin-top:30px;">
                <h3 class="acr-step-title">
                    <span>۳</span>
                    خلاصه سفارش
                </h3>

                <div class="acr-order-summary" id="checkout-summary">
                    <div class="acr-order-summary-row">
                        <span>پلن انتخابی:</span>
                        <strong id="summary-plan-name">-</strong>
                    </div>
                    <div class="acr-order-summary-row">
                        <span>دامنه:</span>
                        <strong id="summary-domain" style="direction:ltr;">-</strong>
                    </div>
                    <div class="acr-order-summary-row">
                        <span>مدت اشتراک:</span>
                        <strong>یک ماه (تمدید خودکار از کیف پول)</strong>
                    </div>
                    <div class="acr-order-summary-row total">
                        <span>مبلغ نهایی:</span>
                        <span id="summary-total">-</span>
                    </div>
                </div>

                <!-- دکمه پرداخت -->
                <button id="checkout-pay-btn" class="acr-plan-btn acr-checkout-pay" disabled>
                    💳 پرداخت و فعال‌سازی سرویس
                </button>

                <p class="acr-checkout-security">
                    🔒 پرداخت شما در محیط امن انجام می‌شود
                </p>
            </div>
        </div>

        <!-- راهنما -->
        <div class="acr-checkout-guide">
            <h4>📚 راهنمای خرید</h4>
            <ol>
                <li>یک پلن مناسب با نیاز خود انتخاب کنید</li>
                <li>دامنه‌ای که می‌خواهید تحت پوشش CDN قرار گیرد را وارد کنید</li>
                <li>پرداخت را تکمیل کرده و بلافاصله NS ها را دریافت کنید</li>
                <li>NS ها را در پنل مدیریت دامنه‌تان (مثل ایرنیک) تنظیم کنید</li>
                <li>پس از حداکثر ۲۴ ساعت، سرویس شما کاملاً فعال می‌شود</li>
            </ol>
        </div>
    </div>
</div>

<!-- پاپ‌آپ Mock Payment - این توسط JS نمایش داده می‌شود -->
<div id="acr-payment-modal" style="display:none;">
    <div class="acr-modal-header">
        <h3>💳 پرداخت</h3>
        <button class="acr-modal-close" type="button">×</button>
    </div>
    <div class="acr-modal-body">
        <div class="acr-order-summary">
            <div class="acr-order-summary-row">
                <span>دامنه:</span>
                <strong class="modal-domain" style="direction:ltr;"></strong>
            </div>
            <div class="acr-order-summary-row">
                <span>پلن:</span>
                <strong class="modal-plan"></strong>
            </div>
            <div class="acr-order-summary-row total">
                <span>مبلغ:</span>
                <strong class="modal-amount"></strong>
            </div>
        </div>

        <p style="text-align:center;color:#6b7280;margin:20px 0 10px;font-size:13px;">
            🎭 <strong>حالت دمو:</strong> این پرداخت شبیه‌سازی شده است.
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
</div>

<script>
jQuery(document).ready(function($) {

    var $planRadios = $('input[name="checkout_plan"]');
    var $domainInput = $('#checkout-domain-input');
    var $payBtn = $('#checkout-pay-btn');

    function updateSummary() {
        var $selected = $planRadios.filter(':checked');
        var domain = $domainInput.val().trim().toLowerCase();

        if (!$selected.length) {
            $('#summary-plan-name').text('-');
            $('#summary-total').text('-');
            $payBtn.prop('disabled', true);
            return;
        }

        var planName = $selected.data('name');
        var planPrice = parseInt($selected.data('price')) || 0;
        var planLevel = parseInt($selected.val());

        $('#summary-plan-name').text(planName);
        $('#summary-domain').text(domain || '-');
        $('#summary-total').text(planPrice === 0 ? 'رایگان' : planPrice.toLocaleString('fa-IR') + ' تومان');

        // فعال‌سازی دکمه اگه دامنه معتبر باشه
        var isDomainValid = /^[a-z0-9.-]+\.[a-z]{2,}$/i.test(domain);
        $payBtn.prop('disabled', !isDomainValid);
    }

    // تغییر انتخاب پلن
    $planRadios.on('change', function() {
        $('.acr-plan-radio').css({
            'background': '#f9fafb',
            'border-color': '#e5e7eb'
        }).removeClass('selected');
        $(this).closest('label').css({
            'background': '#eff6ff',
            'border-color': '#009595'
        }).addClass('selected');
        updateSummary();
    });

    $domainInput.on('input', updateSummary);

    // دکمه پرداخت -> پاپ‌آپ Mock
    $payBtn.on('click', function() {
        var $selected = $planRadios.filter(':checked');
        var domain = $domainInput.val().trim().toLowerCase().replace(/^https?:\/\//, '').replace(/^www\./, '');
        var planLevel = parseInt($selected.val());
        var planName = $selected.data('name');
        var planPrice = parseInt($selected.data('price')) || 0;

        window.acrCheckoutData = {
            domain: domain,
            planLevel: planLevel,
            planName: planName,
            planPrice: planPrice
        };

        // پر کردن پاپ‌آپ و نمایش
        $('#acr-payment-modal .modal-domain').text(domain);
        $('#acr-payment-modal .modal-plan').text(planName);
        $('#acr-payment-modal .modal-amount').text(planPrice === 0 ? 'رایگان' : planPrice.toLocaleString('fa-IR') + ' تومان');

        var modalHtml = $('#acr-payment-modal').html();
        var $overlay = $('<div class="acr-modal-overlay"><div class="acr-modal">' + modalHtml + '</div></div>');
        $('body').append($overlay).css('overflow', 'hidden');
        setTimeout(function() { $overlay.addClass('show'); }, 10);

        // بستن
        $overlay.on('click', function(e) {
            if (e.target === this || $(e.target).hasClass('acr-modal-close')) {
                $overlay.removeClass('show');
                $('body').css('overflow', '');
                setTimeout(function() { $overlay.remove(); }, 300);
            }
        });

        // پرداخت (استفاده از AJAX که در front.js تعریف شده)
        $overlay.on('click', '.acr-payment-btn', function() {
            var status = $(this).data('status');
            var data = window.acrCheckoutData;

            $overlay.find('.acr-modal').html(
                '<div class="acr-modal-body" style="text-align:center;padding:40px;">' +
                    '<div style="width:60px;height:60px;border:4px solid #009595;border-top-color:transparent;border-radius:50%;margin:0 auto 20px;animation:acrSpin 0.8s linear infinite;"></div>' +
                    '<h3>در حال پردازش...</h3>' +
                '</div>'
            );

            // ابتدا ثبت دامنه
            $.post(ACR_FRONT.ajax_url, {
                action: 'acr_register_domain',
                nonce: ACR_FRONT.nonce,
                domain: data.domain,
                plan_level: data.planLevel
            }, function(res) {
                if (!res.success) {
                    showFailModal($overlay, res.data.message);
                    return;
                }

                // پردازش پرداخت
                $.post(ACR_FRONT.ajax_url, {
                    action: 'acr_process_payment',
                    nonce: ACR_FRONT.nonce,
                    status: status,
                    domain: data.domain,
                    plan_level: data.planLevel,
                    amount: data.planPrice
                }, function(res2) {
                    if (res2.success) {
                        showSuccessModal($overlay, res2.data);
                    } else {
                        showFailModal($overlay, res2.data.message || 'پرداخت ناموفق');
                    }
                });
            });
        });
    });

    function showSuccessModal($overlay, data) {
        var nsHtml = (data.ns_keys || []).map(function(ns) {
            return '<div class="acr-ns-item"><span>' + ns + '</span><button class="acr-ns-copy" data-copy="' + ns + '">کپی</button></div>';
        }).join('');

        $overlay.find('.acr-modal').html(
            '<div class="acr-modal-body" style="padding:32px;">' +
                '<div class="acr-result-icon success">✓</div>' +
                '<h3 class="acr-result-title">پرداخت با موفقیت انجام شد</h3>' +
                '<p class="acr-result-message">سرویس CDN برای <strong>' + data.domain + '</strong> فعال شد.</p>' +
                '<div class="acr-ns-box">' +
                    '<h4>🌐 NS Servers را روی دامنه خود ست کنید:</h4>' +
                    nsHtml +
                '</div>' +
            '</div>' +
            '<div class="acr-modal-footer">' +
                '<a href="' + (ACR_FRONT.panel_url || "#") + '" class="acr-plan-btn" style="max-width:200px;">مشاهده پنل کاربری</a>' +
            '</div>'
        );

        $overlay.on('click', '.acr-ns-copy', function() {
            var text = $(this).data('copy');
            var $temp = $('<textarea>').val(text).appendTo('body').select();
            document.execCommand('copy');
            $temp.remove();
            $(this).text('کپی شد ✓');
        });
    }

    function showFailModal($overlay, message) {
        $overlay.find('.acr-modal').html(
            '<div class="acr-modal-body" style="padding:32px;">' +
                '<div class="acr-result-icon fail">✕</div>' +
                '<h3 class="acr-result-title">پرداخت ناموفق</h3>' +
                '<p class="acr-result-message">' + message + '</p>' +
            '</div>' +
            '<div class="acr-modal-footer">' +
                '<button class="acr-plan-btn acr-modal-close" style="max-width:200px;background:#6b7280;">بستن</button>' +
            '</div>'
        );
    }

    // مقداردهی اولیه
    updateSummary();
});
</script>

<style>
.acr-plan-radio:hover {
    background: #eff6ff !important;
    border-color: #009595 !important;
}
</style>