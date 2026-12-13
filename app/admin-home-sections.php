<section class="admin-card homepage-content-sections">
    <h2>Editorial homepage sections</h2>
    <?php $homepageSectionOld = $old;
    foreach (['intro' => 'Introduction', 'story' => 'Brand story'] as $scope => $label):
        $old = (($homepageSectionOld['action'] ?? '') === 'admin_home_content_save' && ($homepageSectionOld['home_scope'] ?? '') === $scope) ? $homepageSectionOld : [];
        $content = homepage_section($scope);
        if (($old['home_scope'] ?? '') === $scope) {
            foreach (['eyebrow', 'title', 'text', 'image_alt', 'button_text', 'link'] as $field)
                if (isset($old[$field]) && is_string($old[$field]))
                    $content[$field] = $old[$field];
            $content['active'] = isset($old['active']) ? '1' : '0';
        } ?>
        <details class="homepage-section-editor" <?= ($_GET['home_scope'] ?? $old['home_scope'] ?? '') === $scope ? 'open' : '' ?>>
            <summary><?= e($label) ?> <span class="badge"><?= $content['active'] === '1' ? 'Published' : 'Hidden' ?></span></summary>
            <form method="post" enctype="multipart/form-data" class="form-grid">
                <?php admin_hidden('admin_home_content_save', 'content'); ?><input type="hidden" name="home_scope"
                    value="<?= e($scope) ?>">
                <?php afield('eyebrow', 'Small label', $content['eyebrow']);
                afield('title', 'Heading', $content['title']);
                afield('text', 'Paragraph', $content['text'], 'textarea');
                if ($scope !== 'intro') {
                    afield('image', 'Desktop photo · JPG / PNG / WebP, max 5 MB', '', 'file', false);
                    afield('mobile_image', 'Optional mobile photo · max 5 MB', '', 'file', false);
                    acheck('clear_mobile', 'Use desktop image on mobile', false);
                    afield('image_alt', 'Image description', $content['image_alt']);
                    afield('button_text', 'Link / button text', $content['button_text']);
                    afield('link', 'Internal destination', $content['link']); ?>
                    <img class="homepage-section-preview" src="<?= e(safe_image($content['image'])) ?>"
                        alt="<?= e($content['image_alt']) ?>"><small>Use a portrait image. Leave blank to keep the current
                        photo.</small>
                <?php } ?>
                <div class="homepage-editor-actions">
                    <?php acheck('active', 'Show section on homepage', $content['active'] === '1'); ?><button class="btn">Save
                        <?= e(strtolower($label)) ?></button></div>
            </form>
        </details><?php endforeach;
    $old = $homepageSectionOld; ?>
</section>