/* Click-to-load video: creates the youtube-nocookie iframe only after the button is pressed. */
(function () {
    'use strict';
    document.querySelectorAll('[data-video-embed]').forEach(function (box) {
        var button = box.querySelector('[data-video-play]');
        var id = box.getAttribute('data-video-id') || '';
        if (!button || !/^[A-Za-z0-9_-]{11}$/.test(id)) { return; }
        button.addEventListener('click', function () {
            var frame = document.createElement('iframe');
            var hl = (box.getAttribute('data-hl') || 'en').replace(/[^a-z]/gi, '').slice(0, 3);
            frame.src = 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0&playsinline=1&cc_load_policy=1&hl=' + hl;
            frame.title = box.getAttribute('data-title') || '';
            frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
            frame.setAttribute('allowfullscreen', '');
            frame.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
            box.replaceChildren(frame);
        });
    });
})();
