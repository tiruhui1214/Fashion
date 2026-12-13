<?php
declare(strict_types=1);

function review_replies_available(): bool
{
    static $available;
    return $available ??= (bool) one(
        "SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='review_replies'"
    );
}

function review_replies_for(array $reviews): array
{
    if (!$reviews || !review_replies_available())
        return [];
    $ids = array_map('intval', array_column($reviews, 'id'));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    return array_column(all("SELECT review_id, reply FROM review_replies WHERE review_id IN ($placeholders)", $ids), 'reply', 'review_id');
}
