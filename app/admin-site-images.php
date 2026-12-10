<?php
$isSigninImage = $section === 'signin-image';
$siteImages = $isSigninImage ? ['Sign-in'=>signin_image()] : department_card_images();
?>
<section class="admin-card">
  <h2><?=$isSigninImage ? 'Login and account access' : 'Department cards'?></h2>
  <?php if ($isSigninImage): ?>
    <p>Shared by customer and admin sign-in, registration, verification and password reset.</p>
  <?php endif; ?>
  <?php foreach ($siteImages as $label => $image):
    $slot = $isSigninImage ? 'signin' : strtolower($label);
  ?>
    <details class="homepage-section-editor" <?=$isSigninImage || (($old['image_slot']??'')===$slot) ? 'open' : ''?>>
      <summary><?=e($label)?></summary>
      <form method="post" enctype="multipart/form-data" class="form-grid">
        <?php admin_hidden('admin_site_image_save', $section); ?>
        <input type="hidden" name="image_slot" value="<?=e($slot)?>">
        <img class="homepage-section-preview" src="<?=e(safe_image($image))?>" alt="<?=e($label)?> image preview">
        <?php afield('image', 'Replace image · JPG / PNG / WebP, max 5 MB', '', 'file'); ?>
        <button class="btn">Save <?=e(strtolower($label))?> image</button>
      </form>
    </details>
  <?php endforeach; ?>
</section>
