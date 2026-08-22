<?php
/**
 * قالب ایمیل هشدار کمبود موجودی
 * متغیرهای در دسترس: $user_name, $balance, $site_name, $login_url
 */
if (!defined('ABSPATH')) exit;
?>
<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>هشدار کمبود موجودی</title>
</head>
<body style="margin:0;padding:0;font-family:Tahoma,Arial,sans-serif;background:#f5f5f5;direction:rtl;">
    <table role="presentation" style="width:100%;border-collapse:collapse;background:#f5f5f5;padding:30px 15px;">
        <tr>
            <td align="center">
                <table role="presentation" style="max-width:600px;width:100%;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.08);">

                    <!-- هدر -->
                    <tr>
                        <td style="background:#009595;padding:40px 30px;text-align:center;">
                            <div style="font-size:56px;line-height:1;">⚠️</div>
                            <h1 style="color:#fff;margin:20px 0 0;font-size:24px;font-weight:bold;">
                                هشدار موجودی کم
                            </h1>
                            <p style="color:#fff;opacity:0.95;margin:8px 0 0;font-size:14px;">
                                <?php echo esc_html($site_name); ?>
                            </p>
                        </td>
                    </tr>

                    <!-- بدنه -->
                    <tr>
                        <td style="padding:40px 30px;color:#1a1a2e;">
                            <p style="font-size:16px;margin:0 0 20px;">
                                سلام <strong><?php echo esc_html($user_name); ?></strong> عزیز،
                            </p>

                            <p style="font-size:14px;line-height:2;color:#4b5563;margin:0 0 20px;">
                                موجودی کیف پول شما در حال اتمام است. لطفاً هرچه سریع‌تر نسبت به شارژ حساب خود اقدام کنید
                                تا سرویس‌های CDN شما بدون وقفه ادامه یابند.
                            </p>

                            <!-- کارت موجودی -->
                            <table role="presentation" style="width:100%;margin:24px 0;">
                                <tr>
                                    <td style="background:#e8f7f7;padding:24px;border-radius:12px;text-align:center;border:2px dashed #009595;">
                                        <div style="font-size:13px;color:#92400e;margin-bottom:8px;">موجودی فعلی شما</div>
                                        <div style="font-size:32px;font-weight:800;color:#009595;">
                                            <?php echo esc_html($balance); ?>
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- هشدار قطع -->
                            <div style="background:#e8f7f7;border-right:4px solid #009595;padding:16px 20px;border-radius:8px;margin:24px 0;">
                                <strong style="color:#92400e;">📋 در صورت صفر شدن موجودی:</strong>
                                <ul style="margin:10px 0 0;padding-right:20px;color:#78350f;font-size:13px;line-height:1.8;">
                                    <li><strong>بلافاصله:</strong> امکان تغییر تنظیمات محدود می‌شود</li>
                                    <li><strong>پس از ۲۴ ساعت:</strong> نماد ابر خاموش می‌شود</li>
                                    <li><strong>پس از ۲ هفته:</strong> سرویس DNS غیرفعال می‌شود</li>
                                    <li><strong>پس از ۱ ماه:</strong> داده‌ها به‌طور کامل حذف می‌شوند</li>
                                </ul>
                            </div>

                            <!-- دکمه شارژ -->
                            <table role="presentation" style="width:100%;margin:30px 0 20px;">
                                <tr>
                                    <td align="center">
                                        <a href="<?php echo esc_url($login_url); ?>"
                                           style="display:inline-block;background:#009595;color:#fff;padding:14px 40px;border-radius:10px;text-decoration:none;font-weight:bold;font-size:15px;">
                                            💳 شارژ کیف پول
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="font-size:12px;color:#9ca3af;text-align:center;margin:20px 0 0;">
                                در صورت داشتن سؤال، با پشتیبانی <?php echo esc_html($site_name); ?> در تماس باشید.
                            </p>
                        </td>
                    </tr>

                    <!-- فوتر -->
                    <tr>
                        <td style="background:#f9fafb;padding:20px 30px;text-align:center;border-top:1px solid #e5e7eb;">
                            <p style="margin:0;color:#9ca3af;font-size:12px;line-height:1.8;">
                                این ایمیل به‌صورت خودکار از سیستم <?php echo esc_html($site_name); ?> ارسال شده است.<br>
                                لطفاً به این ایمیل پاسخ ندهید.<br>
                                © <?php echo date('Y'); ?> <?php echo esc_html($site_name); ?>
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>