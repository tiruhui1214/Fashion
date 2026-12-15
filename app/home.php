<?php
$heroRecords = all("SELECT * FROM banners WHERE placement='hero' AND active=1 ORDER BY sort_order,id");
$heroPanels = homepage_hero_panels($heroRecords);
$intro = homepage_section('intro');
$story = homepage_section('story');
$departmentImages = department_card_images();
?>
<section class="editorial-hero" data-home-hero aria-label="HIFIVE featured collections" aria-roledescription="carousel">
    <?php foreach ($heroPanels as $i => $banner): ?>
        <article class="editorial-hero-panel align-<?= e($banner['alignment']) ?> <?= $i === 0 ? 'is-active' : '' ?>"
            data-home-hero-slide role="group" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= count($heroPanels) ?>"
            aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>" <?= $i === 0 ? '' : 'inert' ?>
            style="--banner-text:<?= e($banner['text_color']) ?>">
            <?php homepage_picture($banner, 'editorial-hero-image', $i === 0); ?>
            <div class="editorial-hero-shade"></div>
            <div class="editorial-hero-copy"><?php $headingTag = $i === 0 ? 'h1' : 'h2'; ?><<?= $headingTag ?>
                    aria-label="<?= e($banner['title']) ?>"><?php foreach (preg_split('/\s+/u', trim($banner['title']), -1, PREG_SPLIT_NO_EMPTY) as $wordIndex => $word): ?><span
                            class="hero-word" aria-hidden="true" style="--word-index:<?= $wordIndex ?>"><?= e($word) ?></span>
                    <?php endforeach; ?></<?= $headingTag ?>><a class="editorial-hero-link"
                    href="<?= e($banner['link']) ?>"><?= e($banner['button_text']) ?> <span aria-hidden="true">→</span></a>
            </div>
        </article><?php endforeach; ?>
    <?php if (count($heroPanels) > 1): ?>
        <div class="home-hero-controls" data-home-hero-controls hidden><button type="button" class="home-hero-arrow prev"
                data-home-hero-prev aria-label="Previous collection">←</button>
            <div class="home-hero-dots" role="group" aria-label="Choose a collection">
                <?php foreach ($heroPanels as $i => $banner): ?><button type="button" class="home-hero-dot" data-home-hero-dot
                        aria-label="Show collection <?= $i + 1 ?>: <?= e($banner['title']) ?>"
                        aria-current="<?= $i === 0 ? 'true' : 'false' ?>"></button><?php endforeach; ?></div><button type="button"
                class="home-hero-arrow next" data-home-hero-next aria-label="Next collection">→</button>
        </div><span class="motion-sr-only" data-home-hero-status role="status" aria-live="polite"></span><?php endif; ?>
    <?php if (!$heroPanels): ?>
        <div class="editorial-empty">
            <h1>A new season awaits.</h1><a class="editorial-pill" href="<?= e(url('catalog')) ?>">Explore the collection
                →</a>
        </div><?php endif; ?>
</section>
<?php if ($intro['active'] === '1'): ?>
    <section class="editorial-intro">
        <p class="eyebrow"><?= e($intro['eyebrow']) ?></p>
        <h2><?= e($intro['title']) ?></h2>
        <p><?= e($intro['text']) ?></p><a class="editorial-arrow" href="<?= e(url('catalog')) ?>">Explore HIFIVE <span
                aria-hidden="true">→</span></a>
    </section><?php endif; ?>
<section class="editorial-departments" aria-labelledby="department-heading">
    <div class="editorial-section-heading">
        <p class="eyebrow">FIND YOUR EVERYDAY</p>
        <h2 class="restored-heading" id="department-heading">Yours, in <em>every way.</em></h2>
    </div>
    <div class="editorial-department-grid" data-home-reveal="departments">
        <?php foreach (['Women', 'Men', 'Kids'] as $i => $department): ?><a class="editorial-department"
                href="<?= e(url('catalog', ['department' => $department])) ?>">
                <div><img loading="lazy" decoding="async" src="<?= e(safe_image($departmentImages[$department])) ?>"
                        alt="<?= e($department) ?> collection"><span class="editorial-department-meta">
                        <h3><?= e($department) ?></h3><span aria-hidden="true">↗</span>
                    </span></div>
            </a><?php endforeach; ?>
    </div>
</section>
<section class="editorial-products" aria-labelledby="arrivals-heading">
    <div class="editorial-section-heading editorial-heading-row">
        <div>
            <p class="eyebrow">JUST ARRIVED</p>
            <h2 class="restored-heading" id="arrivals-heading">A fresh <em>perspective.</em></h2>
        </div><a class="editorial-arrow" href="<?= e(url('newin')) ?>">Discover New In →</a>
    </div>
    <div class="product-grid" data-home-reveal="products">
        <?php foreach (all('SELECT p.*,c.department FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 ORDER BY p.created_at DESC,p.id DESC LIMIT 4') as $product)
            product_card($product); ?>
    </div>
</section>
<?php if ($story['active'] === '1'): ?>
    <section class="editorial-story" data-home-reveal="story" aria-labelledby="story-heading">
        <div class="editorial-story-media"><?php homepage_picture($story); ?><span class="editorial-story-stamp"
                aria-hidden="true">H.</span></div>
        <div class="editorial-story-copy">
            <p class="eyebrow"><?= e($story['eyebrow']) ?></p>
            <h2 id="story-heading"><?= e($story['title']) ?></h2>
            <p><?= e($story['text']) ?></p><a class="editorial-arrow"
                href="<?= e($story['link']) ?>"><?= e($story['button_text']) ?> →</a>
        </div>
    </section><?php endif; ?>
<?php foreach (all("SELECT * FROM banners WHERE placement='campaign' AND active=1 ORDER BY sort_order,id") as $banner):
    $banner = homepage_campaign($banner); ?>
    <section class="editorial-campaign align-<?= e($banner['alignment']) ?>"
        style="--banner-text:<?= e($banner['text_color']) ?>"><?php homepage_picture($banner); ?>
        <div class="editorial-campaign-copy">
            <p class="eyebrow">THE HIFIVE JOURNAL</p>
            <h2><?= e($banner['title']) ?></h2>
            <p><?= e($banner['subtitle']) ?></p><a class="editorial-pill"
                href="<?= e(homepage_valid_link($banner['link']) ? $banner['link'] : url('catalog')) ?>"><?= e($banner['button_text']) ?>
                ↗</a>
        </div>
    </section><?php endforeach; ?>
<?php if (count($heroRecords) > 2): ?>
    <section class="editorial-lookbook" aria-label="More HIFIVE collections">
        <?php foreach (array_slice($heroRecords, 2) as $banner): ?><a
                href="<?= e(homepage_valid_link($banner['link']) ? $banner['link'] : url('catalog')) ?>"><?php homepage_picture($banner); ?>
                <h3><?= e($banner['title']) ?> ↗</h3>
            </a><?php endforeach; ?></section><?php endif; ?>

<section class="editorial-products editorial-featured" aria-labelledby="featured-heading">
    <div class="editorial-section-heading editorial-heading-row">
        <div>
            <p class="eyebrow">THE CONSIDERED EDIT</p>
            <h2 class="restored-heading" id="featured-heading">Good things, <em>on repeat.</em></h2>
        </div><a class="editorial-arrow" href="<?= e(url('catalog')) ?>">Shop the edit →</a>
    </div>
    <div class="product-grid" data-home-reveal="products">
        <?php foreach (all('SELECT p.*,c.department FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND p.featured=1 ORDER BY p.id LIMIT 4') as $product)
            product_card($product); ?>
    </div>
</section>