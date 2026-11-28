{{-- Search engine ownership tags (Google Search Console, Bing Webmaster Tools). Empty values print nothing. --}}
@foreach(['google-site-verification' => config('services.search_console.google'), 'msvalidate.01' => config('services.search_console.bing')] as $name => $token)
    @if(filled($token) && preg_match('/^[A-Za-z0-9_\-]+$/', (string) $token))
        <meta name="{{ $name }}" content="{{ $token }}">
    @endif
@endforeach
