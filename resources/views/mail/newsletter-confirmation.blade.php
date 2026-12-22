@extends('mail.layouts.living-stones', [
    'title' => 'Confirm your Living Stones subscription',
    'preheader' => 'Confirm your email for prayer points, ministry news and stories.',
    'unsubscribeUrl' => $unsubscribeUrl,
    'footerNote' => 'You asked to hear from Living Stones Ministry.',
])

@section('hero')
    @include('mail.partials.hero', [
        'heading' => 'Confirm your subscription',
        'lead' => 'Thank you for signing up to Living Stones Ministry updates. Confirm your email address and we’ll send you prayer points, ministry news, and stories from Sunderland and beyond.',
    ])
@endsection

@section('content')
    <p class="email-copy">
        We’ll use this address to send ministry updates. You can unsubscribe at any time using the link in the footer.
    </p>

    <x-email-button :href="$confirmUrl">Confirm my subscription</x-email-button>

    <p class="email-copy email-copy-muted">
        If you didn’t request this, you can safely ignore this email. No further action is needed.
    </p>

    <div class="email-subcopy">
        <p>Button not working? Copy and paste this link into your browser:</p>
        <p class="email-break"><a href="{{ $confirmUrl }}">{{ $confirmUrl }}</a></p>
    </div>
@endsection
