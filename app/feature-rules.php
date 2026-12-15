<?php
declare(strict_types=1);
require_once __DIR__ . '/validation.php';
function scalar_value(array $values, string $key, string $default = ''): string
{
    $v = $values[$key] ?? $default;
    if (!is_scalar($v))
        throw new InvalidArgumentException('Invalid ' . str_replace('_', ' ', $key) . '.');
    return trim((string) $v);
}
function to_cents(string $value): int
{
    if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $value))
        throw new InvalidArgumentException('Invalid monetary amount.');
    [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
    return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
}
function from_cents(int $value): string
{
    return intdiv($value, 100) . '.' . str_pad((string) ($value % 100), 2, '0', STR_PAD_LEFT);
}
function admin_order_can_delete(array $order): bool
{
    if (($order['status'] ?? '') !== 'Cancelled')
        return false;
    if (($order['payment_provider'] ?? 'simulated') !== 'stripe')
        return true;

    return ($order['payment_status'] ?? '') === 'Cancelled'
        && ($order['recorded_payment_status'] ?? '') === 'Cancelled'
        && empty($order['paid_at'])
        && empty($order['recorded_paid_at'])
        && empty($order['stripe_payment_intent'])
        && (int) ($order['stock_reserved'] ?? 1) === 0;
}
function discount_cents(int $subtotal, string $rate): int
{
    $basis = to_cents($rate);
    if ($basis <= 0 || $basis > 10000)
        throw new InvalidArgumentException('Invalid discount percentage.');
    return min($subtotal, intdiv($subtotal * $basis + 5000, 10000));
}
function checkout_fingerprint(array $rows, array $quote): string
{
    $items = array_map(fn($r) => [(int) $r['id'], (int) $r['variant_id'], (int) $r['quantity'], to_cents((string) $r['price'])], $rows);
    return hash('sha256', json_encode([$items, $quote['subtotal'], $quote['discount'], $quote['shipping'], $quote['total'], $quote['code']], JSON_THROW_ON_ERROR));
}
function size_options(): array
{
    return ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3-4Y', '5-6Y', '7-8Y', '9-10Y'];
}
function department_size_options(string $department): array
{
    return match ($department) {
        'Kids' => array_slice(size_options(), 6),
        'Women', 'Men' => array_slice(size_options(), 0, 6),
        default => size_options(),
    };
}
function ordered_size_values(array $sizes): array
{
    $sizes = array_values(array_unique(array_map(static fn($size) => trim((string) $size), $sizes)));
    $rank = array_flip(size_options());
    usort($sizes, static fn($a, $b) => ($rank[$a] ?? PHP_INT_MAX) <=> ($rank[$b] ?? PHP_INT_MAX) ?: strnatcasecmp($a, $b));
    return $sizes;
}
function sort_variants_by_colour_and_size(array $variants): array
{
    $sizes = array_flip(size_options());
    usort($variants, static function ($a, $b) use ($sizes): int {
        $colour = strnatcasecmp((string) ($a['color'] ?? ''), (string) ($b['color'] ?? ''));
        if ($colour !== 0)
            return $colour;
        $size = (string) ($a['size'] ?? '');
        $other = (string) ($b['size'] ?? '');
        $rank = ($sizes[$size] ?? PHP_INT_MAX) <=> ($sizes[$other] ?? PHP_INT_MAX);
        return $rank !== 0 ? $rank : (strnatcasecmp($size, $other) ?: ((int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0)));
    });
    return $variants;
}
function malaysia_states(): array
{
    return ['Johor', 'Kedah', 'Kelantan', 'Kuala Lumpur', 'Labuan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Penang', 'Perak', 'Perlis', 'Putrajaya', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu'];
}
require_once __DIR__ . '/phone.php';
function validated_phone(string $phone, bool $optional = false): string
{
    if ($optional && trim($phone) === '')
        return '';
    $national = phone_national($phone);
    if (!preg_match('/^[1-9][0-9]{7,9}$/D', $national))
        throw new FormValidationException('Enter a valid Malaysian phone number.', ['phone' => 'Enter 8–10 digits after +60, without the leading 0.']);
    return '+60' . $national;
}
function address_values(array $input): array
{
    $result = [];
    foreach (['label' => 60, 'recipient' => 100, 'phone' => 30, 'line1' => 255, 'line2' => 255, 'city' => 100, 'state' => 100, 'postcode' => 10, 'country' => 60] as $key => $limit) {
        $v = scalar_value($input, $key, $key === 'country' ? 'Malaysia' : '');
        if (($v === '' && $key !== 'line2') || mb_strlen($v) > $limit)
            throw new FormValidationException('Enter a valid ' . str_replace('_', ' ', $key) . '.', [$key => 'Enter a valid ' . str_replace('_', ' ', $key) . '.']);
        $result[$key] = $v;
    }
    $result['phone'] = validated_phone($result['phone']);
    if (!preg_match('/^\d{5}$/D', $result['postcode']))
        throw new FormValidationException('Enter a five-digit Malaysian postcode.', ['postcode' => 'Enter a five-digit Malaysian postcode.']);
    if (!in_array($result['state'], malaysia_states(), true) || $result['country'] !== 'Malaysia')
        throw new FormValidationException('Choose a Malaysian state. Delivery is within Malaysia.', ['state' => 'Choose a Malaysian state.']);
    $result['is_default'] = scalar_value($input, 'is_default') === '1' ? 1 : 0;
    return $result;
}

function kids_collection_label(array $product): string
{
    $audience = $product['kids_audience'] ?? '';
    return ($product['department'] ?? '') === 'Kids' && in_array($audience, ['Boys', 'Girls', 'Unisex'], true)
        ? $audience : '';
}

function kids_collection_filter_values(array $selected, bool $supportsUnisex): array
{
    if ($supportsUnisex && array_intersect($selected, ['Boys', 'Girls']) && !in_array('Unisex', $selected, true))
        $selected[] = 'Unisex';
    return $selected;
}
