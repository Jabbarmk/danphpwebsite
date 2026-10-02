<?php
/**
 * One-off image optimizer - run from the command line on the server:
 *
 *     php optimize_uploads.php          # dry run: shows what it would do
 *     php optimize_uploads.php --apply  # actually convert + update the DB
 *
 * Finds every image referenced by the database (products, product_images,
 * sliders, categories, page images in settings), and for any local file in
 * uploads/ that is heavier than 150 KB or larger than 1920px:
 *   1. copies the original to uploads_originals/ (kept as a backup),
 *   2. re-encodes it as WebP (quality 85, max dimension 1920px,
 *      transparency preserved),
 *   3. updates every database reference to the new .webp path,
 *   4. removes the old file from uploads/ (the backup copy remains).
 *
 * A file is only replaced when the WebP comes out smaller. Animated GIFs and
 * non-local (http...) references are skipped. Safe to re-run: already-small
 * images are left alone.
 */

if (php_sapi_name() !== 'cli') { die("Run from the command line.\n"); }

require_once __DIR__ . '/config.php';

$apply = in_array('--apply', $argv, true);
$root  = __DIR__;
$backup_dir = $root . '/uploads_originals';

if (!function_exists('imagewebp')) { die("GD WebP support missing on this PHP - aborting.\n"); }

// ---------------------------------------------------------------------------
// Gather every DB column that stores an image path
// ---------------------------------------------------------------------------
$sources = [
    // table, id column, path column
    ['products',       'id',          'image'],
    ['product_images', 'id',          'image_path'],
    ['sliders',        'id',          'image'],
    ['categories',     'id',          'image'],
];

$refs = []; // path => list of [table, id_col, id, path_col]
foreach ($sources as [$table, $id_col, $path_col]) {
    try {
        $rows = $pdo->query("SELECT $id_col AS id, $path_col AS path FROM $table WHERE $path_col IS NOT NULL AND $path_col != ''")->fetchAll();
    } catch (PDOException $e) { continue; }
    foreach ($rows as $r) {
        $refs[$r['path']][] = [$table, $id_col, $r['id'], $path_col];
    }
}
try {
    $img_settings = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN
        ('site_logo','products_cover','offers_cover','contact_cover','wholesale_cover','about_image')
        AND setting_value != ''")->fetchAll();
    foreach ($img_settings as $s) {
        $refs[$s['setting_value']][] = ['settings', 'setting_key', $s['setting_key'], 'setting_value'];
    }
} catch (PDOException $e) {}

// ---------------------------------------------------------------------------
// Process
// ---------------------------------------------------------------------------
$MAX_DIM = 1920; $QUALITY = 85; $MIN_BYTES = 150 * 1024;
$done = 0; $skipped = 0; $saved_bytes = 0;

foreach ($refs as $path => $targets) {
    if (!preg_match('#^uploads/#', $path)) { continue; }          // external URL etc.
    $file = $root . '/' . $path;

    // Self-repair: some DB rows say .jpeg while the file on disk is .jpg (and
    // vice versa) - those images have been broken links all along. Point the
    // DB at the file that actually exists.
    if (!is_file($file)) {
        $swap = preg_match('/\.jpeg$/i', $path) ? preg_replace('/\.jpeg$/i', '.jpg', $path)
              : (preg_match('/\.jpg$/i', $path) ? preg_replace('/\.jpg$/i', '.jpeg', $path) : null);
        if ($swap && is_file($root . '/' . $swap)) {
            echo ($apply ? 'FIX-EXT  ' : 'would-fix ') . "$path -> $swap\n";
            if ($apply) {
                foreach ($targets as [$table, $id_col, $id, $path_col]) {
                    $pdo->prepare("UPDATE $table SET $path_col = ? WHERE $id_col = ?")->execute([$swap, $id]);
                }
            }
            $path = $swap;
            $file = $root . '/' . $path;
        }
    }
    if (!is_file($file)) { echo "MISSING  $path\n"; continue; }

    $size = filesize($file);
    $info = @getimagesize($file);
    if (!$info) { $skipped++; continue; }
    [$w, $h] = $info;

    $heavy = $size > $MIN_BYTES || max($w, $h) > $MAX_DIM;
    $ext   = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if (!$heavy || $ext === 'gif') { $skipped++; continue; }

    $im = match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
        IMAGETYPE_PNG  => @imagecreatefrompng($file),
        IMAGETYPE_WEBP => @imagecreatefromwebp($file),
        default        => false,
    };
    if (!$im) { $skipped++; continue; }

    if (!imageistruecolor($im)) imagepalettetotruecolor($im);
    imagealphablending($im, false);
    imagesavealpha($im, true);

    if (max($w, $h) > $MAX_DIM) {
        $scale = $MAX_DIM / max($w, $h);
        $nw = max(1, (int)round($w * $scale));
        $nh = max(1, (int)round($h * $scale));
        $resized = imagecreatetruecolor($nw, $nh);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($im);
        $im = $resized;
    }

    $new_path = preg_replace('/\.[A-Za-z0-9]+$/', '', $path) . '.webp';
    $new_file = $root . '/' . $new_path;

    $tmp = $new_file . '.tmp';
    $ok = @imagewebp($im, $tmp, $QUALITY);
    imagedestroy($im);
    if (!$ok) { @unlink($tmp); $skipped++; continue; }

    $new_size = filesize($tmp);
    if ($new_size >= $size) { @unlink($tmp); $skipped++; continue; } // no gain

    printf("%s  %4d KB -> %4d KB  %s\n", $apply ? 'OPTIMIZE' : 'would-do', $size / 1024, $new_size / 1024, $path);

    if (!$apply) { @unlink($tmp); $done++; $saved_bytes += $size - $new_size; continue; }

    // Backup original, move the webp into place, update every DB reference
    if (!is_dir($backup_dir)) mkdir($backup_dir, 0775, true);
    copy($file, $backup_dir . '/' . basename($file));
    rename($tmp, $new_file);

    foreach ($targets as [$table, $id_col, $id, $path_col]) {
        $pdo->prepare("UPDATE $table SET $path_col = ? WHERE $id_col = ?")->execute([$new_path, $id]);
    }
    if ($new_path !== $path) @unlink($file);

    $done++; $saved_bytes += $size - $new_size;
}

printf("\n%s: %d image(s), %d skipped, %.1f MB %s\n",
    $apply ? 'Optimized' : 'Dry run - would optimize',
    $done, $skipped, $saved_bytes / 1048576,
    $apply ? 'saved. Originals kept in uploads_originals/.' : 'would be saved. Re-run with --apply to do it.');
