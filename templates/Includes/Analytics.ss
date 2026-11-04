<% if $GAMainCode && $GAMainIsOn %>
<!-- Google tag ($GAMainType, $GAMainLoadStyle) -->
<script>
    window.dataLayer = window.dataLayer || [];
    <% if $GAIsGtm %>
    window.dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
    <% else %>
    window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
    gtag('js', new Date());
    gtag('config', '$GAMainCode');
    <% end_if %>

    // events pushed to the dataLayer before the library arrives are queued and replayed.
    (function () {
        var loaded = false;
        var loadAnalytics = function () {
            if (loaded) { return; }
            loaded = true;
            var s = document.createElement('script');
            s.async = true;
            <% if $GAIsGtm %>
            s.src = 'https://www.googletagmanager.com/gtm.js?id=$GAMainCode';
            <% else %>
            s.src = 'https://www.googletagmanager.com/gtag/js?id=$GAMainCode';
            <% end_if %>
            document.head.appendChild(s);
        };

        <% if $GALoadAlways %>
        loadAnalytics();
        <% else_if $GALoadIdle %>
        var whenIdle = function () {
            if ('requestIdleCallback' in window) {
                window.requestIdleCallback(loadAnalytics, { timeout: 4000 });
            } else {
                window.setTimeout(loadAnalytics, 2000);
            }
        };
        if (document.readyState === 'complete') {
            whenIdle();
        } else {
            window.addEventListener('load', whenIdle, { once: true });
        }
        <% else %>
        var events = ['scroll', 'mousemove', 'touchstart', 'keydown'];
        var onInteraction = function () {
            events.forEach(function (e) { window.removeEventListener(e, onInteraction); });
            loadAnalytics();
        };
        events.forEach(function (e) {
            window.addEventListener(e, onInteraction, { once: true, passive: true });
        });
        <% if $GAInteractionFallbackMs %>
        window.setTimeout(onInteraction, $GAInteractionFallbackMs);
        <% end_if %>
        <% end_if %>
    })();
</script>
<% end_if %>
