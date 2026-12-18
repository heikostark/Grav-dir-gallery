<?php
namespace Grav\Plugin;

use Grav\Common\Plugin;

/**
 * Class DirGalleryPlugin
 *
 * Registers the [dir-gallery] shortcode (requires the shortcode-core plugin).
 * CSS and JS are added by the shortcode itself, so they are only loaded on
 * pages that actually contain a gallery.
 *
 * @package Grav\Plugin
 */
class DirGalleryPlugin extends Plugin
{
    /**
     * @return array
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onShortcodeHandlers' => ['onShortcodeHandlers', 0],
            'onTwigTemplatePaths' => ['onTwigTemplatePaths', 0],
        ];
    }

    /**
     * Make the bundled Twig partial available (a theme can override it).
     */
    public function onTwigTemplatePaths(): void
    {
        $this->grav['twig']->twig_paths[] = __DIR__ . '/templates';
    }

    public function onShortcodeHandlers(): void
    {
        $this->grav['shortcode']->registerAllShortcodes(__DIR__ . '/shortcodes');
    }
}
