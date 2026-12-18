/* Directory Gallery: one GLightbox instance per gallery, options come from data attributes. */
(function () {
    'use strict';

    function init() {
        if (typeof GLightbox !== 'function') {
            return;
        }
        var galleries = document.querySelectorAll('[data-dir-gallery]');
        Array.prototype.forEach.call(galleries, function (el) {
            if (el.dirGalleryLightbox) {
                return;
            }
            var options = {};
            try {
                options = JSON.parse(el.getAttribute('data-dir-gallery-options') || '{}') || {};
            } catch (e) {
                options = {};
            }
            options.selector = '[data-gallery="' + el.getAttribute('data-dir-gallery') + '"]';
            el.dirGalleryLightbox = GLightbox(options);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
