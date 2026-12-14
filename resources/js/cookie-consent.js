const STORAGE_KEY = 'cookie_consent';
const SHARED_COOKIE = 'cj_cookie_consent';
const GRANTED = 'granted';
const DENIED = 'denied';

/** 180 days, in seconds. */
const COOKIE_MAX_AGE = 60 * 60 * 24 * 396;


/**
 * Broadcast so every consent-gated third party on the page can react without a reload.
 * gtag was the only consumer until the Stay22 accommodation map; do not add a second
 * consumer by polling localStorage, and do not reach for the `storage` event - it does
 * not fire in the tab that wrote the value.
 */
export const CONSENT_EVENT = 'es:consent-change';

const notify = (value) => {
    document.dispatchEvent(new CustomEvent(CONSENT_EVENT, { detail: { value } }));
};

// La decisión la toma el aviso común de ClubJapo (cj-consent.js, servido por Studio) y la
// guarda en cj_cookie_consent con v: 2. Las decisiones del aviso anterior no valen.
const read = () => {
    const shared = document.cookie.split('; ').find((item) => item.startsWith(`${SHARED_COOKIE}=`));
    if (!shared) return null;
    try {
        const value = JSON.parse(decodeURIComponent(shared.slice(`${SHARED_COOKIE}=`.length)));
        if (!value || value.v !== 2) return null;
        if (value.exp && !(Date.parse(value.exp) > Date.now())) return null;
        return value.analytics || value.marketing ? GRANTED : DENIED;
    } catch (_) {
        return null;
    }
};

const fromShared = (consent) => {
    if (!consent) return null;
    return consent.analytics || consent.marketing ? GRANTED : DENIED;
};

/**
 * Mirror the choice into a cookie so the SERVER can honour it too: CaptureUtmParameters
 * writes the 30-day attribution cookies only once this reads 'granted'. localStorage stays
 * the source of truth for the in-page consumers, so this is a mirror, not a replacement.
 * The cookie is exempt from Laravel's cookie encryption (bootstrap/app.php) because Laravel
 * cannot decrypt a cookie the browser wrote; the value is a public two-value enum.
 *
 * Written on config('session.domain') when the server supplies one, so it spans the install
 * exactly like the utm_* cookies it gates. Host-only was wrong on hosted: the attribution
 * cookies are set on '.<base>' by Laravel's CookieJar, so a choice made on the apex was
 * invisible on app.<base> - where the server then read "no consent" and tried to expire those
 * cookies on every single request. Empty on a custom domain and on a bare selfhost, which
 * keeps it host-only there.
 */
// From a meta tag rather than the banner: init() re-asserts the stored choice on every page
// load, including pages where the banner is not rendered (an admin session, or an install that
// turned consent_required() off after visitors had answered). Reading it off the banner meant
// those loads wrote a second, host-only cookie beside the domain-scoped one.
const cookieDomain = () => document.querySelector('meta[name="cookie-domain"]')?.content || '';

const writeCookie = (value) => {
    const secure = location.protocol === 'https:' ? '; Secure' : '';
    const age = value === null ? 0 : COOKIE_MAX_AGE;
    const domain = cookieDomain();
    const scope = domain ? `; domain=${domain}` : '';
    document.cookie = `${STORAGE_KEY}=${value ?? ''}; path=/${scope}; max-age=${age}; SameSite=Lax${secure}`;
    // cj_cookie_consent lo escribe solo el aviso común (cj-consent.js).
};

const updateGtag = (value) => {
    if (typeof window.gtag !== 'function') return;
    window.gtag('consent', 'update', {
        ad_storage: value,
        ad_user_data: value,
        ad_personalization: value,
        analytics_storage: value,
    });
};

/** null (never answered) | 'granted' | 'denied' */
export const readConsent = read;

let last;
const apply = (value) => {
    writeCookie(value);
    updateGtag(value ?? DENIED);
    if (value !== last) notify(value);
    last = value;
};

const init = () => {
    // Re-assert the mirror on every visit (rolls the window forward).
    last = read();
    writeCookie(last);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}

window.addEventListener('cj:consent-changed', (e) => apply(fromShared(e.detail)));

// GDPR Article 7(3): withdrawing consent must be as easy as giving it. The privacy page's
// button reopens the common banner, where «Rechazo y me hago VIP» withdraws it.
document.addEventListener('click', (e) => {
    if (e.target.closest('[data-cookie-consent-reopen]')) {
        window.dispatchEvent(new Event('cj:open-cookie-settings'));
    }
});
