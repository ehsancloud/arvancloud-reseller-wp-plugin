<?php
if (!defined('ABSPATH')) exit;

class ACR_Wallet {

    /**
     * دریافت موجودی کیف پول کاربر
     */
    public static function get_balance($user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'acr_wallet';

        $balance = $wpdb->get_var($wpdb->prepare(
            "SELECT balance FROM `{$table}` WHERE user_id = %d",
            $user_id
        ));

        return $balance !== null ? floatval($balance) : 0.00;
    }

    /**
     * ایجاد کیف پول برای کاربر (اگر وجود نداشته باشد)
     */
    public static function ensure_wallet($user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'acr_wallet';

        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM `{$table}` WHERE user_id = %d",
            $user_id
        ));

        if (!$exists) {
            $wpdb->insert($table, [
                'user_id' => $user_id,
                'balance' => 0.00,
            ], ['%d', '%f']);
        }
    }

    /**
     * افزایش موجودی (شارژ)
     */
    public static function add_balance($user_id, $amount, $description = '', $reference_id = null) {
        global $wpdb;
        $wallet_table = $wpdb->prefix . 'acr_wallet';
        $trans_table  = $wpdb->prefix . 'acr_transactions';

        if ($amount <= 0) return false;

        self::ensure_wallet($user_id);

        $wpdb->query('START TRANSACTION');

        try {
            // بروزرسانی موجودی
            $wpdb->query($wpdb->prepare(
                "UPDATE `{$wallet_table}` SET balance = balance + %f, updated_at = NOW() WHERE user_id = %d",
                $amount,
                $user_id
            ));

            // دریافت موجودی جدید
            $new_balance = self::get_balance($user_id);

            // ثبت تراکنش
            $wpdb->insert($trans_table, [
                'user_id'       => $user_id,
                'type'          => 'credit',
                'amount'        => $amount,
                'balance_after' => $new_balance,
                'description'   => $description,
                'reference_id'  => $reference_id,
            ], ['%d', '%s', '%f', '%f', '%s', '%s']);

            $wpdb->query('COMMIT');
            return true;

        } catch (Exception $e) {
            $wpdb->query('ROLLBACK');
            return false;
        }
    }

    /**
     * کسر از موجودی
     */
    public static function deduct_balance($user_id, $amount, $description = '', $reference_id = null) {
        global $wpdb;
        $wallet_table = $wpdb->prefix . 'acr_wallet';
        $trans_table  = $wpdb->prefix . 'acr_transactions';

        if ($amount <= 0) return false;

        $current_balance = self::get_balance($user_id);
        if ($current_balance < $amount) {
            return false; // موجودی کافی نیست
        }

        $wpdb->query('START TRANSACTION');

        try {
            $wpdb->query($wpdb->prepare(
                "UPDATE `{$wallet_table}` SET balance = balance - %f, updated_at = NOW() WHERE user_id = %d AND balance >= %f",
                $amount,
                $user_id,
                $amount
            ));

            if ($wpdb->rows_affected === 0) {
                $wpdb->query('ROLLBACK');
                return false;
            }

            $new_balance = self::get_balance($user_id);

            $wpdb->insert($trans_table, [
                'user_id'       => $user_id,
                'type'          => 'debit',
                'amount'        => -$amount,
                'balance_after' => $new_balance,
                'description'   => $description,
                'reference_id'  => $reference_id,
            ], ['%d', '%s', '%f', '%f', '%s', '%s']);

            $wpdb->query('COMMIT');
            return true;

        } catch (Exception $e) {
            $wpdb->query('ROLLBACK');
            return false;
        }
    }

    /**
     * ثبت تراکنش (بدون تغییر موجودی - فقط لاگ)
     */
    public static function log_transaction($user_id, $type, $amount, $description = '', $reference_id = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'acr_transactions';

        $balance = self::get_balance($user_id);

        $wpdb->insert($table, [
            'user_id'       => $user_id,
            'type'          => sanitize_text_field($type),
            'amount'        => floatval($amount),
            'balance_after' => $balance,
            'description'   => $description,
            'reference_id'  => $reference_id,
        ], ['%d', '%s', '%f', '%f', '%s', '%s']);

        return $wpdb->insert_id;
    }

    /**
     * دریافت تاریخچه تراکنش‌ها
     */
    public static function get_transactions($user_id, $limit = 50, $offset = 0, $type = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'acr_transactions';

        $where = 'user_id = %d';
        $params = [$user_id];

        if ($type) {
            $where .= ' AND type = %s';
            $params[] = $type;
        }

        $params[] = $limit;
        $params[] = $offset;

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM `{$table}` WHERE {$where} ORDER BY created_at DESC LIMIT %d OFFSET %d",
            ...$params
        ), ARRAY_A);

        return $results ?: [];
    }

    /**
     * تعداد کل تراکنش‌ها
     */
    public static function count_transactions($user_id = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'acr_transactions';

        if ($user_id) {
            return (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM `{$table}` WHERE user_id = %d", $user_id
            ));
        }

        return (int) $wpdb->get_var("SELECT COUNT(*) FROM `{$table}`");
    }

    /**
     * دریافت تمام تراکنش‌ها (برای پنل ادمین)
     */
    public static function get_all_transactions($limit = 50, $offset = 0) {
        global $wpdb;
        $table = $wpdb->prefix . 'acr_transactions';

        return $wpdb->get_results($wpdb->prepare(
            "SELECT t.*, u.display_name, u.user_email 
             FROM `{$table}` t 
             LEFT JOIN {$wpdb->users} u ON t.user_id = u.ID 
             ORDER BY t.created_at DESC 
             LIMIT %d OFFSET %d",
            $limit, $offset
        ), ARRAY_A);
    }

    /**
     * بررسی آستانه موجودی
     */
    public static function check_threshold($user_id) {
        $settings  = get_option('acr_settings', []);
        $threshold = floatval($settings['low_balance_threshold'] ?? 50000);
        $balance   = self::get_balance($user_id);

        if ($balance <= 0) {
            return 'zero';
        } elseif ($balance <= $threshold) {
            return 'low';
        }

        return 'ok';
    }

    /**
     * فرمت مبلغ به تومان
     */
    public static function format_amount($amount) {
        return number_format(floatval($amount), 0, '.', ',') . ' تومان';
    }
}