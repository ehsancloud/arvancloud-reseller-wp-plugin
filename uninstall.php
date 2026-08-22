<?php
/**
 * پاکسازی کامل داده‌ها هنگام حذف افزونه
 */

// اجازه اجرا فقط از طرف وردپرس هنگام Uninstall
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

// حذف جداول اختصاصی
$tables = [
    $wpdb->prefix . 'acr_wallet',
    $wpdb->prefix . 'acr_transactions',
    $wpdb->prefix . 'acr_services',
    $wpdb->prefix . 'acr_usage_logs',
];

foreach ($tables as $table) {
    $wpdb->query("DROP TABLE IF EXISTS `{$table}`");
}

// حذف تمام Option ها
$options = [
    'acr_setup_completed',
    'acr_api_key',
    'acr_access_token',
    'acr_business_info',
    'acr_settings',
    'acr_cdn_page_id',
    'acr_panel_page_id',
    'acr_pricing_cache',
    'acr_pricing_last_update',
    'acr_db_version',
];

foreach ($options as $option) {
    delete_option($option);
}

// حذف Cron Jobs
wp_clear_scheduled_hook('acr_hourly_usage_check');
wp_clear_scheduled_hook('acr_weekly_pricing_update');

// حذف Transient ها
delete_transient('acr_activation_redirect');
delete_transient('acr_pricing_data');

// حذف صفحات ساخته شده (اختیاری - بهتره کاربر تصمیم بگیره)
// wp_delete_post(get_option('acr_cdn_page_id'), true);
// wp_delete_post(get_option('acr_panel_page_id'), true);