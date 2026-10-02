<?php
/**
 * Image upload helper for the dashboard.
 *
 * save_uploaded_image() takes one entry from $_FILES, re-encodes it as a
 * high-quality WebP (visually lossless at quality 90), scales down anything
 * wider/taller than 1920px, and writes it into the uploads folder. JPG, PNG,
 * GIF and WebP are accepted; PNG/WebP transparency is preserved.
 *
 * If the server's GD build has no WebP support, or the image can't be decoded,
 * it falls back to storing the original file unchanged - an upload never
 * fails because of the conversion step.
 *
 * Returns the stored path relative to the site root ('uploads/xxx.webp'),
 * or null when the file is missing/invalid.
 */
function save_uploaded_image(array $file, string $prefix, int $max_dim = 1920, int $quality = 90): ?string {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) return null;

    $upload_dir = __DIR__ . '/../../uploads/';
    if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

    $orig_name = basename($file['name']);
    $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) return null;

    // Fallback: store the original untouched (previous behaviour)
    $store_original = function () use ($file, $upload_dir, $prefix, $orig_name) {
        $name = time() . '_' . $prefix . '_' . $orig_name;
        return move_uploaded_file($file['tmp_name'], $upload_dir . $name) ? 'uploads/' . $name : null;
    };

    if (!function_exists('imagewebp')) return $store_original();

    $info = @getimagesize($file['tmp_name']);
    if (!$info) return $store_original();

    $im = match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($file['tmp_name']),
        IMAGETYPE_PNG  => @imagecreatefrompng($file['tmp_name']),
        IMAGETYPE_GIF  => @imagecreatefromgif($file['tmp_name']),
        IMAGETYPE_WEBP => @imagecreatefromwebp($file['tmp_name']),
        default        => false,
    };
    if (!$im) return $store_original();

    // Keep transparency (PNG/GIF/WebP) through the re-encode
    if (!imageistruecolor($im)) imagepalettetotruecolor($im);
    imagealphablending($im, false);
    imagesavealpha($im, true);

    // Scale down oversized photos - product shots never need more than this
    $w = imagesx($im);
    $h = imagesy($im);
    if (max($w, $h) > $max_dim) {
        $scale = $max_dim / max($w, $h);
        $nw = max(1, (int)round($w * $scale));
        $nh = max(1, (int)round($h * $scale));
        $resized = imagecreatetruecolor($nw, $nh);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($im);
        $im = $resized;
    }

    $base = pathinfo($orig_name, PATHINFO_FILENAME);
    // Keep filenames filesystem/URL-safe
    $base = preg_replace('/[^A-Za-z0-9 _.-]/', '', $base) ?: 'image';
    $name = time() . '_' . $prefix . '_' . $base . '.webp';

    $ok = @imagewebp($im, $upload_dir . $name, $quality);
    imagedestroy($im);
    if (!$ok) return $store_original();

    return 'uploads/' . $name;
}
