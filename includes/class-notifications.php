<?php
if (!defined('ABSPATH')) exit;

class ACR_Notifications {

    /**
     * ارسال ایمیل هشدار کمبود موجودی
     */
    public static function send_low_balance_email($user_id, $balance) {
        $user = get_userdata($user_id);
        if (!$user) return false;

        // جلوگیری از ارسال تکراری (هر ۶ ساعت یکبار)
        $last_sent = get_user_meta($user_id, 'acr_last_low_balance_email', true);
        if ($last_sent && (time() - $last_sent) < 21600) {
            return false;
        }

        $business = get_option('acr_business_info', []);
        $site_name = $business['site_name'] ?: get_bloginfo('name');

        $subject = "⚠️ هشدار: موجودی کیف پول شما در {$site_name} رو به اتمام است";

        $message = self::get_email_template('low-balance', [
            'user_name'  => $user->display_name,
            'balance'    => ACR_Wallet::format_amount($balance),
            'site_name'  => $site_name,
            'login_url'  => wp_login_url(),
        ]);

        $sent = wp_mail($user->user_email, $subject, $message, self::get_headers());

        if ($sent) {
            update_user_meta($user_id, 'acr_last_low_balance_email', time());
        }

        return $sent;
    }

    /**
     * ارسال ایمیل قطع سرویس (Suspend)
     */
    public static function send_suspension_email($user_id, $domain) {
        $user = get_userdata($user_id);
        if (!$user) return false;

        $business = get_option('acr_business_info', []);
        $site_name = $business['site_name'] ?: get_bloginfo('name');

        $subject = "🔴 سرویس CDN شما برای {$domain} موقتاً قطع شد";

        $message = self::get_email_template('suspension', [
            'user_name'  => $user->display_name,
            'domain'     => $domain,
            'site_name'  => $site_name,
            'login_url'  => wp_login_url(),
        ]);

        $sent = wp_mail($user->user_email, $subject, $message, self::get_headers());

        if ($sent) {
            update_user_meta($user_id, 'acr_last_suspend_email_' . md5($domain), time());
        }

        return $sent;
    }

    /**
     * ارسال ایمیل حذف سرویس (Terminate)
     */
    public static function send_termination_email($user_id, $domain) {
        $user = get_userdata($user_id);
        if (!$user) return false;

        $business = get_option('acr_business_info', []);
        $site_name = $business['site_name'] ?: get_bloginfo('name');

        $subject = "❌ سرویس CDN شما برای {$domain} حذف شد";

        $message = self::get_email_template('termination', [
            'user_name'  => $user->display_name,
            'domain'     => $domain,
            'site_name'  => $site_name,
            'login_url'  => wp_login_url(),
        ]);

        return wp_mail($user->user_email, $subject, $message, self::get_headers());
    }

    /**
     * ارسال ایمیل فعال‌سازی سرویس
     */
    public static function send_activation_email($user_id, $domain, $ns_keys = []) {
        $user = get_userdata($user_id);
        if (!$user) return false;

        $business = get_option('acr_business_info', []);
        $site_name = $business['site_name'] ?: get_bloginfo('name');

        $subject = "✅ سرویس CDN شما برای {$domain} فعال شد";

        $ns_list = implode("\n", $ns_keys);

        $message = self::get_email_template('activation', [
            'user_name'  => $user->display_name,
            'domain'     => $domain,
            'ns_keys'    => $ns_list,
            'site_name'  => $site_name,
            'login_url'  => wp_login_url(),
        ]);

        return wp_mail($user->user_email, $subject, $message, self::get_headers());
    }

    /**
     * هدرهای ایمیل
     */
    private static function get_headers() {
        $business = get_option('acr_business_info', []);
        $from_email = $business['contact_email'] ?: get_option('admin_email');
        $from_name  = $business['site_name'] ?: get_bloginfo('name');

        return [
            'Content-Type: text/html; charset=UTF-8',
            "From: {$from_name} <{$from_email}>",
        ];
    }

    /**
     * دریافت قالب ایمیل
     */
    private static function get_email_template($type, $vars = []) {
        $template_file = ACR_PLUGIN_DIR . "templates/email-{$type}.php";

        if (file_exists($template_file)) {
            extract($vars);
            ob_start();
            include $template_file;
            return ob_get_clean();
        }

        // Fallback: قالب ساده
        return self::get_fallback_template($type, $vars);
    }

    /**
     * قالب Fallback ایمیل
     */
    private static function get_fallback_template($type, $vars) {
        $site_name = $vars['site_name'] ?? get_bloginfo('name');
        $user_name = $vars['user_name'] ?? 'کاربر گرامی';

        $html = '<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head><meta charset="UTF-8"></head>
<body style="font-family:Tahoma,Arial,sans-serif;background:#f5f5f5;padding:20px;direction:rtl;">
<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,0.1);">
    <div style="background:#009595;padding:30px;text-align:center;">
        <h1 style="color:#fff;margin:0;font-size:24px;">' . esc_html($site_name) . '</h1>
    </div>
    <div style="padding:30px;">';

        switch ($type) {
            case 'low-balance':
                $html .= '<h2 style="color:#009595;">⚠️ هشدار کمبود موجودی</h2>
                <p>سلام ' . esc_html($user_name) . ' عزیز،</p>
                <p>موجودی کیف پول شما به <strong style="color:#009595;">' . esc_html($vars['balance'] ?? '0') . '</strong> رسیده است.</p>
                <p>لطفاً هرچه سریع‌تر نسبت به شارژ حساب خود اقدام کنید تا سرویس‌هایتان قطع نشود.</p>';
                break;

            case 'suspension':
                $html .= '<h2 style="color:#009595;">🔴 سرویس معلق شد</h2>
                <p>سلام ' . esc_html($user_name) . ' عزیز،</p>
                <p>سرویس CDN دامنه <strong>' . esc_html($vars['domain'] ?? '') . '</strong> به دلیل اتمام موجودی موقتاً قطع شد.</p>
                <p>برای فعال‌سازی مجدد، لطفاً حساب خود را شارژ کنید.</p>
                <p style="color:#6b7280;font-size:13px;">طبق شرایط آروان‌کلاد، پس از ۲ هفته DNS غیرفعال و پس از ۱ ماه داده‌ها پاک خواهند شد.</p>';
                break;

            case 'termination':
                $html .= '<h2 style="color:#009595;">❌ سرویس حذف شد</h2>
                <p>سلام ' . esc_html($user_name) . ' عزیز،</p>
                <p>متأسفانه سرویس CDN دامنه <strong>' . esc_html($vars['domain'] ?? '') . '</strong> به دلیل عدم شارژ حساب به‌طور کامل حذف شد.</p>
                <p>در صورت نیاز به راه‌اندازی مجدد، لطفاً از پنل کاربری اقدام کنید.</p>';
                break;

            case 'activation':
                $html .= '<h2 style="color:#009595;">✅ سرویس فعال شد</h2>
                <p>سلام ' . esc_html($user_name) . ' عزیز،</p>
                <p>سرویس CDN دامنه <strong>' . esc_html($vars['domain'] ?? '') . '</strong> با موفقیت فعال شد.</p>
                <p>لطفاً NS های زیر را روی دامنه خود تنظیم کنید:</p>
                <pre style="background:#f3f4f6;padding:15px;border-radius:8px;direction:ltr;text-align:left;">' . esc_html($vars['ns_keys'] ?? '') . '</pre>';
                break;
        }

        $html .= '<div style="margin-top:30px;text-align:center;">
            <a href="' . esc_url($vars['login_url'] ?? '#') . '" style="display:inline-block;background:#009595;color:#fff;padding:12px 30px;border-radius:8px;text-decoration:none;font-weight:bold;">ورود به پنل کاربری</a>
        </div>
    </div>
    <div style="background:#f9fafb;padding:20px;text-align:center;color:#9ca3af;font-size:12px;">
        <p>این ایمیل به‌صورت خودکار ارسال شده است. لطفاً به آن پاسخ ندهید.</p>
        <p>© ' . esc_html($site_name) . '</p>
    </div>
</div>
</body>
</html>';

        return $html;
    }
}