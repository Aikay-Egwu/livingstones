<style>
    @font-face {
        font-family: 'Boogaloo';
        font-style: normal;
        font-weight: 400;
        font-display: swap;
        src: url('{{ asset('fonts/boogaloo-400.woff2') }}') format('woff2');
    }
    @font-face {
        font-family: 'Capriola';
        font-style: normal;
        font-weight: 400;
        font-display: swap;
        src: url('{{ asset('fonts/capriola-400.woff2') }}') format('woff2');
    }
    @font-face {
        font-family: 'Courier Prime';
        font-style: normal;
        font-weight: 400;
        font-display: swap;
        src: url('{{ asset('fonts/courier-prime-400.woff2') }}') format('woff2');
    }

    {!! \App\Support\MailTheme::css() !!}
</style>
