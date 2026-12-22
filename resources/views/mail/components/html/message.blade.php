<x-mail::layout>
    {!! \Illuminate\Mail\Markdown::parse($slot) !!}

    @isset($subcopy)
        <div class="email-subcopy">
            {!! \Illuminate\Mail\Markdown::parse($subcopy) !!}
        </div>
    @endisset
</x-mail::layout>
