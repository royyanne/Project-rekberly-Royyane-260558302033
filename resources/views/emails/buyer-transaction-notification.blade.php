<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $notificationTitle }} — REKBERLY</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:24px 12px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background-color:#ffffff;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;">
                    <tr>
                        <td style="background-color:#1d4ed8;padding:20px 28px;color:#ffffff;">
                            <div style="font-size:20px;font-weight:700;letter-spacing:-0.5px;">REKBERLY</div>
                            <div style="font-size:12px;color:#dbeafe;margin-top:2px;">Transaksi Nyaman, Semua Jadi Aman.</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 12px 0;font-size:18px;color:#0f172a;">{{ $notificationTitle }}</h1>
                            <p style="margin:0 0 20px 0;font-size:14px;line-height:1.6;color:#334155;">{{ $notificationMessage }}</p>

                            @if($transaction)
                                <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px;margin-bottom:20px;font-size:13px;">
                                    <tr>
                                        <td style="padding:4px 0;color:#64748b;">Kode Transaksi</td>
                                        <td align="right" style="padding:4px 0;font-weight:700;color:#0f172a;font-family:monospace;">{{ $transaction->code }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:4px 0;color:#64748b;">Barang / Jasa</td>
                                        <td align="right" style="padding:4px 0;font-weight:600;color:#0f172a;">{{ $transaction->title }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:4px 0;color:#64748b;">Total Nominal</td>
                                        <td align="right" style="padding:4px 0;font-weight:700;color:#1d4ed8;">{{ $transaction->formattedTotalAmount() }}</td>
                                    </tr>
                                </table>
                            @endif

                            @if($actionUrl)
                                <div style="text-align:center;margin:24px 0 8px 0;">
                                    <a href="{{ $actionUrl }}" style="display:inline-block;background-color:#2563eb;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;padding:12px 24px;border-radius:10px;">
                                        Lihat Detail Transaksi
                                    </a>
                                </div>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f8fafc;padding:16px 28px;border-top:1px solid #e2e8f0;font-size:11px;color:#64748b;text-align:center;">
                            Email ini dikirim otomatis oleh sistem notifikasi REKBERLY. Jangan bagikan tautan transaksi Anda kepada pihak yang tidak berkepentingan.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
