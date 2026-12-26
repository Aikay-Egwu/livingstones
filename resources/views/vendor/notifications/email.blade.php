{{-- Branded replacement for Laravel's notifications::email Markdown template. --}}
@php
    $buttonColor = match ($level) {
        'success', 'error' => $level,
        default => 'primary',
    };
    $heading = $greeting ?: ($level === 'error' ? __('We need your attention') : __('Hello,'));
@endphp

<x-mail::message>
<x-mail::heading>
{{ $heading }}
</x-mail::heading>

@foreach ($introLines as $line)
{{ $line }}

@endforeach
@isset($bankTransfer)
<x-mail::bank-transfer :details="$bankTransfer" />
@endisset
@isset($actionText)
<x-mail::button :url="$actionUrl" :color="$buttonColor">
{{ $actionText }}
</x-mail::button>
@endisset

@foreach ($outroLines as $line)
{{ $line }}

@endforeach
<x-mail::signoff>
{{ $salutation ?: __('Regards,') }}
</x-mail::signoff>
@isset($actionText)
<x-slot:subcopy>
@lang('Button not working? Copy and paste this link into your browser:')
<br>
<a href="{{ $actionUrl }}" class="break-all">{{ $displayableActionUrl }}</a>
</x-slot:subcopy>
@endisset
</x-mail::message>
