<?php
require_once __DIR__ . '/config.php';

// Minimal SMTP client (no libraries). Returns true on success, throws on failure.
function send_order_mail(string $subject, string $body, string $replyTo = ''): bool {
    if (SMTP_PASS === '') {                       // no SMTP password yet: try PHP's mail()
        return @mail(ORDER_TO, $subject, $body, "Content-Type: text/plain; charset=UTF-8");
    }
    $fp = @stream_socket_client(SMTP_HOST . ':' . SMTP_PORT, $errno, $err, 12);
    if (!$fp) throw new Exception("SMTP connect failed: $err");
    stream_set_timeout($fp, 12);
    $read = function () use ($fp) {
        $r = '';
        while (($l = fgets($fp, 515)) !== false) { $r .= $l; if (substr($l, 3, 1) === ' ') break; }
        return $r;
    };
    $cmd = function (?string $c, int $ok) use ($fp, $read) {
        if ($c !== null) fwrite($fp, $c . "\r\n");
        $r = $read();
        if ((int)substr($r, 0, 3) !== $ok) throw new Exception('SMTP: ' . trim($r));
    };
    $cmd(null, 220);
    $cmd('EHLO localhost', 250);
    $cmd('AUTH LOGIN', 334);
    $cmd(base64_encode(SMTP_USER), 334);
    $cmd(base64_encode(SMTP_PASS), 235);
    $cmd('MAIL FROM:<' . SMTP_USER . '>', 250);
    $cmd('RCPT TO:<' . ORDER_TO . '>', 250);
    $cmd('DATA', 354);
    $h  = "From: Haven's Kitchen Orders <" . SMTP_USER . ">\r\nTo: <" . ORDER_TO . ">\r\n";
    if (filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $h .= "Reply-To: <$replyTo>\r\n";
    $h .= 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\nMIME-Version: 1.0\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n";
    $cmd($h . "\r\n" . chunk_split(base64_encode($body)) . "\r\n.", 250);
    @fwrite($fp, "QUIT\r\n"); fclose($fp);
    return true;
}
