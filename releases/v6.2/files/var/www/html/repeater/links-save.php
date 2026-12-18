<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_login('links.php');

$ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
function finish(bool $ok, string $message, int $code = 200): void {
    global $ajax;
    if ($ajax) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
    http_response_code($code);
    exit(htmlspecialchars($message));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: links.php');
    exit;
}

$auth = json_decode((string)@file_get_contents('/etc/repeater/web_auth.json'), true);
$password = (string)($_POST['confirm_pass'] ?? '');
if ($password === '' || !is_array($auth) || !password_verify($password, (string)($auth['pass'] ?? ''))) {
    if ($ajax) finish(false, 'Senha do painel incorreta. Nada foi salvo.');
    header('Location: links.php?erro=senha' . (($_POST['embedded'] ?? '') === '1' ? '&embed=1' : ''));
    exit;
}

$links = $_POST['links'] ?? null;
$embedded = ($_POST['embedded'] ?? '') === '1';
$returnTab = (string)($_POST['return_tab'] ?? 'link1');
if (!in_array($returnTab, ['link1', 'link2', 'link3'], true)) $returnTab = 'link1';
if (!is_array($links) || count($links) !== 3) {
    http_response_code(400);
    exit('Configuracao de links invalida.');
}

$boolean = static function (array $source, string $key): bool { return isset($source[$key]) && $source[$key] === '1'; };
$clean = static function ($value, int $limit): string { return substr(trim(str_replace(["\r", "\n"], '', (string)$value)), 0, $limit); };
$result = ['schema_version' => 1, 'links' => []];
foreach ($links as $index => $link) {
    $number = $index + 1;
    if (!is_array($link) || ($link['id'] ?? '') !== "link{$number}") {
        http_response_code(400); exit('Link invalido.');
    }
    $cos = $clean($link['cos_gpio'] ?? '', 3); $ptt = $clean($link['ptt_gpio'] ?? '', 3);
    if ((!$cos && $cos !== '') || (!$ptt && $ptt !== '') || !preg_match('/^$|^\d{3}$/', $cos) || !preg_match('/^$|^\d{3}$/', $ptt) || ($cos !== '' && $cos === $ptt)) {
        http_response_code(400); exit('GPIO invalido.');
    }
    $result['links'][] = [
        'id' => "link{$number}", 'enabled' => $boolean($link, 'enabled'),
        'name' => $clean($link['name'] ?? '', 32), 'frequency' => $clean($link['frequency'] ?? '', 24),
        'audio_device' => $clean($link['audio_device'] ?? '', 96), 'audio_card_id' => $clean($link['audio_card_id'] ?? '', 96),
        'audio_identity' => $clean($link['audio_identity'] ?? '', 160),
        'cos_gpio' => $cos, 'ptt_gpio' => $ptt,
        'input_gain' => max(0, min(100, (int)($link['input_gain'] ?? 50))),
        'output_volume' => max(0, min(100, (int)($link['output_volume'] ?? 50))),
        'tot_seconds' => max(10, min(600, (int)($link['tot_seconds'] ?? 100))),
        'link_to_links' => $boolean($link, 'link_to_links'),
        'link_to_network' => $boolean($link, 'link_to_network'),
        'cos_active_low' => $boolean($link, 'cos_active_low'),
    ];
}

$tmp = tempnam('/tmp', 'protoradio-links-');
file_put_contents($tmp, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$command = 'sudo /usr/local/bin/repeater-multilink-save ' . escapeshellarg($tmp) . ' 2>&1';
exec($command, $output, $code);
@unlink($tmp);
if ($code !== 0) finish(false, 'Nada foi salvo. ' . implode(' ', $output), 400);
exec('sudo /usr/local/bin/repeater-apply-multilink 2>&1', $applyOutput, $applyCode);
if ($applyCode !== 0) finish(false, 'Salvo, mas nao aplicado. ' . implode(' ', $applyOutput), 500);
exec('sudo systemctl restart svxlink 2>&1', $restartOutput, $restartCode);
if ($restartCode !== 0) finish(false, 'Links aplicados, mas o SvxLink nao reiniciou.', 500);
$on = array_keys(array_filter(array_column($result['links'], 'enabled')));
if ($ajax) finish(true, $on ? 'Salvo e aplicado. Links ativos: ' . implode(', ', array_map(static fn($i) => $i + 1, $on)) . '.' : 'Salvo. Nenhum Link ativo.');
header('Location: links.php?' . ($embedded ? 'embed=1&' : '') . 'tab=' . rawurlencode($returnTab) . '&ok=1');
exit;
