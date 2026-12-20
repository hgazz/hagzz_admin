<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Academies;
use App\Models\CampaignClick;
use App\Models\CampaignLead;
use App\Models\CampaignLink;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CampaignTrackingController extends Controller
{
    private const DEFAULT_LANDING_BASE = 'https://hagzz.el7lm.com';

    public function index(Request $request)
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'source' => trim((string) $request->query('source', '')),
            'campaign' => trim((string) $request->query('campaign', '')),
            'status' => trim((string) $request->query('status', 'all')),
        ];

        $tablesReady = Schema::hasTable('campaign_links')
            && Schema::hasTable('campaign_clicks')
            && Schema::hasColumn('academies', 'referral_code');

        if (!$tablesReady) {
            return view('Admin.pages.campaigns.index', [
                'tablesReady' => false,
                'rows' => collect(),
                'filters' => $filters,
                'sources' => collect(),
                'campaigns' => collect(),
                'metrics' => [
                    'total_codes' => 0,
                    'total_clicks' => 0,
                    'direct_clicks' => 0,
                    'converted_codes' => 0,
                    'total_conversions' => 0,
                    'conversion_rate' => 0,
                    'unattributed_signups' => 0,
                ],
                'recentClicks' => collect(),
                'unattributedAcademies' => collect(),
            ]);
        }

        $dataset = $this->buildDataset($filters);

        $leadsReady = Schema::hasTable('campaign_leads');

        return view('Admin.pages.campaigns.index', [
            'tablesReady' => true,
            'leadsReady' => $leadsReady,
            'rows' => $dataset['rows'],
            'filters' => $filters,
            'sources' => $dataset['sources'],
            'campaigns' => $dataset['campaigns'],
            'metrics' => $dataset['metrics'],
            'recentLeads' => $leadsReady ? CampaignLead::query()->orderByDesc('id')->limit(50)->get() : collect(),
            'recentClicks' => CampaignClick::query()->orderByDesc('id')->limit(20)->get(),
            'unattributedAcademies' => Academies::query()
                ->whereNull('referral_code')
                ->whereNotNull('signup_campaign')
                ->orderByDesc('id')
                ->limit(20)
                ->get(),
        ]);
    }

    public function storeLink(Request $request)
    {
        $validated = $request->validate([
            'ref_code' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'label' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'source' => ['required', 'string', 'max:100'],
            'campaign' => ['required', 'string', 'max:100'],
            'trial_months' => ['nullable', 'integer', 'min:1', 'max:24'],
        ]);

        $refCode = trim($validated['ref_code']);
        CampaignLink::updateOrCreate(
            ['ref_code' => $refCode],
            [
                'label' => $validated['label'] ?? null,
                'contact_name' => $validated['contact_name'] ?? null,
                'contact_phone' => $validated['contact_phone'] ?? null,
                'contact_email' => $validated['contact_email'] ?? null,
                'source' => trim($validated['source']),
                'campaign' => trim($validated['campaign']),
                'trial_months' => (int) ($validated['trial_months'] ?? 6),
                'created_by' => auth('admin')->id(),
            ]
        );

        session()->flash('success', app()->getLocale() === 'ar'
            ? "تم حفظ وتوليد رابط الحملة للكود: {$refCode}"
            : "Campaign link saved for code: {$refCode}");

        return redirect()->route('admin.campaigns.index');
    }

    public function bulkImport(Request $request)
    {
        $validated = $request->validate([
            'bulk_rows' => ['required', 'string', 'max:200000'],
            'source' => ['required', 'string', 'max:100'],
            'campaign' => ['required', 'string', 'max:100'],
            'trial_months' => ['nullable', 'integer', 'min:1', 'max:24'],
        ]);

        $source = trim($validated['source']);
        $campaign = trim($validated['campaign']);
        $trialMonths = (int) ($validated['trial_months'] ?? 6);
        $adminId = auth('admin')->id();

        $lines = preg_split('/\r\n|\r|\n/', $validated['bulk_rows']);
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '') {
                continue;
            }

            $delimiter = str_contains($line, "\t") ? "\t" : (str_contains($line, ',') ? ',' : ';');
            $cols = array_map('trim', explode($delimiter, $line));

            $rawCode = $cols[0] ?? '';
            $lowerFirst = strtolower($rawCode);
            if (in_array($lowerFirst, ['ref', 'ref_code', 'code', 'id', 'كود', 'الرمز'], true)) {
                continue;
            }

            $sanitized = preg_replace('/\s+/', '_', $rawCode);
            $sanitized = preg_replace('/[^A-Za-z0-9_\-]/', '', $sanitized);
            $sanitized = substr((string) $sanitized, 0, 100);

            if ($sanitized === '') {
                $skipped++;
                continue;
            }

            $label = isset($cols[1]) && $cols[1] !== '' ? substr($cols[1], 0, 255) : null;
            $phone = isset($cols[2]) && $cols[2] !== '' ? substr($cols[2], 0, 50) : null;
            $email = isset($cols[3]) && filter_var($cols[3], FILTER_VALIDATE_EMAIL) ? $cols[3] : null;

            $existing = CampaignLink::where('ref_code', $sanitized)->first();
            if ($existing) {
                $existing->update([
                    'label' => $label ?? $existing->label,
                    'contact_phone' => $phone ?? $existing->contact_phone,
                    'contact_email' => $email ?? $existing->contact_email,
                    'source' => $source,
                    'campaign' => $campaign,
                    'trial_months' => $trialMonths,
                ]);
                $updated++;
            } else {
                CampaignLink::create([
                    'ref_code' => $sanitized,
                    'label' => $label,
                    'contact_phone' => $phone,
                    'contact_email' => $email,
                    'source' => $source,
                    'campaign' => $campaign,
                    'trial_months' => $trialMonths,
                    'created_by' => $adminId,
                ]);
                $created++;
            }
        }

        $msg = app()->getLocale() === 'ar'
            ? "تم استيراد {$created} رابط جديد وتحديث {$updated}" . ($skipped > 0 ? " (تم تخطي {$skipped} سطر غير صالح)" : '')
            : "Imported {$created} new link(s), updated {$updated}" . ($skipped > 0 ? " ({$skipped} invalid skipped)" : '');

        session()->flash('success', $msg);
        return redirect()->route('admin.campaigns.index');
    }

    public function destroyLink(CampaignLink $campaignLink)
    {
        $code = $campaignLink->ref_code;
        $campaignLink->delete();

        session()->flash('success', app()->getLocale() === 'ar'
            ? "تم حذف الرابط: {$code}"
            : "Deleted link: {$code}");

        return redirect()->route('admin.campaigns.index');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'source' => trim((string) $request->query('source', '')),
            'campaign' => trim((string) $request->query('campaign', '')),
            'status' => trim((string) $request->query('status', 'all')),
        ];

        $dataset = $this->buildDataset($filters);
        $filename = 'hagzz-campaigns-report-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($dataset) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for proper Arabic display in Excel & Google Sheets
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ref_code',
                'label',
                'source',
                'campaign',
                'tracking_url',
                'clicks_count',
                'converted',
                'registered_at',
                'academy_name',
                'players_count',
                'registered_phone',
                'registered_email',
                'trial_months',
                'trial_ends_at',
            ]);

            foreach ($dataset['rows'] as $row) {
                fputcsv($out, [
                    $row['ref_code'],
                    $row['label'] ?? '',
                    $row['source'] ?? '',
                    $row['campaign'] ?? '',
                    $row['tracking_url'],
                    $row['clicks_count'],
                    $row['converted'] ? 'Yes' : 'No',
                    $row['registered_at'] ?? '',
                    $row['registered_academy_name'] ?? '',
                    $row['players_count'] ?? '',
                    $row['registered_phone'] ?? '',
                    $row['registered_email'] ?? '',
                    $row['trial_months'],
                    $row['trial_ends_at'] ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildDataset(array $filters): array
    {
        $links = CampaignLink::query()->orderByDesc('id')->get()->keyBy('ref_code');

        $clickStats = CampaignClick::query()
            ->select(
                'ref_code',
                DB::raw('COUNT(*) as clicks_count'),
                DB::raw('MAX(created_at) as last_click_at'),
                DB::raw('MAX(source) as last_source'),
                DB::raw('MAX(campaign) as last_campaign')
            )
            ->whereNotNull('ref_code')
            ->where('ref_code', '!=', '')
            ->groupBy('ref_code')
            ->get()
            ->keyBy('ref_code');

        $totalClicks = CampaignClick::query()->count();
        $directClicks = CampaignClick::query()
            ->where(function ($q) {
                $q->whereNull('ref_code')->orWhere('ref_code', '');
            })
            ->count();

        $convertedAcademies = Academies::query()
            ->whereNotNull('referral_code')
            ->where('referral_code', '!=', '')
            ->orderByDesc('id')
            ->get()
            ->groupBy('referral_code');

        $leadsReady = Schema::hasTable('campaign_leads');
        $leadsByCode = $leadsReady
            ? CampaignLead::query()
                ->whereNotNull('ref_code')
                ->where('ref_code', '!=', '')
                ->orderByDesc('id')
                ->get()
                ->groupBy('ref_code')
            : collect();
        $unattributedLeads = $leadsReady
            ? CampaignLead::query()
                ->where(function ($q) {
                    $q->whereNull('ref_code')->orWhere('ref_code', '');
                })
                ->count()
            : 0;

        $unattributedSignups = Academies::query()
            ->where(function ($q) {
                $q->whereNull('referral_code')->orWhere('referral_code', '');
            })
            ->whereNotNull('signup_campaign')
            ->count() + $unattributedLeads;

        $allCodes = collect()
            ->merge($links->keys())
            ->merge($clickStats->keys())
            ->merge($convertedAcademies->keys())
            ->merge($leadsByCode->keys())
            ->filter(fn ($c) => is_string($c) && trim($c) !== '')
            ->unique()
            ->values();

        $landingBase = self::DEFAULT_LANDING_BASE;

        /** @var Collection<int, array<string, mixed>> $allRows */
        $allRows = $allCodes->map(function (string $refCode) use ($links, $clickStats, $convertedAcademies, $leadsByCode, $landingBase) {
            $link = $links->get($refCode);
            $stat = $clickStats->get($refCode);
            $academiesForCode = $convertedAcademies->get($refCode, collect());
            $leadsForCode = $leadsByCode->get($refCode, collect());
            $firstAcademy = $academiesForCode->first();
            $firstLead = $leadsForCode->first();

            $source = $link?->source ?: ($firstLead?->source ?: ($firstAcademy?->signup_source ?: ($stat?->last_source ?: 'sms')));
            $campaign = $link?->campaign ?: ($firstLead?->campaign ?: ($firstAcademy?->signup_campaign ?: ($stat?->last_campaign ?: '6months_free')));
            $trialMonths = (int) ($link?->trial_months ?: ($firstLead?->trial_months ?: ($firstAcademy?->trial_months ?: 6)));

            $academyName = null;
            if ($firstAcademy) {
                $academyName = $firstAcademy->getTranslation('commercial_name', app()->getLocale(), false)
                    ?: $firstAcademy->getTranslation('commercial_name', 'ar', false)
                    ?: $firstAcademy->getTranslation('commercial_name', 'en', false)
                    ?: $firstAcademy->name;
            } elseif ($firstLead) {
                $academyName = $firstLead->academy_name ?: $firstLead->name;
            }

            $isConverted = $academiesForCode->isNotEmpty() || $leadsForCode->isNotEmpty();

            return [
                'link_id' => $link?->id,
                'ref_code' => $refCode,
                'label' => $link?->label,
                'contact_name' => $link?->contact_name,
                'contact_phone' => $link?->contact_phone,
                'contact_email' => $link?->contact_email,
                'source' => $source,
                'campaign' => $campaign,
                'trial_months' => $trialMonths,
                'tracking_url' => $landingBase . '/s/' . urlencode($refCode),
                'clicks_count' => (int) ($stat?->clicks_count ?? 0),
                'last_click_at' => $stat?->last_click_at,
                'converted' => $isConverted,
                'conversions_count' => $academiesForCode->count() + $leadsForCode->count(),
                'registered_at' => $firstLead?->created_at?->format('Y-m-d H:i') ?? $firstAcademy?->created_at?->format('Y-m-d H:i'),
                'registered_academy_id' => $firstAcademy?->id,
                'registered_academy_name' => $academyName,
                'players_count' => $firstLead?->players_count,
                'registered_phone' => $firstLead?->phone ?? $firstAcademy?->phone,
                'registered_email' => $firstAcademy?->email,
                'trial_ends_at' => $firstAcademy?->trial_ends_at?->format('Y-m-d'),
            ];
        });

        $sources = $allRows->pluck('source')->filter()->unique()->sort()->values();
        $campaigns = $allRows->pluck('campaign')->filter()->unique()->sort()->values();

        $totalCodes = $allRows->count();
        $convertedCodes = $allRows->where('converted', true)->count();
        $totalConversions = $allRows->sum('conversions_count') + $unattributedSignups;
        $conversionRate = $totalCodes > 0 ? round(($convertedCodes / $totalCodes) * 100, 1) : 0;

        $filtered = $allRows->filter(function (array $row) use ($filters) {
            if ($filters['search'] !== '') {
                $needle = mb_strtolower($filters['search']);
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $row['ref_code'],
                    $row['label'],
                    $row['contact_phone'],
                    $row['contact_email'],
                    $row['registered_academy_name'],
                    $row['registered_phone'],
                    $row['registered_email'],
                ])));
                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }

            if ($filters['source'] !== '' && $row['source'] !== $filters['source']) {
                return false;
            }

            if ($filters['campaign'] !== '' && $row['campaign'] !== $filters['campaign']) {
                return false;
            }

            if ($filters['status'] === 'converted' && !$row['converted']) {
                return false;
            }

            if ($filters['status'] === 'not_converted' && $row['converted']) {
                return false;
            }

            return true;
        })->sortByDesc(function (array $row) {
            return [$row['converted'] ? 1 : 0, $row['clicks_count'], $row['link_id'] ?? 0];
        })->values();

        return [
            'rows' => $filtered,
            'sources' => $sources,
            'campaigns' => $campaigns,
            'metrics' => [
                'total_codes' => $totalCodes,
                'total_clicks' => $totalClicks,
                'direct_clicks' => $directClicks,
                'converted_codes' => $convertedCodes,
                'total_conversions' => $totalConversions,
                'conversion_rate' => $conversionRate,
                'unattributed_signups' => $unattributedSignups,
            ],
        ];
    }
}
