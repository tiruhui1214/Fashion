<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
session_write_close();
require_once __DIR__.'/../app/email-worker.php';
try{echo json_encode(email_queue_drain(),JSON_THROW_ON_ERROR).PHP_EOL;}catch(Throwable $e){fwrite(STDERR,"HIFIVE mail worker could not run. Check private auth settings, migration and SMTP connectivity.\n");exit(1);}
