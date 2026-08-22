<?php
if (!defined('ABSPATH')) exit;

global $wpdb;

// آمار کلی
$total_customers = (int) $wpdb->get_var("SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}acr_services");
$total_services  = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}acr_services WHERE status = 'active'");
$total_suspended = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}acr_services WHERE status = 'suspended'");
$total_revenue   = (float) $wpdb->get_var("SELECT COALESCE(SUM(amount), 0) FROM {$wpdb->prefix}acr_transactions WHERE type = 'credit'");
$total_deducted  = (float) $wpdb->get_var("SELECT COALESCE(SUM(ABS(amount)), 0) FROM {$wpdb->prefix}acr_transactions WHERE type IN ('debit', 'usage_deduction')");

// دریافت اعتبار ریسلر از آروان
$api_balance = ['success' => false, 'balance' => 0];
if (ACR_Auth::has_valid_credentials()) {
    $api = new ACR_API_Arvan();
    $api_balance = $api->get_account_balance();
}

// آخرین تراکنش‌ها
$recent_transactions = $wpdb->get_results(
    "SELECT t.*, u.display_name FROM {$wpdb->prefix}acr_transactions t
     LEFT JOIN {$wpdb->users} u ON t.user_id = u.ID
     ORDER BY t.created_at DESC LIMIT 5", ARRAY_A
);

// آخرین سرویس‌ها
$recent_services = $wpdb->get_results(
    "SELECT s.*, u.display_name FROM {$wpdb->prefix}acr_services s
     LEFT JOIN {$wpdb->users} u ON s.user_id = u.ID
     ORDER BY s.created_at DESC LIMIT 5", ARRAY_A
);

// اطلاعات صفحات
$cdn_page_id   = get_option('acr_cdn_page_id');
$panel_page_id = get_option('acr_panel_page_id');
$cdn_page_url   = $cdn_page_id ? get_permalink($cdn_page_id) : '';
$panel_page_url = $panel_page_id ? get_permalink($panel_page_id) : '';

$business = get_option('acr_business_info', []);
$last_pricing_update = get_option('acr_pricing_last_update', 'هرگز');
?>

<div class="wrap acr-wrap">
    <div class="acr-header">
        <div>
            <h1>📊 داشبورد آروان CDN ریسلر</h1>
            <p style="margin:8px 0 0;opacity:0.9;">
                خوش آمدید، <?php echo esc_html($business['owner_name'] ?: 'ریسلر گرامی'); ?> 👋
            </p>
        </div>
        <div class="acr-header-info">
            <div>مجموعه: <strong><?php echo esc_html($business['site_name'] ?: get_bloginfo('name')); ?></strong></div>
            <div>سود ریسلر: <strong><?php echo esc_html($business['reseller_profit'] ?? 15); ?>٪</strong></div>
        </div>
    </div>

    <!-- کارت‌های آماری -->
    <div class="acr-cards-grid">
        <div class="acr-card success">
            <p class="acr-card-title">💰 اعتبار شما در آروان</p>
            <p class="acr-card-value">
                <?php
                if ($api_balance['success']) {
                    echo ACR_Wallet::format_amount($api_balance['balance']);
                } else {
                    echo '<span style="color:#9ca3af;font-size:16px;">-</span>';
                }
                ?>
            </p>
            <p class="acr-card-subtext">
                <?php echo $api_balance['success'] ? 'موجودی اکانت آروان' : 'برای نمایش، API Key معتبر وارد کنید'; ?>
            </p>
        </div>

        <div class="acr-card">
            <p class="acr-card-title">👥 تعداد مشتریان</p>
            <p class="acr-card-value"><?php echo number_format_i18n($total_customers); ?></p>
            <p class="acr-card-subtext">مشتری فعال</p>
        </div>

        <div class="acr-card">
            <p class="acr-card-title">🌐 سرویس‌های فعال</p>
            <p class="acr-card-value"><?php echo number_format_i18n($total_services); ?></p>
            <p class="acr-card-subtext">
                <?php if ($total_suspended > 0): ?>
                    <?php echo number_format_i18n($total_suspended); ?> مورد معلق
                <?php else: ?>
                    همه سرویس‌ها فعال
                <?php endif; ?>
            </p>
        </div>

        <div class="acr-card success">
            <p class="acr-card-title">📈 مجموع درآمد</p>
            <p class="acr-card-value" style="font-size:22px;"><?php echo ACR_Wallet::format_amount($total_revenue); ?></p>
            <p class="acr-card-subtext">شارژهای دریافتی</p>
        </div>

        <div class="acr-card warning">
            <p class="acr-card-title">📉 مجموع مصرف</p>
            <p class="acr-card-value" style="font-size:22px;"><?php echo ACR_Wallet::format_amount($total_deducted); ?></p>
            <p class="acr-card-subtext">کسورات مصرف مشتریان</p>
        </div>
    </div>

    <!-- صفحات ساخته شده -->
    <div class="acr-table-wrapper">
        <div class="acr-table-header">
            <h3 style="margin:0;">🔗 صفحات ساخته‌شده افزونه</h3>
            <button class="acr-btn acr-btn-primary acr-btn-sm acr-update-pricing-btn">
                🔄 بروزرسانی قیمت‌ها از آروان
            </button>
        </div>
        <div style="padding:20px;">
            <div class="acr-page-links">
                <div class="acr-page-link-item">
                    <div>
                        <strong>🛒 صفحه خرید CDN</strong>
                        <div style="font-size:12px;color:#6b7280;margin-top:4px;">صفحه اصلی نمایش پلن‌ها و خرید سرویس</div>
                    </div>
                    <div style="display:flex;gap:10px;align-items:center;">
                        <code><?php echo esc_url($cdn_page_url); ?></code>
                        <a href="<?php echo esc_url($cdn_page_url); ?>" target="_blank" class="acr-btn acr-btn-secondary acr-btn-sm">مشاهده</a>
                        <button class="acr-btn acr-btn-primary acr-btn-sm acr-copy-btn" data-copy="<?php echo esc_attr($cdn_page_url); ?>">کپی</button>
                    </div>
                </div>

                <div class="acr-page-link-item">
                    <div>
                        <strong>👤 پنل کاربری مشتریان</strong>
                        <div style="font-size:12px;color:#6b7280;margin-top:4px;">پنل مدیریت سرویس‌ها و کیف پول برای مشتریان</div>
                    </div>
                    <div style="display:flex;gap:10px;align-items:center;">
                        <code><?php echo esc_url($panel_page_url); ?></code>
                        <a href="<?php echo esc_url($panel_page_url); ?>" target="_blank" class="acr-btn acr-btn-secondary acr-btn-sm">مشاهده</a>
                        <button class="acr-btn acr-btn-primary acr-btn-sm acr-copy-btn" data-copy="<?php echo esc_attr($panel_page_url); ?>">کپی</button>
                    </div>
                </div>
            </div>

            <p class="acr-pricing-last-update" style="text-align:left;font-size:12px;color:#6b7280;margin-top:16px;">
                آخرین بروزرسانی قیمت: <?php echo esc_html($last_pricing_update); ?>
            </p>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:24px;">
        <!-- آخرین تراکنش‌ها -->
        <div class="acr-table-wrapper">
            <div class="acr-table-header">
                <h3 style="margin:0;">💳 آخرین تراکنش‌ها</h3>
                <a href="<?php echo admin_url('admin.php?page=acr-transactions'); ?>" class="acr-btn acr-btn-secondary acr-btn-sm">مشاهده همه</a>
            </div>
            <?php if (empty($recent_transactions)): ?>
                <div style="padding:40px;text-align:center;color:#9ca3af;">
                    <p>هنوز تراکنشی ثبت نشده است</p>
                </div>
            <?php else: ?>
                <table class="acr-table">
                    <thead>
                        <tr>
                            <th>کاربر</th>
                            <th>نوع</th>
                            <th>مبلغ</th>
                            <th>تاریخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_transactions as $tx): ?>
                            <tr>
                                <td><?php echo esc_html($tx['display_name'] ?: 'کاربر #' . $tx['user_id']); ?></td>
                                <td>
                                    <?php
                                    $type_labels = [
                                        'credit' => ['شارژ', 'success'],
                                        'debit'  => ['کسر', 'warning'],
                                        'payment_success' => ['پرداخت موفق', 'success'],
                                        'payment_failed'  => ['پرداخت ناموفق', 'danger'],
                                        'usage_deduction' => ['مصرف', 'info'],
                                    ];
                                    $label = $type_labels[$tx['type']] ?? [$tx['type'], 'info'];
                                    ?>
                                    <span class="acr-badge acr-badge-<?php echo esc_attr($label[1]); ?>"><?php echo esc_html($label[0]); ?></span>
                                </td>
                                <td style="font-weight:bold;color:#009595;">
                                    <?php echo ($tx['amount'] > 0 ? '+' : '') . ACR_Wallet::format_amount(abs($tx['amount'])); ?>
                                </td>
                                <td style="font-size:12px;color:#6b7280;">
                                    <?php echo esc_html(mysql2date('Y/m/d H:i', $tx['created_at'])); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- آخرین سرویس‌ها -->
        <div class="acr-table-wrapper">
            <div class="acr-table-header">
                <h3 style="margin:0;">🌐 آخرین سرویس‌های ثبت‌شده</h3>
                <a href="<?php echo admin_url('admin.php?page=acr-customers'); ?>" class="acr-btn acr-btn-secondary acr-btn-sm">مشاهده همه</a>
            </div>
            <?php if (empty($recent_services)): ?>
                <div style="padding:40px;text-align:center;color:#9ca3af;">
                    <p>هنوز سرویسی ثبت نشده است</p>
                </div>
            <?php else: ?>
                <table class="acr-table">
                    <thead>
                        <tr>
                            <th>مشتری</th>
                            <th>دامنه</th>
                            <th>وضعیت</th>
                            <th>تاریخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_services as $srv): 
                            $plan_names = [0 => 'Traffic', 1 => 'Basic', 2 => 'Growth', 3 => 'Professional', 4 => 'Enterprise'];
                            $status_map = [
                                'active' => ['فعال', 'success'],
                                'suspended' => ['معلق', 'warning'],
                                'terminated' => ['حذف شده', 'danger'],
                                'pending' => ['در انتظار', 'info'],
                            ];
                            $status = $status_map[$srv['status']] ?? [$srv['status'], 'info'];
                        ?>
                            <tr>
                                <td><?php echo esc_html($srv['display_name'] ?: 'کاربر #' . $srv['user_id']); ?></td>
                                <td style="direction:ltr;text-align:right;font-family:monospace;font-size:12px;">
                                    <?php echo esc_html($srv['domain']); ?>
                                    <div style="color:#9ca3af;font-size:11px;">
                                        <?php echo esc_html($plan_names[$srv['plan_level']] ?? 'Unknown'); ?>
                                    </div>
                                </td>
                                <td><span class="acr-badge acr-badge-<?php echo esc_attr($status[1]); ?>"><?php echo esc_html($status[0]); ?></span></td>
                                <td style="font-size:12px;color:#6b7280;">
                                    <?php echo esc_html(mysql2date('Y/m/d', $srv['created_at'])); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- راهنمای سریع -->
    <div class="acr-info-box" style="margin-top:24px;">
        <strong>💡 راهنمای سریع:</strong>
        لینک صفحه «خرید سرویس CDN» را در منوی سایتتان قرار دهید تا مشتریان بتوانند خرید کنند.
        Cron Job به‌صورت خودکار هر ساعت مصرف مشتریان را چک کرده و از کیف پولشان کسر می‌کند.
    </div>
</div>