<?php
require_once __DIR__ . '/auth.php';
require_login('audiotest.php');

$result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $arg = ($_POST['action'] ?? '') === 'reset' ? ' reset' : '';
    $raw = trim((string)shell_exec('sudo /usr/local/bin/repeater-audio-test' . $arg . ' 2>&1'));
    $result = json_decode($raw, true);
    if (!is_array($result)) $result = ['ok' => false, 'message' => 'Sem resposta do teste: ' . $raw];
}
$mixer = json_decode((string)@file_get_contents(__DIR__ . '/audio-master.json'), true);
$off = file_exists('/etc/repeater/tx_disabled');
?>
<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Testar audio do TX</title>
<style>
body{font-family:Arial,sans-serif;background:#111827;color:#e5e7eb;margin:0;padding:22px}
a{color:#7dd3fc}.box{max-width:720px;background:#1f2937;border:1px solid #374151;border-radius:8px;padding:18px}
button{border:0;border-radius:7px;padding:11px 15px;font-weight:700;cursor:pointer;color:#fff;background:#2563eb}
button.warn{background:#b45309}.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px}.muted{color:#9ca3af}
.state{padding:12px;border-radius:7px;margin:14px 0;font-weight:700}.ok{background:#14532d;color:#bbf7d0}.bad{background:#7f1d1d;color:#fecaca}
pre{background:#0b1220;padding:10px;overflow:auto;font-size:12px}
</style>
</head>
<body><div class="box">
<p><a href="index.php">Voltar</a></p>
<h1>Testar audio do TX</h1>
<?php if ($result): ?><div class="state <?php echo !empty($result['ok']) ? 'ok' : 'bad'; ?>"><?php echo htmlspecialchars($result['message'] . ' ' . implode('; ', $result['steps'] ?? [])); ?></div><?php endif; ?>
<p>Liga o PTT do Master e toca 3 bips de 1 kHz (uns 3 segundos). Ouca no fone da placa USB ou em um radio na saida.</p>
<p class="muted"><?php echo $off ? 'O repetidor esta DESATIVADO e continua assim depois do teste.' : 'O repetidor sai do ar durante o teste e volta sozinho.'; ?></p>
<form method="post" onsubmit="return confirm('O radio vai TRANSMITIR por uns 3 segundos. Continuar?');"><div class="actions">
<button type="submit" name="action" value="tone">Tocar tom de teste</button>
<button type="submit" name="action" value="reset" class="warn">Religar a placa USB e tocar</button>
</div></form>
<?php if (is_array($mixer)): ?><h3>Nivel real da placa</h3><p class="muted"><?php echo htmlspecialchars(($mixer['time'] ?? '') . ' - volume do painel ' . ($mixer['spk_vol'] ?? '?') . '%, ganho ' . ($mixer['mic_gain'] ?? '?') . '%'); ?></p><pre><?php echo htmlspecialchars((string)($mixer['mixer'] ?? '')); ?></pre><?php endif; ?>
</div></body></html>
