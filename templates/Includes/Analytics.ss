<% if $GAMainCode && $GAMainIsOn %>
<!-- Google tag ($GAMainType, $GAMainLoadStyle<% if $GAConsentOn %>, consent: $GAConsentMode<% end_if %>) -->
<% if $GAPreconnect %>
<link rel="preconnect" href="https://www.googletagmanager.com" crossorigin>
<% else %>
<link rel="dns-prefetch" href="https://www.googletagmanager.com">
<% end_if %>
<link rel="dns-prefetch" href="https://www.google-analytics.com">
<script<% if $GANonce %> nonce="$GANonce"<% end_if %>>
    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };

    <% if $GAConsentOn %>
    // Consent Mode: deny storage until the visitor consents.
    var gaConsentState = function (granted) {
        var v = granted ? 'granted' : 'denied';
        return { ad_storage: v, ad_user_data: v, ad_personalization: v, analytics_storage: v };
    };
    var gaStoredConsent = null;
    try { gaStoredConsent = window.localStorage.getItem('ga_consent'); } catch (e) {}
    gtag('consent', 'default', Object.assign(gaConsentState(false), { wait_for_update: 500 }));
    if (gaStoredConsent === 'granted') {
        gtag('consent', 'update', gaConsentState(true));
    }
    <% end_if %>

    <% if $GAIsGtm %>
    window.dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
    <% else %>
    gtag('js', new Date());
    gtag('config', '$GAMainCode'<% if $GADebug %>, { debug_mode: true }<% end_if %>);
    <% end_if %>

    // events pushed to the dataLayer before the library arrives are queued and replayed.
    (function () {
        var loaded = false;
        var loadAnalytics = function () {
            if (loaded) { return; }
            loaded = true;
            var s = document.createElement('script');
            s.async = true;
            <% if $GANonce %>
            s.setAttribute('nonce', '$GANonce');
            <% end_if %>
            <% if $GAIsGtm %>
            s.src = 'https://www.googletagmanager.com/gtm.js?id=$GAMainCode';
            <% else %>
            s.src = 'https://www.googletagmanager.com/gtag/js?id=$GAMainCode';
            <% end_if %>
            document.head.appendChild(s);
        };

        // when to load, depending on the loading style.
        var schedule = function () {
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
            var events = ['scroll', 'mousemove', 'touchstart', 'pointerdown', 'click', 'keydown'];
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
        };

        <% if $GAConsentOn %>
        // call from your cookie banner: gaConsent(true) when accepted, gaConsent(false) when declined / withdrawn.
        window.gaConsent = function (granted) {
            try { window.localStorage.setItem('ga_consent', granted ? 'granted' : 'denied'); } catch (e) {}
            gtag('consent', 'update', gaConsentState(!!granted));
            <% if $GAConsentBasic %>
            if (granted) { loadAnalytics(); }
            <% end_if %>
        };
        <% end_if %>

        <% if $GAConsentBasic %>
        // basic consent mode: nothing loads until consent has been given.
        if (gaStoredConsent === 'granted') { schedule(); }
        <% else %>
        schedule();
        <% end_if %>
    })();
</script>
<% end_if %>
