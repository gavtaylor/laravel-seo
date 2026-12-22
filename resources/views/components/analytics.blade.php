@props(['nonce' => null])
@php($analytics = app(\GavTaylor\Seo\Analytics::class))
@php($nonce ??= $analytics->nonce())
    <script{!! $nonce ? ' nonce="'.e($nonce).'"' : '' !!}>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
@if ($analytics->shouldTrack())
        (function () {
            var id = {!! $analytics->js($analytics->measurementId()) !!};
            var optedOut = {!! $analytics->honoursGlobalPrivacyControl() ? 'navigator.globalPrivacyControl === true' : 'false' !!};
            try { optedOut = optedOut || window.localStorage.getItem({!! $analytics->js($analytics->optOutKey()) !!}) === '1'; } catch (e) {}
            if (optedOut) { window['ga-disable-' + id] = true; return; }
            var hiddenPaths = {!! $analytics->js($analytics->maskedPaths()) !!};
            var hiddenQuery = {!! $analytics->js($analytics->maskedQuery()) !!};
            // The address without its private parts, or null when it has none.
            function masked(address) {
                var url = new URL(address);
                var changed = false;
                if (url.origin !== window.location.origin) { return null; }
                var path = url.pathname.replace(/\/+$/, '').split('/');
                Array.prototype.some.call(hiddenPaths, function (hidden) {
                    var parts = hidden.split('/');
                    var matches = parts.length === path.length && parts.every(function (part, i) { return part === '[hidden]' || part === path[i]; });
                    if (matches) { url.pathname = hidden; changed = true; }
                    return matches;
                });
                Array.from(url.searchParams.keys()).forEach(function (name) {
                    if (hiddenQuery.indexOf(name.toLowerCase()) !== -1 || /@/.test(url.searchParams.getAll(name).join())) {
                        url.searchParams.delete(name);
                        changed = true;
                    }
                });
                if (! changed) { return null; }
                url.hash = '';
                return url.href;
            }
            var config = {!! $analytics->js($analytics->gtagConfig()) !!};
            var page = masked(window.location.href);
            var from = document.referrer ? masked(document.referrer) : null;
            if (page) { config.page_location = page; }
            if (from) { config.page_referrer = from; }
            gtag('js', new Date());
@if ($analytics->pageViewOnly())
            // Count the visit, then stop before a form's private address is reported.
            config.send_page_view = false;
            gtag('config', id, config);
            gtag('event', 'page_view', { send_to: id, event_callback: function () { window['ga-disable-' + id] = true; } });
            window.gtag = function () {};
@else
            gtag('config', id, config);
@endif
            var script = document.createElement('script');
            script.async = true;
            script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
            document.head.appendChild(script);
        })();
@endif
    </script>
