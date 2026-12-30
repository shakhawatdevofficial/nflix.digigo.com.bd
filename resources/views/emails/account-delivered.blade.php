<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Digigo Subscription</title>
</head>
<body style="margin: 0; padding: 0; background-color: #141415; font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #f0f2f5;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #141415; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 520px; background-color: #1b1c1f; border: 1px solid #2d2f33; border-radius: 16px; overflow: hidden;">
                    <!-- Header -->
                    <tr>
                        <td style="padding: 24px 28px; border-bottom: 1px solid #2d2f33; text-align: center;">
                            <div style="display: inline-block; background-color: #00b24b; color: #ffffff; font-size: 12px; font-weight: 800; letter-spacing: 0.02em; padding: 6px 14px; border-radius: 999px; margin-bottom: 14px;">
                                Digigo
                            </div>
                            <div style="margin-bottom: 14px;">
                                <img src="{{ $message->embed(public_path('images/netflix-logo.png')) }}" alt="Netflix" width="120" style="display: inline-block; width: 120px; height: auto; border: 0;">
                            </div>
                            <h1 style="margin: 0; font-size: 20px; font-weight: 800; color: #f0f2f5;">
                                Your Subscription Is Ready
                            </h1>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding: 26px 28px;">
                            <p style="margin: 0 0 14px; font-size: 14px; line-height: 1.5; color: #f0f2f5;">
                                Hello <strong>{{ $order->name }}</strong>,
                            </p>
                            <p style="margin: 0 0 22px; font-size: 14px; line-height: 1.55; color: #9aa1b1;">
                                Thank you for purchasing a subscription from <strong style="color: #f0f2f5;">Digigo</strong>. Your account details are below:
                            </p>

                            <!-- Account Box -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #2e3035; border: 1px solid #00b24b; border-radius: 12px; padding: 16px; margin-bottom: 16px;">
                                <tr>
                                    <td style="padding: 8px 12px 2px; font-size: 12px; color: #9aa1b1;">Email</td>
                                </tr>
                                <tr>
                                    <td style="padding: 0 12px 12px; font-size: 16px; font-weight: 700; font-family: monospace; color: #f0f2f5; word-break: break-all;">{{ $account->userid }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 8px 12px 2px; font-size: 12px; color: #9aa1b1;">Password</td>
                                </tr>
                                <tr>
                                    <td style="padding: 0 12px 12px; font-size: 16px; font-weight: 700; font-family: monospace; color: #f0f2f5; word-break: break-all;">{{ $account->password }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 8px 12px 2px; font-size: 12px; color: #9aa1b1;">Valid Until (Bangladesh time)</td>
                                </tr>
                                <tr>
                                    <td style="padding: 0 12px 8px; font-size: 14px; font-weight: 700; color: #4ade80;">{{ $account->formattedExpiry('d M Y, h:i A') }}</td>
                                </tr>
                            </table>

                            <!-- Order Box -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #2e3035; border: 1px solid #2d2f33; border-radius: 12px; padding: 16px;">
                                <tr>
                                    <td style="padding: 8px 12px; font-size: 13px; color: #9aa1b1; border-bottom: 1px solid #2d2f33;">Order ID</td>
                                    <td align="right" style="padding: 8px 12px; font-size: 13px; font-weight: 700; color: #f0f2f5; border-bottom: 1px solid #2d2f33;">{{ $orderCode }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 8px 12px; font-size: 13px; color: #9aa1b1;">Coupon Code</td>
                                    <td align="right" style="padding: 8px 12px; font-size: 13px; font-weight: 700; font-family: monospace; color: #00b24b;">{{ $order->coupon_code }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding: 18px 28px; border-top: 1px solid #2d2f33; text-align: center; font-size: 12px; color: #9aa1b1;">
                            &copy; {{ date('Y') }} Digigo. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
