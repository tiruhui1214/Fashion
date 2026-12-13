<?php
declare(strict_types=1);
function search_term($value): string
{
    if (!is_scalar($value))
        return '';
    $text = trim((string) $value);
    if (!preg_match('//u', $text))
        return '';
    return function_exists('mb_substr') ? mb_substr($text, 0, 100, 'UTF-8') : substr($text, 0, 100);
}
function search_predicate(): string
{
    return "(p.name LIKE ? ESCAPE '!' OR p.description LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR c.department LIKE ? ESCAPE '!' OR p.style LIKE ? ESCAPE '!' OR p.occasion LIKE ? ESCAPE '!' OR EXISTS(SELECT 1 FROM variants sv WHERE sv.product_id=p.id AND sv.active=1 AND sv.stock>0 AND sv.color LIKE ? ESCAPE '!'))";
}
function search_parameters(string $term): array
{
    return array_fill(0, 7, '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%');
}
function search_query(string $term, int $limit = 8): array
{
    $limit = max(1, min(8, $limit));
    // One row per product, with a deterministic available variant image. No per-result queries.
    return ['SELECT p.id,p.name,p.price,c.name category,c.department,v.image FROM products p JOIN categories c ON c.id=p.category_id JOIN variants v ON v.id=(SELECT MIN(av.id) FROM variants av WHERE av.product_id=p.id AND av.active=1 AND av.stock>0) WHERE p.active=1 AND v.active=1 AND v.stock>0 AND ' . search_predicate() . ' ORDER BY p.id DESC LIMIT ' . $limit, search_parameters($term)];
}
function search_suggestions($value): array
{
    $term = search_term($value);
    if ((function_exists('mb_strlen') ? mb_strlen($term) : strlen($term)) < 2)
        return [];
    [$sql, $params] = search_query($term);
    return array_map(static function (array $row): array {
        return ['id' => (int) $row['id'], 'name' => (string) $row['name'], 'price' => money($row['price']), 'category' => (string) $row['category'], 'department' => (string) $row['department'], 'image' => safe_image($row['image']), 'url' => url('product', ['id' => (int) $row['id']])];
    }, all($sql, $params));
}
