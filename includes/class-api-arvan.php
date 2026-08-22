<?php
if (!defined('ABSPATH')) exit;

class ACR_API_Arvan {

    private $api_key;
    private $base_url;

    public function __construct($api_key = null) {
        $this->api_key  = $api_key ?: ACR_Auth::decrypt(get_option('acr_api_key', ''));
        $this->base_url = ACR_API_BASE_URL;
    }

    /**
     * ارسال درخواست HTTP به API آروان
     */
    private function request($endpoint, $method = 'GET', $body = null, $timeout = 30) {
        $url = rtrim($this->base_url, '/') . '/' . ltrim($endpoint, '/');

        $args = [
            'method'  => strtoupper($method),
            'timeout' => $timeout,
            'headers' => [
                'Authorization' => 'Apikey ' . $this->api_key,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ],
        ];

        if ($body && in_array($method, ['POST', 'PUT', 'PATCH'])) {
            $args['body'] = wp_json_encode($body);
        }

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return [
                'success' => false,
                'message' => 'خطای اتصال به سرور آروان: ' . $response->get_error_message(),
                'code'    => 0,
            ];
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $body_raw    = wp_remote_retrieve_body($response);
        $data        = json_decode($body_raw, true);

        if ($status_code >= 200 && $status_code < 300) {
            return [
                'success' => true,
                'data'    => $data,
                'code'    => $status_code,
            ];
        }

        // مدیریت خطاهای خاص
        $error_message = 'خطای نامشخص';
        if (isset($data['message'])) {
            $error_message = $data['message'];
        } elseif (isset($data['errors'])) {
            $errors = is_array($data['errors']) ? implode('، ', $data['errors']) : $data['errors'];
            $error_message = $errors;
        }

        return [
            'success' => false,
            'message' => $error_message,
            'code'    => $status_code,
            'data'    => $data,
        ];
    }

    /**
     * اعتبارسنجی API Key
     */
    public function validate_key() {
        // تست با دریافت لیست دامنه‌ها
        $result = $this->request('/domains', 'GET', null, 15);

        if ($result['success']) {
            return ['success' => true, 'message' => 'API Key معتبر است'];
        }

        if ($result['code'] === 401 || $result['code'] === 403) {
            return ['success' => false, 'message' => 'API Key نامعتبر است یا دسترسی ندارد'];
        }

        return ['success' => false, 'message' => $result['message']];
    }

    /**
     * ثبت دامنه در DNS آروان
     */
    public function register_domain($domain, $type = 'full') {
        $result = $this->request('/domains/dns-service', 'POST', [
            'domain'      => $domain,
            'domain_type' => $type,
        ]);

        if ($result['success']) {
            return [
                'success' => true,
                'message' => 'دامنه با موفقیت ثبت شد',
                'data'    => $result['data'],
            ];
        }

        // اگر دامنه قبلاً ثبت شده
        if ($result['code'] === 422 && strpos($result['message'], 'exist') !== false) {
            return [
                'success'        => true,
                'already_exists' => true,
                'message'        => 'دامنه از قبل ثبت شده است',
            ];
        }

        return $result;
    }

    /**
     * دریافت لیست پلن‌ها
     */
    public function get_plans($domain = null) {
        $endpoint = '/plans';
        if ($domain) {
            $endpoint .= '?domain=' . urlencode($domain);
        }

        $result = $this->request($endpoint, 'GET');

        if ($result['success']) {
            return [
                'success' => true,
                'plans'   => $result['data']['data'] ?? $result['data'],
            ];
        }

        return $result;
    }

    /**
     * فعال‌سازی پلن روی دامنه
     */
    public function activate_plan($domain, $plan_level, $duration = 0) {
        $result = $this->request("/domains/{$domain}/plan", 'PUT', [
            'plan_level'    => $plan_level,
            'plan_duration' => $duration,
        ]);

        if ($result['success']) {
            return [
                'success' => true,
                'message' => 'پلن با موفقیت فعال شد',
                'data'    => $result['data'],
            ];
        }

        if ($result['code'] === 402) {
            return [
                'success' => false,
                'message' => 'موجودی کیف پول آروان ریسلر کافی نیست',
                'code'    => 402,
            ];
        }

        return $result;
    }

    /**
     * بررسی وضعیت NS دامنه
     */
    public function check_ns($domain) {
        $result = $this->request("/domains/{$domain}/ns-keys/check", 'GET');

        if ($result['success']) {
            $data = $result['data']['data'] ?? $result['data'];
            return [
                'success'   => true,
                'ns_domain' => $data['ns_domain'] ?? [],
                'ns_keys'   => $data['ns_keys'] ?? ['ns1.arvancloud.ir', 'ns2.arvancloud.ir'],
                'ns_status' => !empty($data['ns_status']),
            ];
        }

        return [
            'success'   => false,
            'ns_keys'   => ['ns1.arvancloud.ir', 'ns2.arvancloud.ir'],
            'ns_status' => false,
            'message'   => $result['message'],
        ];
    }

    /**
     * دریافت مصرف و هزینه تخمینی دامنه
     */
    public function get_usage($domain) {
        $result = $this->request("/domains/{$domain}/plan/usages", 'GET');

        if ($result['success']) {
            $data = $result['data']['data'] ?? $result['data'];
            return [
                'success'        => true,
                'estimated_cost' => floatval($data['estimated_cost'] ?? 0),
                'usage_details'  => $data,
            ];
        }

        return $result;
    }

    /**
     * دریافت گزارش ترافیک
     */
    public function get_traffic($domain, $period = '24h', $since = null, $until = null) {
        $params = ['period' => $period];
        if ($since) $params['since'] = $since;
        if ($until) $params['until'] = $until;

        $endpoint = "/domains/{$domain}/reports/traffics?" . http_build_query($params);
        $result = $this->request($endpoint, 'GET');

        if ($result['success']) {
            return [
                'success' => true,
                'traffic' => $result['data']['data'] ?? $result['data'],
            ];
        }

        return $result;
    }

    /**
     * دریافت گزارش بازدیدکنندگان
     */
    public function get_visitors($domain, $period = '24h') {
        $endpoint = "/domains/{$domain}/reports/visitors?period={$period}";
        $result = $this->request($endpoint, 'GET');

        if ($result['success']) {
            return [
                'success'  => true,
                'visitors' => $result['data']['data'] ?? $result['data'],
            ];
        }

        return $result;
    }

    /**
     * قطع موقت سرویس (Hold)
     */
    public function hold_domain($domain) {
        $result = $this->request("/domains/{$domain}/hold", 'POST');

        if ($result['success']) {
            return ['success' => true, 'message' => 'سرویس موقتاً قطع شد'];
        }

        return $result;
    }

    /**
     * فعال‌سازی مجدد سرویس (Unhold)
     */
    public function unhold_domain($domain) {
        $result = $this->request("/domains/{$domain}/unhold", 'POST');

        if ($result['success']) {
            return ['success' => true, 'message' => 'سرویس مجدداً فعال شد'];
        }

        return $result;
    }

    /**
     * دریافت لیست دامنه‌های ثبت‌شده
     */
    public function get_domains($page = 1, $per_page = 50) {
        $result = $this->request("/domains?page={$page}&per_page={$per_page}", 'GET');

        if ($result['success']) {
            return [
                'success' => true,
                'domains' => $result['data']['data'] ?? [],
                'total'   => $result['data']['meta']['total'] ?? 0,
            ];
        }

        return $result;
    }

    /**
     * دریافت اطلاعات یک دامنه خاص
     */
    public function get_domain_info($domain) {
        $result = $this->request("/domains/{$domain}", 'GET');

        if ($result['success']) {
            return [
                'success' => true,
                'domain'  => $result['data']['data'] ?? $result['data'],
            ];
        }

        return $result;
    }

    /**
     * دریافت رکوردهای DNS دامنه
     */
    public function get_dns_records($domain) {
        $result = $this->request("/domains/{$domain}/dns-records", 'GET');

        if ($result['success']) {
            return [
                'success' => true,
                'records' => $result['data']['data'] ?? [],
            ];
        }

        return $result;
    }

    /**
     * بررسی موجودی کیف پول آروان ریسلر
     */
    public function get_account_balance() {
        // استفاده از اندپوینت مالی آروان
        $url = 'https://napi.arvancloud.ir/billing/v1/account/credit';
        $args = [
            'method'  => 'GET',
            'timeout' => 15,
            'headers' => [
                'Authorization' => 'Apikey ' . $this->api_key,
                'Accept'        => 'application/json',
            ],
        ];

        $response = wp_remote_get($url, $args);

        if (is_wp_error($response)) {
            return ['success' => false, 'balance' => 0, 'message' => $response->get_error_message()];
        }

        $status = wp_remote_retrieve_response_code($response);
        $data   = json_decode(wp_remote_retrieve_body($response), true);

        if ($status >= 200 && $status < 300) {
            return [
                'success' => true,
                'balance' => floatval($data['data']['credit'] ?? $data['credit'] ?? 0),
                'currency' => 'IRR',
            ];
        }

        return ['success' => false, 'balance' => 0, 'message' => 'خطا در دریافت موجودی'];
    }
}