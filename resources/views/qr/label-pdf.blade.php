<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>QR Label {{ $passport->tracking_number }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; margin: 10px; color: #202923; }
        .box { border: 1.5px solid #207027; padding: 8px; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: middle; }
        .org { font-size: 9px; font-weight: bold; color: #207027; }
        .ref { font-size: 13px; font-weight: bold; margin: 4px 0; }
        .meta { font-size: 8.5px; color: #4A554E; line-height: 1.35; }
    </style>
</head>
<body>
<div class="box">
    <table>
        <tr>
            <td style="width:92px;">
                <img src="data:image/svg+xml;base64,{{ $qrSvgBase64 }}" width="86" height="86" alt="QR">
            </td>
            <td style="padding-left:8px;">
                <div class="org">NIGERIA IMMIGRATION SERVICE - DFU</div>
                <div class="ref">{{ $passport->tracking_number }}</div>
                <div class="meta">
                    Document: {{ $passport->passportType->code }} / {{ $passport->issuingCountry->iso3 }}<br>
                    Vault Slot: {{ $passport->currentStorageLocation?->location_code ?? 'PENDING' }}<br>
                    Logged: {{ $passport->created_at?->format('Y-m-d') }}<br>
                    <em>NIS Document Fraud Unit - Authorised Access Only</em>
                </div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
