<?php
if (!defined('ABSPATH')) exit;

global $wpdb;

// صفحه‌بندی
$per_page = 30;
$current_page = max(1, isset($_GET['paged']) ? intval($_GET['paged']) : 1);
$offset = ($current_page - 1) * $per_page;

// فیلترها
$filter_type   = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : '';
$filter_search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';

// ساخت کوئری
$where = ['1=1'];
$params = [];

if ($filter_type) {
    $where[] = 't.type = %s';
    $params[] = $filter_type;
}

if ($filter_search) {
    $where[] = '(u.display_name LIKE %s OR u.user_email LIKE %s OR t.description LIKE %s)';
    $params[] = '%' . $wpdb->esc_like($filter_search) . '%';
    $params[] = '%' . $wpdb->esc_like($filter_search) . '%';
    $params[] = '%' . $wpdb->esc_like($filter_search) . '%';
}

$where_sql = implode(' AND ', $where);

// شمارش کل
$count_query = "SELECT COUNT(*) FROM {$wpdb->prefix}acr_transactions t LEFT JOIN {$wpdb->users} u ON t.user_id = u.ID WHERE {$where_sql}";
$total_items = $params ? (int) $wpdb->get_var($wpdb->prepare($count_query, ...$params)) : (int) $wpdb->get_var($count_query);
$total_pages = max(1, ceil($total_items / $per_page));

// دریافت داده‌ها
$query = "SELECT t.*, u.display_name, u.user_email 
          FROM {$wpdb->prefix}acr_transactions t 
          LEFT JOIN {$wpdb->users} u ON t.user_id = u.ID 
          WHERE {$where_sql} 
          ORDER BY t.created_at DESC 
          LIMIT %d OFFSET %d";
$query_params = array_merge($params, [$per_page, $offset]);
$transactions = $wpdb->get_results($wpdb->prepare($query, ...$query_params), ARRAY_A);

// آمار خلاصه
$stats = $wpdb->get_row("
    SELECT
        COUNT(*) as total_count,
        COALESCE(SUM(CASE WHEN type IN ('credit', 'payment_success') THEN amount ELSE 0 END), 0) as total_income,
        COALESCE(SUM(CASE WHEN type IN ('debit', 'usage_deduction') THEN ABS(amount) ELSE 0 END), 0) as total_expense,
        COUNT(CASE WHEN type = 'payment_failed' THEN 1 END) as failed_count
    FROM {$wpdb->prefix}acr_transactions
", ARRAY_A);
?>

<div class="wrap acr-wrap">
    <div class="acr-header">
        <div>
            <h1>💳 تاریخچه تراکنش‌ها</h1>
            <p style="margin:8px 0 0;opacity:0.9;">تمام پرداخت‌ها، شارژها و کسورات مشتریان</p>
        </div>
        <div class="acr-header-info">
            مجموع: <strong><?php echo number_format_i18n($stats['total_count']); ?></strong> تراکنش
        </div>
    </div>

    <!-- کارت‌های آماری -->
    <div class="acr-cards-grid">
        <div class="acr-card success">
            <p class="acr-card-title">💰 مجموع درآمد</p>
            <p class="acr-card-value" style="font-size:22px;color:#009595;">
                <?php echo ACR_Wallet::format_amount($stats['total_income']); ?>
            </p>
            <p class="acr-card-subtext">شارژهای موفق</p>
        </div>
        <div class="acr-card warning">
            <p class="acr-card-title">📉 مجموع کسورات</p>
            <p class="acr-card-value" style="font-size:22px;color:#009595;">
                <?php echo ACR_Wallet::format_amount($stats['total_expense']); ?>
            </p>
            <p class="acr-card-subtext">مصرف مشتریان</p>
        </div>
        <div class="acr-card danger">
            <p class="acr-card-title">❌ پرداخت‌های ناموفق</p>
            <p class="acr-card-value"><?php echo number_format_i18n($stats['failed_count']); ?></p>
            <p class="acr-card-subtext">مورد</p>
        </div>
    </div>

    <!-- فیلترها -->
    <div class="acr-table-wrapper">
        <div class="acr-table-header">
            <form method="get" style="display:flex;gap:10px;align-items:center;flex:1;">
                <input type="hidden" name="page" value="acr-transactions">
                <input type="search" name="s" value="<?php echo esc_attr($filter_search); ?>"
                    placeholder="🔍 جستجو در نام، ایمیل یا توضیحات..."
                    style="padding:8px 14px;border:1px solid #d1d5db;border-radius:8px;flex:1;max-width:300px;font-family:inherit;">
                <select name="type" style="padding:8px 14px;border:1px solid #d1d5db;border-radius:8px;font-family:inherit;">
                    <option value="">همه انواع</option>
                    <option value="credit" <?php selected($filter_type, 'credit'); ?>>شارژ</option>
                    <option value="debit" <?php selected($filter_type, 'debit'); ?>>کسر</option>
                    <option value="payment_success" <?php selected($filter_type, 'payment_success'); ?>>پرداخت موفق</option>
                    <option value="payment_failed" <?php selected($filter_type, 'payment_failed'); ?>>پرداخت ناموفق</option>
                    <option value="usage_deduction" <?php selected($filter_type, 'usage_deduction'); ?>>کسر مصرف</option>
                </select>
                <button type="submit" class="acr-btn acr-btn-primary acr-btn-sm">اعمال فیلتر</button>
                <?php if ($filter_search || $filter_type): ?>
                    <a href="?page=acr-transactions" class="acr-btn acr-btn-secondary acr-btn-sm">حذف فیلتر</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (empty($transactions)): ?>
            <div style="padding:60px 40px;text-align:center;color:#9ca3af;">
                <div style="font-size:60px;margin-bottom:16px;">💳</div>
                <h3 style="color:#6b7280;">هیچ تراکنشی یافت نشد</h3>
                <p>پس از انجام اولین پرداخت، تراکنش‌ها اینجا نمایش داده می‌شوند.</p>
            </div>
        <?php else: ?>
            <table class="acr-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>کاربر</th>
                        <th>نوع تراکنش</th>
                        <th>مبلغ</th>
                        <th>موجودی بعد</th>
                        <th>توضیحات</th>
                        <th>مرجع</th>
                        <th>تاریخ و ساعت</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $tx):
                        $type_labels = [
                            'credit'          => ['🟢 شارژ', 'success'],
                            'debit'           => ['🔴 کسر', 'warning'],
                            'payment_success' => ['✅ پرداخت موفق', 'success'],
                            'payment_failed'  => ['❌ پرداخت ناموفق', 'danger'],
                            'usage_deduction' => ['📊 کسر مصرف', 'info'],
                            'refund'          => ['💸 برگشت وجه', 'warning'],
                        ];
                        $label = $type_labels[$tx['type']] ?? [$tx['type'], 'info'];
                    ?>
                        <tr>
                            <td><?php echo esc_html($tx['id']); ?></td>
                            <td>
                                <strong><?php echo esc_html($tx['display_name'] ?: 'کاربر #' . $tx['user_id']); ?></strong>
                                <div style="font-size:11px;color:#9ca3af;direction:ltr;text-align:right;">
                                    <?php echo esc_html($tx['user_email']); ?>
                                </div>
                            </td>
                            <td>
                                <span class="acr-badge acr-badge-<?php echo esc_attr($label[1]); ?>"><?php echo esc_html($label[0]); ?></span>
                            </td>
                            <td style="font-weight:bold;color:#009595;">
                                <?php echo (floatval($tx['amount']) > 0 ? '+' : '') . ACR_Wallet::format_amount(abs($tx['amount'])); ?>
                            </td>
                            <td style="color:#6b7280;">
                                <?php echo ACR_Wallet::format_amount($tx['balance_after']); ?>
                            </td>
                            <td style="font-size:12px;max-width:250px;">
                                <?php echo esc_html($tx['description'] ?: '-'); ?>
                            </td>
                            <td style="font-size:11px;color:#9ca3af;direction:ltr;text-align:right;font-family:monospace;">
                                <?php echo esc_html($tx['reference_id'] ?: '-'); ?>
                            </td>
                            <td style="font-size:12px;color:#6b7280;">
                                <?php echo esc_html(mysql2date('Y/m/d', $tx['created_at'])); ?><br>
                                <span style="color:#9ca3af;"><?php echo esc_html(mysql2date('H:i:s', $tx['created_at'])); ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- صفحه‌بندی -->
            <?php if ($total_pages > 1): ?>
                <div style="padding:20px;text-align:center;border-top:1px solid #f3f4f6;">
                    <?php
                    $base_url = add_query_arg(['page' => 'acr-transactions']);
                    if ($filter_type) $base_url = add_query_arg('type', $filter_type, $base_url);
                    if ($filter_search) $base_url = add_query_arg('s', $filter_search, $base_url);

                    echo paginate_links([
                        'base' => add_query_arg('paged', '%#%', $base_url),
                        'format' => '',
                        'prev_text' => '→ قبلی',
                        'next_text' => 'بعدی ←',
                        'total' => $total_pages,
                        'current' => $current_page,
                        'type' => 'plain',
                    ]);
                    ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<style>
.acr-wrap .page-numbers {
    display: inline-block;
    padding: 8px 14px;
    margin: 0 4px;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    color: #4b5563;
    text-decoration: none;
    font-family: 'Yekan', Tahoma, sans-serif;
    font-size: 13px;
}
.acr-wrap .page-numbers.current { background: #009595; color: #fff; border-color: #009595; }
.acr-wrap .page-numbers:hover { background: #f3f4f6; }
</style>