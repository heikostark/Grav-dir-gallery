<?php
/**
 * Dependency free tests for GalleryHelper.  Run with:  php tests/run.php
 */
require __DIR__ . '/../classes/GalleryHelper.php';

use Grav\Plugin\DirGallery\GalleryHelper as H;

$failures = 0;
$count = 0;

function check(string $name, $actual, $expected): void
{
    global $failures, $count;
    $count++;
    if ($actual !== $expected) {
        $failures++;
        echo "FAIL  $name\n      expected: " . var_export($expected, true) . "\n      actual:   " . var_export($actual, true) . "\n";
    }
}

// ---- clampInt -------------------------------------------------------------
check('clampInt in range', H::clampInt('50', 10, 100, 100), 50);
check('clampInt too big', H::clampInt('500', 10, 100, 100), 100);
check('clampInt too small', H::clampInt('-3', 10, 100, 100), 10);
check('clampInt not numeric -> default', H::clampInt('50%;color:red', 10, 100, 77), 77);
check('clampInt null -> default', H::clampInt(null, 10, 100, 77), 77);
check('clampInt default is clamped too', H::clampInt(null, 10, 100, 5), 10);
check('clampInt float string', H::clampInt('33.6', 0, 100, 0), 34);
check('clampInt whitespace', H::clampInt(' 42 ', 0, 100, 0), 42);
check('clampInt huge number', H::clampInt('1e999', 10, 100, 50), 50);
check('clampInt INF', H::clampInt(INF, 10, 100, 50), 50);
check('clampInt NAN', H::clampInt(NAN, 10, 100, 50), 50);
check('clampInt just above max', H::clampInt('1e30', 10, 100, 50), 100);
check('clampInt bool', H::clampInt(true, 10, 100, 50), 50);

// ---- choice ---------------------------------------------------------------
check('choice valid', H::choice('grid', H::STYLES, 'masonry'), 'grid');
check('choice case-insensitive', H::choice(' GRID ', H::STYLES, 'masonry'), 'grid');
check('choice invalid -> default', H::choice('"><script>', H::STYLES, 'masonry'), 'masonry');
check('choice null -> default', H::choice(null, H::STYLES, 'masonry'), 'masonry');

// ---- cssClasses -----------------------------------------------------------
check('cssClasses ok', H::cssClasses('my-gallery  big_one'), 'my-gallery big_one');
check('cssClasses drops unsafe tokens', H::cssClasses('ok " onclick=alert(1) x<y fine'), 'ok fine');
check('cssClasses null', H::cssClasses(null), '');

// ---- parseList ------------------------------------------------------------
check('parseList', H::parseList(' a.jpg, b.jpg ,,c.jpg'), ['a.jpg', 'b.jpg', 'c.jpg']);
check('parseList empty', H::parseList(''), []);
check('parseList null', H::parseList(null), []);

// ---- resolveDirectory -----------------------------------------------------
$tmp = sys_get_temp_dir() . '/dirgallery-test-' . getmypid();
$page = $tmp . '/page';
mkdir($page . '/photos/summer', 0777, true);
mkdir($tmp . '/secret', 0777, true);
touch($page . '/not-a-dir.txt');

check('resolve plain dir', H::resolveDirectory($page, 'photos'), $page . '/photos');
check('resolve nested dir', H::resolveDirectory($page, 'photos/summer'), $page . '/photos/summer');
check('resolve trailing slash', H::resolveDirectory($page, 'photos/'), $page . '/photos');
check('resolve ./photos', H::resolveDirectory($page, './photos'), $page . '/photos');
check('resolve "." is the page itself', H::resolveDirectory($page, '.'), $page);
check('resolve keeps base path form (trailing slash in base)', H::resolveDirectory($page . '/', 'photos'), $page . '/photos');
check('resolve empty', H::resolveDirectory($page, ''), null);
check('resolve null', H::resolveDirectory($page, null), null);
check('resolve missing', H::resolveDirectory($page, 'nope'), null);
check('resolve file, not dir', H::resolveDirectory($page, 'not-a-dir.txt'), null);
check('reject ..', H::resolveDirectory($page, '../secret'), null);
check('reject nested ..', H::resolveDirectory($page, 'photos/../../secret'), null);
check('reject backslash ..', H::resolveDirectory($page, 'photos\\..\\..\\secret'), null);
check('reject absolute', H::resolveDirectory($page, $tmp . '/secret'), null);
check('reject windows drive', H::resolveDirectory($page, 'C:\\Windows'), null);
check('reject stream wrapper', H::resolveDirectory($page, 'file:///etc'), null);
check('reject null byte', H::resolveDirectory($page, "photos\0/../secret"), null);
if (@symlink($tmp . '/secret', $page . '/escape')) {
    check('reject symlink leaving the page folder', H::resolveDirectory($page, 'escape'), null);
}

// a page folder that is a symlink: result must stay below the *page path*, not the link target
$linked = $tmp . '/linked-page';
if (@symlink($page, $linked)) {
    check('symlinked page folder keeps the page path', H::resolveDirectory($linked, 'photos'), $linked . '/photos');
    check('symlinked page folder still rejects ..', H::resolveDirectory($linked, '../secret'), null);
    @unlink($linked);
}

// cleanup
@unlink($page . '/escape');
@unlink($page . '/not-a-dir.txt');
@rmdir($page . '/photos/summer');
@rmdir($page . '/photos');
@rmdir($page);
@rmdir($tmp . '/secret');
@rmdir($tmp);

// ---- sortItems ------------------------------------------------------------
$items = [
    ['filename' => 'img10.jpg', 'mtime' => 300],
    ['filename' => 'IMG2.jpg', 'mtime' => 100],
    ['filename' => 'img1.jpg', 'mtime' => 200],
];
$names = function (array $list) {
    return array_column($list, 'filename');
};
check('sort name is natural + case-insensitive', $names(H::sortItems($items, 'name')), ['img1.jpg', 'IMG2.jpg', 'img10.jpg']);
check('sort name-desc', $names(H::sortItems($items, 'name-desc')), ['img10.jpg', 'IMG2.jpg', 'img1.jpg']);
check('sort date', $names(H::sortItems($items, 'date')), ['IMG2.jpg', 'img1.jpg', 'img10.jpg']);
check('sort date-desc', $names(H::sortItems($items, 'date-desc')), ['img10.jpg', 'img1.jpg', 'IMG2.jpg']);
check('sort unknown falls back to name', $names(H::sortItems($items, 'bogus')), ['img1.jpg', 'IMG2.jpg', 'img10.jpg']);
$r1 = $names(H::sortItems($items, 'random', 'seed-a'));
check('random is stable for the same seed', $names(H::sortItems($items, 'random', 'seed-a')), $r1);
check('random keeps all items', count($r1), 3);
$many = [];
for ($i = 0; $i < 30; $i++) {
    $many[] = ['filename' => "f$i.jpg", 'mtime' => $i];
}
check('random differs from name order', $names(H::sortItems($many, 'random', 'x')) !== $names(H::sortItems($many, 'name')), true);
check('random differs between seeds', $names(H::sortItems($many, 'random', 'x')) !== $names(H::sortItems($many, 'random', 'y')), true);

// ---- humanizeFilename / inlineStyle ---------------------------------------
check('humanize', H::humanizeFilename('holiday-2023_beach  day.JPG'), 'holiday 2023 beach day');
check('humanize no extension', H::humanizeFilename('sunset'), 'sunset');
check('inlineStyle', H::inlineStyle(['width' => '50%', '--dg-item-width' => '25%']), 'width:50%;--dg-item-width:25%');

echo "\n$count checks, $failures failed\n";
exit($failures ? 1 : 0);
