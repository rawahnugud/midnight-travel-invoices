<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VerifyInvoiceController extends Controller
{
    public function __invoke(Request $request, string $id)
    {
        abort_unless($request->hasValidSignature(false), 404);
        $invoice = Invoice::with('lineItems')->find($id);

        $response = response()->view('invoices.verify', ['invoice' => $invoice], $invoice ? 200 : 410)
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');

        if ($request->isMethod('GET')) {
            try {
                $this->record($request, $id, $invoice);
            } catch (\Throwable $error) {
                // A logging failure must never suppress a cancellation warning.
                logger()->warning('Invoice check could not be saved', ['exception_type' => get_class($error)]);
            }
        }

        return $response;
    }

    private function record(Request $request, string $id, ?Invoice $invoice): void
    {
        $ua = strtolower(substr((string) $request->userAgent(), 0, 512));
        $purpose = $request->header('Sec-Purpose').' '.$request->header('Purpose');
        $automatic = preg_match('/bot|crawl|spider|preview|facebookexternalhit|whatsapp|scanner|headless|curl|wget|python-requests/', $ua)
            || stripos($purpose, 'prefetch') !== false;
        $browser = match (true) {
            str_contains($ua, 'edg') => 'Edge',
            str_contains($ua, 'opr/') => 'Opera',
            str_contains($ua, 'firefox'), str_contains($ua, 'fxios') => 'Firefox',
            str_contains($ua, 'chrome'), str_contains($ua, 'crios') => 'Chrome',
            str_contains($ua, 'safari') => 'Safari',
            default => '—',
        };
        $os = match (true) {
            str_contains($ua, 'android') => 'Android',
            str_contains($ua, 'iphone'), str_contains($ua, 'ipad') => 'iOS',
            str_contains($ua, 'windows') => 'Windows',
            str_contains($ua, 'macintosh') => 'macOS',
            str_contains($ua, 'linux') => 'Linux',
            default => '—',
        };
        preg_match('/^[a-z]{2,3}(?:-[a-z]{2,4})?(?=[,; ]|$)/i', (string) $request->header('Accept-Language'), $language);
        $ip = $request->ip();
        $network = null;
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            $bytes = inet_pton($ip);
            $v4 = strlen($bytes) === 4;
            $network = inet_ntop(substr($bytes, 0, $v4 ? 3 : 6).str_repeat("\0", $v4 ? 1 : 10)).($v4 ? '/24' : '/48');
        }

        DB::table('invoice_checks')->insert([
            'invoice_id' => $id,
            'checked_at' => now('UTC'),
            'result' => $invoice?->status ?? 'missing',
            'kind' => $automatic ? 'automatic' : ($request->user() ? 'team' : 'public'),
            'user_id' => $request->user()?->id,
            'client' => $browser.' · '.$os,
            'language' => $language[0] ?? null,
            'network' => $network,
        ]);
    }
}
