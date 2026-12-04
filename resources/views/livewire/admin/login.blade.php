<div class="relative isolate grid min-h-full place-items-center overflow-hidden bg-navy-950 px-5 py-16 text-white">
  <div class="hero-grid pointer-events-none absolute inset-0 -z-10 opacity-60" aria-hidden="true"></div>
  <div class="pointer-events-none absolute -right-32 -top-32 -z-10 h-96 w-96 rounded-full bg-gold/15 blur-3xl" aria-hidden="true"></div>

  <div class="w-full max-w-[420px]">
    <img src="/assets/logo-rag.webp" alt="RAG Holdings" class="mx-auto h-16 w-auto">
    <p class="eyebrow-dark mt-8 justify-center">GITEX GLOBAL 2026 · LEADS</p>
    <h1 class="mt-3 text-center text-3xl font-extrabold uppercase tracking-[-0.03em]">Admin login</h1>

    <form wire:submit="login" class="glass mt-8 space-y-5 !bg-navy-950/60 p-7" novalidate>
      <div>
        <label for="email" class="mb-2 block text-[13px] font-bold text-white/85">Email</label>
        <input wire:model="email" id="email" type="email" autocomplete="username" autofocus required
               class="min-h-[52px] w-full rounded-xl border-[1.5px] border-white/15 bg-white/[0.06] px-4 text-base text-white placeholder:text-white/35 focus:border-gold focus:outline-none focus:ring-4 focus:ring-gold/20">
        @error('email') <p class="mt-2 text-[13px] font-semibold text-gold">{{ $message }}</p> @enderror
      </div>
      <div>
        <label for="password" class="mb-2 block text-[13px] font-bold text-white/85">Password</label>
        <input wire:model="password" id="password" type="password" autocomplete="current-password" required
               class="min-h-[52px] w-full rounded-xl border-[1.5px] border-white/15 bg-white/[0.06] px-4 text-base text-white focus:border-gold focus:outline-none focus:ring-4 focus:ring-gold/20">
        @error('password') <p class="mt-2 text-[13px] font-semibold text-gold">{{ $message }}</p> @enderror
      </div>
      <label class="flex cursor-pointer items-center gap-3 text-sm text-white/75">
        <input wire:model="remember" type="checkbox" class="h-4 w-4 rounded accent-[#DAAD55]"> Keep me signed in
      </label>
      <button type="submit" class="btn-gold w-full" wire:loading.attr="disabled">
        <span wire:loading.remove wire:target="login">Sign in</span>
        <span wire:loading wire:target="login">Signing in…</span>
      </button>
    </form>
    <p class="mt-6 text-center text-xs text-white/40"><a href="/" class="transition hover:text-gold">Back to the landing page</a></p>
  </div>
</div>
