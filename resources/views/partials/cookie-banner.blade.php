{{--
    Aviso de cookies común de ClubJapo: «Acepto y sigo gratis» o «Rechazo y me hago VIP».
    Es el mismo archivo en todos los sitios (portada, eventos, foro, Studio, Garage y tienda)
    y lo sirve Studio (repo clubjapostudio, public/cj-consent.js). Guarda la decisión en
    cj_cookie_consent (dominio .clubjapo.com, v: 2). resources/js/cookie-consent.js la
    traduce a 'granted'/'denied' para gtag, Stay22 y la cookie cookie_consent del servidor.

    El meta cookie-domain se emite siempre (ver cookie-consent.js): la cookie espejo
    cookie_consent debe ir en el mismo dominio que las cookies de atribución que controla.
--}}
<meta name="cookie-domain" content=".clubjapo.com">
<script data-cookie-consent src="https://studio.clubjapo.com/cj-consent.js" data-policy="{{ policy_url(\App\Models\LegalDocument::PRIVACY) }}" defer {!! nonce_attr() !!}></script>
