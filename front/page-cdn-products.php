<?php
if (!defined('ABSPATH')) exit;

$scraper = new ACR_Scraper();
$pricing = $scraper->get_pricing();
$plans   = $pricing['cdn_plans'] ?? [];
$business = get_option('acr_business_info', []);
$settings = get_option('acr_settings', []);
$profit_percent = floatval($settings['reseller_profit'] ?? 15);
$site_name = $business['site_name'] ?: get_bloginfo('name');
$logo_url = $business['logo_url'] ?? '';
?>

<div class="acr-front-wrapper">

    <!-- Hero Section -->
    <div class="acr-hero">
        <?php if ($logo_url): ?>
              <img class="acr-brand-logo" src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr($site_name); ?>">
        <?php endif; ?>
        <h1>🚀 خرید سرویس CDN آروان‌کلاد</h1>
        <p>سرعت، امنیت و پایداری برای سایت شما با شبکه توزیع محتوای آروان</p>
    </div>

    <!-- ویژگی‌های کلیدی -->
    <div class="acr-feature-grid">
        <div class="acr-feature-card">
            <div class="acr-feature-icon">⚡</div>
            <strong>سرعت بالا</strong>
            <p style="color:#6b7280;font-size:13px;margin:8px 0 0;">بارگذاری سریع در سراسر ایران</p>
        </div>
        <div class="acr-feature-card">
            <div class="acr-feature-icon">🛡️</div>
            <strong>محافظت DDoS</strong>
            <p style="color:#6b7280;font-size:13px;margin:8px 0 0;">مقابله با حملات سایبری</p>
        </div>
        <div class="acr-feature-card">
            <div class="acr-feature-icon">🔒</div>
            <strong>SSL رایگان</strong>
            <p style="color:#6b7280;font-size:13px;margin:8px 0 0;">گواهینامه Let's Encrypt</p>
        </div>
        <div class="acr-feature-card">
            <div class="acr-feature-icon">📊</div>
            <strong>گزارش لحظه‌ای</strong>
            <p style="color:#6b7280;font-size:13px;margin:8px 0 0;">آمار دقیق مصرف و بازدید</p>
        </div>
    </div>

    <!-- عنوان پلن‌ها -->
    <div class="acr-section-heading">
        <h2>پلن مناسب خود را انتخاب کنید</h2>
        <p>تمام پلن‌ها شامل SSL رایگان، پشتیبانی و آمار لحظه‌ای هستند</p>
    </div>

    <!-- شبکه پلن‌ها -->
    <?php if (empty($plans)): ?>
        <div class="acr-alert acr-alert-centered">
            در حال حاضر پلنی برای نمایش وجود ندارد. لطفاً بعداً مراجعه کنید.
        </div>
    <?php else: ?>
    <div class="acr-plans-grid">
        <?php foreach ($plans as $plan):
            $base_price   = intval($plan['monthly'] ?? 0);
            $final_price  = $scraper->calculate_price($base_price);
            $is_free      = $base_price === 0;
            $is_featured  = !empty($plan['featured']);
        ?>
            <div class="acr-plan-card <?php echo $is_featured ? 'featured' : ''; ?>">
                <?php if ($is_featured): ?>
                    <div class="acr-plan-badge">🔥 پیشنهاد ویژه</div>
                <?php endif; ?>

                <h3 class="acr-plan-name"><?php echo esc_html($plan['name']); ?></h3>
                <p class="acr-plan-desc"><?php echo esc_html($plan['description'] ?? ''); ?></p>

                <div class="acr-plan-price">
                    <?php if ($is_free): ?>
                        <span class="acr-plan-price-free">رایگان</span>
                    <?php else: ?>
                        <span class="acr-plan-price-amount"><?php echo number_format($final_price); ?></span>
                        <span class="acr-plan-price-unit">تومان / ماهانه</span>
                    <?php endif; ?>
                </div>

                <ul class="acr-plan-features">
                    <?php foreach (($plan['features'] ?? []) as $feature): ?>
                        <li><?php echo esc_html($feature); ?></li>
                    <?php endforeach; ?>
                </ul>

                <button class="acr-plan-btn <?php echo $is_free ? 'free' : ''; ?>"
                    data-plan-level="<?php echo esc_attr($plan['level']); ?>"
                    data-plan-name="<?php echo esc_attr($plan['name']); ?>"
                    data-plan-price="<?php echo esc_attr($final_price); ?>">
                    <?php echo $is_free ? '✓ فعال‌سازی رایگان' : '🛒 خرید و فعال‌سازی'; ?>
                </button>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- جدول مقایسه -->
    <div class="acr-comparison">
        <h2>📊 مقایسه ویژگی‌های پلن‌ها</h2>
        <table class="acr-comparison-table">
            <thead>
                <tr>
                    <th>ویژگی</th>
                    <?php foreach ($plans as $plan): ?>
                        <th><?php echo esc_html($plan['name']); ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>تعداد دامنه</td>
                    <?php foreach ($plans as $plan): ?>
                        <td><?php echo $plan['level'] === 0 ? '۱' : 'نامحدود'; ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td>مصرف منصفانه روزانه</td>
                    <?php foreach ($plans as $plan):
                        $gb = intval($plan['fair_use_daily_gb'] ?? 0);
                    ?>
                        <td><?php echo $gb > 0 ? number_format($gb) . ' گیگابایت' : 'مذاکره‌ای'; ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td>SSL Let's Encrypt</td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="acr-table-check">✓</td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td>حفاظت DDoS پایه</td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="acr-table-check">✓</td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td>WAF (فایروال وب)</td>
                    <?php foreach ($plans as $plan): ?>
                        <td><?php echo $plan['level'] >= 1 ? '<span class="acr-table-check">✓</span>' : '-'; ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td>مسیریابی هوشمند</td>
                    <?php foreach ($plans as $plan): ?>
                        <td><?php echo $plan['level'] >= 2 ? '<span class="acr-table-check">✓</span>' : '-'; ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td>IP اختصاصی</td>
                    <?php foreach ($plans as $plan): ?>
                        <td><?php echo $plan['level'] >= 3 ? '<span class="acr-table-check">✓</span>' : '-'; ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td>پشتیبانی</td>
                    <?php foreach ($plans as $plan):
                        $support = ['پایه', 'اختصاصی', 'VIP', '۲۴/۷ اختصاصی'];
                    ?>
                        <td><?php echo esc_html($support[$plan['level']] ?? 'پایه'); ?></td>
                    <?php endforeach; ?>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- FAQ -->
    <div class="acr-faq-section">
        <h2>❓ سؤالات پرتکرار</h2>
        <div class="acr-faq-grid">
            <div class="acr-faq-item">
                <strong>💰 روش پرداخت چگونه است؟</strong>
                <p style="color:#6b7280;font-size:13px;margin:8px 0 0;">
                    پس از انتخاب پلن و ورود دامنه، مبلغ از طریق درگاه پرداخت امن دریافت می‌شود و سرویس آنی فعال می‌گردد.
                </p>
            </div>
            <div class="acr-faq-item">
                <strong>⏱️ زمان فعال‌سازی چقدر است؟</strong>
                <p style="color:#6b7280;font-size:13px;margin:8px 0 0;">
                    بلافاصله پس از پرداخت، سرویس فعال می‌شود. برای اعمال کامل، NS‌ها را روی دامنه‌تان ست کنید.
                </p>
            </div>
            <div class="acr-faq-item">
                <strong>🔄 قابلیت تغییر پلن دارم؟</strong>
                <p style="color:#6b7280;font-size:13px;margin:8px 0 0;">
                    بله. در هر زمان می‌توانید از پنل کاربری، پلن خود را ارتقا یا تنزل دهید.
                </p>
            </div>
            <div class="acr-faq-item">
                <strong>🛑 در صورت اتمام موجودی چه می‌شود؟</strong>
                <p style="color:#6b7280;font-size:13px;margin:8px 0 0;">
                    طبق قوانین آروان، ابتدا هشدار ارسال می‌شود و سپس سرویس به‌تدریج محدود می‌شود. با شارژ حساب، مجدداً فعال می‌گردد.
                </p>
            </div>
        </div>
    </div>

    <!-- CTA پایین -->
    <div class="acr-support-cta">
        <h3>هنوز سؤالی دارید؟</h3>
        <p>تیم پشتیبانی <?php echo esc_html($site_name); ?> آماده پاسخگویی است</p>
        <?php if (!empty($business['contact_email'])): ?>
            <a href="mailto:<?php echo esc_attr($business['contact_email']); ?>" class="acr-plan-btn acr-cta-button">
                📧 تماس با پشتیبانی
            </a>
        <?php endif; ?>
    </div>

</div>