<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject ?? 'Notifikasi MarketTrust' }}</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f8fafc;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1e293b;
            line-height: 1.6;
        }
        .wrapper {
            width: 100%;
            background-color: #f8fafc;
            padding: 40px 16px;
        }
        .container {
            max-width: 580px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }
        .header {
            background-color: #0f172a;
            padding: 24px 32px;
            text-align: left;
        }
        .brand-title {
            color: #ffffff;
            font-size: 20px;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.025em;
        }
        .brand-subtitle {
            color: #94a3b8;
            font-size: 12px;
            margin: 2px 0 0 0;
        }
        .body-content {
            padding: 32px;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-radius: 9999px;
            background-color: #e0e7ff;
            color: #4338ca;
            margin-bottom: 16px;
        }
        .greeting {
            font-size: 16px;
            font-weight: 600;
            color: #0f172a;
            margin: 0 0 12px 0;
        }
        .message-text {
            font-size: 15px;
            color: #334155;
            margin: 0 0 24px 0;
            line-height: 1.6;
        }
        .card-details {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px 20px;
            margin-bottom: 24px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            font-size: 13px;
            border-bottom: 1px solid #f1f5f9;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            color: #64748b;
            font-weight: 500;
        }
        .detail-value {
            color: #0f172a;
            font-weight: 600;
            text-align: right;
        }
        .btn-wrapper {
            text-align: center;
            margin: 32px 0 16px 0;
        }
        .btn-primary {
            display: inline-block;
            background-color: #2563eb;
            color: #ffffff !important;
            font-weight: 600;
            font-size: 14px;
            text-decoration: none;
            padding: 12px 28px;
            border-radius: 8px;
        }
        .footer {
            background-color: #f1f5f9;
            padding: 24px 32px;
            font-size: 12px;
            color: #64748b;
            text-align: center;
            border-top: 1px solid #e2e8f0;
        }
        .footer p {
            margin: 4px 0;
        }
        .security-badge {
            color: #16a34a;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="container">
            <!-- Header Brand -->
            <div class="header">
                <table width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td>
                            <div class="brand-title">🛡️ MarketTrust</div>
                            <div class="brand-subtitle">Platform Rekber & Escrow Terpercaya</div>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- Content Area -->
            <div class="body-content">
                @php
                    $eventEnum = \App\Enums\NotificationEventType::tryFrom($notification->event_type);
                    $eventLabel = $eventEnum ? $eventEnum->label() : 'Notifikasi Sistem';
                @endphp

                <div class="badge">{{ $eventLabel }}</div>

                <div class="greeting">Halo, {{ $notification->user->username ?? 'Pengguna MarketTrust' }}</div>

                <div class="message-text">
                    {{ $notification->message }}
                </div>

                @if($notification->transaction_id || $itemTitle || $amountFormatted)
                    <div class="card-details">
                        <table width="100%" cellpadding="0" cellspacing="0" border="0">
                            @if($notification->transaction_id)
                                <tr>
                                    <td class="detail-label" style="padding: 6px 0; color: #64748b; font-size: 13px;">ID Transaksi:</td>
                                    <td class="detail-value" style="padding: 6px 0; color: #0f172a; font-size: 13px; font-weight: 600; text-align: right;">#{{ $notification->transaction_id }}</td>
                                </tr>
                            @endif

                            @if($itemTitle)
                                <tr>
                                    <td class="detail-label" style="padding: 6px 0; color: #64748b; font-size: 13px;">Item / Produk:</td>
                                    <td class="detail-value" style="padding: 6px 0; color: #0f172a; font-size: 13px; font-weight: 600; text-align: right;">{{ $itemTitle }}</td>
                                </tr>
                            @endif

                            @if($amountFormatted)
                                <tr>
                                    <td class="detail-label" style="padding: 6px 0; color: #64748b; font-size: 13px;">Total Nilai:</td>
                                    <td class="detail-value" style="padding: 6px 0; color: #16a34a; font-size: 14px; font-weight: 700; text-align: right;">{{ $amountFormatted }}</td>
                                </tr>
                            @endif
                        </table>
                    </div>
                @endif

                @if(!empty($actionUrl))
                    <div class="btn-wrapper">
                        <!--[if mso]>
                        <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ $actionUrl }}" style="height:44px;v-text-anchor:middle;width:220px;" arcsize="18%" stroke="f" fillcolor="#2563eb">
                        <w:anchorlock/>
                        <center style="color:#ffffff;font-family:sans-serif;font-size:14px;font-weight:bold;">{{ $actionText ?? 'Buka Detail' }}</center>
                        </v:roundrect>
                        <![endif]-->
                        <a href="{{ $actionUrl }}" class="btn-primary" style="display: inline-block; background-color: #2563eb; color: #ffffff !important; font-weight: 600; font-size: 14px; text-decoration: none; padding: 12px 28px; border-radius: 8px;">
                            {{ $actionText ?? 'Buka Detail' }} &rarr;
                        </a>
                    </div>
                @endif
            </div>

            <!-- Footer & Security Notice -->
            <div class="footer">
                <p><span class="security-badge">🔒 Escrow Protected:</span> Dana transaksi diamankan secara ketat oleh sistem MarketTrust sampai pembeli menerima pesanan dengan baik.</p>
                <p>Jangan pernah bertransaksi atau melakukan transfer langsung tanpa melalui sistem Rekber resmi MarketTrust.</p>
                <p style="margin-top: 12px; font-size: 11px; color: #94a3b8;">Email ini dibuat secara otomatis oleh sistem notifikasi MarketTrust. Mohon tidak membalas email ini.</p>
            </div>
        </div>
    </div>
</body>
</html>
