<?php
require_once __DIR__ . '/auth.php';
require_login('txmode.php');

function txmode(string $cmd): array {
    $out = shell_exec('sudo /usr/local/bin/repeater-txmode ' . escapeshellarg($cmd) . ' 2>&1');
    $data = json_decode(trim((string)$out), true);
    return is_array($data) ? $data : ['ok' => false, 'raw' => (string)$out];
}

$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'disable' || $action === 'enable') {
        $result = txmode($action);
        if (!empty($result['ok'])) {
            $message = $action === 'disable'
                ? 'Repetidor desativado. O TX esta bloqueado.'
                : 'Repetidor reativado. O SvxLink esta subindo.';
        } else {
            $message = 'Falha: ' . ($result['raw'] ?? 'sem resposta');
        }
    }
}
$st = txmode('status');
$disabled = !empty($st['disabled']);
?>
<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Desativar repetidor</title>
<style>
body{font-family:Arial,sans-serif;background:#111827;color:#e5e7eb;margin:0;padding:22px}
a{color:#7dd3fc}.box{max-width:720px;background:#1f2937;border:1px solid #374151;border-radius:8px;padding:18px}
button,.btn{display:inline-block;border:0;border-radius:7px;padding:11px 15px;font-weight:700;text-decoration:none;cursor:pointer;color:#fff}
.red{background:#dc2626}.green{background:#16a34a}.btn.secondary{background:#374151}
.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px}.muted{color:#9ca3af}
.state{padding:12px;border-radius:7px;margin:14px 0;font-weight:700}
.state.off{background:#7f1d1d;color:#fecaca}.state.on{background:#14532d;color:#bbf7d0}
.msg{color:#facc15}
</style>
</head>
<body>
<div class="box">
<p><a href="index.php">Voltar</a></p>
<h1>Desativar repetidor (TX)</h1>
<?php if ($message): ?><p class="msg"><?php echo htmlspecialchars($message); ?></p><?php endif; ?>
<?php if ($disabled): ?>
  <div class="state off">REPETIDOR DESATIVADO desde <?php echo htmlspecialchars($st['since'] ?? ''); ?></div>
  <p class="muted">Nada transmite: nem repeticao, nem ID, nem hora certa. O Raspberry, o Wi-Fi, o painel e o acesso tecnico continuam funcionando.
  A trava continua valendo depois de reboot ou falta de energia. Enquanto estiver desativado, os comandos DTMF tambem nao funcionam.</p>
  <form method="post" onsubmit="return confirm('Reativar o repetidor? Ele volta a transmitir.');">
    <input type="hidden" name="action" value="enable">
    <div class="actions"><button type="submit" class="green">Reativar repetidor</button><a class="btn secondary" href="index.php">Cancelar</a></div>
  </form>
<?php else: ?>
  <div class="state on">REPETIDOR ATIVO<?php echo !empty($st['svxlink_active']) ? '' : ' (SvxLink parado no momento)'; ?></div>
  <p class="muted">Use quando o repetidor estiver com defeito e transmitindo sem parar. O SvxLink para e o PTT e o cooler sao soltos.
  Ele so volta a transmitir quando alguem clicar em Reativar aqui no painel. O Raspberry, o Wi-Fi, o painel e o acesso tecnico continuam funcionando.</p>
  <form method="post" onsubmit="return confirm('Desativar o repetidor? Ele para de transmitir ate ser reativado pelo painel.');">
    <input type="hidden" name="action" value="disable">
    <div class="actions"><button type="submit" class="red">Desativar repetidor</button><a class="btn secondary" href="index.php">Cancelar</a></div>
  </form>
<?php endif; ?>
</div>
</body>
</html>
