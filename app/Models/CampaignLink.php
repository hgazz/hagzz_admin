<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CampaignLink extends Model
{
    protected $table = 'campaign_links';

    protected $fillable = [
        'ref_code',
        'label',
        'contact_name',
        'contact_phone',
        'contact_email',
        'source',
        'campaign',
        'trial_months',
        'created_by',
    ];

    protected $casts = [
        'trial_months' => 'integer',
    ];

    public function getTrackingUrlAttribute(): string
    {
        $base = rtrim((string) config('app.landing_url', 'https://hagzz.el7lm.com'), '/');
        $params = array_filter([
            'ref' => $this->ref_code,
            'utm_source' => $this->source,
            'utm_campaign' => $this->campaign,
        ], fn ($v) => $v !== null && $v !== '');

        return $base . '/s' . ($params ? '?' . http_build_query($params) : '');
    }
}
