<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_login('index.php?page=apply');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php?page=apply'); exit; }
$auth = json_decode((string)@file_get_contents('/etc/repeater/web_auth.json'), true);
$password = (string)($_POST['confirm_pass'] ?? '');
if ($password === '' || !is_array($auth) || !password_verify($password, (string)($auth['pass'] ?? ''))) {
    header('Location: index.php?page=apply&master_error=senha'); exit;
}
$identity = trim((string)($_POST['master_audio_identity'] ?? ''));
$label = trim(str_replace(["\r", "\n"], '', (string)($_POST['master_audio_label'] ?? '')));
$payload = tempnam('/tmp', 'protoradio-master-audio-');
file_put_contents($payload, json_encode(['identity' => $identity, 'label' => $label], JSON_UNESCAPED_UNICODE));
exec('sudo /usr/local/bin/repeater-set-master-audio ' . escapeshellarg($payload) . ' 2>&1', $output, $code);
@unlink($payload);
if ($code !== 0) { header('Location: index.php?page=apply&master_error=apply'); exit; }
exec('sudo systemctl restart svxlink 2>&1', $restartOutput, $restartCode);
if ($restartCode !== 0) { header('Location: index.php?page=apply&master_error=restart'); exit; }
header('Location: index.php?page=apply&master_ok=1');
