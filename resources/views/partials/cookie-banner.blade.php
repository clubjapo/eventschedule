{{--
    Shared ClubJapo cookie consent. The choice is stored in cj_cookie_consent on
    .clubjapo.com so Eventos, Studio, Comunidad, Garage, Foro and Shop agree.

    consent_required() covers Google Analytics, ads, Stay22 and COOKIE_CONSENT_BANNER.
    Where it is false nothing on the page needs consent: the UTM attribution cookies are
    then never written either, so there is nothing to ask about.
--}}
{{-- The domain the consent cookie must be written on, so the choice spans the install the same
     way the attribution cookies it gates do. Empty on a custom domain (where ResolveCustomDomain
     nulls session.domain) and on a bare selfhost, which is what keeps the cookie host-only there.

     Emitted UNCONDITIONALLY, outside the banner. cookie-consent.js re-asserts the stored choice
     on every page load, and the banner is not rendered for an admin - so hanging the domain off
     the banner meant those page loads wrote a second, host-only cookie_consent beside the
     domain-scoped one. Two same-named cookies are both sent, PHP keeps whichever comes last, and
     a later withdrawal through the banner clears only one of them: consent state becomes
     order-dependent, which is the whole thing this was meant to make deterministic. --}}
<meta name="cookie-domain" content=".clubjapo.com">
<div data-cookie-consent
     hidden
     role="dialog"
     aria-modal="true"
     aria-labelledby="cj-cookie-title"
     class="cj-cookie-backdrop">
    <section class="cj-cookie-dialog">
        <h2 id="cj-cookie-title">Tu privacidad importa</h2>
        <p>Usamos cookies técnicas necesarias y, si lo aceptas, cookies de analítica y publicidad. Elige una opción para continuar.</p>
    <div class="cj-cookie-actions">
        <button type="button" data-cookie-consent-action="granted" class="cj-cookie-primary">Aceptar todas</button>
        <button type="button" data-cookie-consent-action="denied"
                class="cj-cookie-secondary">
            Rechazar no esenciales
        </button>
        <button type="button" data-cookie-consent-action="denied" class="cj-cookie-secondary">Configurar</button>
    </div>
    </section>
</div>

<style {!! nonce_attr() !!}>
    .cj-cookie-backdrop { position: fixed; inset: 0; z-index: 10000; display: flex; align-items: center; justify-content: center; padding: 1rem; background: rgba(0,0,0,.78); backdrop-filter: blur(5px); }
    .cj-cookie-backdrop[hidden] { display: none; }
    .cj-cookie-dialog { width: min(100%, 35rem); border: 1px solid rgba(239,68,68,.6); border-radius: 1rem; padding: 1.5rem; color: #f5f5f5; background: #0a0a0a; box-shadow: 0 25px 80px rgba(0,0,0,.8); font-family: Rajdhani, "Segoe UI", sans-serif; }
    .cj-cookie-dialog h2 { margin: 0; color: #dc2626; font-size: 1.6rem; line-height: 1.25; font-weight: 800; }
    .cj-cookie-dialog p { margin: .25rem 0 0; color: #d4d4d8; font-size: 1rem; line-height: 1.5; }
    .cj-cookie-actions { display: flex; flex-wrap: wrap; gap: .65rem; margin-top: 1.25rem; }
    .cj-cookie-actions button { border: 1px solid rgba(255,255,255,.2); border-radius: .7rem; padding: .75rem 1rem; color: #fff; background: rgba(255,255,255,.06); font: inherit; font-size: 1rem; font-weight: 800; cursor: pointer; }
    .cj-cookie-actions .cj-cookie-primary { border-color: #dc2626; background: #dc2626; }
</style>
