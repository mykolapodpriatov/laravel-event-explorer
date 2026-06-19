@component('mail::message')
# Reminder: {{ $title }} is {{ $window }} ⏰

Hi {{ $name }}, this is a friendly reminder that you're registered for **{{ $title }}**.

@component('mail::panel')
**When:** {{ $localTime }} ({{ $timezone }})
@if($location)
**Where:** {{ $location }}
@endif
@endcomponent

@component('mail::button', ['url' => $url])
View event details
@endcomponent

Looking forward to seeing you,<br>
{{ config('app.name') }}
@endcomponent
