<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('messages.appointment_confirmed_heading') }}</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="text-align: center; padding: 0 0 18px;">
        <a href="{{ url('/') }}" style="display: inline-block; text-decoration: none;">
            <img src="{{ url('images/clubjapo-logo.png') }}" alt="ClubJapo" width="112" style="display: block; width: 112px; max-width: 112px; height: auto; margin: 0 auto; border: 0;">
        </a>
    </div>
    <div style="background-color: #e52325; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0;">
        <h1 style="margin: 0; font-size: 24px;">{{ __('messages.appointment_confirmed_heading') }}</h1>
    </div>

    <div style="background-color: #f9f9f9; padding: 20px; border-radius: 0 0 8px 8px;">
        <p style="font-size: 16px; margin-top: 0;">{{ __('messages.hello') }} {{ $sale->name }},</p>

        <p>{{ __('messages.appointment_confirmed_intro', ['schedule' => $role?->name ?? '']) }}</p>

        <div style="background-color: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #e52325;">
            <h2 style="margin-top: 0; color: #e52325;">{{ $type?->name ?? $event->name }}</h2>
            @include('emails.partials.appointment_datetime')
            @if ($event->event_url)
                <p style="margin: 10px 0;"><strong>{{ __('messages.online') }}:</strong> <a href="{{ $event->event_url }}" style="color: #e52325;">{{ $event->event_url }}</a></p>
            @elseif ($type && $type->location_type === 'in_person' && $type->location_address)
                <p style="margin: 10px 0;"><strong>{{ __('messages.location') }}:</strong> {{ $type->location_address }}</p>
            @elseif ($type && $type->location_type === 'phone')
                <p style="margin: 10px 0;"><strong>{{ __('messages.phone') }}:</strong> {{ $type->location_phone ?: $sale->phone }}</p>
            @endif
        </div>

        <div style="text-align: center; margin: 30px 0;">
            <a href="{{ $manageUrl }}" style="background-color: #e52325; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block; font-weight: bold;">{{ __('messages.appointments_manage_booking') }}</a>
        </div>

        <p style="font-size: 13px; color: #888;">{{ __('messages.appointments_manage_link_hint') }}<br>
            <a href="{{ $manageUrl }}" style="color: #e52325; word-break: break-all;">{{ $manageUrl }}</a>
        </p>
    </div>
</body>
</html>
