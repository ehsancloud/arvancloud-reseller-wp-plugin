<?php
if (!defined('ABSPATH')) exit;

$business = get_option('acr_business_info', []);
$settings = get_option('acr_settings', []);

$cdn_page_id = get_option('acr_cdn_page_id');
$panel_page_id = get_option('acr_panel_page_id');
$cdn_page_url = $cdn_page_id ? get_permalink($cdn_page_id) : '';
$panel_page_url = $panel_page_id ? get_permalink($panel_page_id) : '';

$last_pricing_update = get_option('acr_pricing_last_update', 'هرگز');
$has_api_key = !empty(get_option('acr_api_key'));
$has_token = !empty(get_option('acr_access_token'));
?>

<div class="wrap acr-wrap">
    <div class="acr-header">
        <div>
            <h1>⚙️ تنظیمات افزونه</h1>
            <p style="margin:8px 0 0;opacity:0.9;">مدیریت اطلاعات مجموعه، درصد سود و تنظیمات پیشرفته</p>
        </div>
    </div>

    <!-- تب‌ها -->
    <div class="acr-tabs">
        <div class="acr-tab active" data-tab="business">🏢 اطلاعات مجموعه</div>
        <div class="acr-tab" data-tab="financial">💰 تنظیمات مالی</div>
        <div class="acr-tab" data-tab="api">🔑 اطلاعات API</div>
        <div class="acr-tab" data-tab="pages">📄 صفحات و لینک‌ها</div>
        <div class="acr-tab" data-tab="tools">🛠️ ابزارها</div>
    </div>

    <form class="acr-settings-form">

        <!-- تب اطلاعات مجموعه -->
        <div class="acr-tab-panel active" data-panel="business">
            <div class="acr-table-wrapper" style="padding:24px;">
                <h3 style="margin-top:0;">اطلاعات کسب‌وکار</h3>
                <div class="acr-form-row">
                    <div class="acr-form-group">
                        <label>نام مجموعه</label>
                        <input type="text" name="business_info[site_name]"
                            value="<?php echo esc_attr($business['site_name'] ?? ''); ?>">
                    </div>
                    <div class="acr-form-group">
                        <label>نام مالک</label>
                        <input type="text" name="business_info[owner_name]"
                            value="<?php echo esc_attr($business['owner_name'] ?? ''); ?>">
                    </div>
                </div>
                <div class="acr-form-row">
                    <div class="acr-form-group">
                        <label>ایمیل تماس</label>
                        <input type="email" name="business_info[contact_email]"
                            value="<?php echo esc_attr($business['contact_email'] ?? ''); ?>">
                    </div>
                    <div class="acr-form-group">
                        <label>شماره تماس</label>
                        <input type="text" name="business_info[contact_phone]"
                            value="<?php echo esc_attr($business['contact_phone'] ?? ''); ?>">
                    </div>
                </div>
                <div class="acr-form-group">
                    <label>لوگو</label>
                    <div class="acr-logo-uploader">
                        <div class="acr-logo-preview">
                            <?php if (!empty($business['logo_url'])): ?>
                                <img src="<?php echo esc_url($business['logo_url']); ?>" alt="لوگو">
                            <?php else: ?>
                                <span style="color:#9ca3af;font-size:11px;">بدون لوگو</span>
                            <?php endif; ?>
                        </div>
                        <div style="flex:1;">
                            <input type="hidden" id="acr-logo-url" name="business_info[logo_url]"
                                value="<?php echo esc_attr($business['logo_url'] ?? ''); ?>">
                            <button type="button" class="acr-btn acr-btn-secondary acr-upload-logo">📷 تغییر لوگو</button>
                            <button type="button" class="acr-btn acr-btn-danger acr-btn-sm acr-remove-logo"
                                style="margin-right:8px;<?php echo empty($business['logo_url']) ? 'display:none;' : ''; ?>">حذف</button>
                        </div>
                    </div>
                </div>
                <div class="acr-form-group">
                    <label>درباره ما</label>
                    <textarea name="business_info[about_us]" rows="5"><?php echo esc_textarea($business['about_us'] ?? ''); ?></textarea>
                </div>
            </div>
        </div>

        <!-- تب تنظیمات مالی -->
        <div class="acr-tab-panel" data-panel="financial">
            <div class="acr-table-wrapper" style="padding:24px;">
                <h3 style="margin-top:0;">تنظیمات مالی و درآمد</h3>

                <div class="acr-form-group">
                    <label>درصد سود ریسلر (0 تا 20٪)</label>
                    <input type="number" name="reseller_profit" min="0" max="20" step="0.5"
                        value="<?php echo esc_attr($settings['reseller_profit'] ?? 15); ?>"
                        style="max-width:200px;">
                    <span class="description">
                        این درصد به قیمت پایه آروان اضافه شده و به مشتریان نمایش داده می‌شود. سقف مجاز طبق قوانین آروان: ۲۰٪
                    </span>
                </div>

                <div class="acr-form-group">
                    <label>درصد بازگشت وجه به کیف پول مشتری (0 تا 100٪)</label>
                    <input type="number" name="cashback_percent" min="0" max="100" step="0.5"
                        value="<?php echo esc_attr($settings['cashback_percent'] ?? 0); ?>"
                        style="max-width:200px;">
                    <span class="description">
                        پس از فعال‌سازی موفق سرویس، این درصد از مبلغ پرداخت‌شده به کیف پول همان مشتری برمی‌گردد.
                    </span>
                </div>

                <div class="acr-form-group">
                    <label>آستانه هشدار موجودی کم (تومان)</label>
                    <input type="number" name="low_balance_threshold" min="0" step="1000"
                        value="<?php echo esc_attr($settings['low_balance_threshold'] ?? 50000); ?>"
                        style="max-width:200px;">
                    <span class="description">
                        اگر موجودی مشتری از این مقدار کمتر شود، ایمیل هشدار ارسال می‌شود.
                    </span>
                </div>

                <div class="acr-form-group">
                    <label>ایمیل دریافت گزارش‌ها</label>
                    <input type="email" name="notification_email"
                        value="<?php echo esc_attr($settings['notification_email'] ?? get_option('admin_email')); ?>"
                        style="max-width:400px;">
                    <span class="description">ایمیل مدیر برای دریافت هشدارها و گزارش‌های سیستم.</span>
                </div>

                <div class="acr-info-box">
                    <strong>💡 توضیح فرمول قیمت‌گذاری:</strong><br>
                    قیمت نهایی به مشتری = قیمت پایه آروان × (1 + درصد سود / 100)<br>
                    مثال: اگر قیمت پایه ۱۰۰,۰۰۰ تومان و سود ۱۵٪ باشد، قیمت نهایی = ۱۱۵,۰۰۰ تومان
                </div>
            </div>
        </div>

        <!-- تب اطلاعات API -->
        <div class="acr-tab-panel" data-panel="api">
            <div class="acr-table-wrapper" style="padding:24px;">
                <h3 style="margin-top:0;">اطلاعات API آروان</h3>

                <div class="acr-form-group">
                    <label>وضعیت API Key</label>
                    <div style="padding:12px;background:#f9fafb;border-radius:8px;">
                        <?php if ($has_api_key): ?>
                            <span class="acr-badge acr-badge-success">✓ ثبت شده</span>
                            <span style="color:#6b7280;margin-right:10px;font-size:12px;">
                                API Key رمزنگاری شده در دیتابیس ذخیره است
                            </span>
                        <?php else: ?>
                            <span class="acr-badge acr-badge-danger">✗ ثبت نشده</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="acr-form-group">
                    <label>وضعیت Access Token</label>
                    <div style="padding:12px;background:#f9fafb;border-radius:8px;">
                        <?php if ($has_token): ?>
                            <span class="acr-badge acr-badge-success">✓ معتبر</span>
                            <span style="color:#6b7280;margin-right:10px;font-size:12px;">
                                توکن با فایل هش تطبیق داده شده است
                            </span>
                        <?php else: ?>
                            <span class="acr-badge acr-badge-danger">✗ ثبت نشده</span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php
                $api_balance = ['success' => false, 'balance' => 0];
                if ($has_api_key) {
                    $api = new ACR_API_Arvan();
                    $api_balance = $api->get_account_balance();
                }
                ?>
                <div class="acr-form-group">
                    <label>موجودی اکانت آروان</label>
                    <div style="padding:12px;background:#f9fafb;border-radius:8px;font-size:16px;font-weight:bold;">
                        <?php if ($api_balance['success']): ?>
                            <span style="color:#009595;">
                                💰 <?php echo ACR_Wallet::format_amount($api_balance['balance']); ?>
                            </span>
                        <?php else: ?>
                            <span style="color:#9ca3af;">قابل نمایش نیست</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="acr-warning-box">
                    <strong>⚠️ نکته امنیتی:</strong>
                    برای تغییر API Key یا Access Token، افزونه را غیرفعال و مجدداً فعال کنید تا ویزارد راه‌اندازی نمایش داده شود.
                </div>
            </div>
        </div>

        <!-- تب صفحات و لینک‌ها -->
        <div class="acr-tab-panel" data-panel="pages">
            <div class="acr-table-wrapper" style="padding:24px;">
                <h3 style="margin-top:0;">صفحات ساخته‌شده توسط افزونه</h3>

                <div class="acr-page-links">
                    <div class="acr-page-link-item">
                        <div>
                            <strong>🛒 صفحه خرید سرویس CDN</strong>
                            <div style="font-size:12px;color:#6b7280;margin-top:4px;">
                                صفحه اصلی نمایش پلن‌های CDN و فرم خرید برای مشتریان
                            </div>
                        </div>
                        <div style="display:flex;gap:10px;align-items:center;">
                            <code><?php echo esc_url($cdn_page_url); ?></code>
                            <a href="<?php echo esc_url($cdn_page_url); ?>" target="_blank" class="acr-btn acr-btn-secondary acr-btn-sm">مشاهده</a>
                            <button type="button" class="acr-btn acr-btn-primary acr-btn-sm acr-copy-btn"
                                data-copy="<?php echo esc_attr($cdn_page_url); ?>">📋 کپی لینک</button>
                        </div>
                    </div>

                    <div class="acr-page-link-item">
                        <div>
                            <strong>👤 پنل کاربری مشتریان</strong>
                            <div style="font-size:12px;color:#6b7280;margin-top:4px;">
                                پنل مدیریت سرویس‌ها، مشاهده مصرف و کیف پول مشتری
                            </div>
                        </div>
                        <div style="display:flex;gap:10px;align-items:center;">
                            <code><?php echo esc_url($panel_page_url); ?></code>
                            <a href="<?php echo esc_url($panel_page_url); ?>" target="_blank" class="acr-btn acr-btn-secondary acr-btn-sm">مشاهده</a>
                            <button type="button" class="acr-btn acr-btn-primary acr-btn-sm acr-copy-btn"
                                data-copy="<?php echo esc_attr($panel_page_url); ?>">📋 کپی لینک</button>
                        </div>
                    </div>
                </div>

                <div class="acr-info-box" style="margin-top:20px;">
                    <strong>💡 راهنما:</strong>
                    این صفحات به‌صورت خودکار توسط افزونه ساخته شده‌اند. می‌توانید عنوان و متن آن‌ها را از بخش صفحات وردپرس ویرایش کنید.
                    از حذف کردن شورت‌کدهای <code>[arvan_cdn_products]</code> و <code>[arvan_customer_panel]</code> خودداری کنید.
                </div>

                <h3 style="margin-top:30px;">📌 شورت‌کدهای در دسترس</h3>
                <table class="acr-table" style="margin-top:12px;">
                    <thead>
                        <tr>
                            <th>شورت‌کد</th>
                            <th>توضیحات</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>[arvan_cdn_products]</code></td>
                            <td>نمایش لیست پلن‌های CDN با قیمت و دکمه خرید</td>
                            <td>
                                <button type="button" class="acr-btn acr-btn-primary acr-btn-sm acr-copy-btn"
                                    data-copy="[arvan_cdn_products]">کپی</button>
                            </td>
                        </tr>
                        <tr>
                            <td><code>[arvan_customer_panel]</code></td>
                            <td>نمایش پنل کاربری مشتری (سرویس‌ها، کیف پول، تراکنش‌ها)</td>
                            <td>
                                <button type="button" class="acr-btn acr-btn-primary acr-btn-sm acr-copy-btn"
                                    data-copy="[arvan_customer_panel]">کپی</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- تب ابزارها -->
        <div class="acr-tab-panel" data-panel="tools">
            <div class="acr-table-wrapper" style="padding:24px;">
                <h3 style="margin-top:0;">🛠️ ابزارها و نگهداری</h3>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                    <div style="padding:20px;background:#f9fafb;border-radius:12px;">
                        <h4 style="margin-top:0;">🔄 بروزرسانی قیمت‌ها</h4>
                        <p style="color:#6b7280;font-size:13px;">
                            قیمت‌های CDN را از سایت آروان‌کلاد بروزرسانی کنید.
                        </p>
                        <p style="font-size:12px;color:#9ca3af;">
                            آخرین بروزرسانی: <strong class="acr-pricing-last-update"><?php echo esc_html($last_pricing_update); ?></strong>
                        </p>
                        <button type="button" class="acr-btn acr-btn-primary acr-update-pricing-btn">
                            🔄 بروزرسانی الان
                        </button>
                    </div>

                    <div style="padding:20px;background:#f9fafb;border-radius:12px;">
                        <h4 style="margin-top:0;">⏰ وضعیت Cron Jobs</h4>
                        <p style="color:#6b7280;font-size:13px;">
                            زمان‌بندی خودکار بررسی مصرف و بروزرسانی.
                        </p>
                        <?php
                        $next_hourly = wp_next_scheduled('acr_hourly_usage_check');
                        $next_weekly = wp_next_scheduled('acr_weekly_pricing_update');
                        ?>
                        <p style="font-size:12px;">
                            <strong>بررسی مصرف بعدی:</strong><br>
                            <?php echo $next_hourly ? esc_html(mysql2date('Y/m/d H:i', date('Y-m-d H:i:s', $next_hourly))) : 'برنامه‌ریزی نشده'; ?>
                        </p>
                        <p style="font-size:12px;">
                            <strong>بروزرسانی قیمت بعدی:</strong><br>
                            <?php echo $next_weekly ? esc_html(mysql2date('Y/m/d H:i', date('Y-m-d H:i:s', $next_weekly))) : 'برنامه‌ریزی نشده'; ?>
                        </p>
                    </div>
                </div>

                <?php
                $cron_logs = get_option('acr_cron_logs', []);
                if (!empty($cron_logs)):
                    $recent_logs = array_slice(array_reverse($cron_logs), 0, 20);
                ?>
                <h4 style="margin-top:30px;">📋 آخرین لاگ‌های Cron</h4>
                <div style="background:#1a1a2e;color:#a5f3fc;padding:16px;border-radius:8px;font-family:monospace;font-size:12px;max-height:300px;overflow-y:auto;direction:ltr;text-align:left;">
                    <?php foreach ($recent_logs as $log): ?>
                        <div style="padding:4px 0;border-bottom:1px solid #16213e;">
                            <span style="color:#009595;">[<?php echo esc_html($log['time']); ?>]</span>
                            <span><?php echo esc_html($log['message']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- دکمه ذخیره -->
        <div style="text-align:left;margin-top:24px;">
            <button type="submit" class="acr-btn acr-btn-primary" style="padding:14px 40px;font-size:15px;">
                💾 ذخیره تنظیمات
            </button>
        </div>

    </form>
</div>