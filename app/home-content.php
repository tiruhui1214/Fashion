<?php
declare(strict_types=1);
function homepage_defaults(): array
{
    return [
        'intro' => ['eyebrow' => 'LESS, BUT BETTER.', 'title' => 'A wardrobe for the way you live.', 'text' => 'Considered everyday wear. For you, for them, for every day.', 'active' => '1'],
        'story' => ['eyebrow' => 'THE HIFIVE PHILOSOPHY', 'title' => 'A little more intention.', 'text' => 'We believe the pieces you reach for every day deserve a little more thought. Discover easy silhouettes, natural tones and a collection made for your own rhythm.', 'image' => 'assets/home-story.jpg', 'mobile_image' => '', 'image_alt' => 'A light-filled clothing studio', 'button_text' => 'Discover our story', 'link' => 'index.php?page=about', 'active' => '1'],
        'feature' => ['eyebrow' => 'THE CONSIDERED EDIT', 'title' => 'Good things, on repeat.', 'text' => 'Build your everyday around the pieces you love. Explore the collection and find something that feels like you.', 'image' => 'assets/home-feature.jpg', 'mobile_image' => '', 'image_alt' => 'A considered selection of clothing in natural tones', 'button_text' => 'Explore the collection', 'link' => 'index.php?page=catalog', 'active' => '1'],
    ];
}
function homepage_valid_link(string $link): bool
{
    return (bool) preg_match('~\Aindex\.php(?:\?[a-zA-Z0-9_=&%+.,-]*)?(?:\#[a-zA-Z0-9_-]+)?\z~D', $link);
}
function homepage_settings(): array
{
    static $values;
    if ($values === null) {
        $values = [];
        foreach (all("SELECT setting_key,setting_value FROM settings WHERE setting_key LIKE 'home_%'") as $row)
            $values[$row['setting_key']] = $row['setting_value'];
    }
    return $values;
}
function homepage_section(string $scope, ?array $settings = null): array
{
    $defaults = homepage_defaults();
    if (!isset($defaults[$scope]))
        throw new InvalidArgumentException('Unknown homepage section.');
    $settings = $settings ?? homepage_settings();
    $result = $defaults[$scope];
    foreach ($result as $field => $default)
        $result[$field] = (string) ($settings['home_' . $scope . '_' . $field] ?? $default);
    if (isset($result['link']) && !homepage_valid_link($result['link']))
        $result['link'] = $defaults[$scope]['link'];
    $result['active'] = $result['active'] === '1' ? '1' : '0';
    return $result;
}
function homepage_hero_panels(array $banners): array
{
    if (!$banners)
        return [];
    $defaults = ['id' => 0, 'title' => 'The everyday, reimagined.', 'subtitle' => 'Discover the latest HIFIVE edit.', 'image' => 'assets/home-hero-right.jpg', 'mobile_image' => '', 'text_color' => '#FFFFFF', 'alignment' => 'left', 'button_text' => 'Shop New In', 'link' => 'index.php?page=newin'];
    $panels = array_slice($banners, 0, 2);
    foreach ($panels as $i => &$panel) {
        $panel = $panel + $defaults;
        if (($i === 1 || (int) ($panel['sort_order'] ?? 0) > 0) && in_array($panel['image'], ['', 'assets/hero-sage.svg', 'assets/hero-sand.svg'], true))
            $panel['image'] = 'assets/home-hero-right.jpg';
        if (!preg_match('/^#[0-9a-fA-F]{6}$/D', $panel['text_color']))
            $panel['text_color'] = '#FFFFFF';
        if (!homepage_valid_link($panel['link']))
            $panel['link'] = 'index.php?page=catalog';
    }
    unset($panel);
    return $panels;
}
function homepage_picture(array $content, string $class = '', bool $priority = false): void
{ ?>
    <picture class="<?= e($class) ?>"><?php if ($content['mobile_image'] ?? ''): ?>
            <source media="(max-width:640px)" srcset="<?= e(safe_image($content['mobile_image'])) ?>"><?php endif; ?><img
            src="<?= e(safe_image($content['image'])) ?>"
            alt="<?= e($content['image_alt'] ?? $content['title'] ?? 'HIFIVE collection') ?>"
            <?= $priority ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
    </picture>
<?php }

function homepage_department_image(string $department, ?string $image): string
{
    if ($department === 'Men' && (!$image || $image === 'assets/category-men.svg'))
        return 'assets/home-men.jpg';
    if ($department === 'Kids' && (!$image || $image === 'assets/category-kids.svg'))
        return 'assets/home-kids.jpg';
    return $image ?: 'assets/product-sage.svg';
}
function homepage_campaign(array $banner): array
{
    if (in_array($banner['image'] ?? '', ['', 'assets/hero-sand.svg', 'assets/hero-sage.svg'], true))
        $banner['image'] = 'assets/home-campaign.jpg';
    return $banner;
}

function department_card_images(): array
{
    $settings = homepage_settings();
    $legacy = [];
    foreach (all('SELECT department,image FROM categories ORDER BY id') as $category) {
        $legacy[$category['department']] ??= $category['image'];
    }
    $images = [];
    foreach (['Women', 'Men', 'Kids'] as $department) {
        $images[$department] = $settings['home_department_' . strtolower($department)]
            ?? homepage_department_image($department, $legacy[$department] ?? null);
    }
    return $images;
}

function preserve_department_card_images(): void
{
    foreach (department_card_images() as $department => $image) {
        query(
            'INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_key=setting_key',
            ['home_department_' . strtolower($department), $image]
        );
    }
}

function signin_image(): string
{
    return homepage_settings()['home_signin_image'] ?? 'assets/auth-editorial.jpg';
}
