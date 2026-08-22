<?php
if (!defined('ABSPATH')) exit;

global $wpdb;

// دریافت لیست مشتریان با اطلاعات کامل
$customers = $wpdb->get_results("
    SELECT
        u.ID as user_id,
        u.display_name,
        u.user_email,
        u.user_registered,
        COALESCE(w.balance, 0) as wallet_balance,
        (SELECT COUNT(*) FROM {$wpdb->prefix}acr_services WHERE user_id = u.ID) as total_services,
        (SELECT COUNT(*) FROM {$wpdb->prefix}acr_services WHERE user_id = u.ID AND status = 'active') as active_services,
        (SELECT COALESCE(SUM(amount), 0) FROM {$wpdb->prefix}acr_transactions WHERE user_id = u.ID AND type IN ('credit', 'payment_success')) as total_paid
    FROM {$wpdb->users} u
    INNER JOIN {$wpdb->prefix}acr_services s ON u.ID = s.user_id
    LEFT JOIN {$wpdb->prefix}acr_wallet w ON u.ID = w.user_id
    GROUP BY u.ID
    ORDER BY u.user_registered DESC
", ARRAY_A);

$total_customers = count($customers);
?>

<div class="wrap acr-wrap">
    <div class="acr-header">
        <div>
            <h1>👥 مدیریت مشتریان</h1>
            <p style="margin:8px 0 0;opacity:0.9;">لیست کامل مشتریان و سرویس‌های خریداری‌شده</p>
        </div>
        <div class="acr-header-info">
            مجموع: <strong><?php echo number_format_i18n($total_customers); ?></strong> مشتری
        </div>
    </div>

    <?php if (empty($customers)): ?>
        <div class="acr-table-wrapper">
            <div style="padding:60px 40px;text-align:center;color:#9ca3af;">
                <div style="font-size:60px;margin-bottom:16px;">👥</div>
                <h3 style="color:#6b7280;">هنوز مشتری‌ای ثبت نشده است</h3>
                <p>مشتریان پس از خرید اولین سرویس CDN، در این لیست نمایش داده می‌شوند.</p>
                <a href="<?php echo esc_url(get_permalink(get_option('acr_cdn_page_id'))); ?>" target="_blank" class="acr-btn acr-btn-primary" style="margin-top:16px;">
                    مشاهده صفحه فروش
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="acr-table-wrapper">
            <div class="acr-table-header">
                <h3 style="margin:0;">لیست مشتریان</h3>
                <input type="search" placeholder="🔍 جستجو..." class="acr-customer-search" style="padding:8px 14px;border:1px solid #d1d5db;border-radius:8px;font-family:inherit;">
            </div>
            <table class="acr-table" id="acr-customers-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>نام مشتری</th>
                        <th>ایمیل</th>
                        <th>موجودی کیف پول</th>
                        <th>سرویس‌های فعال</th>
                        <th>مجموع پرداختی</th>
                        <th>تاریخ عضویت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $i => $customer): 
                        $wallet_status = 'success';
                        $balance = floatval($customer['wallet_balance']);
                        if ($balance <= 0) $wallet_status = 'danger';
                        elseif ($balance < 50000) $wallet_status = 'warning';
                    ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td>
                                <strong><?php echo esc_html($customer['display_name']); ?></strong>
                                <div style="color:#9ca3af;font-size:11px;">ID: <?php echo esc_html($customer['user_id']); ?></div>
                            </td>
                            <td style="direction:ltr;text-align:right;font-size:13px;"><?php echo esc_html($customer['user_email']); ?></td>
                            <td>
                                <span class="acr-badge acr-badge-<?php echo esc_attr($wallet_status); ?>">
                                    <?php echo ACR_Wallet::format_amount($balance); ?>
                                </span>
                            </td>
                            <td style="text-align:center;">
                                <strong style="color:#009595;"><?php echo number_format_i18n($customer['active_services']); ?></strong>
                                <span style="color:#9ca3af;font-size:11px;"> / <?php echo number_format_i18n($customer['total_services']); ?></span>
                            </td>
                            <td style="font-weight:bold;color:#009595;">
                                <?php echo ACR_Wallet::format_amount($customer['total_paid']); ?>
                            </td>
                            <td style="font-size:12px;color:#6b7280;">
                                <?php echo esc_html(mysql2date('Y/m/d', $customer['user_registered'])); ?>
                            </td>
                            <td>
                                <button class="acr-btn acr-btn-secondary acr-btn-sm acr-view-customer" data-id="<?php echo esc_attr($customer['user_id']); ?>">
                                    👁️ جزئیات
                                </button>
                            </td>
                        </tr>
                        <!-- ردیف جزئیات (مخفی) -->
                        <tr class="acr-customer-details" data-user="<?php echo esc_attr($customer['user_id']); ?>" style="display:none;">
                            <td colspan="8" style="background:#f9fafb;padding:20px;">
                                <?php
                                $services = $wpdb->get_results($wpdb->prepare(
                                    "SELECT * FROM {$wpdb->prefix}acr_services WHERE user_id = %d ORDER BY created_at DESC",
                                    $customer['user_id']
                                ), ARRAY_A);
                                ?>
                                <h4 style="margin:0 0 12px;">🌐 سرویس‌های این مشتری</h4>
                                <?php if (empty($services)): ?>
                                    <p style="color:#9ca3af;">سرویسی ثبت نشده</p>
                                <?php else: ?>
                                    <table style="width:100%;background:#fff;border-radius:8px;overflow:hidden;">
                                        <thead>
                                            <tr style="background:#fff;">
                                                <th style="padding:10px;text-align:right;border-bottom:1px solid #e5e7eb;font-size:12px;">دامنه</th>
                                                <th style="padding:10px;text-align:right;border-bottom:1px solid #e5e7eb;font-size:12px;">پلن</th>
                                                <th style="padding:10px;text-align:right;border-bottom:1px solid #e5e7eb;font-size:12px;">وضعیت</th>
                                                <th style="padding:10px;text-align:right;border-bottom:1px solid #e5e7eb;font-size:12px;">هزینه ماهانه</th>
                                                <th style="padding:10px;text-align:right;border-bottom:1px solid #e5e7eb;font-size:12px;">آخرین مصرف</th>
                                                <th style="padding:10px;text-align:right;border-bottom:1px solid #e5e7eb;font-size:12px;">تاریخ ثبت</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($services as $srv):
                                                $plan_names = [0 => 'Traffic (رایگان)', 1 => 'Basic', 2 => 'Growth', 3 => 'Professional', 4 => 'Enterprise'];
                                                $status_map = [
                                                    'active' => ['فعال', 'success'],
                                                    'suspended' => ['معلق', 'warning'],
                                                    'terminated' => ['حذف شده', 'danger'],
                                                    'pending' => ['در انتظار', 'info'],
                                                ];
                                                $status = $status_map[$srv['status']] ?? [$srv['status'], 'info'];
                                            ?>
                                                <tr>
                                                    <td style="padding:10px;direction:ltr;text-align:right;font-family:monospace;font-size:12px;">
                                                        <?php echo esc_html($srv['domain']); ?>
                                                    </td>
                                                    <td style="padding:10px;font-size:12px;"><?php echo esc_html($plan_names[$srv['plan_level']] ?? '-'); ?></td>
                                                    <td style="padding:10px;">
                                                        <span class="acr-badge acr-badge-<?php echo esc_attr($status[1]); ?>"><?php echo esc_html($status[0]); ?></span>
                                                    </td>
                                                    <td style="padding:10px;font-size:12px;color:#009595;font-weight:bold;">
                                                        <?php echo ACR_Wallet::format_amount($srv['monthly_cost']); ?>
                                                    </td>
                                                    <td style="padding:10px;font-size:12px;">
                                                        <?php echo ACR_Wallet::format_amount($srv['last_usage_cost']); ?>
                                                    </td>
                                                    <td style="padding:10px;font-size:11px;color:#6b7280;">
                                                        <?php echo esc_html(mysql2date('Y/m/d H:i', $srv['created_at'])); ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
jQuery(document).ready(function($) {
    // نمایش/مخفی کردن جزئیات مشتری
    $('.acr-view-customer').on('click', function() {
        var userId = $(this).data('id');
        var $row = $('.acr-customer-details[data-user="' + userId + '"]');
        $row.toggle();
        $(this).text($row.is(':visible') ? '🔼 بستن' : '👁️ جزئیات');
    });

    // جستجو
    $('.acr-customer-search').on('keyup', function() {
        var search = $(this).val().toLowerCase();
        $('#acr-customers-table tbody tr:not(.acr-customer-details)').each(function() {
            var text = $(this).text().toLowerCase();
            $(this).toggle(text.indexOf(search) !== -1);
        });
    });
});
</script>