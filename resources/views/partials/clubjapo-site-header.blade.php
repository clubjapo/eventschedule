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

<style {!! nonce_attr() !!}>
    /* Values sampled from foro.clubjapo.com/.d-header so the two products share
       the same global navigation rather than merely a similar one. */
    .cj-forum-header { position: relative; z-index: 70; height: 160px; background: #0a0a0a; color: #b8b8b8; font-family: Rajdhani, Inter, sans-serif; }
    .cj-forum-header__contents { display: flex; height: 160px; align-items: center; width: 100%; padding: 0 12px; }
    .cj-forum-header__menu { display: flex; width: 43px; height: 43px; align-items: center; justify-content: center; border: 0; background: transparent; color: #d1d5db; }
    .cj-forum-header__brand { display: flex; width: 214px; height: 112px; align-items: center; margin-left: 22px; }
    .cj-forum-header__brand img { display: block; width: auto; height: 112px; max-width: 112px; object-fit: contain; }
    .cj-forum-header__links { display: flex; height: 43px; align-items: center; gap: 8px; margin-left: 51px; white-space: nowrap; }
    .cj-forum-header__links a { display: flex; align-items: center; gap: 4.5px; padding: 4px 8px; color: #d1d5db; font-family: Rajdhani, Inter, sans-serif; font-size: 20px; font-weight: 500; line-height: 28px; text-decoration: none; }
    .cj-forum-header__links a:hover { color: #fff; }
    .cj-forum-header__spacer { flex: 1 1 auto; min-width: 16px; }
    .cj-forum-search { position: relative; display: flex; width: 359px; height: 43px; align-items: center; }
    .cj-forum-search__icon { display: flex; width: 29px; height: 43px; align-items: center; justify-content: center; margin-left: 6.3px; padding: 4.5px; color: #dc2626; }
    .cj-forum-search input { width: 267.5px; height: 39px; padding: 9px; border: 0; border-radius: 4px; background: #0a0a0a; color: #f5f5f5; font-family: Inter, "Segoe UI", sans-serif; font-size: 18px; line-height: normal; outline: none; }
    .cj-forum-search input::placeholder { color: #878787; opacity: 1; }
    .cj-forum-search:focus-within { outline: 1px solid #dc2626; border-radius: 4px; }
    .cj-forum-search button { display: flex; width: 41px; height: 41px; align-items: center; justify-content: center; border: 0; background: transparent; color: #f5f5f5; padding: 9px 11.7px; }
    .cj-forum-header__account { display: flex; width: 47px; height: 47px; align-items: center; justify-content: center; overflow: hidden; margin-left: 9px; border: 1px solid transparent; border-radius: 100px; background: transparent; color: #ddd; font-family: Rajdhani, Inter, sans-serif; font-size: 18px; text-decoration: none; }
    .cj-forum-header__account:hover { border-color: #dc2626; color: #fff; }
    .cj-forum-header__account img { width: 100%; height: 100%; object-fit: cover; }
    .cj-forum-header__mobile { display: none; }
    @media (max-width: 1100px) { .cj-forum-header__links { margin-left: 18px; gap: 2px; } .cj-forum-header__links a { font-size: 18px; padding: 4px 6px; } .cj-forum-search { width: 310px; } .cj-forum-search input { width: 220px; } }
    @media (max-width: 767px) { .cj-forum-header, .cj-forum-header__contents { height: 64px; } .cj-forum-header__contents { padding: 0 16px; } .cj-forum-header__menu { width: 40px; height: 40px; } .cj-forum-header__brand { width: auto; height: 48px; margin-left: 14px; } .cj-forum-header__brand img { height: 48px; max-width: 48px; } .cj-forum-header__links, .cj-forum-search, .cj-forum-header__account { display: none; } .cj-forum-header__mobile { display: block; margin-left: auto; } .cj-forum-header__mobile summary { display: flex; width: 40px; height: 40px; align-items: center; justify-content: center; border: 0; background: transparent; color: #d1d5db; list-style: none; } .cj-forum-header__mobile summary::-webkit-details-marker { display: none; } .cj-forum-header__mobile nav { position: absolute; top: 52px; right: 0; width: 264px; padding: 8px; border: 1px solid rgba(255,255,255,.1); border-radius: 4px; background: #0a0a0a; box-shadow: 0 18px 38px rgba(0,0,0,.48); } .cj-forum-header__mobile nav a { display: block; padding: 10px 12px; color: #d1d5db; font-size: 20px; font-weight: 500; line-height: 28px; text-decoration: none; } .cj-forum-header__mobile nav a:hover { background: rgba(255,255,255,.08); color: #fff; } .cj-forum-header__mobile nav a:first-child { color: #fff; } }
</style>

<header class="cj-forum-header" aria-label="Navegación principal ClubJapo">
    <div class="cj-forum-header__contents">
        <a href="https://foro.clubjapo.com/" class="cj-forum-header__menu" aria-label="Barra lateral ClubJapo">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </a>
        <a href="https://clubjapo.com/" class="cj-forum-header__brand" aria-label="ClubJapo">
            <img src="{{ asset('images/clubjapo-logo.png') }}" alt="ClubJapo">
        </a>

        <nav class="cj-forum-header__links" aria-label="ClubJapo">
            <a href="https://eventos.clubjapo.com/">Eventos</a>
            <a href="https://foro.clubjapo.com/c/compraventa-vehiculos">Clasificados</a>
            <a href="https://foro.clubjapo.com/latest">New</a>
            <a href="https://discord.gg/btXqK7zF87" target="_blank" rel="noopener noreferrer">Discord</a>
            <a href="https://chat.whatsapp.com/KMuoVKSNSp77qV8ZpTUSD2" target="_blank" rel="noopener noreferrer">WhatsApp</a>
        </nav>

        <div class="cj-forum-header__spacer"></div>
        <form action="https://foro.clubjapo.com/search" method="get" class="cj-forum-search">
                <label for="clubjapo-header-search" class="sr-only">Buscar en ClubJapo</label>
            <span class="cj-forum-search__icon" aria-hidden="true"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="6"/><path d="m20 20-4.2-4.2"/></svg></span>
            <input id="clubjapo-header-search" name="q" type="search" placeholder="Buscar" />
            <button type="submit" aria-label="Abrir búsqueda avanzada"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg></button>
        </form>
        <a href="{{ $clubJapoProfileUrl }}" class="cj-forum-header__account" aria-label="{{ $clubJapoUser ? 'Perfil de ' . $clubJapoUser->name : 'Entrar con ClubJapo' }}">
            @if ($clubJapoAvatar)
                <img src="{{ $clubJapoAvatar }}" alt="">
            @else
                <span>{{ $clubJapoUser ? mb_strtoupper(mb_substr($clubJapoUser->name, 0, 1)) : '↗' }}</span>
            @endif
        </a>

        <details class="cj-forum-header__mobile">
            <summary aria-label="Abrir menú ClubJapo">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </summary>
            <nav aria-label="Menú ClubJapo">
                <a href="https://eventos.clubjapo.com/">Eventos</a>
                <a href="https://foro.clubjapo.com/c/compraventa-vehiculos">Clasificados</a>
                <a href="https://foro.clubjapo.com/latest">New</a>
                <a href="https://discord.gg/btXqK7zF87" target="_blank" rel="noopener noreferrer">Discord</a>
                <a href="https://chat.whatsapp.com/KMuoVKSNSp77qV8ZpTUSD2" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                <a href="{{ $clubJapoProfileUrl }}">{{ $clubJapoUser ? 'Mi perfil' : 'Entrar con ClubJapo' }}</a>
            </nav>
        </details>
    </div>
</header>
