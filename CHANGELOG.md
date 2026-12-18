# v0.2.1
##  17/12/2026

1. [](#new)
    * `order` (`name`, `name-desc`, `date`, `date-desc`, `random`), `limit`, `exclude`, `columns`, `row-height` and `class` parameters
    * Captions: `title`, `description` and `alt_text` from `*.meta.yaml` are used for alt/title attributes and the lightbox
    * SVG images are supported
    * Retina `srcset` for grid thumbnails, `loading="lazy"`, width/height attributes
    * Admin configuration (style, order, sizes, lazy loading, lightbox options) and German translation
    * Config options `lightbox_max_size` and `legacy_css`
    * Unit tests for the helper class (`php tests/run.php`)
1. [](#improved)
    * CSS/JS are only loaded on pages that contain a gallery (through shortcode-core, so it also works with cached pages); minified GLightbox files are loaded at the end of the page
    * Natural sorting by default (`img2` before `img10`)
    * Stable gallery ids instead of random ones, so the rendered HTML is reproducible
    * Image URLs come from Grav instead of being assembled by hand
    * Masonry now honours `row-height`, the last row is no longer stretched
    * Template and styles are scoped to `.dir-gallery`; `aria-label` on links
    * Only the images that are actually shown are processed
1. [](#bugfix)
    * Placeholder texts ("My title", "Some ALT text", class "sds") were rendered for every image
    * `directory` could point outside of the page folder (path traversal)
    * `width`, `image-size`, `float` and `style` were written to the HTML without validation
    * Non-image media (e.g. videos, PDFs) in the folder broke the gallery
    * Assets were also added to the admin pages
    * The global rules `img { max-width: 100% }`, `.image`, `.image-left`, `.image-right`, `.clear-float` affected the whole site; they are now only loaded with `legacy_css: true`
    * Page folders that are symlinks work (image URLs are built from the page path, not the resolved path)
    * A page without a path (virtual page) no longer causes a fatal error, huge numbers like `1e999` in parameters are handled
1. [](#removed)
    * Unused Plyr stylesheets, unminified GLightbox files, empty `vendor/` and `composer.lock`, unused `text_var` option
    * **Breaking:** the template moved to `templates/partials/dir-gallery/gallery.html.twig`. A theme override of the old `partials/dir-gallery.html.twig` is ignored (it would render an empty `<div style="width:%">`) and should be deleted or ported.
    * **Breaking:** `directory` must lie inside the page folder. Paths like `../other-page/photos` or absolute paths no longer work.
    * **Breaking:** the global CSS rules mentioned above are no longer loaded by default (set `legacy_css: true` to restore them). The `image-size` parameter now only affects `grid`; use `row-height` for `masonry`.

# v0.1.0
##  01/01/2023

1. [](#new)
    * ChangeLog started...
    * Replacement for dir-gallery (https://github.com/michaijtsma/grav-plugin-dir-gallery) due to the GitHub link being broken.
