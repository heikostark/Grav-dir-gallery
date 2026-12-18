<?php
namespace Grav\Plugin\Shortcodes;

use Grav\Common\Page\Media;
use Grav\Common\Page\Medium\ImageMedium;
use Grav\Plugin\DirGallery\GalleryHelper;
use Thunder\Shortcode\Shortcode\ShortcodeInterface;

require_once __DIR__ . '/../classes/GalleryHelper.php';

/**
 * [dir-gallery directory="photos" style="grid" columns="4" order="date-desc" ...]
 */
class DirGalleryShortcode extends Shortcode
{
    /** @var int number of galleries rendered in this request, used for unique, stable ids */
    private static $counter = 0;

    public function init()
    {
        $this->shortcode->getHandlers()->add('dir-gallery', function (ShortcodeInterface $sc) {
            return $this->render($sc);
        });
    }

    private function render(ShortcodeInterface $sc): string
    {
        $cfg = (array)$this->config->get('plugins.dir-gallery', []);
        $page = $this->grav['shortcode']->getPage() ?: $this->grav['page'];
        $pagePath = $page ? (string)$page->path() : '';

        // ---- directory ---------------------------------------------------
        $directory = $sc->getParameter('directory');
        $path = $pagePath !== '' ? GalleryHelper::resolveDirectory($pagePath, $directory) : null;
        if ($path === null) {
            $this->warn('directory "' . (is_string($directory) ? $directory : '') . '" is missing, not a directory, or outside the page folder');

            return '<!-- dir-gallery: directory not found -->';
        }

        // ---- parameters (all validated, nothing user supplied is trusted) --
        $style = GalleryHelper::choice(
            $sc->getParameter('style'),
            GalleryHelper::STYLES,
            GalleryHelper::choice($cfg['style'] ?? null, GalleryHelper::STYLES, 'masonry')
        );
        $order = GalleryHelper::choice(
            $sc->getParameter('order'),
            GalleryHelper::ORDERS,
            GalleryHelper::choice($cfg['order'] ?? null, GalleryHelper::ORDERS, 'name')
        );
        $align = GalleryHelper::choice($sc->getParameter('float'), GalleryHelper::ALIGNMENTS, 'none');
        $width = GalleryHelper::clampInt($sc->getParameter('width'), 10, 100, 100);
        $limit = GalleryHelper::clampInt($sc->getParameter('limit'), 0, 10000, 0);
        $exclude = array_map('strtolower', GalleryHelper::parseList($sc->getParameter('exclude')));
        $extraClass = GalleryHelper::cssClasses($sc->getParameter('class'));

        $thumbSize = GalleryHelper::clampInt($cfg['thumbnail_size'] ?? null, 100, 1600, 400);
        $rowHeight = GalleryHelper::clampInt($sc->getParameter('row-height'), 40, 600,
            GalleryHelper::clampInt($cfg['row_height'] ?? null, 40, 600, 120));
        $lightboxMax = GalleryHelper::clampInt($cfg['lightbox_max_size'] ?? null, 0, 10000, 0);
        $lazy = !isset($cfg['lazy_loading']) || filter_var($cfg['lazy_loading'], FILTER_VALIDATE_BOOLEAN);

        // grid: either `columns` or (backwards compatible) `image-size` in percent
        $columns = GalleryHelper::clampInt($sc->getParameter('columns'), 0, 12, 0);
        if ($columns > 0) {
            $itemWidth = 100 / $columns;
        } else {
            $itemWidth = GalleryHelper::clampInt(
                $sc->getParameter('image-size'),
                5, 100,
                GalleryHelper::clampInt($cfg['image_size'] ?? null, 5, 100, 25)
            );
        }

        // ---- collect, filter, sort, limit (before any image processing) ---
        $route = (string)$page->route(); // $page is set, otherwise $path would be null
        $galleryId = 'dg-' . substr(md5($route . '|' . $directory), 0, 8) . '-' . (++self::$counter);

        $media = new Media($path);
        $candidates = [];
        foreach ($media->all() as $filename => $medium) {
            // "vector" = SVG, shown as it is (it cannot be cropped or resized)
            if (!in_array($medium->get('type'), ['image', 'vector'], true)) {
                continue;
            }
            $name = (string)($medium->get('filename') ?: $filename);
            if (in_array(strtolower($name), $exclude, true)) {
                continue;
            }
            $file = $path . DIRECTORY_SEPARATOR . $name;
            $candidates[] = [
                'filename' => $name,
                'mtime' => is_file($file) ? (int)filemtime($file) : 0,
                'medium' => $medium,
                'file' => $file,
            ];
        }
        $candidates = GalleryHelper::sortItems($candidates, $order, $galleryId);
        if ($limit > 0) {
            $candidates = array_slice($candidates, 0, $limit);
        }
        if (!$candidates) {
            $this->warn('no images found in "' . $directory . '"');

            return '<!-- dir-gallery: no images found -->';
        }

        // ---- build template data -----------------------------------------
        $items = [];
        foreach ($candidates as $c) {
            $items[] = $this->buildItem($c, $style, $thumbSize, $rowHeight, $lightboxMax);
        }

        $classes = 'dir-gallery dir-gallery--' . $style;
        if ($align !== 'none') {
            $classes .= ' dir-gallery--float-' . $align;
        }
        if ($extraClass !== '') {
            $classes .= ' ' . $extraClass;
        }

        $vars = ['width' => $width . '%'];
        if ($style === 'grid') {
            $vars['--dg-item-width'] = rtrim(rtrim(number_format($itemWidth, 4, '.', ''), '0'), '.') . '%';
        } else {
            $vars['--dg-row-height'] = $rowHeight . 'px';
        }

        $this->addAssets($cfg);

        return $this->twig->processTemplate('partials/dir-gallery/gallery.html.twig', [
            'gallery_id' => $galleryId,
            'classes' => $classes,
            'inline_style' => GalleryHelper::inlineStyle($vars),
            'items' => $items,
            'lazy' => $lazy,
            'lightbox_options' => $this->lightboxOptions($cfg),
        ]);
    }

    /**
     * Turn one medium into the plain array the Twig template renders.
     */
    private function buildItem(array $c, string $style, int $thumbSize, int $rowHeight, int $lightboxMax): array
    {
        /** @var ImageMedium $m */
        $m = $c['medium'];

        $title = trim((string)$m->get('title', ''));
        $description = trim((string)$m->get('description', ''));
        $alt = trim((string)$m->get('alt_text', ''));
        if ($alt === '') {
            $alt = $title !== '' ? $title : GalleryHelper::humanizeFilename($c['filename']);
        }
        if ($alt === '') {
            $alt = $c['filename'];
        }

        $item = [
            'alt' => $alt,
            'title' => $title,
            'description' => $description,
            'label' => $title !== '' ? $title : $alt,
            'href' => '',
            'src' => '',
            'srcset' => '',
            'width' => 0,
            'height' => 0,
        ];

        // Vector images (SVG) cannot be cropped or resized: use them as they are.
        if (!($m instanceof ImageMedium)) {
            $item['href'] = $item['src'] = $m->url();

            return $item;
        }

        // lightbox target: original, or downscaled when lightbox_max_size is set
        $item['href'] = $lightboxMax > 0 ? $m->cropResize($lightboxMax, $lightboxMax)->url() : $m->url();

        if ($style === 'grid') {
            $size = @getimagesize($c['file']);
            $origW = $size ? (int)$size[0] : 0;
            $origH = $size ? (int)$size[1] : 0;

            $item['src'] = $m->cropZoom($thumbSize, $thumbSize)->url();
            $item['width'] = $item['height'] = $thumbSize;
            // retina candidate only when the original is big enough (cropZoom would upscale)
            if ($origW >= $thumbSize * 2 && $origH >= $thumbSize * 2) {
                $item['srcset'] = $item['src'] . ' 1x, ' . $m->cropZoom($thumbSize * 2, $thumbSize * 2)->url() . ' 2x';
            }
        } else {
            // masonry: box twice as large as the displayed row height, keeps the aspect ratio
            $item['src'] = $m->cropResize($rowHeight * 4, $rowHeight * 2)->url();
        }

        return $item;
    }

    private function lightboxOptions(array $cfg): array
    {
        $g = (array)($cfg['glightbox'] ?? []);
        $bool = function ($key, $default) use ($g) {
            return isset($g[$key]) ? filter_var($g[$key], FILTER_VALIDATE_BOOLEAN) : $default;
        };

        return [
            'touchNavigation' => $bool('touch_navigation', true),
            'loop' => $bool('loop', false),
            'zoomable' => $bool('zoomable', true),
            'draggable' => $bool('draggable', true),
        ];
    }

    /**
     * Register CSS/JS through shortcode-core so that they are stored with the
     * cached page and are loaded only on pages that really contain a gallery.
     */
    private function addAssets(array $cfg): void
    {
        $this->shortcode->addAssets('css', 'plugin://dir-gallery/assets/css/glightbox.min.css');
        $this->shortcode->addAssets('css', 'plugin://dir-gallery/assets/css/dir-gallery.css');
        if (!empty($cfg['legacy_css'])) {
            $this->shortcode->addAssets('css', 'plugin://dir-gallery/assets/css/legacy.css');
        }
        // higher priority loads first: the library has to be there before init.js runs
        $this->shortcode->addAssets('js', ['plugin://dir-gallery/assets/js/glightbox.min.js', ['group' => 'bottom', 'priority' => 20]]);
        $this->shortcode->addAssets('js', ['plugin://dir-gallery/assets/js/init.js', ['group' => 'bottom', 'priority' => 10]]);
    }

    private function warn(string $message): void
    {
        if (isset($this->grav['debugger'])) {
            $this->grav['debugger']->addMessage('dir-gallery: ' . $message, 'warning');
        }
    }
}
