@component('mail::message')
# You're on the list, {{ $name }}! 🎉

Thanks for registering for **{{ $title }}**. We've saved your spot.

@component('mail::panel')
**When:** {{ $localTime }} ({{ $timezone }})
@if($location)
**Where:** {{ $location }}
@endif
@endcomponent

We'll send you a reminder as the event approaches.

@component('mail::button', ['url' => $url])
View event details
@endcomponent

See you there,<br>
{{ config('app.name') }}
@endcomponent
