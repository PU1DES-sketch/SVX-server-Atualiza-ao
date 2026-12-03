#!/bin/sh
# ProtoRadio v5.15 - vigia de rede local, Wi-Fi sem economia de energia,
# fechamento da janela de SSH tecnico vencida.
# Nao reinicia o SvxLink, o Wi-Fi, a rede nem o Raspberry.
set -eu
VERSION="5.15"
HERE="$(cd "$(dirname "$0")" && pwd)"
BK="/var/backups/repeater/update-${VERSION}-$(date +%Y%m%d-%H%M%S)"

mkdir -p "$BK"
for f in /usr/local/bin/repeater-netwatch \
         /etc/systemd/system/repeater-netwatch.service \
         /etc/systemd/system/repeater-netwatch.timer \
         /etc/NetworkManager/conf.d/99-repeater-wifi-powersave.conf \
         /etc/logrotate.d/repeater-netwatch \
         /etc/repeater/version; do
  [ -e "$f" ] && cp -p "$f" "$BK/" || true
done
echo "Backup em $BK"

install -m 755 "$HERE/repeater-netwatch" /usr/local/bin/repeater-netwatch
install -m 644 "$HERE/repeater-netwatch.service" /etc/systemd/system/repeater-netwatch.service
install -m 644 "$HERE/repeater-netwatch.timer" /etc/systemd/system/repeater-netwatch.timer
mkdir -p /etc/NetworkManager/conf.d
install -m 644 "$HERE/99-repeater-wifi-powersave.conf" /etc/NetworkManager/conf.d/99-repeater-wifi-powersave.conf
install -m 644 "$HERE/repeater-netwatch.logrotate" /etc/logrotate.d/repeater-netwatch
mkdir -p /var/lib/repeater/netwatch
touch /var/log/repeater-netwatch.log

systemctl daemon-reload
systemctl enable --now repeater-netwatch.timer

printf '%s\n' "$VERSION" >/etc/repeater/version
echo "Vigia de rede instalado. Economia de energia do Wi-Fi sai no proximo boot ou reconexao."
echo "Log: /var/log/repeater-netwatch.log"
