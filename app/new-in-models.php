<?php
declare(strict_types=1);

function new_in_models_ready(): bool
{
    return (bool) one("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='new_in_model_images'");
}

function check_model_image(string $path): void
{
    $info = @getimagesize($path);
    if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        throw new RuntimeException('Choose a transparent PNG or WebP image.');
    }
    [$width, $height] = $info;
    if ($width * $height > 12000000 || max($width, $height) > 10000) {
        throw new RuntimeException('Use a smaller image. We recommend 1200 × 1800 px.');
    }
    $decode = $info[2] === IMAGETYPE_PNG ? 'imagecreatefrompng' : 'imagecreatefromwebp';
    if (!function_exists($decode)) {
        throw new RuntimeException('Enable PHP GD with PNG and WebP support to verify transparency.');
    }
    $image = @$decode($path);
    if (!$image)
        throw new RuntimeException('The image could not be decoded.');
    $clear = $solid = $edge = $clearEdge = 0;
    $nx = min(100, $width);
    $ny = min(100, $height);
    for ($i = 0; $i < $nx; $i++) {
        $x = (int) round($i * ($width - 1) / max(1, $nx - 1));
        for ($j = 0; $j < $ny; $j++) {
            $y = (int) round($j * ($height - 1) / max(1, $ny - 1));
            $alpha = imagecolorsforindex($image, imagecolorat($image, $x, $y))['alpha'];
            if ($alpha >= 120)
                $clear++;
            if ($alpha <= 25)
                $solid++;
            if (!$i || !$j || $i === $nx - 1 || $j === $ny - 1) {
                $edge++;
                if ($alpha >= 120)
                    $clearEdge++;
            }
        }
    }
    if ($clear < $nx * $ny * .1 || $solid < $nx * $ny * .01 || $clearEdge < $edge * .5) {
        throw new RuntimeException('Use a visible model on a transparent background. Remove the background before uploading.');
    }
}

function save_model_image(int $productId, bool $remove): void
{
    if (!new_in_models_ready())
        throw new RuntimeException('Install the New In model image migration first.');
    $colour = text_input('model_color', 60);
    $path = null;
    if (!$remove) {
        $file = $_FILES['model_image'] ?? [];
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || $file['size'] > 5242880 || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Choose a PNG or WebP file up to 5 MB.');
        }
        check_model_image($file['tmp_name']);
    }
    db()->beginTransaction();
    try {
        $variant = one('SELECT color FROM variants WHERE product_id=? AND color=? LIMIT 1 FOR UPDATE', [$productId, $colour]);
        if (!$variant)
            throw new RuntimeException('Select an existing colour for this product.');
        $params = [$productId, $variant['color']];
        if ($remove) {
            query('DELETE FROM new_in_model_images WHERE product_id=? AND color=?', $params);
        } else {
            $path = upload('model_image', '', true);
            query('INSERT INTO new_in_model_images(product_id,color,image) VALUES(?,?,?) ON DUPLICATE KEY UPDATE image=VALUES(image)', [...$params, $path]);
        }
        db()->commit();
    } catch (Throwable $error) {
        if (db()->inTransaction()) {
            db()->rollBack();
            if ($path)
                unlink(ROOT . '/' . $path);
        }
        throw $error;
    }
    flash($remove ? 'Model image removed.' : 'Model image saved.');
    go('admin', admin_list_return('inventory', ['product_id' => $productId, 'model_color' => $colour]));
}
