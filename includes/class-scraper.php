<?php
if (!defined('ABSPATH')) exit;

class ACR_Scraper {

    private $cache_file;
    private $source_url;

    public function __construct() {
        $this->cache_file = ACR_PLUGIN_DIR . 'data/cached-pricing.json';
        $this->source_url = ACR_PRICING_URL;
    }

    /**
     * بروزرسانی قیمت‌ها از سایت آروان
     */
    public function update_pricing() {
        // تلاش برای اسکرپ از سایت
        $scraped = $this->scrape_from_site();

        if ($scraped && !empty($scraped)) {
            $this->save_cache($scraped);
            update_option('acr_pricing_last_update', current_time('mysql'));
            return ['success' => true, 'message' => 'قیمت‌ها از سایت آروان بروزرسانی شد'];
        }

        // اگر اسکرپ ناموفق بود، از داده‌های hardcoded استفاده کن
        $fallback = $this->get_fallback_pricing();
        $this->save_cache($fallback);
        update_option('acr_pricing_last_update', current_time('mysql'));

        return ['success' => true, 'message' => 'قیمت‌ها از داده‌های داخلی بروزرسانی شد (اسکرپ ناموفق)'];
    }

    /**
     * اسکرپ از سایت آروان
     */
    private function scrape_from_site() {
        $response = wp_remote_get($this->source_url, [
            'timeout'    => 30,
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'headers'    => [
                'Accept'          => 'text/html,application/xhtml+xml',
                'Accept-Language' => 'fa-IR,fa;q=0.9,en;q=0.8',
            ],
        ]);

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return false;
        }

        $html = wp_remote_retrieve_body($response);

        if (empty($html)) return false;

        $pricing = [];

        // تلاش برای استخراج قیمت‌ها از HTML
        // جستجوی الگوهای قیمت در صفحه
        $patterns = [
            'cdn_plans' => '/(?:بسته\s*پایه|بسته\s*رشد|بسته\s*حرفه‌ای|بسته\s*سازمانی|دامنه\s*پایه|دامنه\s*رشد|دامنه\s*حرفه‌ای|دامنه\s*سازمانی)/u',
        ];

        // استخراج اعداد قیمت از متن
        preg_match_all('/([\d,]+)\s*(?:تومان|ریال)/u', $html, $price_matches);

        if (!empty($price_matches[1])) {
            // پردازش قیمت‌های استخراج‌شده
            $prices = array_map(function($p) {
                return (int) str_replace(',', '', $p);
            }, $price_matches[1]);

            $prices = array_unique($prices);
            sort($prices);

            // اگر قیمت‌های معنادار پیدا شد
            if (count($prices) >= 3) {
                $pricing['scraped_prices'] = $prices;
                $pricing['source'] = 'scraped';
            }
        }

        return !empty($pricing) ? $pricing : false;
    }

    /**
     * داده‌های قیمت‌گذاری پیش‌فرض (Fallback)
     */
    private function get_fallback_pricing() {
        return [
            'source'       => 'fallback',
            'updated_at'   => current_time('mysql'),
            'currency'     => 'IRR',
            'cdn_plans'    => [
                [
                    'id'          => 0,
                    'name'        => 'بسته پایه (Traffic)',
                    'slug'        => 'traffic',
                    'level'       => 0,
                    'monthly'     => 0,
                    'description' => 'مناسب سایت‌های کوچک و شخصی',
                    'features'    => [
                        '۱ دامنه',
                        'ترافیک ارسالی رایگان',
                        'SSL رایگان Let\'s Encrypt',
                        '۸ گیگابایت مصرف منصفانه روزانه',
                        'پشتیبانی پایه',
                    ],
                    'fair_use_daily_gb' => 8,
                    'featured'    => false,
                ],
                [
                    'id'          => 1,
                    'name'        => 'بسته رشد',
                    'slug'        => 'growth',
                    'level'       => 1,
                    'monthly'     => 3000000,
                    'description' => 'مناسب کسب‌وکارهای در حال رشد',
                    'features'    => [
                        'دامنه‌های نامحدود',
                        'ترافیک ارسالی رایگان',
                        'SSL رایگان',
                        '۵۰ گیگابایت مصرف منصفانه روزانه',
                        'پشتیبانی اختصاصی',
                        'فایروال وب (WAF)',
                    ],
                    'fair_use_daily_gb' => 50,
                    'featured'    => true,
                ],
                [
                    'id'          => 2,
                    'name'        => 'بسته حرفه‌ای',
                    'slug'        => 'professional',
                    'level'       => 2,
                    'monthly'     => 30000000,
                    'description' => 'مناسب سایت‌های پربازدید',
                    'features'    => [
                        'دامنه‌های نامحدود',
                        'ترافیک ارسالی رایگان',
                        'SSL رایگان + Certum',
                        '۵۰۰ گیگابایت مصرف منصفانه روزانه',
                        'پشتیبانی VIP',
                        'فایروال وب پیشرفته',
                        'مسیریابی هوشمند',
                    ],
                    'fair_use_daily_gb' => 500,
                    'featured'    => false,
                ],
                [
                    'id'          => 3,
                    'name'        => 'بسته سازمانی',
                    'slug'        => 'enterprise',
                    'level'       => 3,
                    'monthly'     => 120000000,
                    'description' => 'مناسب سازمان‌ها و شرکت‌های بزرگ',
                    'features'    => [
                        'دامنه‌های نامحدود',
                        'ترافیک نامحدود',
                        'SSL سازمانی',
                        'مصرف منصفانه قابل مذاکره',
                        'پشتیبانی ۲۴/۷ اختصاصی',
                        'SLA تضمینی',
                        'IP اختصاصی',
                        'مدیر اکانت اختصاصی',
                    ],
                    'fair_use_daily_gb' => 0,
                    'featured'    => false,
                ],
            ],
            'cdn_addons'   => [
                [
                    'name'    => 'IP اختصاصی',
                    'unit'    => 'هر IP',
                    'monthly' => 24000000,
                ],
                [
                    'name'    => 'مسیریابی هوشمند',
                    'unit'    => 'هر دامنه',
                    'monthly' => 32000000,
                ],
                [
                    'name'    => 'گواهینامه SSL Certum یک‌ساله',
                    'unit'    => 'هر عدد',
                    'monthly' => 1800000,
                ],
                [
                    'name'    => 'گواهینامه SSL Wildcard',
                    'unit'    => 'هر عدد',
                    'monthly' => 8100000,
                ],
            ],
            'traffic_pricing' => [
                'iran_inbound_fair'      => 0,
                'iran_inbound_over'      => 1500,    // هر گیگابایت
                'international_inbound'  => 1500,    // هر گیگابایت
                'outbound'               => 0,       // رایگان
            ],
            'request_pricing' => [
                'iran_under_1b'          => 0,
                'iran_1b_to_5b'          => 96,      // هر ۱۰ هزار
                'iran_over_5b'           => 48,
                'intl_under_1b'          => 0,
                'intl_1b_to_5b'          => 144,
                'intl_over_5b'           => 96,
            ],
            'domain_tiers'   => [
                ['from' => 1,    'to' => 99,   'monthly' => 0],
                ['from' => 100,  'to' => 1000, 'monthly' => 30000000],
                ['from' => 1000, 'to' => 5000, 'monthly' => 75000000],
            ],
        ];
    }

    /**
     * ذخیره در کش
     */
    private function save_cache($data) {
        $dir = dirname($this->cache_file);
        if (!is_dir($dir)) {
            wp_mkdir_p($dir);
        }

        $data['cached_at'] = current_time('mysql');
        file_put_contents(
            $this->cache_file,
            wp_json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        // همچنین در option ذخیره کن برای دسترسی سریع
        update_option('acr_pricing_cache', $data);
    }

    /**
     * دریافت قیمت‌ها (از کش)
     */
    public function get_pricing() {
        // اول از option بخون (سریع‌تر)
        $cached = get_option('acr_pricing_cache');
        if ($cached && !empty($cached['cdn_plans'])) {
            return $cached;
        }

        // بعد از فایل
        if (file_exists($this->cache_file)) {
            $data = json_decode(file_get_contents($this->cache_file), true);
            if ($data && !empty($data['cdn_plans'])) {
                update_option('acr_pricing_cache', $data);
                return $data;
            }
        }

        // اگر هیچ‌کدوم نبود، fallback
        $fallback = $this->get_fallback_pricing();
        $this->save_cache($fallback);
        return $fallback;
    }

    /**
     * محاسبه قیمت نهایی با سود ریسلر
     */
    public function calculate_price($base_price) {
        $settings = get_option('acr_settings', []);
        $profit   = floatval($settings['reseller_profit'] ?? 15);

        if ($base_price <= 0) return 0;

        return round($base_price * (1 + $profit / 100));
    }

    /**
     * دریافت آخرین زمان بروزرسانی
     */
    public function get_last_update() {
        return get_option('acr_pricing_last_update', 'هرگز');
    }
}