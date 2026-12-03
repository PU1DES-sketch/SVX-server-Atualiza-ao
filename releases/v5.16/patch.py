#!/usr/bin/env python3
"""ProtoRadio v5.16: botao no painel e autocura respeitando o repetidor desativado."""
import sys
from pathlib import Path

INDEX = Path(sys.argv[1] if len(sys.argv) > 1 else "/var/www/html/repeater/index.php")
SELFHEAL = Path(sys.argv[2] if len(sys.argv) > 2 else "/usr/local/bin/repeater-selfheal")

BUTTON = (
    "                                        <button type=\"button\" class=\"btn-update btn-danger\" "
    "onclick=\"window.location.href='txmode.php'\"<?php echo $readonly ? ' disabled' : ''; ?>>"
    "<?php echo file_exists('/etc/repeater/tx_disabled') ? 'REPETIDOR DESATIVADO - REATIVAR' : 'DESATIVAR REPETIDOR'; ?>"
    "</button>\n"
)

ok = True

text = INDEX.read_text(encoding="utf-8")
if "txmode.php" in text:
    print("painel: botao ja existe")
else:
    lines = text.splitlines(keepends=True)
    idx = [i for i, l in enumerate(lines) if "href='shutdown.php'" in l and "<button" in l]
    if len(idx) == 1:
        lines.insert(idx[0], BUTTON)
        INDEX.write_text("".join(lines), encoding="utf-8")
        print("painel: botao DESATIVAR REPETIDOR adicionado")
    else:
        print("painel: botao DESLIGAR nao encontrado; use o endereco txmode.php")
        ok = False

old = "    if not active('svxlink'):\n"
new = "    if not active('svxlink') and not Path('/etc/repeater/tx_disabled').exists():\n"
src = SELFHEAL.read_text(encoding="utf-8")
if new in src:
    print("autocura: ja respeita o repetidor desativado")
elif src.count(old) == 1:
    SELFHEAL.write_text(src.replace(old, new), encoding="utf-8")
    print("autocura: passa a respeitar o repetidor desativado")
else:
    print("autocura: trecho nao encontrado; a trava do systemd continua impedindo o SvxLink de subir")

sys.exit(0 if ok else 0)
