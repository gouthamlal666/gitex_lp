@php
  $pill = [
    'new' => 'bg-gold/15 text-gold-700 ring-gold/40',
    'contacted' => 'bg-sky-50 text-sky-700 ring-sky-200',
    'meeting_booked' => 'bg-navy text-white ring-navy',
    'won' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    'lost' => 'bg-slate-100 text-slate-500 ring-slate-200',
    'spam' => 'bg-rose-50 text-rose-600 ring-rose-200',
  ];
  $max = max(1, collect($this->daily)->max('n'));
  $sortIcon = fn ($c) => $sort === $c ? ($dir === 'asc' ? '↑' : '↓') : '';
  $sel = 'min-h-[42px] max-w-full rounded-xl border-[1.5px] border-slate-200 bg-white px-3 text-sm text-navy focus:border-navy focus:outline-none focus:ring-4 focus:ring-gold/25';
@endphp

<div class="min-h-full" wire:poll.30s.visible>
  {{-- Top bar --}}
  <header class="sticky top-0 z-30 border-b border-white/10 bg-navy-950 text-white">
    <div class="mx-auto flex h-16 max-w-[1440px] items-center justify-between gap-4 px-5 lg:px-8">
      <div class="flex items-center gap-4">
        <img src="/assets/logo-rag.webp" alt="RAG Holdings" class="h-9 w-auto">
        <span class="hidden h-6 w-px bg-white/15 sm:block"></span>
        <span class="hidden text-[11px] font-bold uppercase tracking-[0.2em] text-gold sm:block">GITEX 2026 · Leads</span>
      </div>
      <div class="flex items-center gap-3">
        <a href="/" target="_blank" class="hidden text-xs font-semibold text-white/60 transition hover:text-gold md:block">View landing page</a>
        <span class="hidden text-sm font-semibold text-white/80 sm:block">{{ auth()->user()->name }}</span>
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button class="rounded-xl border border-white/15 px-3.5 py-2 text-xs font-bold uppercase tracking-[0.08em] text-white/85 transition hover:border-gold hover:text-gold">Sign out</button>
        </form>
      </div>
    </div>
  </header>

  <main class="mx-auto max-w-[1440px] px-5 py-8 lg:px-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <p class="eyebrow-light">DASHBOARD</p>
        <h1 class="mt-2 text-3xl font-extrabold uppercase tracking-[-0.03em] text-navy">Leads</h1>
      </div>
      <a href="{{ route('admin.leads.export', $this->filters()) }}" class="btn-gold !min-h-[44px] !px-5 !text-[12px]">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
        Export CSV
      </a>
    </div>

    {{-- Stats --}}
    <section class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
      @foreach ([
        ['Total leads', $this->stats['total'], 'All time, spam excluded'],
        ['Today', $this->stats['today'], now()->format('j M')],
        ['Last 7 days', $this->stats['week'], 'Including today'],
        ['Waiting for contact', $this->stats['new'], 'Status: New'],
        ['Meetings booked', $this->stats['booked'], 'Status: Meeting booked'],
        ['Won', $this->stats['won'], 'Status: Won'],
      ] as $i => [$label, $value, $hint])
        <div @class(['rounded-2xl p-5 shadow-sm ring-1', 'bg-navy text-white ring-navy' => $i === 3, 'bg-white ring-slate-200' => $i !== 3])>
          <p @class(['text-[10px] font-bold uppercase tracking-[0.16em]', 'text-gold' => $i === 3, 'text-slate-500' => $i !== 3])>{{ $label }}</p>
          <p @class(['mt-2 text-3xl font-extrabold tabular-nums', 'text-gold-grad' => $i === 3, 'text-navy' => $i !== 3])>{{ number_format($value) }}</p>
          <p @class(['mt-1 text-xs', 'text-white/55' => $i === 3, 'text-slate-400' => $i !== 3])>{{ $hint }}</p>
        </div>
      @endforeach
    </section>

    {{-- Chart + breakdowns --}}
    <section class="mt-3 grid gap-3 lg:grid-cols-12">
      <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 lg:col-span-5">
        <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-slate-500">Leads per day · last 14 days</p>
        <div class="mt-5 flex h-36 items-end gap-1.5">
          @foreach ($this->daily as $d)
            <div class="group relative flex h-full flex-1 flex-col justify-end" title="{{ $d['label'] }}: {{ $d['n'] }}">
              <span class="pointer-events-none absolute -top-1 left-1/2 -translate-x-1/2 -translate-y-full whitespace-nowrap rounded bg-navy px-1.5 py-0.5 text-[10px] font-bold text-white opacity-0 transition group-hover:opacity-100">{{ $d['n'] }}</span>
              <div class="w-full rounded-t-md {{ $loop->last ? 'bg-gold-btn' : 'bg-navy/80 group-hover:bg-navy' }}" style="height: {{ $d['n'] ? max(4, round($d['n'] / $max * 100)) : 2 }}%"></div>
            </div>
          @endforeach
        </div>
        <div class="mt-2 flex gap-1.5 text-center text-[9px] font-semibold text-slate-400">
          @foreach ($this->daily as $d)<span class="flex-1">{{ $d['short'] }}</span>@endforeach
        </div>
      </div>
      @foreach ($this->breakdowns as $title => $rows)
        @php $sum = max(1, array_sum($rows)); @endphp
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 {{ ['lg:col-span-2', 'lg:col-span-2', 'lg:col-span-3'][$loop->index] ?? '' }}">
          <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-slate-500">{{ $title }}</p>
          <ul class="mt-4 space-y-3">
            @forelse ($rows as $k => $n)
              <li>
                <div class="flex justify-between gap-2 text-xs"><span class="truncate font-semibold text-navy">{{ $k }}</span><span class="tabular-nums text-slate-500">{{ $n }}</span></div>
                <div class="mt-1 h-1.5 rounded-full bg-slate-100"><div class="h-full rounded-full bg-gold" style="width: {{ round($n / $sum * 100) }}%"></div></div>
              </li>
            @empty
              <li class="text-xs text-slate-400">No data yet.</li>
            @endforelse
          </ul>
        </div>
      @endforeach
    </section>

    {{-- Filters --}}
    <section class="mt-6 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
      <div class="flex flex-wrap items-center gap-2.5">
        <label class="relative block min-w-[220px] flex-1 basis-[260px]">
          <span class="sr-only">Search</span>
          <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
          <input wire:model.live.debounce.350ms="search" type="search" placeholder="Search name, email, WhatsApp" class="{{ $sel }} w-full pl-9">
        </label>
        <select wire:model.live="status" class="{{ $sel }}" aria-label="Status">
          <option value="">All statuses</option>
          @foreach ($statuses as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
        </select>
        <select wire:model.live="meet" class="{{ $sel }}" aria-label="Meeting type">
          <option value="">Any meeting</option>
          @foreach ($this->options['meet'] as $v)<option>{{ $v }}</option>@endforeach
        </select>
        <select wire:model.live="setup" class="{{ $sel }}" aria-label="Setting up">
          <option value="">Any setup</option>
          @foreach ($this->options['setup'] as $v)<option>{{ $v }}</option>@endforeach
        </select>
        <select wire:model.live="when" class="{{ $sel }}" aria-label="Start">
          <option value="">Any start</option>
          @foreach ($this->options['when'] as $v)<option>{{ $v }}</option>@endforeach
        </select>
        <select wire:model.live="source" class="{{ $sel }}" aria-label="Source">
          <option value="">Any source</option>
          <option value="direct">Direct</option>
          @foreach ($this->options['source'] as $v)<option>{{ $v }}</option>@endforeach
        </select>
        <input wire:model.live="from" type="date" class="{{ $sel }}" aria-label="From date">
        <input wire:model.live="to" type="date" class="{{ $sel }}" aria-label="To date">
        <button wire:click="clearFilters" type="button" class="min-h-[42px] rounded-xl px-3 text-xs font-bold uppercase tracking-[0.08em] text-slate-500 transition hover:text-navy disabled:opacity-40" @disabled(! $this->filters())>Clear</button>
      </div>
    </section>

    {{-- Table --}}
    <section class="relative mt-3 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
      <div wire:loading.delay class="absolute inset-x-0 top-0 z-10 h-0.5 animate-pulse bg-gold"></div>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[980px] text-left text-sm">
          <thead class="border-b border-slate-200 bg-slate-50/80 text-[10px] font-bold uppercase tracking-[0.14em] text-slate-500">
            <tr>
              @foreach (['created_at' => 'Received', 'full_name' => 'Name', null => 'Contact', 'meet_how' => 'Meeting', 'setting_up' => 'Setting up', 'start_when' => 'Start', 'utm_source' => 'Source', 'status' => 'Status'] as $col => $label)
                <th class="whitespace-nowrap px-4 py-3">
                  @if ($col)
                    <button wire:click="sortBy('{{ $col }}')" class="inline-flex items-center gap-1 uppercase transition hover:text-navy {{ $sort === $col ? 'text-navy' : '' }}">{{ $label }} <span class="text-gold-600">{{ $sortIcon($col) }}</span></button>
                  @else {{ $label }} @endif
                </th>
              @endforeach
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse ($leads as $l)
              <tr wire:key="lead-{{ $l->id }}" wire:click="open({{ $l->id }})" class="cursor-pointer transition hover:bg-gold/[0.06] {{ $openId === $l->id ? 'bg-gold/[0.08]' : '' }}">
                <td class="whitespace-nowrap px-4 py-3.5">
                  <span class="block font-semibold text-navy">{{ $l->created_at->format('j M, H:i') }}</span>
                  <span class="text-xs text-slate-400">{{ $l->created_at->diffForHumans() }}</span>
                </td>
                <td class="px-4 py-3.5">
                  <span class="flex items-center gap-2 font-bold text-navy">
                    @if ($l->status === 'new')<span class="h-2 w-2 flex-none rounded-full bg-gold" title="New"></span>@endif
                    {{ $l->full_name }}
                  </span>
                  @if ($l->company_website)<span class="block max-w-[200px] truncate text-xs text-slate-400">{{ $l->company_website }}</span>@endif
                </td>
                <td class="px-4 py-3.5">
                  <a href="{{ $l->whatsappUrl() }}" target="_blank" rel="noopener" wire:click.stop class="block font-semibold text-navy hover:text-gold-600">{{ $l->whatsapp }}</a>
                  @if ($l->email)<a href="mailto:{{ $l->email }}" wire:click.stop class="block max-w-[220px] truncate text-xs text-slate-500 hover:text-gold-600">{{ $l->email }}</a>@endif
                </td>
                <td class="px-4 py-3.5 text-slate-600">{{ $l->meet_how }}</td>
                <td class="px-4 py-3.5 text-slate-600">{{ $l->setting_up }}@if ($l->visas)<span class="block text-xs text-slate-400">{{ $l->visas }} visa{{ $l->visas === '1' ? '' : 's' }}</span>@endif</td>
                <td class="whitespace-nowrap px-4 py-3.5 text-slate-600">{{ $l->start_when }}</td>
                <td class="px-4 py-3.5 text-slate-600">{{ $l->utm_source ?: 'Direct' }}@if ($l->utm_campaign)<span class="block max-w-[140px] truncate text-xs text-slate-400">{{ $l->utm_campaign }}</span>@endif</td>
                <td class="px-4 py-3.5" wire:click.stop>
                  <select wire:change="setStatus({{ $l->id }}, $event.target.value)" aria-label="Status for {{ $l->full_name }}"
                          class="cursor-pointer appearance-none rounded-full border-0 py-1 pl-3 pr-7 text-xs font-bold ring-1 focus:outline-none focus:ring-2 focus:ring-gold {{ $pill[$l->status] ?? $pill['lost'] }}"
                          style="background-image:url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%2394a3b8'%3E%3Cpath d='M5 8l5 5 5-5z'/%3E%3C/svg%3E&quot;);background-repeat:no-repeat;background-position:right .45rem center;background-size:14px">
                    @foreach ($statuses as $k => $v)<option value="{{ $k }}" @selected($l->status === $k)>{{ $v }}</option>@endforeach
                  </select>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="8" class="px-4 py-20 text-center">
                  <p class="text-lg font-bold text-navy">{{ $this->filters() ? 'No leads match these filters.' : 'No leads yet.' }}</p>
                  <p class="mt-1 text-sm text-slate-500">{{ $this->filters() ? 'Try clearing a filter.' : 'Form submissions from the landing page will appear here.' }}</p>
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if ($leads->total() > 0)
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-sm">
          <p class="text-slate-500">Showing <b class="text-navy">{{ $leads->firstItem() }} to {{ $leads->lastItem() }}</b> of <b class="text-navy">{{ $leads->total() }}</b></p>
          <div class="flex gap-2">
            <button wire:click="previousPage" @disabled($leads->onFirstPage()) class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold uppercase tracking-[0.08em] text-navy transition hover:border-navy disabled:opacity-40">Previous</button>
            <button wire:click="nextPage" @disabled(! $leads->hasMorePages()) class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold uppercase tracking-[0.08em] text-navy transition hover:border-navy disabled:opacity-40">Next</button>
          </div>
        </div>
      @endif
    </section>
  </main>

  {{-- Lead side panel --}}
  @if ($lead = $this->lead)
    <div class="fixed inset-0 z-40 bg-navy-950/40 backdrop-blur-[2px]" wire:click="close" x-data x-on:keydown.escape.window="$wire.close()"></div>
    <aside class="fixed inset-y-0 right-0 z-50 flex w-full max-w-[480px] flex-col bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="lead-title" wire:key="panel-{{ $lead->id }}">
      <div class="flex items-start justify-between gap-4 bg-navy-950 p-6 text-white">
        <div class="min-w-0">
          <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-gold">Lead #{{ $lead->id }} · {{ $lead->created_at->format('j M Y, H:i') }}</p>
          <h2 id="lead-title" class="mt-2 truncate text-2xl font-extrabold">{{ $lead->full_name }}</h2>
        </div>
        <button wire:click="close" class="grid h-9 w-9 flex-none place-items-center rounded-full border border-white/20 text-white/80 transition hover:border-gold hover:text-gold" aria-label="Close">✕</button>
      </div>

      <div class="flex-1 overflow-y-auto p-6">
        <div class="grid grid-cols-2 gap-2">
          <a href="{{ $lead->whatsappUrl() }}" target="_blank" rel="noopener" class="btn-gold !min-h-[44px] !px-3 !text-[12px]">WhatsApp</a>
          @if ($lead->email)
            <a href="mailto:{{ $lead->email }}" class="btn-line !min-h-[44px] !px-3 !text-[12px]">Email</a>
          @else
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $lead->whatsapp) }}" class="btn-line !min-h-[44px] !px-3 !text-[12px]">Call</a>
          @endif
        </div>

        <dl class="mt-6 divide-y divide-slate-100 text-sm">
          @foreach ([
            'WhatsApp' => $lead->whatsapp, 'Email' => $lead->email, 'Company website' => $lead->company_website,
            'How to meet' => $lead->meet_how, 'Setting up' => $lead->setting_up, 'Start' => $lead->start_when, 'Visas' => $lead->visas,
          ] as $k => $v)
            <div class="grid grid-cols-[130px_1fr] gap-3 py-2.5"><dt class="text-slate-500">{{ $k }}</dt><dd class="break-words font-semibold text-navy">{{ $v ?: '·' }}</dd></div>
          @endforeach
        </dl>

        <form wire:submit="save" class="mt-6 rounded-2xl bg-mist p-4">
          <label class="f-label" for="edit-status">Status</label>
          <select wire:model="editStatus" id="edit-status" class="{{ $sel }} w-full">
            @foreach ($statuses as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
          </select>
          <label class="f-label mt-4" for="edit-notes">Notes</label>
          <textarea wire:model="editNotes" id="edit-notes" rows="4" class="w-full rounded-xl border-[1.5px] border-slate-200 bg-white p-3 text-sm text-navy focus:border-navy focus:outline-none focus:ring-4 focus:ring-gold/25" placeholder="Call outcome, next step, meeting time…"></textarea>
          @error('editNotes') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
          <div class="mt-3 flex items-center gap-3">
            <button type="submit" class="btn-gold !min-h-[42px] !px-5 !text-[12px]">Save</button>
            <span x-data="{ s: false }" x-on:saved.window="s = true; setTimeout(() => s = false, 2000)" x-show="s" x-transition class="text-xs font-bold text-emerald-600">Saved</span>
            @if ($lead->contacted_at)<span class="ml-auto text-xs text-slate-400">First update {{ $lead->contacted_at->format('j M, H:i') }}</span>@endif
          </div>
        </form>

        <p class="mt-6 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-500">Tracking</p>
        <dl class="mt-2 divide-y divide-slate-100 text-xs">
          @foreach ([
            'Source' => $lead->utm_source ?: 'Direct', 'Medium' => $lead->utm_medium, 'Campaign' => $lead->utm_campaign, 'Content' => $lead->utm_content,
            'Form' => $lead->form_location, 'Page state' => $lead->page_state, 'Device' => $lead->device, 'Page URL' => $lead->page_url, 'Referrer' => $lead->referrer, 'IP' => $lead->ip,
          ] as $k => $v)
            <div class="grid grid-cols-[110px_1fr] gap-3 py-2"><dt class="text-slate-500">{{ $k }}</dt><dd class="break-all text-navy">{{ $v ?: '·' }}</dd></div>
          @endforeach
        </dl>
      </div>
    </aside>
  @endif
</div>
