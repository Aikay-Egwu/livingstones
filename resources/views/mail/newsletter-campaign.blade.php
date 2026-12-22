@extends('mail.layouts.living-stones', [
    'title' => $subject,
    'preheader' => $previewText ?: 'News, prayer points, and stories from Living Stones Ministry.',
    'unsubscribeUrl' => $unsubscribeUrl,
    'footerNote' => 'You are receiving this because you subscribed to Living Stones Ministry updates.',
])

@section('hero')
    @include('mail.partials.hero', [
        'heading' => $subject,
    ])
@endsection

@section('content')
    {{-- Body is sanitized before it reaches the template. --}}
    <div class="email-rich-text">
        {!! $body !!}
    </div>
@endsection

@section('tracking')
    @if ($openUrl)
        <img src="{{ $openUrl }}" width="1" height="1" alt="" role="presentation" style="display:block; width:1px; height:1px; border:0;">
    @endif
@endsection
