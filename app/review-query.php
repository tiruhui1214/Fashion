<?php
function review_awaits_moderation(array $review): bool
{
    return !empty($review['is_hidden']) && empty($review['moderated_at']);
}
/** Canonical public review controls. Unknown or non-scalar values use safe defaults. */
function review_filters(array $query): array
{
    $stars = $query['stars'] ?? null;
    $stars = (is_string($stars) || is_int($stars)) && in_array((string) $stars, ['1', '2', '3', '4', '5'], true) ? (int) $stars : null;
    $sort = $query['sort'] ?? 'newest';
    $sort = is_string($sort) && in_array($sort, ['newest', 'highest', 'lowest'], true) ? $sort : 'newest';
    return ['stars' => $stars, 'sort' => $sort];
}

/** Build a bound public-only list query; summaries deliberately use their existing full query. */
function review_public_query(int $productId, array $filters): array
{
    $filters = review_filters($filters);
    $sql = 'SELECT r.*,u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? AND r.is_hidden=0 AND r.customer_deleted=0';
    $params = [$productId];
    if ($filters['stars'] !== null) {
        $sql .= ' AND r.rating=?';
        $params[] = $filters['stars'];
    }
    $orders = ['newest' => 'r.created_at DESC,r.id DESC', 'highest' => 'r.rating DESC,r.id DESC', 'lowest' => 'r.rating ASC,r.id DESC'];
    return ['sql' => $sql . ' ORDER BY ' . $orders[$filters['sort']], 'params' => $params];
}
