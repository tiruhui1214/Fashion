<?php
$homepageOld = $old;
if (($old['action'] ?? '') !== 'admin_banner_save')
    $old = [];
$bannerPaging = admin_page_window((int) (one('SELECT COUNT(*) n FROM banners')['n'] ?? 0), $_GET['list_page'] ?? 1);
$homepageBanners = all('SELECT * FROM banners ORDER BY placement DESC,sort_order,id LIMIT ' . $bannerPaging['size'] . ' OFFSET ' . $bannerPaging['offset']);
$heroPreviewImages = [];
$activeHeroes = all("SELECT * FROM banners WHERE placement='hero' AND active=1 ORDER BY sort_order,id LIMIT 2");
foreach (homepage_hero_panels($activeHeroes) as $panel)
    if ($panel['id'])
        $heroPreviewImages[$panel['id']] = $panel['image'];
foreach ($homepageBanners as $banner)
    if ($banner['placement'] === 'campaign')
        $heroPreviewImages[$banner['id']] = homepage_campaign($banner)['image'];
$editing = one('SELECT * FROM banners WHERE id=?', [(int) ($_GET['edit'] ?? 0)]) ?? [];
?>
<p class="admin-description">The first two published hero banners appear in the slideshow.</p>
<div class="admin-homepage-workspace">
    <section class="admin-card homepage-banner-list">
        <header class="homepage-section-heading">
            <h2>Hero &amp; campaigns</h2><a class="btn"
                href="<?= e(url('admin', ['section' => 'content', 'add' => 1])) ?>#banner-editor">Add banner</a>
        </header><?php foreach ($homepageBanners as $b): ?>
            <article class="banner-admin"><img src="<?= e(safe_image($heroPreviewImages[$b['id']] ?? $b['image'])) ?>" alt="">
                <div class="homepage-banner-meta"><small><?= e(strtoupper($b['placement'])) ?> · Order <?= $b['sort_order'] ?> ·
                        <span class="badge"><?= $b['active'] ? 'Published' : 'Hidden' ?></span></small>
                    <h3><?= e($b['title']) ?></h3>
                </div>
                <div class="homepage-banner-actions"><a class="text-link"
                        href="<?= e(url('admin', ['section' => 'content', 'edit' => $b['id'], 'list_page' => max(1, (int) scalar_value($_GET, 'list_page', '1'))])) ?>#banner-editor">Edit
                        banner</a><?php delete_form('admin_banner_delete', 'content', (int) $b['id']); ?></div>
            </article><?php endforeach;
        admin_page_links($bannerPaging); ?>
    </section><?php if ($editing || isset($_GET['add']) || ($old['action'] ?? '') === 'admin_banner_save'): ?>
        <details id="banner-editor" tabindex="-1" class="admin-card admin-editor homepage-banner-editor" open>
            <summary><?= $editing ? 'Edit banner' : 'Add a banner' ?></summary>
            <form method="post" enctype="multipart/form-data" class="form-grid" data-banner-form>
                <div class="form-grid banner-editor-fields">
                    <?php admin_hidden('admin_banner_save', 'content', (int) ($editing['id'] ?? 0));
                    echo '<fieldset><legend>Content</legend>';
                    aselect('placement', 'Homepage location', ['hero' => '02 · Hero slideshow', 'campaign' => '05 · Campaign section'], $editing['placement'] ?? 'hero');
                    afield('title', 'Heading', $editing['title'] ?? '');
                    afield('subtitle', 'Supporting text', $editing['subtitle'] ?? '');
                    echo '</fieldset><fieldset><legend>Media</legend>';
                    afield('image', 'Desktop image', '', 'file', !$editing);
                    afield('mobile_image', 'Optional mobile image', '', 'file', false);
                    echo '<small>JPG, PNG or WebP · up to 5 MB per image.</small></fieldset><fieldset><legend>Appearance and link</legend>';
                    afield('text_color', 'Text colour', $editing['text_color'] ?? '#FFFFFF', 'color');
                    aselect('alignment', 'Text position', ['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'], $editing['alignment'] ?? 'left');
                    afield('button_text', 'Button label', $editing['button_text'] ?? 'Shop the collection');
                    afield('link', 'Internal destination', $editing['link'] ?? 'index.php?page=catalog');
                    echo '</fieldset><fieldset><legend>Publishing</legend>';
                    afield('sort_order', 'Display order', $editing['sort_order'] ?? 0, 'number');
                    acheck('active', 'Publish on homepage', (bool) ($editing['active'] ?? true)); ?>
                    </fieldset>
                    <div class="homepage-editor-actions"><button class="btn">Save banner</button><a class="text-link"
                            href="<?= e(url('admin', ['section' => 'content', 'list_page' => $bannerPaging['page']])) ?>">Cancel</a>
                    </div>
                </div>
                <section class="banner-preview-panel" aria-label="Live preview">
                    <h3>Live preview</h3>
                    <div class="banner-preview-grid">
                        <?php $previewImage = safe_image($heroPreviewImages[$editing['id'] ?? 0] ?? $editing['image'] ?? 'assets/hero-sage.svg');
                        foreach (['desktop' => 'Desktop', 'mobile' => 'Mobile'] as $device => $label): ?>
                            <figure class="banner-device">
                                <figcaption><?= e($label) ?></figcaption>
                                <div class="banner-preview" data-banner-preview="<?= e($device) ?>">
                                    <img src="<?= e($device === 'mobile' && !empty($editing['mobile_image']) ? safe_image($editing['mobile_image']) : $previewImage) ?>"
                                        data-saved-source="<?= e($device === 'mobile' && !empty($editing['mobile_image']) ? safe_image($editing['mobile_image']) : ($device === 'desktop' ? $previewImage : '')) ?>"
                                        alt="">
                                    <div>
                                        <h3 data-preview-title><?= e($editing['title'] ?? 'Your heading') ?></h3>
                                        <p data-preview-subtitle><?= e($editing['subtitle'] ?? '') ?></p><span
                                            data-preview-button><?= e($editing['button_text'] ?? 'Shop the collection') ?> →</span>
                                    </div>
                                </div>
                            </figure>
                        <?php endforeach; ?>
                    </div>
                </section>
            </form>
        </details><?php endif; ?>
</div>

<?php $old = $homepageOld;
require __DIR__ . '/admin-site-images.php';
require __DIR__ . '/admin-home-sections.php'; ?>