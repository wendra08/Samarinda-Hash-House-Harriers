<!DOCTYPE html>
<html lang="id"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Entry List — {{ $event->title }}</title>
    <link rel="stylesheet" href="/entry-assets/entries.css">
    @livewireStyles
</head><body>
    <livewire:major-event-entries :event-id="$event->id" />
    {{-- Keep assets and updates on the same origin through the Next.js proxy. --}}
    {!! str_replace(rtrim(url('/'), '/').'/', '/', \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scripts()) !!}
    <script>
        const sendHeight = () => window.parent.postMessage({ type: 'sh3-entry-height', height: Math.ceil(document.body.getBoundingClientRect().height) }, window.location.origin);
        new ResizeObserver(sendHeight).observe(document.body);
        window.addEventListener('load', sendHeight);
    </script>
</body></html>
