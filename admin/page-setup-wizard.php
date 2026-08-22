<?php
if (!defined('ABSPATH')) exit;

// دریافت مقادیر ذخیره شده (در صورت وجود)
$business_info = get_option('acr_business_info', []);
$has_api_key   = !empty(get_option('acr_api_key'));
$has_token     = !empty(get_option('acr_access_token'));
?>

<div class="wrap acr-wrap">
    <div class="acr-header">
        <div>
            <h1>🚀 راه‌اندازی افزونه آروان CDN ریسلر</h1>
            <p style="margin:8px 0 0;opacity:0.9;">در چند مرحله ساده، افزونه را برای فروش سرویس‌های CDN آروان آماده کنید</p>
        </div>
        <div class="acr-header-info">
            نسخه <?php echo esc_html(ACR_VERSION); ?>
        </div>
    </div>

    <div class="acr-wizard">
        <!-- Progress Steps -->
        <div class="acr-wizard-steps">
            <div class="acr-step-item active">
                <div class="acr-step-circle"><span>۱</span></div>
                <span class="acr-step-label">API Key آروان</span>
            </div>
            <div class="acr-step-item">
                <div class="acr-step-circle"><span>۲</span></div>
                <span class="acr-step-label">Access Token</span>
            </div>
            <div class="acr-step-item">
                <div class="acr-step-circle"><span>۳</span></div>
                <span class="acr-step-label">اطلاعات مجموعه</span>
            </div>
            <div class="acr-step-item">
                <div class="acr-step-circle"><span>۴</span></div>
                <span class="acr-step-label">اتمام</span>
            </div>
        </div>

        <!-- ==================== مرحله ۱: API Key ==================== -->
        <div class="acr-wizard-panel active" data-step="1">
            <h2>🔑 مرحله ۱: وارد کردن API Key آروان‌کلاد</h2>
            <p style="color:#6b7280;">
                برای ارتباط با سرویس‌های آروان، ابتدا باید API Key اکانت خودتان در آروان‌کلاد را وارد کنید.
            </p>

            <div class="acr-info-box">
                <strong>💡 راهنما:</strong> API Key را می‌توانید از پنل آروان‌کلاد خود در بخش
                <a href="https://panel.arvancloud.ir/profile/api-keys" target="_blank" style="color:#1e40af;font-weight:bold;">
                    profile › api-keys
                </a>
                دریافت کنید.
            </div>

            <div class="acr-form-group">
                <label for="acr-api-key">API Key <span style="color:red;">*</span></label>
                <input
                    type="password"
                    id="acr-api-key"
                    placeholder="مثال: apikey xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"
                    autocomplete="off"
                    <?php echo $has_api_key ? 'value="********************"' : ''; ?>
                >
                <span class="description">
                    این کلید به‌صورت رمزنگاری شده در دیتابیس ذخیره می‌شود و امن است.
                </span>
            </div>

            <div class="acr-warning-box">
                ⚠️ <strong>توجه:</strong> API Key باید دسترسی کامل به سرویس CDN داشته باشد.
            </div>

            <div class="acr-wizard-actions">
                <span></span>
                <button class="acr-btn acr-btn-primary acr-wizard-next">
                    اعتبارسنجی و ادامه ←
                </button>
            </div>
        </div>

        <!-- ==================== مرحله ۲: Access Token ==================== -->
        <div class="acr-wizard-panel" data-step="2">
            <h2>🔐 مرحله ۲: وارد کردن Access Token</h2>
            <p style="color:#6b7280;">
                Access Token اختصاصی که از شرکت (آروان) دریافت کرده‌اید را وارد کنید.
                این توکن مجوز استفاده از افزونه ریسلر را تأیید می‌کند.
            </p>

            <div class="acr-info-box">
                <strong>💡 توضیح:</strong> این توکن یکبار توسط تیم پشتیبانی ابرآروان به شما داده می‌شود
                و در فایل امن داخل افزونه با هش SHA-256 اعتبارسنجی می‌شود.
            </div>

            <div class="acr-form-group">
                <label for="acr-access-token">Access Token <span style="color:red;">*</span></label>
                <input
                    type="password"
                    id="acr-access-token"
                    placeholder="Access Token دریافت‌شده را وارد کنید"
                    autocomplete="off"
                    <?php echo $has_token ? 'value="********************"' : ''; ?>
                >
                <span class="description">
                    توکن رمزنگاری شده ذخیره خواهد شد و در فایل هش شده تطبیق داده می‌شود.
                </span>
            </div>

            <div class="acr-warning-box">
                <strong>💡 برای دموی تست:</strong> از توکن پیش‌فرض استفاده کنید:
                <code style="background:#fff;padding:2px 8px;border-radius:4px;">arvan-reseller-demo-token-2024</code>
            </div>

            <div class="acr-wizard-actions">
                <button class="acr-btn acr-btn-secondary acr-wizard-prev">→ مرحله قبل</button>
                <button class="acr-btn acr-btn-primary acr-wizard-next">
                    اعتبارسنجی و ادامه ←
                </button>
            </div>
        </div>

        <!-- ==================== مرحله ۳: اطلاعات مجموعه ==================== -->
        <div class="acr-wizard-panel" data-step="3">
            <h2>🏢 مرحله ۳: اطلاعات مجموعه شما</h2>
            <p style="color:#6b7280;">
                این اطلاعات در صفحات فرانت، ایمیل‌ها و فاکتورهای مشتریان نمایش داده می‌شود.
            </p>

            <div class="acr-form-row">
                <div class="acr-form-group">
                    <label for="acr-site-name">نام مجموعه / سایت <span style="color:red;">*</span></label>
                    <input type="text" id="acr-site-name"
                        value="<?php echo esc_attr($business_info['site_name'] ?? get_bloginfo('name')); ?>"
                        placeholder="مثال: شرکت فناوری آسمان">
                </div>
                <div class="acr-form-group">
                    <label for="acr-owner-name">نام مالک <span style="color:red;">*</span></label>
                    <input type="text" id="acr-owner-name"
                        value="<?php echo esc_attr($business_info['owner_name'] ?? ''); ?>"
                        placeholder="نام و نام خانوادگی">
                </div>
            </div>

            <div class="acr-form-row">
                <div class="acr-form-group">
                    <label for="acr-contact-email">ایمیل تماس <span style="color:red;">*</span></label>
                    <input type="email" id="acr-contact-email"
                        value="<?php echo esc_attr($business_info['contact_email'] ?? get_option('admin_email')); ?>"
                        placeholder="info@example.com">
                </div>
                <div class="acr-form-group">
                    <label for="acr-contact-phone">شماره تماس</label>
                    <input type="text" id="acr-contact-phone"
                        value="<?php echo esc_attr($business_info['contact_phone'] ?? ''); ?>"
                        placeholder="مثال: 021-12345678">
                </div>
            </div>

            <div class="acr-form-group">
                <label>لوگوی مجموعه</label>
                <div class="acr-logo-uploader">
                    <div class="acr-logo-preview">
                        <?php if (!empty($business_info['logo_url'])): ?>
                            <img src="<?php echo esc_url($business_info['logo_url']); ?>" alt="لوگو">
                        <?php else: ?>
                            <span style="color:#9ca3af;font-size:11px;text-align:center;">بدون لوگو</span>
                        <?php endif; ?>
                    </div>
                    <div style="flex:1;">
                        <input type="hidden" id="acr-logo-url" value="<?php echo esc_attr($business_info['logo_url'] ?? ''); ?>">
                        <button class="acr-btn acr-btn-secondary acr-upload-logo" type="button">📷 انتخاب تصویر</button>
                        <button class="acr-btn acr-btn-danger acr-btn-sm acr-remove-logo" type="button" style="margin-right:8px;<?php echo empty($business_info['logo_url']) ? 'display:none;' : ''; ?>">حذف</button>
                        <p style="font-size:12px;color:#6b7280;margin-top:8px;">فرمت PNG یا JPG - اندازه پیشنهادی: 200x200 پیکسل</p>
                    </div>
                </div>
            </div>

            <div class="acr-form-group">
                <label for="acr-about-us">درباره ما</label>
                <textarea id="acr-about-us" rows="4"
                    placeholder="توضیح مختصری درباره مجموعه شما..."><?php echo esc_textarea($business_info['about_us'] ?? ''); ?></textarea>
            </div>

            <div class="acr-form-group">
                <label for="acr-reseller-profit">
                    درصد سود ریسلر (0 تا 20٪) <span style="color:red;">*</span>
                </label>
                <input type="number" id="acr-reseller-profit"
                    min="0" max="20" step="0.5"
                    value="<?php echo esc_attr($business_info['reseller_profit'] ?? 15); ?>"
                    style="max-width:200px;">
                <span class="description">
                    این درصد به قیمت پایه آروان اضافه شده و به مشتریان نمایش داده می‌شود. (حداکثر ۲۰٪)
                </span>
            </div>

            <div class="acr-form-group">
                <label for="acr-cashback-percent">درصد بازگشت اعتبار به کیف پول مشتری (0 تا 100٪)</label>
                <input type="number" id="acr-cashback-percent" min="0" max="100" step="0.5"
                    value="<?php echo esc_attr(get_option('acr_settings', [])['cashback_percent'] ?? 0); ?>"
                    style="max-width:200px;">
                <span class="description">
                    بعد از خرید موفق، این درصد از مبلغ سفارش به اعتبار کیف پول همان مشتری اضافه می‌شود.
                </span>
            </div>

            <div class="acr-wizard-actions">
                <button class="acr-btn acr-btn-secondary acr-wizard-prev">→ مرحله قبل</button>
                <button class="acr-btn acr-btn-primary acr-wizard-next">
                    ذخیره و ادامه ←
                </button>
            </div>
        </div>

        <!-- ==================== مرحله ۴: اتمام ==================== -->
        <div class="acr-wizard-panel" data-step="4">
            <div style="text-align:center;padding:20px;">
                <div style="width:80px;height:80px;background:#009595;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:44px;color:#fff;">
                    ✓
                </div>
                <h2 style="color:#009595;">🎉 همه چیز آماده است!</h2>
                <p style="color:#6b7280;font-size:15px;max-width:500px;margin:0 auto 24px;">
                    افزونه با موفقیت پیکربندی شد. با کلیک روی دکمه زیر، صفحات فروش و پنل کاربری در سایت شما ساخته شده و به داشبورد منتقل می‌شوید.
                </p>
            </div>

            <div class="acr-success-box">
                <strong>پس از اتمام این مرحله:</strong>
                <ul style="margin:10px 0 0 20px;padding:0;">
                    <li>صفحه «خرید سرویس CDN» به‌صورت خودکار در سایت ساخته می‌شود</li>
                    <li>صفحه «پنل کاربری» برای مشتریان ساخته می‌شود</li>
                    <li>Cron Jobs برای بروزرسانی قیمت و محاسبه مصرف فعال می‌شوند</li>
                    <li>قیمت‌های CDN از سایت آروان دریافت و ذخیره می‌شوند</li>
                </ul>
            </div>

            <div class="acr-wizard-actions">
                <button class="acr-btn acr-btn-secondary acr-wizard-prev">→ مرحله قبل</button>
                <button class="acr-btn acr-btn-primary acr-wizard-next" style="font-size:16px;padding:14px 36px;">
                    🚀 اتمام و ورود به داشبورد
                </button>
            </div>
        </div>
    </div>
</div>