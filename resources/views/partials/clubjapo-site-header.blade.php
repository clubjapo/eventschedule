{{--
    Navegación global ClubJapo. Es deliberadamente independiente de la cabecera
    de cada agenda: esta enlaza los productos de la comunidad y la cabecera de
    la agenda conserva sus filtros, calendario y acciones propias.
--}}
@php
    $clubJapoUser = auth()->user();
    $clubJapoAvatar = $clubJapoUser?->profile_image_url;
    $clubJapoProfileUrl = $clubJapoUser
        ? 'https://foro.clubjapo.com/u/' . rawurlencode($clubJapoUser->name)
        : route('auth.clubjapo', ['return_to' => request()->getRequestUri()]);
@endphp

<header class="relative z-[70] border-b border-red-500/30 bg-[#101010] text-white shadow-[0_8px_24px_rgba(0,0,0,.28)]" aria-label="Navegación principal ClubJapo">
    <div class="mx-auto flex h-16 max-w-[1440px] items-center gap-3 px-4 sm:px-6">
        <a href="https://clubjapo.com/" class="flex shrink-0 items-center gap-2" aria-label="ClubJapo">
            <img src="{{ asset('images/clubjapo-logo.png') }}" alt="" class="h-9 w-9 rounded-full object-contain">
            <span class="hidden text-lg font-bold tracking-tight sm:inline">ClubJapo</span>
        </a>

        <nav class="hidden min-w-0 items-center gap-1 md:flex" aria-label="ClubJapo">
            <a href="https://eventos.clubjapo.com/" class="rounded-md border-b-2 border-[#e52325] px-3 py-2 text-sm font-semibold text-white transition-colors">Eventos</a>
            <a href="https://foro.clubjapo.com/c/compraventa-vehiculos" class="rounded-md px-3 py-2 text-sm font-medium text-zinc-300 transition-colors hover:bg-white/10 hover:text-white">Clasificados</a>
            <a href="https://foro.clubjapo.com/latest" class="rounded-md px-3 py-2 text-sm font-medium text-zinc-300 transition-colors hover:bg-white/10 hover:text-white">New</a>
            <a href="https://discord.gg/btXqK7zF87" class="rounded-md px-3 py-2 text-sm font-medium text-zinc-300 transition-colors hover:bg-white/10 hover:text-white" target="_blank" rel="noopener noreferrer">Discord</a>
            <a href="https://chat.whatsapp.com/KMuoVKSNSp77qV8ZpTUSD2" class="rounded-md px-3 py-2 text-sm font-medium text-zinc-300 transition-colors hover:bg-white/10 hover:text-white" target="_blank" rel="noopener noreferrer">WhatsApp</a>
        </nav>

        <div class="ms-auto hidden items-center gap-2 sm:flex">
            <form action="https://foro.clubjapo.com/search" method="get" class="relative">
                <label for="clubjapo-header-search" class="sr-only">Buscar en ClubJapo</label>
                <input id="clubjapo-header-search" name="q" type="search" placeholder="Buscar" class="w-36 rounded-lg border border-white/15 bg-white/10 py-2 ps-9 pe-3 text-sm text-white placeholder:text-zinc-400 outline-none transition focus:w-52 focus:border-[#e52325] focus:ring-1 focus:ring-[#e52325]" />
                <svg class="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="6"/><path d="m20 20-4.2-4.2"/></svg>
            </form>
            <a href="{{ $clubJapoProfileUrl }}" class="flex h-9 min-w-9 items-center justify-center overflow-hidden rounded-full border border-white/20 bg-white/10 text-sm font-bold text-white transition hover:border-[#e52325] hover:bg-[#e52325]" aria-label="{{ $clubJapoUser ? 'Perfil de ' . $clubJapoUser->name : 'Entrar con ClubJapo' }}">
                @if ($clubJapoAvatar)
                    <img src="{{ $clubJapoAvatar }}" alt="" class="h-full w-full object-cover">
                @else
                    <span>{{ $clubJapoUser ? mb_strtoupper(mb_substr($clubJapoUser->name, 0, 1)) : '↗' }}</span>
                @endif
            </a>
        </div>

        <details class="relative ms-auto sm:hidden">
            <summary class="flex h-10 w-10 cursor-pointer list-none items-center justify-center rounded-lg border border-white/15 bg-white/10 text-zinc-100 transition hover:border-[#e52325] hover:bg-[#e52325] [&::-webkit-details-marker]:hidden" aria-label="Abrir menú ClubJapo">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </summary>
            <nav class="absolute end-0 top-12 w-64 rounded-xl border border-white/10 bg-[#171717] p-2 shadow-2xl" aria-label="Menú ClubJapo">
                <a href="https://eventos.clubjapo.com/" class="block rounded-lg bg-[#e52325] px-4 py-3 text-sm font-bold text-white">Eventos</a>
                <a href="https://foro.clubjapo.com/c/compraventa-vehiculos" class="block rounded-lg px-4 py-3 text-sm font-medium text-zinc-200 hover:bg-white/10">Clasificados</a>
                <a href="https://foro.clubjapo.com/latest" class="block rounded-lg px-4 py-3 text-sm font-medium text-zinc-200 hover:bg-white/10">New</a>
                <a href="https://discord.gg/btXqK7zF87" class="block rounded-lg px-4 py-3 text-sm font-medium text-zinc-200 hover:bg-white/10" target="_blank" rel="noopener noreferrer">Discord</a>
                <a href="https://chat.whatsapp.com/KMuoVKSNSp77qV8ZpTUSD2" class="block rounded-lg px-4 py-3 text-sm font-medium text-zinc-200 hover:bg-white/10" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                <a href="{{ $clubJapoProfileUrl }}" class="mt-1 block rounded-lg border-t border-white/10 px-4 py-3 text-sm font-semibold text-white hover:bg-white/10">{{ $clubJapoUser ? 'Mi perfil' : 'Entrar con ClubJapo' }}</a>
            </nav>
        </details>
    </div>
</header>
