<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/home-content.php';
$checks = 0;
function verify_home($ok, $label)
{
    global $checks;
    if (!$ok)
        throw new RuntimeException($label);
    $checks++;
}
function all($sql, $params = [])
{
    return [];
}
$story = homepage_section('story');
verify_home($story['image'] === 'assets/home-story.jpg', 'default story image');
verify_home($story['active'] === '1', 'default active');
verify_home(homepage_section('feature', ['home_feature_title' => 'My edit', 'home_feature_image' => 'uploads/abc.jpg'])['title'] === 'My edit', 'admin text override');
verify_home(homepage_section('story', ['home_story_active' => '0'])['active'] === '0', 'hide section');
verify_home(homepage_section('story', ['home_story_link' => 'javascript:alert(1)'])['link'] === 'index.php?page=about', 'invalid persisted link safely replaced');
verify_home(homepage_valid_link('index.php?page=newin'), 'newin link accepted');
verify_home(!homepage_valid_link('https://example.com'), 'external link rejected');
$panels = homepage_hero_panels([['id' => 1, 'image' => 'uploads/original.jpg', 'title' => 'Original', 'link' => 'index.php?page=catalog'], ['id' => 2, 'image' => 'assets/hero-sand.svg', 'title' => 'Second']]);
verify_home($panels[0]['image'] === 'uploads/original.jpg', 'original first hero preserved');
verify_home($panels[1]['image'] === 'assets/home-hero-right.jpg', 'second placeholder uses photo');
$panels = homepage_hero_panels([['image' => 'assets/hero-sage.svg'], ['image' => 'uploads/custom.jpg']]);
verify_home($panels[1]['image'] === 'uploads/custom.jpg', 'custom right image preserved');
verify_home(homepage_hero_panels([]) === [], 'all hidden heroes stay hidden');
verify_home(count(homepage_hero_panels([['image' => 'uploads/original.jpg']])) === 1, 'hidden right hero is not resurrected');
try {
    homepage_section('unknown');
    throw new RuntimeException('invalid scope allowed');
} catch (InvalidArgumentException $e) {
    $checks++;
}
verify_home(homepage_department_image('Men', 'assets/category-men.svg') === 'assets/home-men.jpg', 'mens placeholder photo');
verify_home(homepage_department_image('Kids', 'assets/category-kids.svg') === 'assets/home-kids.jpg', 'kids placeholder photo');
verify_home(homepage_department_image('Kids', 'uploads/custom.jpg') === 'uploads/custom.jpg', 'custom department photo retained');
verify_home(homepage_campaign(['image' => 'assets/hero-sand.svg'])['image'] === 'assets/home-campaign.jpg', 'campaign placeholder photo');
verify_home(homepage_campaign(['image' => 'uploads/custom.jpg'])['image'] === 'uploads/custom.jpg', 'custom campaign photo retained');
echo "$checks homepage content checks passed.\n";
