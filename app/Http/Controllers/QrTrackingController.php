<?php

namespace App\Http\Controllers;

use App\Models\Passport;
use App\Services\AuditService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\Response;

class QrTrackingController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function scanner(Request $request): View
    {
        abort_unless($request->user()->can('passports.view'), 403);

        return view('qr.scanner');
    }

    public function lookup(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('passports.view'), 403);

        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:255'],
        ]);

        $input = trim($validated['reference']);

        // Extract opaque token if a full QR URL was scanned or pasted
        if (preg_match('#/qr/resolve/([A-Za-z0-9]+)#', $input, $matches)) {
            $input = $matches[1];
        }

        $passport = Passport::query()
            ->where('qr_token', $input)
            ->orWhere('tracking_number', strtoupper($input))
            ->first();

        if (! $passport) {
            return back()->withErrors(['reference' => 'No passport record matched that QR token or tracking reference.'])->withInput();
        }

        $this->audit->log(
            category: 'passport',
            action: 'qr_lookup',
            description: "Officer {$request->user()->service_number} located passport {$passport->tracking_number} via QR/manual tracking lookup.",
            auditable: $passport,
            actor: $request->user()
        );

        return redirect()->route('passports.show', $passport);
    }

    public function resolveToken(Request $request, string $token): RedirectResponse
    {
        abort_unless($request->user()->can('passports.view'), 403);

        $passport = Passport::where('qr_token', $token)->firstOrFail();

        $this->audit->log(
            category: 'passport',
            action: 'qr_scan_resolved',
            description: "Authenticated officer {$request->user()->service_number} scanned opaque QR code for {$passport->tracking_number}.",
            auditable: $passport,
            actor: $request->user()
        );

        return redirect()->route('passports.show', $passport);
    }

    public function printLabel(Request $request, Passport $passport): Response
    {
        abort_unless($request->user()->can('passports.print_qr'), 403);

        $passport->load(['issuingCountry', 'passportType', 'currentStorageLocation']);
        // QR encodes ONLY the opaque tracking route — zero passport holder PII!
        $qrUrl = route('qr.resolve', ['token' => $passport->qr_token]);
        $qrSvgBase64 = base64_encode((string) QrCode::format('svg')->size(180)->margin(1)->generate($qrUrl));

        $this->audit->log(
            category: 'passport',
            action: 'qr_label_printed',
            description: "Printed identification QR label for passport {$passport->tracking_number}.",
            auditable: $passport,
            actor: $request->user()
        );

        if ($request->boolean('pdf')) {
            $pdf = Pdf::loadView('qr.label-pdf', [
                'passport' => $passport,
                'qrSvgBase64' => $qrSvgBase64,
            ])->setPaper([0, 0, 288, 198]); // 4x2.75 inch archival thermal/label stock

            return $pdf->download("QR-Label-{$passport->tracking_number}.pdf");
        }

        return response()->view('qr.label', [
            'passport' => $passport,
            'qrSvgBase64' => $qrSvgBase64,
        ]);
    }
}
