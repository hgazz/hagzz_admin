@extends('Admin.Layouts.master')
@section('title', trans('admin.campaigns.title'))
@section('content')
@php $isAr = session('locale', app()->getLocale()) === 'ar'; @endphp
<div class="middle-content container-xxl p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-1">{{ trans('admin.campaigns.title') }}</h1>
            <p class="text-muted mb-0">{{ trans('admin.campaigns.subtitle') }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.campaigns.export', $filters) }}" class="btn btn-success">
                <i class="fa-solid fa-file-csv me-1"></i> {{ trans('admin.campaigns.export_csv') }}
            </a>
        </div>
    </div>

    @if (!$tablesReady)
        <div class="alert alert-warning" role="alert">
            {{ trans('admin.campaigns.migration_pending') }}
        </div>
    @endif

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">{{ trans('admin.campaigns.metric_links') }}</div>
                    <div class="h3 fw-bold mb-0">{{ number_format($metrics['total_codes']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">{{ trans('admin.campaigns.metric_clicks') }}</div>
                    <div class="h3 fw-bold mb-0 text-primary">{{ number_format($metrics['total_clicks']) }}</div>
                    @if ($metrics['direct_clicks'] > 0)
                        <div class="small text-muted mt-1">{{ trans('admin.campaigns.direct_clicks_note', ['count' => $metrics['direct_clicks']]) }}</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">{{ trans('admin.campaigns.metric_conversions') }}</div>
                    <div class="h3 fw-bold mb-0 text-success">{{ number_format($metrics['total_conversions']) }}</div>
                    @if ($metrics['unattributed_signups'] > 0)
                        <div class="small text-muted mt-1">{{ trans('admin.campaigns.unattributed_note', ['count' => $metrics['unattributed_signups']]) }}</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">{{ trans('admin.campaigns.metric_rate') }}</div>
                    <div class="h3 fw-bold mb-0">{{ $metrics['conversion_rate'] }}%</div>
                </div>
            </div>
        </div>
    </div>

    @if ($tablesReady)
    <div class="card mb-4">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" id="campaignGenTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold" id="single-tab" data-bs-toggle="tab" data-bs-target="#single-pane" type="button" role="tab">
                        {{ trans('admin.campaigns.tab_single') }}
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold" id="bulk-tab" data-bs-toggle="tab" data-bs-target="#bulk-pane" type="button" role="tab">
                        {{ trans('admin.campaigns.tab_bulk') }}
                    </button>
                </li>
            </ul>
        </div>
        <div class="card-body tab-content">
            <div class="tab-pane fade show active" id="single-pane" role="tabpanel">
                <form method="POST" action="{{ route('admin.campaigns.links.store') }}" class="row g-3 align-items-end">
                    @csrf
                    <div class="col-md-2">
                        <label class="form-label" for="ref_code">{{ trans('admin.campaigns.ref_code') }} *</label>
                        <input id="ref_code" name="ref_code" type="text" dir="ltr" class="form-control" required maxlength="100" pattern="[A-Za-z0-9_\-]+" placeholder="CLUB_AL_SADD">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="label">{{ trans('admin.campaigns.label') }}</label>
                        <input id="label" name="label" type="text" class="form-control" maxlength="255" placeholder="{{ $isAr ? 'أكاديمية أو اسم المدرب' : 'Club or coach name' }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="contact_phone">{{ trans('admin.campaigns.phone') }}</label>
                        <input id="contact_phone" name="contact_phone" type="text" dir="ltr" class="form-control" maxlength="50" placeholder="+97455123456">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="contact_email">{{ trans('admin.campaigns.email') }}</label>
                        <input id="contact_email" name="contact_email" type="email" dir="ltr" class="form-control" maxlength="255" placeholder="info@club.com">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label" for="source">{{ trans('admin.campaigns.source') }}</label>
                        <input id="source" name="source" type="text" dir="ltr" class="form-control" required value="sms">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="campaign">{{ trans('admin.campaigns.campaign') }}</label>
                        <input id="campaign" name="campaign" type="text" dir="ltr" class="form-control" required value="6months_free">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="trial_months">{{ trans('admin.campaigns.trial_months') }}</label>
                        <input id="trial_months" name="trial_months" type="number" min="1" max="24" class="form-control" value="6">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100">{{ trans('admin.campaigns.save_link') }}</button>
                    </div>
                </form>
            </div>

            <div class="tab-pane fade" id="bulk-pane" role="tabpanel">
                <form method="POST" action="{{ route('admin.campaigns.links.bulk') }}" class="row g-3">
                    @csrf
                    <div class="col-12">
                        <label class="form-label" for="bulk_rows">{{ trans('admin.campaigns.bulk_hint') }}</label>
                        <textarea id="bulk_rows" name="bulk_rows" rows="5" dir="ltr" class="form-control font-monospace" required placeholder="CLUB_01&#9;Al Sadd Academy&#9;+97455123456&#9;info@alsadd.qa&#10;COACH_02,Coach Ahmed,+97455000000,ahmed@example.com"></textarea>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="bulk_source">{{ trans('admin.campaigns.source') }}</label>
                        <input id="bulk_source" name="source" type="text" dir="ltr" class="form-control" required value="sms">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="bulk_campaign">{{ trans('admin.campaigns.campaign') }}</label>
                        <input id="bulk_campaign" name="campaign" type="text" dir="ltr" class="form-control" required value="6months_free">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="bulk_trial_months">{{ trans('admin.campaigns.trial_months') }}</label>
                        <input id="bulk_trial_months" name="trial_months" type="number" min="1" max="24" class="form-control" value="6">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">{{ trans('admin.campaigns.import_bulk') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.campaigns.index') }}" class="row g-3 align-items-end mb-4">
                <div class="col-md-4">
                    <label class="form-label" for="filter-search">{{ trans('admin.campaigns.search') }}</label>
                    <input id="filter-search" name="search" type="text" class="form-control" value="{{ $filters['search'] }}" placeholder="{{ $isAr ? 'ابحث بالكود، الاسم، الجوال أو الإيميل' : 'Code, label, phone, or email' }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="filter-source">{{ trans('admin.campaigns.source') }}</label>
                    <select id="filter-source" name="source" class="form-select">
                        <option value="">{{ trans('admin.campaigns.all') }}</option>
                        @foreach ($sources as $src)
                            <option value="{{ $src }}" @selected($filters['source'] === $src)>{{ $src }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="filter-campaign">{{ trans('admin.campaigns.campaign') }}</label>
                    <select id="filter-campaign" name="campaign" class="form-select">
                        <option value="">{{ trans('admin.campaigns.all') }}</option>
                        @foreach ($campaigns as $camp)
                            <option value="{{ $camp }}" @selected($filters['campaign'] === $camp)>{{ $camp }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="filter-status">{{ trans('admin.campaigns.status') }}</label>
                    <select id="filter-status" name="status" class="form-select">
                        <option value="all" @selected($filters['status'] === 'all')>{{ trans('admin.campaigns.all') }}</option>
                        <option value="converted" @selected($filters['status'] === 'converted')>{{ trans('admin.campaigns.converted') }}</option>
                        <option value="not_converted" @selected($filters['status'] === 'not_converted')>{{ trans('admin.campaigns.not_converted') }}</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">{{ trans('admin.campaigns.filter') }}</button>
                    <a href="{{ route('admin.campaigns.index') }}" class="btn btn-outline-secondary">{{ trans('admin.campaigns.reset') }}</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>{{ trans('admin.campaigns.ref_code') }}</th>
                            <th>{{ trans('admin.campaigns.label') }}</th>
                            <th>{{ trans('admin.campaigns.source') }} / {{ trans('admin.campaigns.campaign') }}</th>
                            <th>{{ trans('admin.campaigns.tracking_url') }}</th>
                            <th class="text-center">{{ trans('admin.campaigns.clicks') }}</th>
                            <th>{{ trans('admin.campaigns.status') }}</th>
                            <th>{{ trans('admin.campaigns.registered_details') }}</th>
                            <th>{{ trans('admin.campaigns.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td><code dir="ltr">{{ $row['ref_code'] }}</code></td>
                                <td>
                                    <div class="fw-semibold">{{ $row['label'] ?: '—' }}</div>
                                    @if ($row['contact_phone'] || $row['contact_email'])
                                        <div class="small text-muted" dir="ltr">{{ $row['contact_phone'] }} {{ $row['contact_email'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border" dir="ltr">{{ $row['source'] }}</span>
                                    <span class="badge bg-light text-dark border" dir="ltr">{{ $row['campaign'] }}</span>
                                </td>
                                <td style="min-width:240px;">
                                    <div class="input-group input-group-sm" dir="ltr">
                                        <input type="text" class="form-control font-monospace" readonly value="{{ $row['tracking_url'] }}">
                                        <button type="button" class="btn btn-outline-primary copy-link-btn" data-url="{{ $row['tracking_url'] }}">
                                            {{ trans('admin.campaigns.copy') }}
                                        </button>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="fw-bold">{{ number_format($row['clicks_count']) }}</span>
                                    @if ($row['last_click_at'])
                                        <div class="small text-muted" dir="ltr">{{ \Carbon\Carbon::parse($row['last_click_at'])->format('Y-m-d H:i') }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($row['converted'])
                                        <span class="badge bg-success">{{ trans('admin.campaigns.converted') }}</span>
                                        @if ($row['registered_at'])
                                            <div class="small text-muted mt-1" dir="ltr">{{ $row['registered_at'] }}</div>
                                        @endif
                                    @else
                                        <span class="badge bg-secondary">{{ trans('admin.campaigns.not_converted') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($row['converted'])
                                        <div class="fw-semibold">{{ $row['registered_academy_name'] }}</div>
                                        <div class="small" dir="ltr">{{ $row['registered_phone'] }}</div>
                                        <div class="small text-muted" dir="ltr">{{ $row['registered_email'] }}</div>
                                        @if ($row['trial_ends_at'])
                                            <div class="small text-success mt-1">{{ trans('admin.campaigns.trial_until') }} <span dir="ltr">{{ $row['trial_ends_at'] }}</span></div>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @if ($row['link_id'])
                                        <form method="POST" action="{{ route('admin.campaigns.links.destroy', $row['link_id']) }}" onsubmit="return confirm('{{ trans('admin.campaigns.confirm_delete') }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">{{ trans('admin.campaigns.delete') }}</button>
                                        </form>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">{{ trans('admin.campaigns.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if (!empty($leadsReady) && isset($recentLeads) && $recentLeads->isNotEmpty())
    <div class="card mb-4">
        <div class="card-header"><h2 class="h6 fw-bold mb-0">{{ $isAr ? 'أحدث طلبات الاستفادة من العرض' : 'Latest Campaign Leads' }}</h2></div>
        <div class="card-body table-responsive">
            <table class="table table-sm table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ trans('admin.campaigns.time') }}</th>
                        <th>{{ $isAr ? 'الاسم' : 'Name' }}</th>
                        <th>{{ trans('admin.campaigns.phone') }}</th>
                        <th>{{ $isAr ? 'الأكاديمية / الفريق' : 'Academy / Team' }}</th>
                        <th class="text-center">{{ $isAr ? 'عدد اللاعبين' : 'Players' }}</th>
                        <th>{{ trans('admin.campaigns.ref_code') }}</th>
                        <th>{{ trans('admin.campaigns.source') }}</th>
                        <th>{{ trans('admin.campaigns.trial_months') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentLeads as $lead)
                        <tr>
                            <td class="text-nowrap" dir="ltr">{{ $lead->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="fw-semibold">{{ $lead->name }}</td>
                            <td dir="ltr">{{ $lead->phone }}</td>
                            <td>{{ $lead->academy_name ?: '—' }}</td>
                            <td class="text-center">{{ $lead->players_count ? number_format($lead->players_count) : '—' }}</td>
                            <td><code dir="ltr">{{ $lead->ref_code ?: '—' }}</code></td>
                            <td dir="ltr">{{ $lead->source ?: '—' }}</td>
                            <td><span class="badge bg-success">{{ $lead->trial_months }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    @if ($recentClicks->isNotEmpty())
    <div class="card mb-4">
        <div class="card-header"><h2 class="h6 fw-bold mb-0">{{ trans('admin.campaigns.recent_clicks') }}</h2></div>
        <div class="card-body table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ trans('admin.campaigns.time') }}</th>
                        <th>{{ trans('admin.campaigns.ref_code') }}</th>
                        <th>{{ trans('admin.campaigns.source') }}</th>
                        <th>{{ trans('admin.campaigns.campaign') }}</th>
                        <th>IP</th>
                        <th>User Agent</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentClicks as $click)
                        <tr>
                            <td class="text-nowrap" dir="ltr">{{ $click->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td><code dir="ltr">{{ $click->ref_code ?: '—' }}</code></td>
                            <td dir="ltr">{{ $click->source ?: '—' }}</td>
                            <td dir="ltr">{{ $click->campaign ?: '—' }}</td>
                            <td dir="ltr">{{ $click->ip_address ?: '—' }}</td>
                            <td class="small text-muted" dir="ltr" style="max-width:340px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $click->user_agent }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
    @endif
</div>

<script>
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.copy-link-btn');
    if (!btn) return;
    const url = btn.getAttribute('data-url');
    if (!url) return;
    const orig = btn.textContent;
    navigator.clipboard.writeText(url).then(function () {
        btn.textContent = '{{ trans('admin.campaigns.copied') }}';
        setTimeout(function () { btn.textContent = orig; }, 1600);
    }).catch(function () {});
});
</script>
@endsection
