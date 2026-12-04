<?php

namespace App\Livewire\Admin;

use App\Models\Lead;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Leads')]
class Leads extends Component
{
    use WithPagination;

    #[Url(except: '')] public string $search = '';
    #[Url(except: '')] public string $status = '';
    #[Url(except: '')] public string $meet = '';
    #[Url(except: '')] public string $setup = '';
    #[Url(except: '')] public string $when = '';
    #[Url(except: '')] public string $source = '';
    #[Url(except: '')] public string $from = '';
    #[Url(except: '')] public string $to = '';
    #[Url(except: 'created_at')] public string $sort = 'created_at';
    #[Url(except: 'desc')] public string $dir = 'desc';

    /** Lead open in the side panel */
    public ?int $openId = null;
    public string $editStatus = 'new';
    public string $editNotes = '';

    private const SORTABLE = ['created_at', 'full_name', 'meet_how', 'setting_up', 'start_when', 'utm_source', 'status'];

    public function updated(string $prop): void
    {
        if (in_array($prop, ['search', 'status', 'meet', 'setup', 'when', 'source', 'from', 'to'], true)) {
            $this->resetPage();
        }
    }

    public function sortBy(string $col): void
    {
        if (! in_array($col, self::SORTABLE, true)) {
            return;
        }
        $this->dir = $this->sort === $col && $this->dir === 'asc' ? 'desc' : ($this->sort === $col ? 'asc' : ($col === 'created_at' ? 'desc' : 'asc'));
        $this->sort = $col;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status', 'meet', 'setup', 'when', 'source', 'from', 'to');
        $this->resetPage();
    }

    public function open(int $id): void
    {
        $lead = Lead::findOrFail($id);
        $this->openId = $lead->id;
        $this->editStatus = $lead->status;
        $this->editNotes = (string) $lead->notes;
        $this->resetValidation();
    }

    public function close(): void
    {
        $this->openId = null;
    }

    public function save(): void
    {
        $this->validate([
            'editStatus' => ['required', Rule::in(array_keys(Lead::STATUSES))],
            'editNotes' => ['nullable', 'string', 'max:5000'],
        ]);
        $lead = Lead::findOrFail($this->openId);
        $lead->status = $this->editStatus;
        $lead->notes = $this->editNotes ?: null;
        if ($lead->status !== 'new' && ! $lead->contacted_at) {
            $lead->contacted_at = now();
        }
        $lead->save();
        unset($this->lead, $this->stats);
        $this->dispatch('saved');
    }

    /** Quick status change from the table */
    public function setStatus(int $id, string $status): void
    {
        if (! array_key_exists($status, Lead::STATUSES)) {
            return;
        }
        $lead = Lead::findOrFail($id);
        $lead->status = $status;
        if ($status !== 'new' && ! $lead->contacted_at) {
            $lead->contacted_at = now();
        }
        $lead->save();
        if ($this->openId === $id) {
            $this->editStatus = $status;
        }
        unset($this->stats);
    }

    public function filters(): array
    {
        return array_filter([
            'search' => $this->search, 'status' => $this->status, 'meet' => $this->meet, 'setup' => $this->setup,
            'when' => $this->when, 'source' => $this->source, 'from' => $this->from, 'to' => $this->to,
        ], fn ($v) => $v !== '');
    }

    #[Computed]
    public function lead(): ?Lead
    {
        return $this->openId ? Lead::find($this->openId) : null;
    }

    #[Computed]
    public function stats(): array
    {
        $today = Carbon::today();

        return [
            'total' => Lead::where('status', '!=', 'spam')->count(),
            'today' => Lead::where('created_at', '>=', $today)->where('status', '!=', 'spam')->count(),
            'week' => Lead::where('created_at', '>=', $today->copy()->subDays(6))->where('status', '!=', 'spam')->count(),
            'new' => Lead::where('status', 'new')->count(),
            'booked' => Lead::where('status', 'meeting_booked')->count(),
            'won' => Lead::where('status', 'won')->count(),
        ];
    }

    /** Leads per day, last 14 days */
    #[Computed]
    public function daily(): array
    {
        $start = Carbon::today()->subDays(13);
        $rows = Lead::where('created_at', '>=', $start)->where('status', '!=', 'spam')
            ->selectRaw('date(created_at) as d, count(*) as n')->groupBy('d')->pluck('n', 'd');
        $out = [];
        for ($i = 0; $i < 14; $i++) {
            $day = $start->copy()->addDays($i);
            $out[] = ['label' => $day->format('j M'), 'short' => $day->format('j'), 'n' => (int) ($rows[$day->toDateString()] ?? 0)];
        }

        return $out;
    }

    /** Counts for a column, biggest first */
    private function breakdown(string $col, int $limit = 6): array
    {
        return Lead::where('status', '!=', 'spam')
            ->select(DB::raw("coalesce($col, 'direct') as k"), DB::raw('count(*) as n'))
            ->groupBy('k')->orderByDesc('n')->limit($limit)->pluck('n', 'k')->all();
    }

    #[Computed]
    public function breakdowns(): array
    {
        return [
            'How they want to meet' => $this->breakdown('meet_how'),
            'Setting up' => $this->breakdown('setting_up'),
            'Lead source' => $this->breakdown('utm_source'),
        ];
    }

    #[Computed]
    public function options(): array
    {
        $distinct = fn ($c) => Lead::whereNotNull($c)->distinct()->orderBy($c)->pluck($c)->all();

        return [
            'meet' => $distinct('meet_how'),
            'setup' => $distinct('setting_up'),
            'when' => $distinct('start_when'),
            'source' => $distinct('utm_source'),
        ];
    }

    public function render()
    {
        $leads = Lead::filtered($this->filters())
            ->orderBy(in_array($this->sort, self::SORTABLE, true) ? $this->sort : 'created_at', $this->dir === 'asc' ? 'asc' : 'desc')
            ->orderByDesc('id')
            ->paginate(25);

        return view('livewire.admin.leads', ['leads' => $leads, 'statuses' => Lead::STATUSES]);
    }
}
