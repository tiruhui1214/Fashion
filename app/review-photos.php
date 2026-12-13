<?php
declare(strict_types=1);

function review_photo_available(): bool
{
    static $available;
    return $available ??= (bool) one(
        "SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='review_photos'"
    );
}

function review_photo_upload_enabled(): bool
{
    return review_photo_available() && function_exists('imagecreatefromstring') && function_exists('imagejpeg');
}

function review_photo_tokens(array $reviews): array
{
    if (!$reviews || !review_photo_available())
        return [];
    $ids = array_unique(array_map('intval', array_column($reviews, 'id')));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    return array_column(all("SELECT review_id, photo_key FROM review_photos WHERE review_id IN ($placeholders)", array_values($ids)), 'photo_key', 'review_id');
}

function review_photo_url(string $key): string
{
    return url('review_photo', ['key' => $key]);
}

function review_photo_upload(): ?string
{
    $file = $_FILES['review_photo'] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE)
        return null;
    $invalid = static fn(string $message) => new FormValidationException($message, ['review_photo' => $message]);
    if (!review_photo_upload_enabled())
        throw $invalid('Review photo uploads are currently unavailable.');
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw $invalid('The photo could not be uploaded. Choose it again and retry.');
    }
    if ($file['size'] > 5 * 1024 * 1024)
        throw $invalid('Choose an image of 5 MB or smaller.');

    $info = @getimagesize($file['tmp_name']);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (
        !$info || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) ||
        $mime !== $info['mime'] || $info[0] * $info[1] > 16000000
    ) {
        throw $invalid('Choose a valid JPG, PNG or WebP photo up to 16 megapixels.');
    }
    $bytes = file_get_contents($file['tmp_name']);
    $source = $bytes === false ? false : @imagecreatefromstring($bytes);
    if (!$source)
        throw $invalid('This photo could not be read. Try another JPG, PNG or WebP image.');

    $width = imagesx($source);
    $height = imagesy($source);
    $scale = min(1, 1600 / max($width, $height));
    $photo = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
    imagefill($photo, 0, 0, imagecolorallocate($photo, 255, 255, 255));
    imagecopyresampled($photo, $source, 0, 0, 0, 0, imagesx($photo), imagesy($photo), $width, $height);
    unset($source, $bytes);

    // Apply common phone rotation tags before discarding all source metadata.
    $orientation = $mime === 'image/jpeg' && function_exists('exif_read_data')
        ? (int) (@exif_read_data($file['tmp_name'])['Orientation'] ?? 1) : 1;
    if (in_array($orientation, [2, 4, 5, 7], true)) {
        imageflip($photo, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
    }
    $rotation = match ($orientation) { 3 => 180, 5, 8 => 90, 6, 7 => -90, default => 0};
    if ($rotation)
        $photo = imagerotate($photo, $rotation, 0) ?: $photo;
    ob_start();
    try {
        $encoded = imagejpeg($photo, null, 83);
        $jpeg = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    if (!$encoded || !$jpeg || strlen($jpeg) > 1024 * 1024) {
        throw $invalid('The photo could not be saved. Try a smaller image.');
    }
    return $jpeg;
}

function review_photo_response(?array $viewer): void
{
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        http_response_code(405);
        return;
    }
    $key = $_GET['key'] ?? '';
    if (!is_string($key) || !preg_match('/\A[a-f0-9]{32}\z/', $key) || !review_photo_available()) {
        http_response_code(404);
        return;
    }
    $photo = one(
        'SELECT rp.image FROM review_photos rp JOIN reviews r ON r.id=rp.review_id JOIN products p ON p.id=r.product_id
         WHERE rp.photo_key=? AND r.customer_deleted=0
         AND ((r.is_hidden=0 AND p.active=1) OR r.user_id=? OR ?=1)',
        [$key, (int) ($viewer['id'] ?? 0), (int) (($viewer['role'] ?? '') === 'admin')]
    );
    if (!$photo) {
        http_response_code(404);
        return;
    }
    header('Content-Type: image/jpeg');
    header('Content-Length: ' . strlen($photo['image']));
    if ($_SERVER['REQUEST_METHOD'] === 'GET')
        echo $photo['image'];
}
