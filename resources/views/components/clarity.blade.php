@php $clarityId = config('services.clarity.project_id'); @endphp
@if(filled($clarityId) && preg_match('/^[a-z0-9]+$/i', (string) $clarityId) && ! app()->runningUnitTests())
    <script>
        (function(c,l,a,r,i,t,y){
            c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
            t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
            y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
        })(window, document, "clarity", "script", @json($clarityId));
    </script>
@endif
