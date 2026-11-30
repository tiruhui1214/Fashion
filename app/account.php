<?php if(in_array($page,['about','help'],true)){require __DIR__.'/information.php';return;} if(in_array($page,['login','adminlogin','register'],true)):
$isAdminLogin=$page==='adminlogin';$isRegister=$page==='register';?>
<section class="auth-layout"><div class="auth-art"><img src="assets/hero-sage.svg" alt="HIFIVE collection illustration"><div><p class="eyebrow">THE ART OF EVERYDAY</p><h2>Make room<br>for what matters.</h2></div></div>
<div class="auth-panel"><a class="auth-brand" href="<?=e(url())?>"><img src="<?=e(brand_asset())?>" width="160" height="160" alt="HIFIVE home"></a>
<p class="eyebrow"><?=$isAdminLogin?'ADMIN LOGIN':($isRegister?'JOIN HIFIVE':'CUSTOMER LOGIN')?></p>
<h1><?=$isAdminLogin?'Welcome, administrator.':($isRegister?'A good place to begin.':'Welcome back.')?></h1>
<p><?=$isAdminLogin?'Sign in with your existing administrator account.':($isRegister?'Create an account to save your favourites and shop the collection.':'Sign in to your everyday favourites.')?></p>
<form method="post" class="form-grid"><?=token()?><input type="hidden" name="action" value="<?=$isRegister?'register':'login'?>">
<?php if(!$isRegister):?><input type="hidden" name="login_role" value="<?=$isAdminLogin?'admin':'customer'?>"><?php endif;?>
<?php if($isRegister):?><label>Full name<input name="name" value="<?=old('name')?>" maxlength="100" required autocomplete="name"></label><?php endif;?>
<label>Email address<input name="email" type="email" value="<?=old('email')?>" maxlength="190" required autocomplete="email"></label>
<label>Password<input name="password" type="password" required <?=$isRegister?'minlength="8" maxlength="72"':''?> autocomplete="<?=$isRegister?'new-password':'current-password'?>"></label>
<?php if($isRegister):?><label>Confirm password<input name="confirm_password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></label><small>Use 8–72 characters. Your email must be unique. Customer accounts only.</small><?php endif;?>
<button class="btn"><?=$isRegister?'Create account':($isAdminLogin?'Admin sign in':'Sign in')?> →</button></form>
<?php if($isAdminLogin):?><p><a class="text-link" href="<?=e(url('login'))?>">← Back to customer login</a></p>
<?php elseif($isRegister):?><p>Already have an account? <a class="text-link" href="<?=e(url('login'))?>">Sign in</a></p>
<?php else:?><p>New to HIFIVE? <a class="text-link" href="<?=e(url('register'))?>">Create an account</a></p><p><a class="btn secondary" href="<?=e(url('adminlogin'))?>">Admin login →</a></p><p><a class="text-link" href="<?=e(url('catalog'))?>">Continue browsing as a guest</a></p><?php endif;?>
</div></section>
<?php elseif($page==='account'):require __DIR__.'/account-profile.php';?>
<?php else:http_response_code(404);?><section class="container empty-state"><p class="eyebrow">404 / A LITTLE DETOUR</p><h1>Let's find your way back.</h1><a class="btn" href="index.php">Back to HIFIVE →</a></section><?php endif;?>
