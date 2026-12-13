(function () {
    var ref = document.referrer;
    if (!ref) {
        return;
    }

    var payload = JSON.stringify({
        referrer: ref,
        path: window.location.pathname,
        post_id: document.body.dataset.postId || 0
    });

    if (navigator.sendBeacon) {
        navigator.sendBeacon(
            doupppleAvt.endpoint,
            new Blob([payload], { type: 'application/json' })
        );
    }
})();
