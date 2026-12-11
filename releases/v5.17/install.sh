#!/bin/sh
# ProtoRadio v5.17 - o servidor mostra HIBERNANDO (e nao OFFLINE) quando o repetidor e desativado pelo painel.
# Nao mexe no SvxLink, no radio, na rede nem no modo desativado: so acrescenta o aviso ao servidor.
set -eu
HERE="$(cd "$(dirname "$0")" && pwd)"
BK="/var/backups/repeater/update-5.17-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BK"; cp -p /etc/repeater/version "$BK/" 2>/dev/null || true
[ -x /usr/local/bin/repeater-txmode ] || sh "$HERE/v5.16/install.sh" || echo "Aviso: botao da v5.16 nao instalado."
install -m 755 "$HERE/repeater-status-report" /usr/local/bin/repeater-status-report
install -m 644 "$HERE/repeater-status-report.service" "$HERE/repeater-status-report.timer" /etc/systemd/system/
systemctl daemon-reload
systemctl enable repeater-status-report.timer
systemctl restart repeater-status-report.timer
echo 5.17 >/etc/repeater/version
/usr/local/bin/repeater-status-report || echo "Aviso: o servidor ainda nao aceitou; o timer tenta de novo a cada minuto."
