<?php
if (!defined('ABSPATH')) exit;

class ACR_Activator {

    /**
     * فعال‌سازی افزونه
     */
    public static function activate() {
        self::create_tables();
        self::create_pages();
        self::set_default_options();
        self::create_token_file();

        // Redirect به ویزارد بعد از فعال‌سازی
        set_transient('acr_activation_redirect', true, 30);

        // فعال‌سازی Cron
        ACR_Cron::register_schedules();
        ACR_Cron::schedule_events();

        // بروزرسانی نسخه DB
        update_option('acr_db_version', ACR_DB_VERSION);
    }

    /**
     * غیرفعال‌سازی افزونه
     */
    public static function deactivate() {
        ACR_Cron::clear_schedules();
    }

    /**
     * ساخت جداول اختصاصی دیتابیس
     */
    private static function create_tables() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();

        // جدول کیف پول کاربران
        $table_wallet = $wpdb->prefix . 'acr_wallet';
        $sql_wallet = "CREATE TABLE `{$table_wallet}` (
            `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` BIGINT(20) UNSIGNED NOT NULL,
            `balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `currency` VARCHAR(10) NOT NULL DEFAULT 'IRR',
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `user_id` (`user_id`)
        ) {$charset};";

        // جدول تراکنش‌ها
        $table_transactions = $wpdb->prefix . 'acr_transactions';
        $sql_transactions = "CREATE TABLE `{$table_transactions}` (
            `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` BIGINT(20) UNSIGNED NOT NULL,
            `type` VARCHAR(30) NOT NULL COMMENT 'credit|debit|payment_success|payment_failed|usage_deduction|refund',
            `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `balance_after` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `description` TEXT,
            `reference_id` VARCHAR(100) DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `type` (`type`),
            KEY `created_at` (`created_at`)
        ) {$charset};";

        // جدول سرویس‌های فعال
        $table_services = $wpdb->prefix . 'acr_services';
        $sql_services = "CREATE TABLE `{$table_services}` (
            `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` BIGINT(20) UNSIGNED NOT NULL,
            `domain` VARCHAR(255) NOT NULL,
            `plan_level` TINYINT(2) NOT NULL DEFAULT 0 COMMENT '0=Traffic,1=Basic,2=Growth,3=Professional,4=Enterprise',
            `plan_name` VARCHAR(50) DEFAULT NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'active' COMMENT 'active|suspended|terminated|pending',
            `ns_status` TINYINT(1) NOT NULL DEFAULT 0,
            `monthly_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `last_usage_check` DATETIME DEFAULT NULL,
            `last_usage_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `suspended_at` DATETIME DEFAULT NULL,
            `terminated_at` DATETIME DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `domain` (`domain`),
            KEY `user_id` (`user_id`),
            KEY `status` (`status`)
        ) {$charset};";

        // جدول لاگ مصرف
        $table_usage = $wpdb->prefix . 'acr_usage_logs';
        $sql_usage = "CREATE TABLE `{$table_usage}` (
            `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `service_id` BIGINT(20) UNSIGNED NOT NULL,
            `user_id` BIGINT(20) UNSIGNED NOT NULL,
            `domain` VARCHAR(255) NOT NULL,
            `period_start` DATETIME NOT NULL,
            `period_end` DATETIME NOT NULL,
            `traffic_in` BIGINT(20) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'bytes',
            `traffic_out` BIGINT(20) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'bytes',
            `requests_total` BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            `estimated_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `actual_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `service_id` (`service_id`),
            KEY `user_id` (`user_id`),
            KEY `period` (`period_start`, `period_end`)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql_wallet);
        dbDelta($sql_transactions);
        dbDelta($sql_services);
        dbDelta($sql_usage);
    }

    /**
     * ساخت صفحات پیش‌فرض
     */
    private static function create_pages() {
        // صفحه محصولات CDN
        if (!get_option('acr_cdn_page_id')) {
            $cdn_page = wp_insert_post([
                'post_title'   => 'خرید سرویس CDN آروان',
                'post_content' => '[arvan_cdn_products]',
                'post_status'  => 'publish',
                'post_type'    => 'page',
                'post_author'  => 1,
            ]);
            if ($cdn_page && !is_wp_error($cdn_page)) {
                update_option('acr_cdn_page_id', $cdn_page);
            }
        }

        // صفحه پنل کاربری
        if (!get_option('acr_panel_page_id')) {
            $panel_page = wp_insert_post([
                'post_title'   => 'پنل کاربری CDN',
                'post_content' => '[arvan_customer_panel]',
                'post_status'  => 'publish',
                'post_type'    => 'page',
                'post_author'  => 1,
            ]);
            if ($panel_page && !is_wp_error($panel_page)) {
                update_option('acr_panel_page_id', $panel_page);
            }
        }
    }

    /**
     * تنظیمات پیش‌فرض
     */
    private static function set_default_options() {
        if (!get_option('acr_settings')) {
            update_option('acr_settings', [
                'reseller_profit'       => 15,
                'cashback_percent'      => 0,
                'low_balance_threshold' => 50000,
                'notification_email'    => get_option('admin_email'),
            ]);
        }

        if (!get_option('acr_business_info')) {
            update_option('acr_business_info', [
                'site_name'     => '',
                'owner_name'    => '',
                'contact_email' => get_option('admin_email'),
                'contact_phone' => '',
                'about_us'      => '',
                'logo_url'      => '',
                'reseller_profit' => 15,
            ]);
        }
    }

    /**
     * ساخت فایل هش توکن‌ها (اگر وجود نداشته باشد)
     */
    private static function create_token_file() {
        $file_path = ACR_PLUGIN_DIR . 'data/access-tokens-hashed.json';
        if (!file_exists($file_path)) {
            $dir = dirname($file_path);
            if (!is_dir($dir)) {
                wp_mkdir_p($dir);
            }

            // توکن‌های پیش‌فرض (هش شده) - اینها باید توسط ابرآروان جایگزین بشن
            $default_tokens = [
                'hashed_tokens' => [
                    // نمونه: hash('sha256', 'sample-token-123')
                    hash('sha256', 'arvan-reseller-demo-token-2024'),
                    hash('sha256', 'arvan-reseller-test-token-2024'),
                ],
                'description'   => 'این فایل شامل هش Access Tokenهای مجاز است. هر توکن جدید باید به صورت SHA-256 اضافه شود.',
                'created_at'    => current_time('mysql'),
            ];

            file_put_contents($file_path, wp_json_encode($default_tokens, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            // ساخت فایل .htaccess برای جلوگیری از دسترسی مستقیم
            $htaccess = $dir . '/.htaccess';
            if (!file_exists($htaccess)) {
                file_put_contents($htaccess, "Deny from all\n");
            }
        }
    }
}