<?php
/**
 * پنل کاربری مشتری - سرویس‌ها، کیف پول، تراکنش‌ها
 */
if (!defined('ABSPATH')) exit;

if (!is_user_logged_in()) {
    echo '<div class="acr-alert">
        برای مشاهده پنل کاربری، لطفاً <a href="' . esc_url(wp_login_url(get_permalink())) . '">وارد شوید</a>.
    </div>';
    return;
}

global $wpdb;
$user = wp_get_current_user();
$user_id = $user->ID;

// اطمینان از وجود کیف پول
ACR_Wallet::ensure_wallet($user_id);

// آمار کاربر
$balance = ACR_Wallet::get_balance($user_id);
$services = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}acr_services WHERE user_id = %d ORDER BY created_at DESC",
    $user_id
), ARRAY_A);

$transactions = ACR_Wallet::get_transactions($user_id, 20);
$total_spent = (float) $wpdb->get_var($wpdb->prepare(
    "SELECT COALESCE(SUM(ABS(amount)), 0) FROM {$wpdb->prefix}acr_transactions 
     WHERE user_id = %d AND type IN ('debit', 'usage_deduction')",
    $user_id
));

$business = get_option('acr_business_info', []);
$site_name = $business['site_name'] ?: get_bloginfo('name');

$cdn_page_url = get_permalink(get_option('acr_cdn_page_id'));
?>

<div class="acr-front-wrapper">

    <!-- هدر پنل -->
    <div class="acr-panel-hero">
        <div class="acr-panel-hero-inner">
            <div>
                <h1>👋 سلام، <?php echo esc_html($user->display_name); ?></h1>
                <p>به پنل کاربری <?php echo esc_html($site_name); ?> خوش آمدید</p>
            </div>
            <div class="acr-panel-balance">
                <div>💰 موجودی کیف پول</div>
                <strong>
                    <?php echo ACR_Wallet::format_amount($balance); ?>
                </strong>
                <?php if ($balance <= 0): ?>
                    <span class="acr-badge acr-badge-danger">⚠️ نیاز به شارژ</span>
                <?php elseif ($balance < 50000): ?>
                    <span class="acr-badge acr-badge-warning">⚠️ موجودی کم</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- کارت‌های خلاصه -->
    <div class="acr-stat-grid">
        <div class="acr-stat-card">
            <div class="acr-stat-label">🌐 سرویس‌های فعال</div>
            <div class="acr-stat-value">
                <?php echo count(array_filter($services, function($s) { return $s['status'] === 'active'; })); ?>
            </div>
        </div>
        <div class="acr-stat-card">
            <div class="acr-stat-label">📊 مجموع سرویس‌ها</div>
            <div class="acr-stat-value">
                <?php echo count($services); ?>
            </div>
        </div>
        <div class="acr-stat-card">
            <div class="acr-stat-label">💸 مجموع مصرف</div>
            <div class="acr-stat-value acr-stat-value-amount">
                <?php echo ACR_Wallet::format_amount($total_spent); ?>
            </div>
        </div>
        <div class="acr-stat-card">
            <div class="acr-stat-label">📅 تعداد تراکنش‌ها</div>
            <div class="acr-stat-value">
                <?php echo ACR_Wallet::count_transactions($user_id); ?>
            </div>
        </div>
    </div>

    <div class="acr-customer-panel">
        <!-- منوی کناری -->
        <div class="acr-customer-sidebar">
            <ul class="acr-customer-menu">
                <li><a class="active" data-section="services">🌐 سرویس‌های من</a></li>
                <li><a data-section="wallet">💰 اعتبار و کیف پول</a></li>
                <li><a data-section="transactions">📊 تاریخچه تراکنش‌ها</a></li>
                <li><a data-section="profile">👤 پروفایل</a></li>
            </ul>
            <div class="acr-sidebar-cta">
                <p>💡 سرویس جدید می‌خواهید؟</p>
                <a href="<?php echo esc_url($cdn_page_url); ?>" class="acr-plan-btn">
                    🛒 خرید سرویس
                </a>
            </div>
        </div>

        <!-- محتوای اصلی -->
        <div class="acr-customer-content">

            <!-- بخش: سرویس‌های من -->
            <div class="acr-panel-section" data-section="services">
                <h2 style="margin:0 0 20px;">🌐 سرویس‌های CDN من</h2>

                <?php if (empty($services)): ?>
                    <div style="text-align:center;padding:60px 20px;background:#f9fafb;border-radius:12px;">
                        <div style="font-size:60px;margin-bottom:16px;">🌐</div>
                        <h3 style="color:#6b7280;">هنوز سرویسی خریداری نکرده‌اید</h3>
                        <p style="color:#9ca3af;margin-bottom:20px;">همین الان اولین سرویس CDN خود را فعال کنید</p>
                        <a href="<?php echo esc_url($cdn_page_url); ?>" class="acr-plan-btn" style="display:inline-block;max-width:200px;">
                            🚀 مشاهده پلن‌ها
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($services as $srv):
                        $plan_names = [0 => 'Traffic (رایگان)', 1 => 'Basic', 2 => 'Growth', 3 => 'Professional', 4 => 'Enterprise'];
                        $status_map = [
                            'active' => ['✅ فعال', 'success'],
                            'suspended' => ['⚠️ معلق', 'warning'],
                            'terminated' => ['❌ حذف شده', 'danger'],
                            'pending' => ['⏳ در انتظار', 'info'],
                        ];
                        $status = $status_map[$srv['status']] ?? [$srv['status'], 'info'];
                    ?>
                        <div class="acr-service-item" style="background:#f9fafb;border-radius:12px;padding:20px;margin-bottom:16px;border-right:4px solid #009595;">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:12px;">
                                <div>
                                    <h3 style="margin:0;font-family:monospace;direction:ltr;text-align:right;font-size:18px;">
                                        🌍 <?php echo esc_html($srv['domain']); ?>
                                    </h3>
                                    <div style="color:#6b7280;font-size:13px;margin-top:4px;">
                                        پلن: <strong><?php echo esc_html($plan_names[$srv['plan_level']] ?? '-'); ?></strong>
                                        <span style="margin:0 8px;">•</span>
                                        ثبت: <?php echo esc_html(mysql2date('Y/m/d', $srv['created_at'])); ?>
                                    </div>
                                </div>
                                <div style="text-align:left;">
                                    <span class="acr-badge acr-badge-<?php echo esc_attr($status[1]); ?>" style="font-size:12px;padding:6px 14px;">
                                        <?php echo esc_html($status[0]); ?>
                                    </span>
                                </div>
                            </div>

                            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;padding:12px;background:#fff;border-radius:8px;margin:12px 0;">
                                <div>
                                    <div style="font-size:11px;color:#9ca3af;">هزینه ماهانه</div>
                                    <strong style="color:#009595;"><?php echo ACR_Wallet::format_amount($srv['monthly_cost']); ?></strong>
                                </div>
                                <div>
                                    <div style="font-size:11px;color:#9ca3af;">آخرین مصرف</div>
                                    <strong style="color:#009595;"><?php echo ACR_Wallet::format_amount($srv['last_usage_cost']); ?></strong>
                                </div>
                                <div>
                                    <div style="font-size:11px;color:#9ca3af;">وضعیت NS</div>
                                    <span class="ns-status-badge acr-badge acr-badge-<?php echo $srv['ns_status'] ? 'success' : 'warning'; ?>" style="font-size:11px;">
                                        <?php echo $srv['ns_status'] ? '✓ فعال' : '⏳ در انتظار'; ?>
                                    </span>
                                </div>
                                <div>
                                    <div style="font-size:11px;color:#9ca3af;">آخرین بررسی</div>
                                    <strong style="font-size:11px;">
                                        <?php echo $srv['last_usage_check'] ? esc_html(mysql2date('Y/m/d H:i', $srv['last_usage_check'])) : '-'; ?>
                                    </strong>
                                </div>
                            </div>

                            <!-- NS Servers -->
                            <div class="acr-ns-box" style="margin:12px 0 0;">
                                <h4 style="margin:0 0 10px;font-size:13px;">🌐 NS Servers شما (باید در پنل دامنه ست شوند):</h4>
                                <div class="acr-ns-item">
                                    <span>ns1.arvancloud.ir</span>
                                    <button class="acr-ns-copy" data-copy="ns1.arvancloud.ir">کپی</button>
                                </div>
                                <div class="acr-ns-item">
                                    <span>ns2.arvancloud.ir</span>
                                    <button class="acr-ns-copy" data-copy="ns2.arvancloud.ir">کپی</button>
                                </div>
                                <div style="text-align:center;margin-top:10px;">
                                    <button class="acr-plan-btn acr-check-ns-btn" data-domain="<?php echo esc_attr($srv['domain']); ?>"
                                        style="max-width:200px;padding:8px 20px;font-size:12px;">
                                        🔄 بررسی وضعیت NS
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- بخش: کیف پول -->
            <div class="acr-panel-section" data-section="wallet" style="display:none;">
                <h2 style="margin:0 0 20px;">💰 کیف پول من</h2>

                <div style="background:#009595;color:#fff;padding:30px;border-radius:16px;text-align:center;margin-bottom:24px;">
                    <div style="font-size:13px;opacity:0.9;">موجودی فعلی</div>
                    <div style="font-size:36px;font-weight:800;margin:10px 0;">
                        <?php echo ACR_Wallet::format_amount($balance); ?>
                    </div>
                    <div style="font-size:12px;opacity:0.8;">
                        آخرین بروزرسانی: <?php echo esc_html(current_time('Y/m/d H:i')); ?>
                    </div>
                </div>

                <div class="acr-wallet-guidance" style="background:#f1fafb;border-radius:12px;padding:24px;">
                    <h3 style="margin:0 0 10px;">اعتبار شما برای خرید آماده است</h3>
                    <p style="color:#667085;font-size:13px;margin:0 0 16px;">
                        برای افزایش اعتبار، یک سرویس از صفحه خرید انتخاب کنید. در زمان پرداخت می‌توانید از موجودی کیف پول استفاده کنید.
                    </p>
                    <a href="<?php echo esc_url($cdn_page_url); ?>" class="acr-plan-btn" style="display:inline-block;max-width:220px;">
                        🛒 مشاهده و خرید سرویس
                    </a>
                </div>
            </div>

            <!-- بخش: تراکنش‌ها -->
            <div class="acr-panel-section" data-section="transactions" style="display:none;">
                <h2 style="margin:0 0 20px;">📊 تاریخچه تراکنش‌ها</h2>

                <?php if (empty($transactions)): ?>
                    <div style="text-align:center;padding:40px;background:#f9fafb;border-radius:12px;color:#9ca3af;">
                        <div style="font-size:48px;margin-bottom:12px;">📊</div>
                        <p>هنوز تراکنشی ثبت نشده است</p>
                    </div>
                <?php else: ?>
                    <div style="background:#fff;border-radius:12px;overflow:hidden;border:1px solid #f3f4f6;">
                        <table style="width:100%;border-collapse:collapse;">
                            <thead style="background:#f9fafb;">
                                <tr>
                                    <th style="padding:12px;text-align:right;font-size:12px;color:#6b7280;border-bottom:1px solid #e5e7eb;">نوع</th>
                                    <th style="padding:12px;text-align:right;font-size:12px;color:#6b7280;border-bottom:1px solid #e5e7eb;">مبلغ</th>
                                    <th style="padding:12px;text-align:right;font-size:12px;color:#6b7280;border-bottom:1px solid #e5e7eb;">توضیحات</th>
                                    <th style="padding:12px;text-align:right;font-size:12px;color:#6b7280;border-bottom:1px solid #e5e7eb;">تاریخ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $tx):
                                    $type_labels = [
                                        'credit'          => ['🟢 شارژ', 'success'],
                                        'debit'           => ['🔴 کسر', 'warning'],
                                        'payment_success' => ['✅ پرداخت', 'success'],
                                        'payment_failed'  => ['❌ ناموفق', 'danger'],
                                        'usage_deduction' => ['📊 مصرف', 'info'],
                                    ];
                                    $label = $type_labels[$tx['type']] ?? [$tx['type'], 'info'];
                                ?>
                                    <tr style="border-bottom:1px solid #f3f4f6;">
                                        <td style="padding:12px;">
                                            <span class="acr-badge acr-badge-<?php echo esc_attr($label[1]); ?>" style="font-size:11px;">
                                                <?php echo esc_html($label[0]); ?>
                                            </span>
                                        </td>
                                        <td style="padding:12px;font-weight:bold;color:#009595;">
                                            <?php echo (floatval($tx['amount']) > 0 ? '+' : '') . ACR_Wallet::format_amount(abs($tx['amount'])); ?>
                                        </td>
                                        <td style="padding:12px;font-size:13px;color:#4b5563;">
                                            <?php echo esc_html($tx['description'] ?: '-'); ?>
                                        </td>
                                        <td style="padding:12px;font-size:11px;color:#9ca3af;">
                                            <?php echo esc_html(mysql2date('Y/m/d H:i', $tx['created_at'])); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- بخش: پروفایل -->
            <div class="acr-panel-section" data-section="profile" style="display:none;">
                <h2 style="margin:0 0 20px;">👤 اطلاعات پروفایل</h2>

                <div style="background:#f9fafb;padding:20px;border-radius:12px;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                        <div>
                            <label style="font-size:12px;color:#6b7280;">نام کاربری</label>
                            <div style="padding:10px;background:#fff;border-radius:8px;margin-top:6px;">
                                <?php echo esc_html($user->user_login); ?>
                            </div>
                        </div>
                        <div>
                            <label style="font-size:12px;color:#6b7280;">نام نمایشی</label>
                            <div style="padding:10px;background:#fff;border-radius:8px;margin-top:6px;">
                                <?php echo esc_html($user->display_name); ?>
                            </div>
                        </div>
                        <div>
                            <label style="font-size:12px;color:#6b7280;">ایمیل</label>
                            <div style="padding:10px;background:#fff;border-radius:8px;margin-top:6px;direction:ltr;">
                                <?php echo esc_html($user->user_email); ?>
                            </div>
                        </div>
                        <div>
                            <label style="font-size:12px;color:#6b7280;">تاریخ عضویت</label>
                            <div style="padding:10px;background:#fff;border-radius:8px;margin-top:6px;">
                                <?php echo esc_html(mysql2date('Y/m/d', $user->user_registered)); ?>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top:20px;text-align:center;">
                        <a href="<?php echo esc_url(get_edit_profile_url()); ?>" class="acr-plan-btn" style="display:inline-block;max-width:200px;">
                            ✏️ ویرایش پروفایل
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

