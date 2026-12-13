<?php
$isSigninImage = $section === 'signin-image';
$siteImages = $isSigninImage ? ['Sign-in' => signin_image()] : department_card_images();
$editingSlot = ($old['action'] ?? '') === 'admin_site_image_save'
  ? ($old['image_slot'] ?? '')
  : scalar_value($_GET, 'image_slot');
$listParams = ['section' => 'content', 'list_page' => max(1, (int) scalar_value($_GET, 'list_page', '1'))];
?>
<section class="admin-card <?= $isSigninImage ? '' : 'homepage-department-cards' ?>">
  <h2><?= $isSigninImage ? 'Login and account access' : 'Department cards' ?></h2>
  <?php if (!$isSigninImage): ?>
    <div class="homepage-image-slots">
      <?php foreach ($siteImages as $label => $image):
        $slot = strtolower($label); ?>
        <article class="department-image-card <?= $editingSlot === $slot ? 'is-current' : '' ?>">
          <img src="<?= e(safe_image($image)) ?>" alt="">
          <div>
            <h3><?= e($label) ?></h3>
            <a class="text-link" href="<?= e(url('admin', $listParams + ['image_slot' => $slot])) ?>#department-editor"
              aria-label="Edit <?= e($label) ?> image" <?= $editingSlot === $slot ? 'aria-current="true"' : '' ?>>Edit image</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php foreach ($siteImages as $label => $image):
    $slot = $isSigninImage ? 'signin' : strtolower($label);
    if (!$isSigninImage && $editingSlot !== $slot)
      continue;
    ?>
    <section id="department-editor" tabindex="-1" class="department-image-editor">
      <h3><?= $isSigninImage ? 'Sign-in image' : 'Edit ' . e($label) . ' image' ?></h3>
      <?php if ($isSigninImage): ?>
        <p>Shared by customer and admin sign-in, registration, verification and password reset.</p><?php endif; ?>
      <form method="post" enctype="multipart/form-data" class="form-grid"
        <?= $isSigninImage ? '' : 'data-department-image-form' ?>>
        <?php admin_hidden('admin_site_image_save', $section); ?>
        <input type="hidden" name="image_slot" value="<?= e($slot) ?>">
        <img class="department-editor-thumbnail" src="<?= e(safe_image($image)) ?>" alt="<?= e($label) ?> image preview">
        <div class="department-upload">
          <?php afield('image', 'Replace image · JPG / PNG / WebP, max 5 MB', '', 'file'); ?>
          <div class="homepage-editor-actions"><button class="btn">Save image</button>
            <?php if (!$isSigninImage): ?><a class="text-link" data-cancel-department-image
                href="<?= e(url('admin', $listParams)) ?>">Cancel</a><?php endif; ?></div>
        </div>
      </form>
    </section>
  <?php endforeach; ?>
</section>