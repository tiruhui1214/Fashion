<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$destination=__DIR__.'/../auth.local.php';
if(is_file($destination)){echo "auth.local.php already exists and was left unchanged. Add missing email settings from auth.example.php without replacing existing Google settings.\n";exit;}
$source=file_get_contents(__DIR__.'/../auth.example.php');
$source=str_replace("'email_secret'=>getenv('HIFIVE_EMAIL_SECRET')?:''","'email_secret'=>getenv('HIFIVE_EMAIL_SECRET')?:'".bin2hex(random_bytes(32))."'",$source);
$file=fopen($destination,'x');
if(!$file){fwrite(STDERR,"Could not create private auth configuration.\n");exit(1);}
fwrite($file,$source);fclose($file);@chmod($destination,0600);
echo "Created private auth.local.php with a random email encryption key. Email and Google remain disabled until configured. No secrets are printed.\n";
