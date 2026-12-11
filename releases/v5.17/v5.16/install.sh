#!/bin/sh
# ProtoRadio v5.16 - modo repetidor desativado (TX bloqueado) pelo painel.
# Nao reinicia o SvxLink, o Wi-Fi, a rede nem o Raspberry. Nao desativa nada sozinho.
set -eu
VERSION="5.16"
HERE="$(cd "$(dirname "$0")" && pwd)"
WEB=/var/www/html/repeater
BK="/var/backups/repeater/update-${VERSION}-$(date +%Y%m%d-%H%M%S)"

mkdir -p "$BK"
for f in "$WEB/index.php" "$WEB/txmode.php" /usr/local/bin/repeater-selfheal /usr/local/bin/repeater-txmode \
         /etc/systemd/system/svxlink.service.d/60-repeater-txmode.conf /etc/sudoers.d/repeater-txmode /etc/repeater/version; do
  [ -e "$f" ] && cp -p "$f" "$BK/" || true
done
echo "Backup em $BK"

# sudo para o painel: valida antes de instalar
cp "$HERE/repeater-txmode.sudoers" /tmp/repeater-txmode.sudoers
chmod 440 /tmp/repeater-txmode.sudoers
if visudo -cf /tmp/repeater-txmode.sudoers >/dev/null; then
  install -m 440 -o root -g root /tmp/repeater-txmode.sudoers /etc/sudoers.d/repeater-txmode
else
  echo "Regra sudo invalida; abortado sem alterar nada."
  rm -f /tmp/repeater-txmode.sudoers
  exit 1
fi
rm -f /tmp/repeater-txmode.sudoers

install -m 755 "$HERE/repeater-txmode" /usr/local/bin/repeater-txmode
mkdir -p /etc/systemd/system/svxlink.service.d
install -m 644 "$HERE/60-repeater-txmode.conf" /etc/systemd/system/svxlink.service.d/60-repeater-txmode.conf
install -m 644 -o www-data -g www-data "$HERE/txmode.php" "$WEB/txmode.php"
python3 "$HERE/patch.py" "$WEB/index.php" /usr/local/bin/repeater-selfheal
chown www-data:www-data "$WEB/index.php" 2>/dev/null || true

systemctl daemon-reload
printf '%s\n' "$VERSION" >/etc/repeater/version
echo "Pronto. Botao DESATIVAR REPETIDOR em Configuracoes > Manutencao (ou txmode.php)."
/usr/local/bin/repeater-txmode status
