<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    public const STATUSES = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'meeting_booked' => 'Meeting booked',
        'won' => 'Won',
        'lost' => 'Lost',
        'spam' => 'Spam',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['contacted_at' => 'datetime'];
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /** wa.me link with the number's digits only */
    public function whatsappUrl(): string
    {
        return 'https://wa.me/'.preg_replace('/\D+/', '', $this->whatsapp);
    }

    /** Filters shared by the dashboard table and the CSV export */
    public function scopeFiltered(Builder $q, array $f): Builder
    {
        $search = trim($f['search'] ?? '');

        return $q
            ->when($search !== '', function (Builder $q) use ($search) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $q->where(fn (Builder $w) => $w->where('full_name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('whatsapp', 'like', $like)
                    ->orWhere('company_website', 'like', $like));
            })
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['meet'] ?? null, fn ($q, $v) => $q->where('meet_how', $v))
            ->when($f['setup'] ?? null, fn ($q, $v) => $q->where('setting_up', $v))
            ->when($f['when'] ?? null, fn ($q, $v) => $q->where('start_when', $v))
            ->when($f['source'] ?? null, fn ($q, $v) => $v === 'direct' ? $q->whereNull('utm_source') : $q->where('utm_source', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v.' 00:00:00'))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', $v.' 23:59:59'));
    }
}
