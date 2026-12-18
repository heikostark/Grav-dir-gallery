<?php
namespace Grav\Plugin\DirGallery;

/**
 * Pure helper functions of the Directory Gallery plugin.
 *
 * Everything in here is free of Grav dependencies so it can be unit tested
 * with plain PHP (see tests/run.php).
 */
class GalleryHelper
{
    public const STYLES = ['masonry', 'grid'];
    public const ALIGNMENTS = ['left', 'right', 'none'];
    public const ORDERS = ['name', 'name-desc', 'date', 'date-desc', 'random'];

    /**
     * Cast a user supplied value to an int and keep it inside [$min, $max].
     * Anything that is not numeric falls back to $default.
     *
     * @param mixed $value
     */
    public static function clampInt($value, int $min, int $max, int $default): int
    {
        if (is_string($value)) {
            $value = trim($value);
        }
        if (!is_numeric($value) || !is_finite((float)$value)) {
            return max($min, min($max, $default));
        }
        $number = (float)$value;
        if ($number >= $max) {
            return $max;
        }
        if ($number <= $min) {
            return $min;
        }

        return (int)round($number);
    }

    /**
     * Return $value when it is one of $allowed (case-insensitive), else $default.
     *
     * @param mixed $value
     */
    public static function choice($value, array $allowed, string $default): string
    {
        if (!is_string($value)) {
            return $default;
        }
        $value = strtolower(trim($value));

        return in_array($value, $allowed, true) ? $value : $default;
    }

    /**
     * Keep only characters that are safe inside a class="" attribute.
     *
     * @param mixed $value
     */
    public static function cssClasses($value): string
    {
        if (!is_string($value)) {
            return '';
        }
        $classes = [];
        foreach (preg_split('/\s+/', trim($value)) as $token) {
            if ($token !== '' && preg_match('/^[A-Za-z0-9_-]+$/', $token)) {
                $classes[] = $token;
            }
        }

        return implode(' ', $classes);
    }

    /**
     * Split a comma separated list ("a.jpg, b.jpg") into trimmed, non-empty items.
     *
     * @param mixed $value
     * @return string[]
     */
    public static function parseList($value): array
    {
        if (!is_string($value) || trim($value) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value)), 'strlen'));
    }

    /**
     * Resolve a directory given in the shortcode relative to the page folder.
     *
     * Returns the directory as "<page path>/<segments>", or null when it is
     * missing, is not a directory, or would lie outside of the page folder
     * (absolute paths, "..", symlinks that leave the page folder, null bytes ...).
     *
     * The returned path deliberately is NOT the realpath: when a page folder is
     * a symlink, Grav needs the path below its own page path to build URLs.
     *
     * @param mixed $relative
     */
    public static function resolveDirectory(string $basePath, $relative): ?string
    {
        if (!is_string($relative)) {
            return null;
        }
        $relative = trim($relative);
        if ($relative === '' || strpos($relative, "\0") !== false) {
            return null;
        }
        // absolute paths, Windows drive letters, UNC paths, stream wrappers
        if (preg_match('#^([/\\\\]|[A-Za-z]:|[A-Za-z][A-Za-z0-9+.-]*://)#', $relative)) {
            return null;
        }

        $segments = [];
        foreach (preg_split('#[/\\\\]+#', $relative) as $segment) {
            if ($segment === '..') {
                return null;
            }
            if ($segment !== '' && $segment !== '.') {
                $segments[] = $segment;
            }
        }

        $base = realpath($basePath);
        if ($base === false) {
            return null;
        }
        $target = realpath($base . ($segments ? DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $segments) : ''));
        if ($target === false || !is_dir($target)) {
            return null;
        }
        if ($target !== $base && strpos($target, $base . DIRECTORY_SEPARATOR) !== 0) {
            return null;
        }

        $result = rtrim(str_replace('\\', '/', $basePath), '/');
        foreach ($segments as $segment) {
            $result .= '/' . $segment;
        }

        return $result;
    }

    /**
     * Sort gallery items. Each item needs the keys "filename" and "mtime".
     *
     * - name / name-desc: natural, case-insensitive (img2 before img10)
     * - date / date-desc: by modification time, ties broken by name
     * - random: stable shuffle derived from $seed, so cached pages do not
     *   change between requests but different galleries get a different order
     *
     * @param array[] $items
     * @return array[]
     */
    public static function sortItems(array $items, string $order, string $seed = ''): array
    {
        $byName = function ($a, $b) {
            return strnatcasecmp($a['filename'], $b['filename']);
        };

        switch ($order) {
            case 'name-desc':
                usort($items, function ($a, $b) use ($byName) {
                    return $byName($b, $a);
                });
                break;
            case 'date':
            case 'date-desc':
                $dir = $order === 'date' ? 1 : -1;
                usort($items, function ($a, $b) use ($dir, $byName) {
                    $cmp = ($a['mtime'] <=> $b['mtime']) * $dir;

                    return $cmp !== 0 ? $cmp : $byName($a, $b);
                });
                break;
            case 'random':
                usort($items, function ($a, $b) use ($seed) {
                    return strcmp(md5($seed . '|' . $a['filename']), md5($seed . '|' . $b['filename']));
                });
                break;
            case 'name':
            default:
                usort($items, $byName);
        }

        return $items;
    }

    /**
     * "holiday-2023_beach.JPG" -> "holiday 2023 beach"
     */
    public static function humanizeFilename(string $filename): string
    {
        $name = pathinfo($filename, PATHINFO_FILENAME);
        $name = trim(preg_replace('/[\s_\-]+/', ' ', $name));

        return $name;
    }

    /**
     * Join the list items into an inline style value, e.g. "width:50%;--x:3px".
     * Values are numbers only; callers pass already validated integers.
     *
     * @param array<string,int|string> $vars
     */
    public static function inlineStyle(array $vars): string
    {
        $parts = [];
        foreach ($vars as $name => $value) {
            $parts[] = $name . ':' . $value;
        }

        return implode(';', $parts);
    }
}
