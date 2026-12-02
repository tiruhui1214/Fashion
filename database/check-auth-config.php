<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
ini_set('display_errors','0');error_reporting(0);
$failed=false;
function report_check(string $label,bool $pass): void {global $failed;echo ($pass?'PASS':'FAIL').' '.$label.PHP_EOL;if(!$pass)$failed=true;}
try{
    require __DIR__.'/../app/bootstrap.php';session_write_close();
    report_check('private auth.local.php exists',is_file(ROOT.'/auth.local.php'));
    $c=google_config();
    report_check('email_enabled',!empty($c['email_enabled']));
    report_check('email_secret is at least 32 characters',is_string($c['email_secret']??null)&&strlen($c['email_secret'])>=32);
    report_check('smtp_username is a valid email',is_string($c['smtp_username']??null)&&(bool)filter_var($c['smtp_username'],FILTER_VALIDATE_EMAIL));
    report_check('smtp_password is configured',is_string($c['smtp_password']??null)&&trim($c['smtp_password'])!=='');
    report_check('smtp_from is a valid email',is_string($c['smtp_from']??null)&&(bool)filter_var($c['smtp_from'],FILTER_VALIDATE_EMAIL));
    report_check('smtp_from matches smtp_username',is_string($c['smtp_username']??null)&&is_string($c['smtp_from']??null)&&strcasecmp($c['smtp_username'],$c['smtp_from'])===0);
    foreach(['HIFIVE_EMAIL_ENABLED','HIFIVE_EMAIL_SECRET','HIFIVE_SMTP_USERNAME','HIFIVE_SMTP_PASSWORD','HIFIVE_SMTP_FROM'] as $name){$value=getenv($name);if($value!==false&&$value!=='')echo 'INFO environment variable may override file fallback: '.$name.PHP_EOL;}
    foreach(['auth_security','auth_email_challenges','auth_email_limits','auth_email_queue'] as $table){try{query('SELECT * FROM '.$table.' LIMIT 0');report_check('website database can read '.$table,true);}catch(Throwable $e){report_check('website database can read '.$table,false);}}
    report_check('OpenSSL extension',extension_loaded('openssl'));
    report_check('PHPMailer files',is_file(__DIR__.'/../app/vendor/phpmailer/PHPMailer.php')&&is_file(__DIR__.'/../app/vendor/phpmailer/SMTP.php'));
}catch(Throwable $e){echo 'FAIL configuration could not be loaded. Check PHP syntax and file readability; no private values were printed.'.PHP_EOL;$failed=true;}
echo "This is a read-only configuration check; no SMTP connection, email or database write was attempted.\n";
exit($failed?1:0);
