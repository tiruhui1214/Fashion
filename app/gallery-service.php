<?php
// Only invoked by administrator actions after authentication and CSRF validation.
function save_product_photo(int $productId, int $photoId, string $colour): int
{
    if (!one('SELECT id FROM products WHERE id=?', [$productId]))
        throw new RuntimeException('Product not found.');
    $existing = $photoId ? one('SELECT * FROM product_images WHERE id=? AND product_id=?', [$photoId, $productId]) : null;
    if ($photoId && !$existing)
        throw new RuntimeException('Photo not found for this product.');
    $colour = trim($colour);
    if ($colour === '' || mb_strlen($colour) > 60)
        throw new FormValidationException('Enter the product colour for this photo.', ['color' => 'Use the exact product colour name, up to 60 characters.']);
    $image = upload('image', $existing['image'] ?? '', true);
    if ($existing)
        query('UPDATE product_images SET color=?,image=? WHERE id=? AND product_id=?', [$colour, $image, $photoId, $productId]);
    else {
        query('INSERT INTO product_images(product_id,color,image) VALUES(?,?,?)', [$productId, $colour, $image]);
        $photoId = (int) db()->lastInsertId();
    }
    return $photoId;
}
