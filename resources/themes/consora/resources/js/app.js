/**
 * Public site bundle for the Consora theme. The template's own scripts (jQuery, Bootstrap, Swiper, GSAP…)
 * are classic scripts published to public/vendor/themes/consora/js; this module only adds Alpine for builder blocks.
 */
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';

Alpine.plugin(collapse);
Alpine.plugin(focus);

window.Alpine = Alpine;
Alpine.start();

/** Counts a blog post view once per page load. */
const trackedArticle = document.querySelector('[data-track-view]');
if (trackedArticle) {
    fetch(trackedArticle.dataset.trackView, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '' },
    }).catch(() => {});
}
