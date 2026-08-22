<?php
/**
 * قالب ایمیل قطع (تعلیق) سرویس
 * متغیرهای در دسترس: $user_name, $domain, $site_name, $login_url
 */
if (!defined('ABSPATH')) exit;
?>
<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعلیق سرویس CDN</title>
</head>
<body style="margin:0;padding:0;font-family:Tahoma,Arial,sans-serif;background:#f5f5f5;direction:rtl;">
    <table role="presentation" style="width:100%;border-collapse:collapse;background:#f5f5f5;padding:30px 15px;">
        <tr>
            <td align="center">
                <table role="presentation" style="max-width:600px;width:100%;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.08);">

                    <!-- هدر -->
                    <tr>
                        <td style="background:#009595;padding:40px 30px;text-align:center;">
                            <div style="font-size:56px;line-height:1;">🔴</div>
                            <h1 style="color:#fff;margin:20px 0 0;font-size:24px;font-weight:bold;">
                                سرویس شما موقتاً معلق شد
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
                                متأسفانه به دلیل اتمام موجودی کیف پول شما، سرویس CDN دامنه زیر به‌طور موقت معلق شد:
                            </p>

                            <!-- کارت دامنه -->
                            <table role="presentation" style="width:100%;margin:24px 0;">
                                <tr>
                                    <td style="background:#e8f7f7;padding:24px;border-radius:12px;text-align:center;border-right:4px solid #009595;">
                                        <div style="font-size:13px;color:#007575;margin-bottom:8px;">🌐 دامنه معلق شده</div>
                                        <div style="font-size:22px;font-weight:800;color:#7f1d1d;font-family:monospace;direction:ltr;">
                                            <?php echo esc_html($domain); ?>
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- تایم‌لاین قطع سرویس -->
                            <div style="background:#e8f7f7;border-right:4px solid #009595;padding:20px;border-radius:8px;margin:24px 0;">
                                <strong style="color:#92400e;font-size:14px;">⏰ زمان‌بندی قطع تدریجی سرویس:</strong>
                                <table style="width:100%;margin-top:12px;font-size:13px;color:#78350f;">
                                    <tr style="border-bottom:1px solid #fde68a;">
                                        <td style="padding:8px 0;">✅ <strong>هم‌اکنون:</strong></td>
                                        <td style="padding:8px 0;">امکان تغییر تنظیمات محدود شد</td>
                                    </tr>
                                    <tr style="border-bottom:1px solid #fde68a;">
                                        <td style="padding:8px 0;">⏳ <strong>پس از ۲۴ ساعت:</strong></td>
                                        <td style="padding:8px 0;">نماد ابر خاموش می‌شود</td>
                                    </tr>
                                    <tr style="border-bottom:1px solid #fde68a;">
                                        <td style="padding:8px 0;">⚠️ <strong>پس از ۲ هفته:</strong></td>
                                        <td style="padding:8px 0;">سرویس DNS غیرفعال می‌شود</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:8px 0;color:#009595;">❌ <strong>پس از ۱ ماه:</strong></td>
                                        <td style="padding:8px 0;color:#009595;font-weight:bold;">داده‌ها به‌طور دائم حذف می‌شوند</td>
                                    </tr>
                                </table>
                            </div>

                            <div style="background:#e8f7f7;border-right:4px solid #009595;padding:16px 20px;border-radius:8px;margin:24px 0;">
                                <strong style="color:#1e40af;">💡 راه‌حل سریع:</strong>
                                <p style="color:#1e3a8a;font-size:13px;margin:8px 0 0;line-height:1.8;">
                                    برای فعال‌سازی مجدد سرویس، کافی است وارد پنل کاربری شده و کیف پول خود را شارژ کنید.
                                    سرویس بلافاصله پس از شارژ، مجدداً فعال می‌شود.
                                </p>
                            </div>

                            <!-- دکمه شارژ -->
                            <table role="presentation" style="width:100%;margin:30px 0 20px;">
                                <tr>
                                    <td align="center">
                                        <a href="<?php echo esc_url($login_url); ?>"
                                           style="display:inline-block;background:#009595;color:#fff;padding:14px 40px;border-radius:10px;text-decoration:none;font-weight:bold;font-size:15px;">
                                            🔄 شارژ و فعال‌سازی مجدد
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