<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Release Receipt — {{ $receipt->receipt_number }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #202923; margin: 24px; }
        .hdr { border-bottom: 2px solid #207027; padding-bottom: 10px; margin-bottom: 14px; }
        .title { font-size: 15px; font-weight: bold; color: #207027; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #E1E6E2; padding: 7px 9px; text-align: left; }
        th { background: #F5F7F5; font-size: 10px; text-transform: uppercase; color: #5A665D; width: 30%; }
        .ack { margin-top: 14px; padding: 10px; border: 1px solid #C5DEC7; background: #ECF5ED; font-size: 11px; }
        .sig-table { margin-top: 28px; }
        .sig-table td { border: none; padding-top: 24px; width: 50%; }
        .sig-line { border-top: 1px solid #202923; width: 80%; padding-top: 4px; font-size: 10px; }
    </style>
</head>
<body>
    @php($nisLogoBase64 = file_exists(public_path('images/nis-logo.png')) ? base64_encode(file_get_contents(public_path('images/nis-logo.png'))) : null)
    <div class="hdr">
        <table style="border:none;margin:0;">
            <tr>
                @if($nisLogoBase64)
                    <td style="border:none;padding:0 12px 0 0;width:54px;vertical-align:middle;">
                        <img src="data:image/png;base64,{{ $nisLogoBase64 }}" width="50" height="50" alt="NIS Logo">
                    </td>
                @endif
                <td style="border:none;padding:0;vertical-align:middle;">
                    <div class="title">NIGERIA IMMIGRATION SERVICE — DOCUMENT FRAUD UNIT</div>
                    <div style="font-weight:bold;margin-top:3px;">OFFICIAL PASSPORT RELEASE RECEIPT</div>
                    <div style="font-size:10px;color:#5A665D;">Receipt No: {{ $receipt->receipt_number }} | Release Request: {{ $receipt->releaseRequest->request_ref }}</div>
                </td>
                <td style="border:none;padding:0;text-align:right;width:100px;">
                    <img src="data:image/svg+xml;base64,{{ $qrSvgBase64 }}" width="80" height="80" alt="QR">
                </td>
            </tr>
        </table>
    </div>

    <table>
        <tr><th>Passport Tracking Reference</th><td><strong>{{ $receipt->passport->tracking_number }}</strong></td></tr>
        <tr><th>Passport Number (Masked)</th><td>{{ $receipt->passport->passport_number_masked }} ({{ $receipt->passport->passportType->name }})</td></tr>
        <tr><th>Passport Holder Name</th><td>{{ $receipt->passport->holder->full_name }}</td></tr>
        <tr><th>Claimant / Recipient Name</th><td><strong>{{ $receipt->claimant_full_name }}</strong></td></tr>
        <tr><th>Verified Identification</th><td>{{ $receipt->claimant_id_type }} — {{ $receipt->claimant_id_masked }}</td></tr>
        <tr><th>Approving Officer</th><td>{{ $receipt->approver?->display_identity ?? 'N/A' }}</td></tr>
        <tr><th>Releasing Officer</th><td>{{ $receipt->releaser?->display_identity }}</td></tr>
        <tr><th>Release Timestamp</th><td>{{ $receipt->issued_at->format('d M Y H:i:s T') }}</td></tr>
        <tr><th>Integrity Digest (SHA-256)</th><td style="font-size:10px;">{{ $receipt->recipient_acknowledgement_hash }}</td></tr>
    </table>

    <div class="ack">
        <strong>Recipient Acknowledgement:</strong><br>
        {{ $receipt->acknowledgement_statement }}
    </div>

    <table class="sig-table">
        <tr>
            <td><div class="sig-line">Recipient Signature & Date</div></td>
            <td><div class="sig-line">Releasing Officer Signature & Official Stamp</div></td>
        </tr>
    </table>
</body>
</html>
