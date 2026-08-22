<?php
if (!defined('ABSPATH')) exit;

class ACR_Cron {

    /**
     * ثبت زمان‌بندی‌های سفارشی
     */
    public static function register_schedules() {
        add_filter('cron_schedules', [__CLASS__, 'add_custom_schedules']);
    }

    /**
     * افزودن زمان‌بندی‌های سفارشی
     */
    public static function add_custom_schedules($schedules) {
        $schedules['acr_hourly'] = [
            'interval' => 3600,
            'display'  => 'هر یک ساعت (آروان CDN)',
        ];

        $schedules['acr_weekly'] = [
            'interval' => 604800, // 7 روز
            'display'  => 'هفتگی (آروان CDN)',
        ];

        return $schedules;
    }

    /**
     * زمان‌بندی رویدادها
     */
    public static function schedule_events() {
        if (!wp_next_scheduled('acr_hourly_usage_check')) {
            wp_schedule_event(time(), 'acr_hourly', 'acr_hourly_usage_check');
        }

        if (!wp_next_scheduled('acr_weekly_pricing_update')) {
            wp_schedule_event(time(), 'acr_weekly', 'acr_weekly_pricing_update');
        }
    }

    /**
     * پاکسازی زمان‌بندی‌ها
     */
    public static function clear_schedules() {
        wp_clear_scheduled_hook('acr_hourly_usage_check');
        wp_clear_scheduled_hook('acr_weekly_pricing_update');
    }

    /**
     * اجرای بررسی مصرف ساعتی
     */
    public static function run_usage_check() {
        global $wpdb;
        $services_table = $wpdb->prefix . 'acr_services';

        // دریافت تمام سرویس‌های فعال
        $services = $wpdb->get_results(
            "SELECT * FROM `{$services_table}` WHERE status = 'active'",
            ARRAY_A
        );

        if (empty($services)) return;

        $api_key = ACR_Auth::decrypt(get_option('acr_api_key', ''));
        if (empty($api_key)) return;

        $api = new ACR_API_Arvan($api_key);
        $scraper = new ACR_Scraper();

        foreach ($services as $service) {
            $user_id = $service['user_id'];
            $domain  = $service['domain'];
            $service_id = $service['id'];

            // ۱. دریافت مصرف از API آروان
            $usage = $api->get_usage($domain);

            if (!$usage['success']) {
                self::log_error("خطا در دریافت مصرف دامنه {$domain}: {$usage['message']}");
                continue;
            }

            $estimated_cost = floatval($usage['estimated_cost'] ?? 0);

            // ۲. اعمال سود ریسلر
            $final_cost = $scraper->calculate_price($estimated_cost);

            // ۳. محاسبه اختلاف از آخرین چک
            $last_cost = floatval($service['last_usage_cost'] ?? 0);
            $diff_cost = max(0, $final_cost - $last_cost);

            if ($diff_cost > 0) {
                // ۴. کسر از کیف پول مجازی کاربر
                $deducted = ACR_Wallet::deduct_balance(
                    $user_id,
                    $diff_cost,
                    "مصرف CDN دامنه {$domain}",
                    "usage-{$service_id}-" . time()
                );

                if ($deducted) {
                    // ۵. ثبت لاگ مصرف
                    $wpdb->insert($wpdb->prefix . 'acr_usage_logs', [
                        'service_id'     => $service_id,
                        'user_id'        => $user_id,
                        'domain'         => $domain,
                        'period_start'   => $service['last_usage_check'] ?: date('Y-m-d H:i:s', strtotime('-1 hour')),
                        'period_end'     => current_time('mysql'),
                        'estimated_cost' => $estimated_cost,
                        'actual_cost'    => $diff_cost,
                    ]);

                    // ۶. بروزرسانی last_usage_cost
                    $wpdb->update($services_table, [
                        'last_usage_cost'  => $final_cost,
                        'last_usage_check' => current_time('mysql'),
                    ], ['id' => $service_id]);
                }
            }

            // ۷. بررسی آستانه موجودی و اعمال محدودیت
            $threshold_status = ACR_Wallet::check_threshold($user_id);

            if ($threshold_status === 'zero') {
                self::handle_zero_balance($service, $api);
            } elseif ($threshold_status === 'low') {
                ACR_Notifications::send_low_balance_email($user_id, ACR_Wallet::get_balance($user_id));
            }
        }
    }

    /**
     * مدیریت صفر شدن موجودی
     */
    private static function handle_zero_balance($service, $api) {
        global $wpdb;
        $services_table = $wpdb->prefix . 'acr_services';
        $domain = $service['domain'];

        // بررسی زمان صفر شدن
        $suspended_at = $service['suspended_at'];

        if (!$suspended_at) {
            // اولین بار: قطع فوری دسترسی به پنل (طبق مستندات آروان)
            $api->hold_domain($domain);

            $wpdb->update($services_table, [
                'status'       => 'suspended',
                'suspended_at' => current_time('mysql'),
            ], ['id' => $service['id']]);

            ACR_Notifications::send_suspension_email($service['user_id'], $domain);
            self::log_error("سرویس {$domain} به دلیل صفر شدن موجودی معلق شد");

        } else {
            $hours_since_suspend = (time() - strtotime($suspended_at)) / 3600;

            // بعد از ۲ ساعت: قطع شبکه (شبیه‌سازی)
            if ($hours_since_suspend >= 2 && $hours_since_suspend < 48) {
                // در CDN: محدودیت تنظیمات + خاموش شدن نماد ابر بعد از ۲۴ ساعت
                // این توسط خود آروان انجام میشه، ما فقط لاگ می‌کنیم
                self::log_error("۲ ساعت از تعلیق {$domain} گذشت - شبکه در حال قطع");
            }

            // بعد از ۲ هفته: قطع DNS (طبق مستندات CDN)
            if ($hours_since_suspend >= 336) { // 14 روز
                self::log_error("۲ هفته از تعلیق {$domain} گذشت - DNS غیرفعال");
                ACR_Notifications::send_termination_email($service['user_id'], $domain);
            }

            // بعد از ۱ ماه: پاک‌سازی کامل
            if ($hours_since_suspend >= 720) { // 30 روز
                $wpdb->update($services_table, [
                    'status'        => 'terminated',
                    'terminated_at' => current_time('mysql'),
                ], ['id' => $service['id']]);

                self::log_error("سرویس {$domain} به دلیل عدم شارژ حذف شد");
            }
        }
    }

    /**
     * اجرای بروزرسانی هفتگی قیمت‌ها
     */
    public static function run_pricing_update() {
        $scraper = new ACR_Scraper();
        $result = $scraper->update_pricing();

        if ($result['success']) {
            self::log_error("قیمت‌ها با موفقیت بروزرسانی شد - " . current_time('mysql'));
        } else {
            self::log_error("خطا در بروزرسانی قیمت‌ها: {$result['message']}");
        }
    }

    /**
     * لاگ خطاها
     */
    private static function log_error($message) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log("[ACR Cron] {$message}");
        }

        // ذخیره لاگ در option (آخرین ۱۰۰ مورد)
        $logs = get_option('acr_cron_logs', []);
        $logs[] = [
            'time'    => current_time('mysql'),
            'message' => $message,
        ];

        // فقط ۱۰۰ تای آخر
        if (count($logs) > 100) {
            $logs = array_slice($logs, -100);
        }

        update_option('acr_cron_logs', $logs);
    }
}