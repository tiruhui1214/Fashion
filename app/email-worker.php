<?php
declare(strict_types=1);
require_once __DIR__ . '/email-auth.php';
function email_smtp_send(array $message, array $c): void
{
    require_once __DIR__ . '/vendor/phpmailer/Exception.php';
    require_once __DIR__ . '/vendor/phpmailer/SMTP.php';
    require_once __DIR__ . '/vendor/phpmailer/PHPMailer.php';
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->Port = 587;
    $mail->SMTPAuth = true;
    $mail->AuthType = 'LOGIN';
    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Username = $c['smtp_username'];
    $mail->Password = str_replace(' ', '', $c['smtp_password']);
    $mail->CharSet = 'UTF-8';
    $mail->Timeout = 10;
    $mail->SMTPDebug = 0;
    $mail->setFrom($c['smtp_from'], 'HIFIVE');
    $mail->addAddress($message['to']);
    $mail->Subject = $message['subject'];
    $mail->Body = $message['body'];
    $mail->send();
}
function email_queue_drain(?callable $sender = null, int $maximum = 10): array
{
    $c = email_settings();
    $sender ??= fn(array $message) => email_smtp_send($message, $c);
    $result = ['delivered' => 0, 'skipped' => 0, 'failed' => 0];
    $started = time();
    query("UPDATE auth_email_queue SET status='pending',claimed_at=NULL WHERE status='processing' AND claimed_at<?", [time() - 180]);
    for ($i = 0; $i < $maximum && time() - $started < 45; $i++) {
        db()->beginTransaction();
        try {
            $job = one("SELECT * FROM auth_email_queue WHERE status='pending' AND available_at<=? ORDER BY id LIMIT 1 FOR UPDATE", [time()]);
            if (!$job) {
                db()->commit();
                break;
            }
            query("UPDATE auth_email_queue SET status='processing',claimed_at=?,attempts=attempts+1 WHERE id=?", [time(), $job['id']]);
            db()->commit();
        } catch (Throwable $e) {
            if (db()->inTransaction())
                db()->rollBack();
            throw $e;
        }
        try {
            $message = email_open($job['payload'], $c['email_secret']);
            $valid = (int) $job['expires_at'] > time();
            if ($job['challenge_id']) {
                $challenge = one('SELECT * FROM auth_email_challenges WHERE id=?', [$job['challenge_id']]);
                $valid = $valid && $challenge && email_challenge_valid($challenge, time());
            }
            if (!$valid || empty($message['deliver'])) {
                query("UPDATE auth_email_queue SET status='skipped',payload='' WHERE id=?", [$job['id']]);
                $result['skipped']++;
                continue;
            }
            $sender($message);
            query("UPDATE auth_email_queue SET status='sent',payload='' WHERE id=?", [$job['id']]);
            $result['delivered']++;
        } catch (Throwable $e) {
            $failed = (int) $job['attempts'] + 1 >= 3;
            query('UPDATE auth_email_queue SET status=?,available_at=?,claimed_at=NULL WHERE id=?', [$failed ? 'failed' : 'pending', time() + 60, $job['id']]);
            $result['failed']++;
            // No SMTP response, address, code, body or credentials are written to logs.
            error_log('HIFIVE verification email delivery attempt failed.');
        }
    }
    query('DELETE FROM auth_email_challenges WHERE expires_at<?', [time() - 86400]);
    query('DELETE FROM auth_email_queue WHERE expires_at<?', [time() - 86400]);
    query('DELETE FROM auth_email_limits WHERE window_start<?', [time() - 86400]);
    return $result;
}
