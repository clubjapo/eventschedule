{{--
    Navegación global ClubJapo. Es deliberadamente independiente de la cabecera
    de cada agenda: esta enlaza los productos de la comunidad y la cabecera de
    la agenda conserva sus filtros, calendario y acciones propias.

    $showAccount (default true): garage.clubjapo.com fetches this same
    partial at build time (GET /partials/clubjapo-header, AppController)
    as the canonical source for its own header, but has no session of its
    own — there is no visitor to show an avatar or login link for there, so
    it requests showAccount=false and that slot is skipped entirely rather
    than rendered as a link to nowhere useful.
--}}
@php
    $showAccount = $showAccount ?? true;
    $clubJapoUser = $showAccount ? auth()->user() : null;
    $clubJapoAvatar = $clubJapoUser?->profile_image_url;
    $clubJapoProfileUrl = $showAccount
        ? ($clubJapoUser
            ? 'https://foro.clubjapo.com/u/' . rawurlencode($clubJapoUser->name)
            : route('auth.clubjapo', ['return_to' => request()->getRequestUri()]))
        : null;
@endphp

<style {!! nonce_attr() !!}>
    /* Values sampled from foro.clubjapo.com/.d-header so the two products share
       the same global navigation rather than merely a similar one. Logo height
       re-measured 2026-10-02 against the live forum header (.logo-big renders
       at 112px there, not the 124px originally sampled) — kept in sync so
       neither eventos nor garage-public's mirrored copy drifts from it again. */
    .cj-forum-header { position: relative; z-index: 70; height: 126px; background: #0a0a0a; color: #b8b8b8; font-family: Rajdhani, Inter, sans-serif; }
    .cj-forum-header__contents { display: flex; height: 126px; align-items: center; width: 100%; max-width: 1536px; margin-inline: auto; box-sizing: border-box; padding: 0 40px; }
    .cj-forum-header__brand { display: flex; width: 214px; height: 110px; align-items: center; margin-left: 0; }
    .cj-forum-header__brand img { display: block; width: auto; height: 110px; max-width: 110px; object-fit: contain; }
    .cj-forum-header__links { display: flex; height: 43px; align-items: center; gap: 8px; margin-left: clamp(0px, calc(100vw - 943px), 312px); white-space: nowrap; }
    .cj-forum-header__links a { display: flex; align-items: center; gap: 4.5px; padding: 4px 8px; color: #d1d5db; font-family: Rajdhani, Inter, sans-serif; font-size: 20px; font-weight: 500; line-height: 28px; text-decoration: none; }
    .cj-forum-header__links a:hover, .cj-forum-header__links summary:hover, .cj-forum-header__community[open] > summary { color: #dc2626; }
    .cj-forum-header__spacer { flex: 1 1 auto; min-width: 16px; }
    .cj-forum-header__account { display: flex; width: 47px; height: 47px; align-items: center; justify-content: center; overflow: hidden; margin-left: 9px; border: 1px solid transparent; border-radius: 100px; background: transparent; color: #ddd; font-family: Rajdhani, Inter, sans-serif; font-size: 18px; text-decoration: none; }
    .cj-forum-header__account:hover { border-color: #dc2626; color: #fff; }
    .cj-forum-header__account img { width: 100%; height: 100%; object-fit: cover; }
    .cj-forum-header__mobile { display: none; }
    .cj-forum-header__community { position: relative; }
    .cj-forum-header__community summary { display: flex; align-items: center; padding: 4px 8px; color: #d1d5db; cursor: pointer; font: inherit; list-style: none; }
    .cj-forum-header__community summary::-webkit-details-marker { display: none; }
    .cj-forum-header__community summary::after { content: "⌄"; margin-left: 5px; font-size: 15px; }
    .cj-forum-header__community-menu { position: absolute; top: 100%; left: 0; z-index: 90; min-width: 150px; padding: 6px; border: 1px solid rgba(255,255,255,.12); background: #0a0a0a; box-shadow: 0 18px 38px rgba(0,0,0,.48); }
    .cj-forum-header__community-menu a { display: block; padding: 7px 10px; } .cj-forum-header__community-menu a:hover { color: #dc2626; }
    .cj-forum-header__mobile-community { margin: 0; }
    .cj-forum-header__mobile-community summary { padding: 10px 12px; color: #d1d5db; cursor: pointer; font: inherit; list-style: none; }
    .cj-forum-header__mobile-community summary::-webkit-details-marker { display: none; }
    .cj-forum-header__mobile-community a { padding-left: 28px !important; }
    @media (max-width: 1100px) { .cj-forum-header__links { margin-left: 18px; gap: 2px; } .cj-forum-header__links a { font-size: 18px; padding: 4px 6px; } }
    @media (max-width: 767px) { .cj-forum-header, .cj-forum-header__contents { height: 80px; } .cj-forum-header__contents { padding: 0 16px; } .cj-forum-header__brand { width: auto; height: 64px; margin-left: 0; } .cj-forum-header__brand img { height: 64px; max-width: 64px; } .cj-forum-header__links, .cj-forum-header__account { display: none; } .cj-forum-header__mobile { display: block; margin-left: auto; } .cj-forum-header__mobile summary { display: flex; width: 40px; height: 40px; align-items: center; justify-content: center; border: 0; background: transparent; color: #d1d5db; list-style: none; } .cj-forum-header__mobile summary::-webkit-details-marker { display: none; } .cj-forum-header__mobile nav { position: absolute; top: 80px; right: 0; width: 264px; padding: 8px; border: 1px solid rgba(255,255,255,.1); border-radius: 4px; background: #0a0a0a; box-shadow: 0 18px 38px rgba(0,0,0,.48); } .cj-forum-header__mobile nav a { display: block; padding: 10px 12px; color: #d1d5db; font-size: 20px; font-weight: 500; line-height: 28px; text-decoration: none; } .cj-forum-header__mobile nav a:hover, .cj-forum-header__mobile-community summary:hover { background: rgba(255,255,255,.08); color: #dc2626; } .cj-forum-header__mobile nav a:first-child { color: #fff; } }
</style>

<header class="cj-forum-header" aria-label="Navegación principal ClubJapo">
    <div class="cj-forum-header__contents">
        <a href="https://clubjapo.com/" class="cj-forum-header__brand" aria-label="ClubJapo">
            <img src="{{ asset('images/clubjapo-logo-cuadrado.png') }}" alt="ClubJapo">
        </a>

        <nav class="cj-forum-header__links" aria-label="ClubJapo">
            <a href="https://studio.clubjapo.com/">Studio</a>
            <details class="cj-forum-header__community">
                <summary>Comunidad</summary>
                <div class="cj-forum-header__community-menu">
                    <a href="https://comunidad.clubjapo.com/">Comunidad</a>
                    <a href="https://foro.clubjapo.com/">Foro</a>
                    <a href="https://chat.whatsapp.com/KMuoVKSNSp77qV8ZpTUSD2">WhatsApp</a>
                    <a href="https://discord.gg/btXqK7zF87">Discord</a>
                </div>
            </details>
            <a href="https://eventos.clubjapo.com/">Eventos</a>
            <a href="https://garage.clubjapo.com/">Garage</a>
            <a href="https://shop.clubjapo.com/collections/all">Shop</a>
            <a href="https://foro.clubjapo.com/c/compraventa-vehiculos">Clasificados</a>
        </nav>

        <div class="cj-forum-header__spacer"></div>
        @if ($showAccount)
            <a href="{{ $clubJapoProfileUrl }}" class="cj-forum-header__account" aria-label="{{ $clubJapoUser ? 'Perfil de ' . $clubJapoUser->name : 'Entrar con ClubJapo' }}">
                @if ($clubJapoAvatar)
                    <img src="{{ $clubJapoAvatar }}" alt="">
                @else
                    <span>{{ $clubJapoUser ? mb_strtoupper(mb_substr($clubJapoUser->name, 0, 1)) : '↗' }}</span>
                @endif
            </a>
        @endif

        <details class="cj-forum-header__mobile">
            <summary aria-label="Abrir menú ClubJapo">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </summary>
            <nav aria-label="Menú ClubJapo">
                <a href="https://studio.clubjapo.com/">Studio</a>
                <details class="cj-forum-header__mobile-community">
                    <summary>Comunidad</summary>
                    <a href="https://comunidad.clubjapo.com/">Comunidad</a>
                    <a href="https://foro.clubjapo.com/">Foro</a>
                    <a href="https://chat.whatsapp.com/KMuoVKSNSp77qV8ZpTUSD2">WhatsApp</a>
                    <a href="https://discord.gg/btXqK7zF87">Discord</a>
                </details>
                <a href="https://eventos.clubjapo.com/">Eventos</a>
                <a href="https://garage.clubjapo.com/">Garage</a>
                <a href="https://shop.clubjapo.com/collections/all">Shop</a>
                <a href="https://foro.clubjapo.com/c/compraventa-vehiculos">Clasificados</a>
                @if ($showAccount)
                    <a href="{{ $clubJapoProfileUrl }}">{{ $clubJapoUser ? 'Mi perfil' : 'Entrar con ClubJapo' }}</a>
                @endif
            </nav>
        </details>
    </div>
</header>
