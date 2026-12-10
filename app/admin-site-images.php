<?php
$isSigninImage = $section === 'signin-image';
$siteImages = $isSigninImage ? ['Sign-in'=>signin_image()] : department_card_images();
?>
<section class="admin-card <?=$isSigninImage?'':'homepage-department-cards'?>">
  <h2><?=$isSigninImage ? 'Login and account access' : 'Department cards'?></h2>
  <?php if ($isSigninImage): ?>
    <p>Shared by customer and admin sign-in, registration, verification and password reset.</p>
  <?php endif; ?>
  <div class="homepage-image-slots">
  <?php foreach ($siteImages as $label => $image):
    $slot = $isSigninImage ? 'signin' : strtolower($label);
  ?>
    <details class="homepage-section-editor" <?=$isSigninImage || (($old['image_slot']??'')===$slot) ? 'open' : ''?>>
      <summary><?php if(!$isSigninImage):?><img class="department-card-thumbnail" src="<?=e(safe_image($image))?>" alt=""><?php endif;?><?=e($label)?><?php if(!$isSigninImage):?><span>Edit</span><?php endif;?></summary>
      <form method="post" enctype="multipart/form-data" class="form-grid">
        <?php admin_hidden('admin_site_image_save', $section); ?>
        <input type="hidden" name="image_slot" value="<?=e($slot)?>">
        <img class="homepage-section-preview" src="<?=e(safe_image($image))?>" alt="<?=e($label)?> image preview">
        <?php afield('image', 'Replace image · JPG / PNG / WebP, max 5 MB', '', 'file'); ?>
        <div class="homepage-editor-actions"><button class="btn">Save <?=e(strtolower($label))?> image</button>
        <?php if(!$isSigninImage):?><button type="button" class="text-button" data-close-image-editor>Cancel</button><?php endif;?></div>
      </form>
    </details>
  <?php endforeach; ?>
  </div>
</section>
