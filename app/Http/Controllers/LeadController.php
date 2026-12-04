<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadController extends Controller
{
    /** POST /leads from the landing page form (JSON). */
    public function store(Request $request): JsonResponse
    {
        // Honeypot: bots fill the hidden field. Answer as if it worked.
        if (filled($request->input('company_fax'))) {
            return response()->json(['ok' => true], 201);
        }

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'whatsapp' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9 ]{6,20}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'company_website' => ['nullable', 'string', 'max:190'],
            'meet_how' => ['required', 'string', 'max:80'],
            'setting_up' => ['required', 'string', 'max:80'],
            'start_when' => ['required', 'string', 'max:40'],
            'visas' => ['nullable', 'string', 'max:16'],
            'utm_source' => ['nullable', 'string', 'max:120'],
            'utm_medium' => ['nullable', 'string', 'max:120'],
            'utm_campaign' => ['nullable', 'string', 'max:190'],
            'utm_content' => ['nullable', 'string', 'max:190'],
            'page_url' => ['nullable', 'string', 'max:2000'],
            'referrer' => ['nullable', 'string', 'max:2000'],
            'device' => ['nullable', 'in:mobile,desktop'],
            'page_state' => ['nullable', 'string', 'max:16'],
            'form_location' => ['nullable', 'string', 'max:16'],
        ]);

        if (! $this->passesRecaptcha((string) $request->input('recaptcha_token'), $request->ip())) {
            return response()->json(['ok' => false, 'message' => 'Verification failed.'], 422);
        }

        Lead::create($data + [
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
        ]);

        return response()->json(['ok' => true], 201);
    }

    /** GET /admin/leads/export: CSV of the leads matching the dashboard filters. */
    public function export(Request $request): StreamedResponse
    {
        $filters = $request->only(['search', 'status', 'meet', 'setup', 'when', 'source', 'from', 'to']);
        $cols = ['id', 'created_at', 'status', 'full_name', 'whatsapp', 'email', 'company_website', 'meet_how', 'setting_up',
            'start_when', 'visas', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'device', 'page_state',
            'form_location', 'page_url', 'referrer', 'notes'];

        return response()->streamDownload(function () use ($filters, $cols) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads names correctly
            fputcsv($out, $cols);
            Lead::filtered($filters)->latest()->lazy(500)->each(function (Lead $l) use ($out, $cols) {
                fputcsv($out, array_map(function ($c) use ($l) {
                    $v = (string) $l->{$c};
                    // Stop spreadsheet formula injection
                    return preg_match('/^[=+\-@]/', $v) && $c !== 'whatsapp' ? "'".$v : $v;
                }, $cols));
            });
            fclose($out);
        }, 'gitex-leads-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function passesRecaptcha(string $token, ?string $ip): bool
    {
        $secret = config('admin.recaptcha_secret');
        if (! $secret) {
            return true;
        }
        if ($token === '') {
            return false;
        }

        try {
            $r = Http::asForm()->timeout(6)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => $secret, 'response' => $token, 'remoteip' => $ip,
            ])->json();
        } catch (\Throwable) {
            return true; // Google unreachable: keep the lead rather than lose it
        }

        return ($r['success'] ?? false) && ($r['score'] ?? 1) >= config('admin.recaptcha_min_score');
    }
}
