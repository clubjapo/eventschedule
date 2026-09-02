{{--
    A photo file cannot survive a cross-site SSO redirect. Intercept the action before
    opening its form, so ClubJapo members authenticate first and then select/upload once.
--}}
@if (config('clubjapo.enabled') && ! auth()->check())
@once
<script {!! nonce_attr() !!}>
document.addEventListener('click', function (event) {
    const action = event.target.closest('[data-clubjapo-fan-content]');
    if (! action) return;

    event.preventDefault();
    event.stopImmediatePropagation();
    window.location.assign(@json(route('auth.clubjapo', ['return_to' => request()->getRequestUri()])));
}, true);
</script>
@endonce
@endif
