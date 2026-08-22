<?php
/**
 * Plugin Name: Arvan CDN Reseller
 * Plugin URI: https://github.com/arvan-cdn-reseller
 * Description: افزونه ریسلری محصولات CDN آروان‌کلاد - فروش سرویس‌های شبکه توزیع محتوا از طریق سایت شما
 * Version: 1.0.0
 * Author: Bushido team
 * Author URI: https://voinnovation.ir
 * License: GPL v2 or later
 * Text Domain: arvan-cdn-reseller
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}

// ==================== تعریف ثابت‌ها ====================
define('ACR_VERSION', '1.0.0');
define('ACR_PLUGIN_FILE', __FILE__);
define('ACR_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ACR_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ACR_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('ACR_API_BASE_URL', 'https://napi.arvancloud.ir/cdn/4.0');
define('ACR_PRICING_URL', 'https://www.arvancloud.ir/fa/pricing/all');
define('ACR_DB_VERSION', '1.0.0');

// ==================== بارگذاری فایل‌های کلاس ====================
require_once ACR_PLUGIN_DIR . 'includes/class-activator.php';
require_once ACR_PLUGIN_DIR . 'includes/class-api-arvan.php';
require_once ACR_PLUGIN_DIR . 'includes/class-wallet.php';
require_once ACR_PLUGIN_DIR . 'includes/class-scraper.php';
require_once ACR_PLUGIN_DIR . 'includes/class-cron.php';
require_once ACR_PLUGIN_DIR . 'includes/class-auth.php';
require_once ACR_PLUGIN_DIR . 'includes/class-notifications.php';

// ==================== کلاس اصلی افزونه ====================
final class Arvan_CDN_Reseller {

    private static $instance = null;

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->register_hooks();
    }

    private function register_hooks() {
        // فعال‌سازی و غیرفعال‌سازی
        register_activation_hook(ACR_PLUGIN_FILE, ['ACR_Activator', 'activate']);
        register_deactivation_hook(ACR_PLUGIN_FILE, ['ACR_Activator', 'deactivate']);

        // بارگذاری متن‌ها
        add_action('plugins_loaded', [$this, 'load_textdomain']);

        // منوی ادمین
        add_action('admin_menu', [$this, 'register_admin_menu']);

        // ثبت اسکریپت و استایل
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_front_assets']);
            add_action('login_enqueue_scripts', [$this, 'enqueue_login_assets']);

        // AJAX Handlerها
        $this->register_ajax_handlers();

        // Cron
        add_action('init', ['ACR_Cron', 'register_schedules']);
        add_action('acr_hourly_usage_check', ['ACR_Cron', 'run_usage_check']);
        add_action('acr_weekly_pricing_update', ['ACR_Cron', 'run_pricing_update']);

        // Shortcode ها
        add_shortcode('arvan_cdn_products', [$this, 'shortcode_cdn_products']);
        add_shortcode('arvan_customer_panel', [$this, 'shortcode_customer_panel']);

        // Redirect به Wizard بعد از فعال‌سازی
        add_action('admin_init', [$this, 'maybe_redirect_to_wizard']);

        // لینک تنظیمات در صفحه افزونه‌ها
        add_filter('plugin_action_links_' . ACR_PLUGIN_BASENAME, [$this, 'add_settings_link']);
    }

    public function load_textdomain() {
        load_plugin_textdomain('arvan-cdn-reseller', false, dirname(ACR_PLUGIN_BASENAME) . '/languages');
    }

    public function register_admin_menu() {
        $setup_completed = get_option('acr_setup_completed', false);

        // منوی اصلی
        add_menu_page(
            'آروان CDN ریسلر',
            'آروان CDN',
            'manage_options',
            'acr-dashboard',
            [$this, 'render_dashboard_page'],
            'dashicons-cloud',
            30
        );

        if (!$setup_completed) {
            // فقط ویزارد نصب
            add_submenu_page(
                'acr-dashboard',
                'راه‌اندازی افزونه',
                'راه‌اندازی',
                'manage_options',
                'acr-dashboard',
                [$this, 'render_setup_wizard']
            );
        } else {
            // منوهای کامل
            add_submenu_page('acr-dashboard', 'داشبورد', 'داشبورد', 'manage_options', 'acr-dashboard', [$this, 'render_dashboard_page']);
            add_submenu_page('acr-dashboard', 'مشتریان', 'مشتریان', 'manage_options', 'acr-customers', [$this, 'render_customers_page']);
            add_submenu_page('acr-dashboard', 'تراکنش‌ها', 'تراکنش‌ها', 'manage_options', 'acr-transactions', [$this, 'render_transactions_page']);
            add_submenu_page('acr-dashboard', 'تنظیمات', 'تنظیمات', 'manage_options', 'acr-settings', [$this, 'render_settings_page']);
        }
    }

    public function render_setup_wizard() {
        require_once ACR_PLUGIN_DIR . 'admin/page-setup-wizard.php';
    }

    public function render_dashboard_page() {
        if (!get_option('acr_setup_completed', false)) {
            $this->render_setup_wizard();
            return;
        }
        require_once ACR_PLUGIN_DIR . 'admin/page-dashboard.php';
    }

    public function render_customers_page() {
        require_once ACR_PLUGIN_DIR . 'admin/page-customers.php';
    }

    public function render_transactions_page() {
        require_once ACR_PLUGIN_DIR . 'admin/page-transactions.php';
    }

    public function render_settings_page() {
        require_once ACR_PLUGIN_DIR . 'admin/page-settings.php';
    }

    public function enqueue_admin_assets($hook) {
        // فقط در صفحات افزونه ما بارگذاری بشه
        if (strpos($hook, 'acr-') === false && strpos($hook, 'arvan') === false) {
            return;
        }

        // نکته: فونت یکان دیگر اینجا به‌عنوان استایل جداگانه لود نمی‌شود.
        // فایل .woff2 یک استایل‌شیت نیست؛ ثبتش با wp_enqueue_style فقط یک
        // <link rel="stylesheet"> نامعتبر به مرورگر می‌داد که هیچ فونتی را
        // واقعاً بارگذاری نمی‌کرد. تعریف @font-face در admin.css کافی است.
        wp_enqueue_style(
            'acr-admin-css',
            ACR_PLUGIN_URL . 'assets/css/admin.css',
            [],
            ACR_VERSION
        );

        wp_enqueue_media(); // برای آپلود لوگو

        wp_enqueue_script(
            'acr-admin-js',
            ACR_PLUGIN_URL . 'assets/js/admin.js',
            ['jquery'],
            ACR_VERSION,
            true
        );

        wp_localize_script('acr-admin-js', 'ACR_ADMIN', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('acr_admin_nonce'),
            'plugin_url' => ACR_PLUGIN_URL,
            'i18n'     => [
                'confirm_delete' => 'آیا مطمئنید؟',
                'saving'         => 'در حال ذخیره...',
                'saved'          => 'ذخیره شد',
                'error'          => 'خطا رخ داد',
                'updating'       => 'در حال بروزرسانی...',
            ]
        ]);
    }

    public function enqueue_front_assets() {
        global $post;

        // فقط در صفحاتی که شورت‌کد داره
        if (!is_a($post, 'WP_Post') || (
            !has_shortcode($post->post_content, 'arvan_cdn_products') &&
            !has_shortcode($post->post_content, 'arvan_customer_panel')
        )) {
            return;
        }

        wp_enqueue_style(
            'acr-front-css',
            ACR_PLUGIN_URL . 'assets/css/front.css',
            [],
            ACR_VERSION
        );

        wp_enqueue_script(
            'acr-front-js',
            ACR_PLUGIN_URL . 'assets/js/front.js',
            ['jquery'],
            ACR_VERSION,
            true
        );

        wp_localize_script('acr-front-js', 'ACR_FRONT', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('acr_front_nonce'),
            'is_user_logged_in' => is_user_logged_in(),
            'wallet_balance' => is_user_logged_in() ? ACR_Wallet::get_balance(get_current_user_id()) : 0,
            'login_url' => wp_login_url(get_permalink()),
        ]);
    }

    public function enqueue_login_assets() {
        wp_enqueue_style(
            'acr-login-css',
            ACR_PLUGIN_URL . 'assets/css/front.css',
            [],
            ACR_VERSION
        );
    }

    private function register_ajax_handlers() {
        // Wizard
        add_action('wp_ajax_acr_wizard_validate_apikey', [$this, 'ajax_wizard_validate_apikey']);
        add_action('wp_ajax_acr_wizard_validate_token',  [$this, 'ajax_wizard_validate_token']);
        add_action('wp_ajax_acr_wizard_save_business',   [$this, 'ajax_wizard_save_business']);
        add_action('wp_ajax_acr_wizard_complete',        [$this, 'ajax_wizard_complete']);

        // Admin
        add_action('wp_ajax_acr_update_pricing',   [$this, 'ajax_update_pricing']);
        add_action('wp_ajax_acr_save_settings',    [$this, 'ajax_save_settings']);
        add_action('wp_ajax_acr_delete_customer',  [$this, 'ajax_delete_customer']);

        // Front (نیازمند لاگین)
        add_action('wp_ajax_acr_register_domain',  [$this, 'ajax_register_domain']);
        add_action('wp_ajax_acr_process_payment',  [$this, 'ajax_process_payment']);
        add_action('wp_ajax_acr_check_ns',         [$this, 'ajax_check_ns']);
    }

    // ==================== AJAX Handlers - Wizard ====================
    public function ajax_wizard_validate_apikey() {
        check_ajax_referer('acr_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'دسترسی غیرمجاز']);

        $api_key = sanitize_text_field($_POST['api_key'] ?? '');
        if (empty($api_key)) wp_send_json_error(['message' => 'API Key الزامی است']);

        $api = new ACR_API_Arvan($api_key);
        $result = $api->validate_key();

        if ($result['success']) {
            update_option('acr_api_key', ACR_Auth::encrypt($api_key));
            wp_send_json_success(['message' => 'API Key معتبر است']);
        } else {
            wp_send_json_error(['message' => $result['message']]);
        }
    }

    public function ajax_wizard_validate_token() {
        check_ajax_referer('acr_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'دسترسی غیرمجاز']);

        $token = sanitize_text_field($_POST['access_token'] ?? '');
        if (empty($token)) wp_send_json_error(['message' => 'Access Token الزامی است']);

        if (ACR_Auth::validate_access_token($token)) {
            update_option('acr_access_token', ACR_Auth::encrypt($token));
            wp_send_json_success(['message' => 'توکن معتبر است']);
        } else {
            wp_send_json_error(['message' => 'Access Token نامعتبر است']);
        }
    }

    public function ajax_wizard_save_business() {
        check_ajax_referer('acr_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'دسترسی غیرمجاز']);

        $data = [
            'site_name'    => sanitize_text_field($_POST['site_name'] ?? ''),
            'owner_name'   => sanitize_text_field($_POST['owner_name'] ?? ''),
            'contact_email'=> sanitize_email($_POST['contact_email'] ?? ''),
            'contact_phone'=> sanitize_text_field($_POST['contact_phone'] ?? ''),
            'about_us'     => wp_kses_post($_POST['about_us'] ?? ''),
            'logo_url'     => esc_url_raw($_POST['logo_url'] ?? ''),
            'reseller_profit' => min(20, max(0, floatval($_POST['reseller_profit'] ?? 15))),
        ];

        update_option('acr_business_info', $data);
        $settings = get_option('acr_settings', []);
        $settings['reseller_profit'] = $data['reseller_profit'];
        $settings['cashback_percent'] = min(100, max(0, floatval($_POST['cashback_percent'] ?? 0)));
        update_option('acr_settings', $settings);
        wp_send_json_success(['message' => 'اطلاعات ذخیره شد']);
    }

    public function ajax_wizard_complete() {
        check_ajax_referer('acr_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'دسترسی غیرمجاز']);

        // ساخت صفحه فرانت CDN اگه هنوز ساخته نشده
        $page_id = get_option('acr_cdn_page_id');
        if (!$page_id || !get_post($page_id)) {
            $page_id = wp_insert_post([
                'post_title'   => 'خرید سرویس CDN',
                'post_content' => '[arvan_cdn_products]',
                'post_status'  => 'publish',
                'post_type'    => 'page',
            ]);
            update_option('acr_cdn_page_id', $page_id);
        }

        $panel_id = get_option('acr_panel_page_id');
        if (!$panel_id || !get_post($panel_id)) {
            $panel_id = wp_insert_post([
                'post_title'   => 'پنل کاربری',
                'post_content' => '[arvan_customer_panel]',
                'post_status'  => 'publish',
                'post_type'    => 'page',
            ]);
            update_option('acr_panel_page_id', $panel_id);
        }

        // اجرای اسکرپر برای اولین بار
        $scraper = new ACR_Scraper();
        $scraper->update_pricing();

        update_option('acr_setup_completed', true);

        wp_send_json_success([
            'message'  => 'راه‌اندازی با موفقیت انجام شد',
            'redirect' => admin_url('admin.php?page=acr-dashboard'),
        ]);
    }

    // ==================== AJAX Handlers - Admin ====================
    public function ajax_update_pricing() {
        check_ajax_referer('acr_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'دسترسی غیرمجاز']);

        $scraper = new ACR_Scraper();
        $result = $scraper->update_pricing();

        if ($result['success']) {
            wp_send_json_success(['message' => 'قیمت‌ها با موفقیت بروزرسانی شد', 'updated_at' => current_time('mysql')]);
        } else {
            wp_send_json_error(['message' => $result['message']]);
        }
    }

    public function ajax_save_settings() {
        check_ajax_referer('acr_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'دسترسی غیرمجاز']);

        $data = [
            'reseller_profit'      => min(20, max(0, floatval($_POST['reseller_profit'] ?? 15))),
            'cashback_percent'     => min(100, max(0, floatval($_POST['cashback_percent'] ?? 0))),
            'low_balance_threshold'=> max(0, intval($_POST['low_balance_threshold'] ?? 50000)),
            'notification_email'   => sanitize_email($_POST['notification_email'] ?? ''),
        ];

        update_option('acr_settings', $data);

        // ذخیره اطلاعات مجموعه
        if (isset($_POST['business_info'])) {
            update_option('acr_business_info', array_map('sanitize_text_field', $_POST['business_info']));
        }

        wp_send_json_success(['message' => 'تنظیمات ذخیره شد']);
    }

    public function ajax_delete_customer() {
        check_ajax_referer('acr_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'دسترسی غیرمجاز']);

        global $wpdb;
        $id = intval($_POST['customer_id'] ?? 0);
        if ($id > 0) {
            $wpdb->delete($wpdb->prefix . 'acr_services', ['id' => $id]);
            wp_send_json_success(['message' => 'حذف شد']);
        }
        wp_send_json_error(['message' => 'شناسه نامعتبر']);
    }

    // ==================== AJAX Handlers - Front ====================
    public function ajax_register_domain() {
        check_ajax_referer('acr_front_nonce', 'nonce');
        if (!is_user_logged_in()) wp_send_json_error(['message' => 'ابتدا وارد شوید']);

        $domain = sanitize_text_field($_POST['domain'] ?? '');
        $plan_level = intval($_POST['plan_level'] ?? 0);

        if (!filter_var('http://' . $domain, FILTER_VALIDATE_URL) || !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/i', $domain)) {
            wp_send_json_error(['message' => 'دامنه نامعتبر است']);
        }

        $api_key = ACR_Auth::decrypt(get_option('acr_api_key'));
        $api = new ACR_API_Arvan($api_key);

        $result = $api->register_domain($domain);

        if ($result['success'] || (isset($result['already_exists']) && $result['already_exists'])) {
            wp_send_json_success([
                'message' => 'دامنه ثبت شد',
                'domain'  => $domain,
                'plan_level' => $plan_level,
            ]);
        } else {
            wp_send_json_error(['message' => $result['message']]);
        }
    }

    /**
     * شارژ خالص کیف پول (بدون درخواست دامنه/پلن).
     * این هندلر مستقل از ajax_process_payment است چون شارژ کیف پول
     * ربطی به خرید/فعال‌سازی سرویس CDN روی یک دامنه ندارد.
     */
    public function ajax_wallet_topup() {
        check_ajax_referer('acr_front_nonce', 'nonce');
        if (!is_user_logged_in()) wp_send_json_error(['message' => 'ابتدا وارد شوید']);

        $status = sanitize_text_field($_POST['status'] ?? 'failed');
        $amount = floatval($_POST['amount'] ?? 0);
        $user_id = get_current_user_id();

        if ($status !== 'success') {
            ACR_Wallet::log_transaction($user_id, 'payment_failed', 0, 'پرداخت ناموفق برای شارژ کیف پول');
            wp_send_json_error(['message' => 'پرداخت ناموفق بود']);
        }

        if ($amount <= 0) {
            wp_send_json_error(['message' => 'مبلغ شارژ نامعتبر است']);
        }

        $ok = ACR_Wallet::add_balance($user_id, $amount, 'شارژ کیف پول');

        if (!$ok) {
            wp_send_json_error(['message' => 'خطا در ثبت شارژ کیف پول']);
        }

        wp_send_json_success([
            'message' => 'کیف پول با موفقیت شارژ شد',
            'balance' => ACR_Wallet::get_balance($user_id),
        ]);
    }

    public function ajax_process_payment() {
        check_ajax_referer('acr_front_nonce', 'nonce');
        if (!is_user_logged_in()) wp_send_json_error(['message' => 'ابتدا وارد شوید']);

        $status     = sanitize_text_field($_POST['status'] ?? 'failed');
        $domain     = sanitize_text_field($_POST['domain'] ?? '');
        $plan_level = intval($_POST['plan_level'] ?? 0);
        $use_wallet = !empty($_POST['use_wallet']);

        $user_id = get_current_user_id();

        $scraper = new ACR_Scraper();
        $pricing = $scraper->get_pricing();
        $amount = 0;
        foreach (($pricing['cdn_plans'] ?? []) as $plan) {
            if (intval($plan['level'] ?? -1) === $plan_level) {
                $amount = (float) $scraper->calculate_price(intval($plan['monthly'] ?? 0));
                break;
            }
        }

        if ($amount < 0) {
            wp_send_json_error(['message' => 'مبلغ سفارش نامعتبر است']);
        }

        if ($status !== 'success') {
            // ذخیره تراکنش ناموفق
            ACR_Wallet::log_transaction($user_id, 'payment_failed', 0, "پرداخت ناموفق برای دامنه {$domain}");
            wp_send_json_error(['message' => 'پرداخت ناموفق بود']);
        }

        // در صورت انتخاب کاربر، مبلغ سفارش مستقیماً از کیف پول کسر می‌شود.
        if ($use_wallet && $amount > 0 && !ACR_Wallet::deduct_balance($user_id, $amount, "پرداخت از کیف پول برای {$domain}")) {
            wp_send_json_error(['message' => 'موجودی کیف پول برای این سفارش کافی نیست']);
        }

        // فعال‌سازی پلن روی دامنه
        $api_key = ACR_Auth::decrypt(get_option('acr_api_key'));
        $api = new ACR_API_Arvan($api_key);
        $result = $api->activate_plan($domain, $plan_level);

        if (!$result['success']) {
            if ($use_wallet && $amount > 0) {
                ACR_Wallet::add_balance($user_id, $amount, "بازگشت مبلغ سفارش ناموفق {$domain}");
            }
            wp_send_json_error(['message' => 'خطا در فعال‌سازی پلن: ' . $result['message']]);
        }

        // پرداخت خارجی در حالت دمو موجودی کیف پول را تغییر نمی‌دهد.
        ACR_Wallet::log_transaction($user_id, 'payment_success', $use_wallet ? 0 : $amount, "پرداخت موفق برای {$domain}");
        $settings = get_option('acr_settings', []);
        $cashback_percent = min(100, max(0, floatval($settings['cashback_percent'] ?? 0)));
        $cashback_amount = round($amount * $cashback_percent / 100, 2);
        if ($cashback_amount > 0) {
            ACR_Wallet::add_balance($user_id, $cashback_amount, "بازگشت {$cashback_percent}% از خرید {$domain}");
        }

        // ذخیره سرویس در جدول اختصاصی
        global $wpdb;
        $wpdb->insert($wpdb->prefix . 'acr_services', [
            'user_id'    => $user_id,
            'domain'     => $domain,
            'plan_level' => $plan_level,
            'status'     => 'active',
            'created_at' => current_time('mysql'),
        ]);

        // دریافت NSها
        $ns_result = $api->check_ns($domain);

        wp_send_json_success([
            'message'  => 'سرویس با موفقیت فعال شد',
            'domain'   => $domain,
            'cashback' => $cashback_amount,
            'balance'  => ACR_Wallet::get_balance($user_id),
            'ns_keys'  => $ns_result['ns_keys'] ?? ['ns1.arvancloud.ir', 'ns2.arvancloud.ir'],
        ]);
    }

    public function ajax_check_ns() {
        check_ajax_referer('acr_front_nonce', 'nonce');
        if (!is_user_logged_in()) wp_send_json_error(['message' => 'دسترسی غیرمجاز']);

        $domain = sanitize_text_field($_POST['domain'] ?? '');
        $api_key = ACR_Auth::decrypt(get_option('acr_api_key'));
        $api = new ACR_API_Arvan($api_key);
        $result = $api->check_ns($domain);

        wp_send_json_success($result);
    }

    // ==================== Shortcodes ====================
    public function shortcode_cdn_products() {
        ob_start();
        require ACR_PLUGIN_DIR . 'front/page-cdn-products.php';
        return ob_get_clean();
    }

    public function shortcode_customer_panel() {
        if (!is_user_logged_in()) {
            return '<div class="acr-alert">برای مشاهده پنل کاربری، لطفاً <a href="' . esc_url(wp_login_url(get_permalink())) . '">وارد شوید</a>.</div>';
        }
        ob_start();
        require ACR_PLUGIN_DIR . 'front/page-customer-panel.php';
        return ob_get_clean();
    }

    // ==================== Redirect to Wizard ====================
    public function maybe_redirect_to_wizard() {
        if (get_transient('acr_activation_redirect')) {
            delete_transient('acr_activation_redirect');
            if (!isset($_GET['activate-multi']) && current_user_can('manage_options')) {
                wp_safe_redirect(admin_url('admin.php?page=acr-dashboard'));
                exit;
            }
        }
    }

    public function add_settings_link($links) {
        $settings = '<a href="' . admin_url('admin.php?page=acr-dashboard') . '">تنظیمات</a>';
        array_unshift($links, $settings);
        return $links;
    }
}

// ==================== راه‌اندازی افزونه ====================
function ACR() {
    return Arvan_CDN_Reseller::get_instance();
}
ACR();