<?php
if (!defined('ABSPATH')) exit;

class ACR_Auth {

    /**
     * رمزنگاری داده (برای ذخیره API Key و Token)
     */
    public static function encrypt($data) {
        if (empty($data)) return '';

        $key    = self::get_encryption_key();
        $method = 'aes-256-cbc';
        $iv_len = openssl_cipher_iv_length($method);
        $iv     = openssl_random_pseudo_bytes($iv_len);

        $encrypted = openssl_encrypt($data, $method, $key, OPENSSL_RAW_DATA, $iv);

        if ($encrypted === false) {
            // Fallback: base64 ساده (اگر openssl در دسترس نباشد)
            return 'b64:' . base64_encode($data);
        }

        return 'enc:' . base64_encode($iv . $encrypted);
    }

    /**
     * رمزگشایی داده
     */
    public static function decrypt($data) {
        if (empty($data)) return '';

        // Fallback base64
        if (strpos($data, 'b64:') === 0) {
            return base64_decode(substr($data, 4));
        }

        if (strpos($data, 'enc:') !== 0) {
            return $data; // داده رمزنگاری نشده
        }

        $data = base64_decode(substr($data, 4));
        $key    = self::get_encryption_key();
        $method = 'aes-256-cbc';
        $iv_len = openssl_cipher_iv_length($method);
        $iv     = substr($data, 0, $iv_len);
        $encrypted = substr($data, $iv_len);

        $decrypted = openssl_decrypt($encrypted, $method, $key, OPENSSL_RAW_DATA, $iv);

        return $decrypted !== false ? $decrypted : '';
    }

    /**
     * کلید رمزنگاری
     */
    private static function get_encryption_key() {
        $salt = wp_salt('auth');
        return hash('sha256', $salt . 'acr_reseller_key', true);
    }

    /**
     * اعتبارسنجی Access Token با فایل هش
     */
    public static function validate_access_token($token) {
        if (empty($token)) return false;

        $token_hash = self::hash_token($token);
        $valid_hashes = self::get_valid_hashes();

        return in_array($token_hash, $valid_hashes, true);
    }

    /**
     * هش کردن توکن (SHA-256)
     */
    public static function hash_token($token) {
        return hash('sha256', trim($token));
    }

    /**
     * دریافت لیست هش‌های معتبر از فایل
     */
    private static function get_valid_hashes() {
        $file_path = ACR_PLUGIN_DIR . 'data/access-tokens-hashed.json';

        if (!file_exists($file_path)) {
            return [];
        }

        $content = file_get_contents($file_path);
        $data = json_decode($content, true);

        if (!$data || !isset($data['hashed_tokens'])) {
            return [];
        }

        return $data['hashed_tokens'];
    }

    /**
     * افزودن توکن جدید به فایل هش
     */
    public static function add_access_token($token) {
        $file_path = ACR_PLUGIN_DIR . 'data/access-tokens-hashed.json';
        $data = [
            'hashed_tokens' => [],
            'description'   => 'لیست Access Tokenهای مجاز (هش شده)',
        ];

        if (file_exists($file_path)) {
            $existing = json_decode(file_get_contents($file_path), true);
            if ($existing && isset($existing['hashed_tokens'])) {
                $data = $existing;
            }
        }

        $hash = self::hash_token($token);

        if (!in_array($hash, $data['hashed_tokens'])) {
            $data['hashed_tokens'][] = $hash;
            file_put_contents($file_path, wp_json_encode($data, JSON_PRETTY_PRINT));
            return true;
        }

        return false; // تکراری
    }

    /**
     * حذف توکن از فایل هش
     */
    public static function remove_access_token($token) {
        $file_path = ACR_PLUGIN_DIR . 'data/access-tokens-hashed.json';

        if (!file_exists($file_path)) return false;

        $data = json_decode(file_get_contents($file_path), true);
        if (!$data || !isset($data['hashed_tokens'])) return false;

        $hash = self::hash_token($token);
        $key = array_search($hash, $data['hashed_tokens']);

        if ($key !== false) {
            unset($data['hashed_tokens'][$key]);
            $data['hashed_tokens'] = array_values($data['hashed_tokens']);
            file_put_contents($file_path, wp_json_encode($data, JSON_PRETTY_PRINT));
            return true;
        }

        return false;
    }

    /**
     * اعتبارسنجی API Key (بررسی فرمت)
     */
    public static function validate_api_key_format($api_key) {
        $api_key = trim($api_key);

        if (empty($api_key)) {
            return ['valid' => false, 'message' => 'API Key نمی‌تواند خالی باشد'];
        }

        if (strlen($api_key) < 20) {
            return ['valid' => false, 'message' => 'API Key بسیار کوتاه است'];
        }

        // فرمت معمول API Key آروان: Apikey xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx
        if (preg_match('/^Apikey\s+/i', $api_key)) {
            $api_key = preg_replace('/^Apikey\s+/i', '', $api_key);
        }

        return ['valid' => true, 'key' => $api_key];
    }

    /**
     * بررسی اینکه آیا ریسلر API Key معتبر دارد
     */
    public static function has_valid_credentials() {
        $api_key = get_option('acr_api_key');
        $token   = get_option('acr_access_token');

        return !empty($api_key) && !empty($token);
    }
}