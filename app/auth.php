<?php $isAdminLogin=$page==='adminlogin';$isRegister=$page==='register'; ?>
<section class="auth-layout auth-editorial">
 <div class="auth-art"><img src="assets/hero-sage.svg" alt="HIFIVE everyday collection illustration"><div><p class="eyebrow">THE ART OF EVERYDAY</p><h2>Make room<br>for what matters.</h2><p>Considered pieces. Everyday possibilities.</p></div></div>
 <div class="auth-panel"><div class="auth-form-wrap">
  <p class="eyebrow"><?=$isAdminLogin?'HIFIVE / STORE ACCESS':($isRegister?'YOUR HIFIVE BEGINS HERE':'YOUR EVERYDAY, TOGETHER')?></p>
  <h1><?=$isAdminLogin?'Admin sign in.':($isRegister?'Make yourself at home.':'Welcome back.')?></h1>
  <p class="auth-intro"><?=$isAdminLogin?'Sign in to manage the store.':($isRegister?'Save your favourites and find your next everyday piece.':'Sign in to your favourites, orders and everyday discoveries.')?></p>
  <!-- Future Google sign-in belongs here, once the real OAuth flow is configured. -->
  <form method="post" class="form-grid auth-form"><?=token()?><input type="hidden" name="action" value="<?=$isRegister?'register':'login'?>">
   <?php if(!$isRegister):?><input type="hidden" name="login_role" value="<?=$isAdminLogin?'admin':'customer'?>"><?php endif;?>
   <?php if($isRegister):?><label>Full name<input name="name" value="<?=old('name')?>" maxlength="100" required autocomplete="name"></label><?php endif;?>
   <label>Email address<input name="email" type="email" value="<?=old('email')?>" maxlength="190" required autocomplete="email" inputmode="email"></label>
   <label>Password<input name="password" type="password" required <?=$isRegister?'minlength="8" maxlength="72"':''?> autocomplete="<?=$isRegister?'new-password':'current-password'?>"></label>
   <?php if($isRegister):?><label>Confirm password<input name="confirm_password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></label><small>Use 8–72 characters. This creates a customer account.</small><?php endif;?>
   <button class="btn full"><?=$isRegister?'Create account':($isAdminLogin?'Admin sign in':'Sign in')?> <span aria-hidden="true">↗</span></button>
  </form>
  <?php if($isAdminLogin):?><p class="auth-switch"><a href="<?=e(url('login'))?>">Back to customer sign in</a></p>
  <?php elseif($isRegister):?><p class="auth-switch">Already at home here? <a href="<?=e(url('login'))?>">Sign in</a></p>
  <?php else:?><p class="auth-switch">New to HIFIVE? <a href="<?=e(url('register'))?>">Create an account</a></p><div class="auth-secondary"><a href="<?=e(url('catalog'))?>">Continue browsing</a><a href="<?=e(url('adminlogin'))?>">Admin sign in</a></div><?php endif;?>
 </div></div>
</section>
