# Directory Gallery Plugin

The **Directory Gallery** plugin is an extension for [Grav CMS](https://github.com/getgrav/grav). It adds the `[dir-gallery]` shortcode, which shows all images of a folder as a thumbnail gallery with a lightbox ([GLightbox](https://github.com/biati-digital/glightbox)).

* Two layouts: `masonry` (rows of equal height) and `grid` (square thumbnails)
* Retina-ready thumbnails (`srcset`), lazy loading, width/height attributes against layout shift
* Captions, alt texts and descriptions from Grav's `*.meta.yaml` sidecar files
* CSS and JS are loaded **only on pages that contain a gallery** (and work with Grav's page cache)
* Admin configuration for all defaults

## Requirements

* Grav `>= 1.7`, PHP `>= 7.3.6`
* The [shortcode-core](https://github.com/getgrav/grav-plugin-shortcode-core) plugin (`>= 5.0`), installed automatically by the GPM
* PHP GD extension (needed by Grav for thumbnails)

## Installation

### GPM (preferred)

    bin/gpm install dir-gallery

### Manual

Download the zip, unzip it to `user/plugins` and make sure the folder is named `dir-gallery`. Also install `shortcode-core`.

### Admin Plugin

Open **Plugins** and click **Add**.

## Usage

Put the images in a folder inside the page folder:

```
user/pages/01.home/
    default.md
    photos/
        beach.jpg
        beach.jpg.meta.yaml     (optional)
        mountain.jpg
```

and add the shortcode to the page:

```
[dir-gallery directory="photos"]
[dir-gallery directory="photos" style="grid" columns="4" order="date-desc"]
```

### Parameters

| Parameter    | Default            | Description |
|--------------|--------------------|-------------|
| `directory`  | (required)         | Folder **relative to the page folder**. Absolute paths and `..` are rejected, the folder must stay inside the page folder. |
| `style`      | `masonry`          | `masonry` or `grid` |
| `order`      | `name`             | `name`, `name-desc` (natural sort: `img2` before `img10`), `date`, `date-desc` (file modification time), `random` (stable per gallery) |
| `limit`      | all                | Show only the first N images (after sorting) |
| `exclude`    | none               | Comma separated file names to skip, e.g. `exclude="cover.jpg, draft.jpg"` |
| `width`      | `100`              | Width of the gallery in percent (10-100) |
| `float`      | none               | `left` or `right`, lets text flow around the gallery. Put `<div class="dir-gallery-clear"></div>` where the text should stop flowing. |
| `class`      | none               | Extra CSS class(es) for the gallery element |
| `columns`    | -                  | Grid only: number of columns (1-12) |
| `image-size` | `25`               | Grid only: width of a thumbnail in percent (5-100). Ignored when `columns` is set. |
| `row-height` | `120`              | Masonry only: row height in pixels (40-600) |

Invalid values never break the page: numbers are clamped, unknown choices fall back to the default.
If the directory is missing or contains no images, an HTML comment (`<!-- dir-gallery: ... -->`) is rendered and, with the debugger enabled, a warning is logged.

### Captions and alt texts

Place a `<image-name>.meta.yaml` next to an image (this is Grav's regular media metadata):

```yaml
# beach.jpg.meta.yaml
title: Sunset at the beach        # lightbox title, title attribute
description: Taken in July 2023   # lightbox description
alt_text: Orange sky over the sea # alt attribute
```

Without metadata the alt text is derived from the file name (`holiday-2023_beach.jpg` becomes "holiday 2023 beach"). SVG files are supported and shown unprocessed.

## Configuration

Copy `user/plugins/dir-gallery/dir-gallery.yaml` to `user/config/plugins/dir-gallery.yaml` and edit that copy, or use the Admin plugin.

```yaml
enabled: true

style: masonry            # masonry | grid
order: name               # name | name-desc | date | date-desc | random
image_size: 25            # grid: thumbnail width in percent
row_height: 120           # masonry: row height in px

thumbnail_size: 400       # grid: edge length of the square thumbnails (px), a 2x version is generated as well
lightbox_max_size: 0      # 0 = serve originals, otherwise longest edge in px (saves bandwidth for big photos)
lazy_loading: true

glightbox:
  touch_navigation: true
  loop: false
  zoomable: true
  draggable: true

legacy_css: false         # load the former global classes .image, .image-left, .image-right, .clear-float
```

## Theming

* The stylesheet only uses classes starting with `dir-gallery` and the CSS variables `--dg-item-width` and `--dg-row-height`.
* To change the markup, copy `templates/partials/dir-gallery/gallery.html.twig` to `templates/partials/dir-gallery/gallery.html.twig` of your theme.
  (This path is new in 0.2.0. A copy of the old `partials/dir-gallery.html.twig` in a theme is **not** used any more and can be deleted: it expects variables that no longer exist.)

## Development

Pure logic (parameter validation, path checks, sorting) lives in `classes/GalleryHelper.php` and is tested without Grav:

    php tests/run.php

## Credits

Bundles [GLightbox](https://github.com/biati-digital/glightbox) 3.1.0 (MIT), see [NOTICE.md](NOTICE.md).
