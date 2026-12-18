#!/bin/sh
# ProtoRadio v6.2 - modelo com Master + 3 Links. Pacote cumulativo: serve para quem esta na 5.9 ou depois.
# Junta: MultiLink, autocura, bip corrigido (5.8-5.11), vigia de rede (5.15), desativar (5.16) e HIBERNANDO (5.17).
# Nao ativa nenhum Link, nao reativa repetidor desativado, nao mexe em indicativo, servidor, Wi-Fi ou senhas.
set -eu
VERSION="6.2"
HERE="$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)"
F="$HERE/files"
WEB=/var/www/html/repeater
DROP=/etc/systemd/system/svxlink.service.d
BK="/var/backups/repeater/update-${VERSION}-$(date +%Y%m%d-%H%M%S)"

# ---- regra de sudo: valida antes de mudar qualquer coisa
RULES="$(mktemp)"
cat >"$RULES" <<'EOF'
www-data ALL=(root) NOPASSWD: /usr/local/bin/repeater-multilink-save
www-data ALL=(root) NOPASSWD: /usr/local/bin/repeater-multilink-hardware scan
www-data ALL=(root) NOPASSWD: /usr/local/bin/repeater-set-master-audio *
www-data ALL=(root) NOPASSWD: /usr/local/bin/repeater-apply-multilink
www-data ALL=(root) NOPASSWD: /usr/local/bin/repeater-txmode
www-data ALL=(root) NOPASSWD: /usr/local/bin/repeater-audio-test ""
www-data ALL=(root) NOPASSWD: /usr/local/bin/repeater-audio-test reset
www-data ALL=(root) NOPASSWD: /bin/systemctl restart svxlink
EOF
visudo -cf "$RULES" >/dev/null || { echo "Regra sudo invalida; nada foi alterado."; rm -f "$RULES"; exit 1; }

# ---- backup com o caminho completo (o botao de downgrade restaura daqui)
mkdir -p "$BK"
keep() { [ -e "$1" ] || return 0; mkdir -p "$BK$(dirname "$1")"; cp -a "$1" "$BK$1"; }
for f in /etc/repeater/version /etc/repeater/links.json /etc/repeater/config.json /etc/svxlink/svxlink.conf \
         /usr/share/svxlink/events.d/local/RepeaterLogic.tcl; do keep "$f"; done
for f in "$F"/usr/local/bin/*; do keep "/usr/local/bin/$(basename "$f")"; done
for f in "$F"/var/www/html/repeater/*; do keep "$WEB/$(basename "$f")"; done
echo "Backup em $BK"

# ---- arquivos
install -d -m 0755 /usr/local/bin "$WEB" "$DROP" /var/lib/repeater/netwatch /etc/NetworkManager/conf.d
for f in "$F"/usr/local/bin/*; do install -m 0755 "$f" "/usr/local/bin/$(basename "$f")"; done
for f in "$F"/var/www/html/repeater/*; do install -m 0644 -o www-data -g www-data "$f" "$WEB/$(basename "$f")"; done
for f in "$F"/etc/systemd/system/*; do install -m 0644 "$f" "/etc/systemd/system/$(basename "$f")"; done
install -m 0644 "$F/etc/svxdrop/60-repeater-txmode.conf" "$DROP/60-repeater-txmode.conf"
install -m 0644 "$F/etc/misc/99-repeater-wifi-powersave.conf" /etc/NetworkManager/conf.d/99-repeater-wifi-powersave.conf
install -m 0644 "$F/etc/misc/repeater-netwatch.logrotate" /etc/logrotate.d/repeater-netwatch
install -m 0440 -o root -g root "$RULES" /etc/sudoers.d/repeater-multilink; rm -f "$RULES"
touch /var/log/repeater-netwatch.log
cat >"$DROP/protoradio-master-audio.conf" <<'EOF'
[Unit]
After=systemd-udev-settle.service
Wants=systemd-udev-settle.service

[Service]
ExecStartPre=/usr/local/bin/repeater-resolve-master-audio
EOF
cat >"$DROP/protoradio-multilink.conf" <<'EOF'
[Service]
ExecStartPre=-/usr/local/bin/repeater-apply-multilink --boot
EOF
cat >/etc/logrotate.d/repeater-multilink <<'EOF'
/var/log/repeater-multilink.log {
  monthly
  rotate 3
  compress
  missingok
  notifempty
}
EOF

# ---- Links: cria se faltar e sugere os pinos da placa IF-3 onde estiver vazio. Nunca ativa.
[ -f /etc/repeater/links.json ] || install -m 0660 "$F/etc/repeater/links.json" /etc/repeater/links.json
python3 - <<'PY'
import json
p = '/etc/repeater/links.json'
d = json.load(open(p, encoding='utf-8'))
try:
    cooler = str(json.load(open('/etc/repeater/config.json', encoding='utf-8')).get('gpio_cooler', ''))
except (OSError, ValueError):
    cooler = ''
used = {'534', '535', cooler} | {str(l.get(k) or '') for l in d['links'] for k in ('cos_gpio', 'ptt_gpio')}
# So numa instalacao nova: se algum pino ja foi escolhido, respeita o que esta no painel.
fresh = not any(l.get(k) for l in d["links"] for k in ("cos_gpio", "ptt_gpio"))
# (COS, PTT): BCM 24/25, 27/12 e 16/26 - todos nascem em 0 V
for l, (cos, ptt) in zip(d['links'], (('536', '537'), ('539', '524'), ('528', '538'))):
    if fresh and not l.get('cos_gpio') and not l.get('ptt_gpio') and not {cos, ptt} & used:
        l['cos_gpio'], l['ptt_gpio'] = cos, ptt
    l.setdefault('link_to_links', False)
    l.setdefault('link_to_network', True)
    l.setdefault('cos_active_low', False)
    for old in ('master_to_link', 'link_to_master', 'forward_id', 'forward_time'):
        l.pop(old, None)
json.dump(d, open(p, 'w', encoding='utf-8'), indent=2, ensure_ascii=False)
PY
chown root:www-data /etc/repeater/links.json /etc/repeater/config.json
chmod 0660 /etc/repeater/links.json /etc/repeater/config.json
setfacl -m u:svxlink:r /etc/repeater/config.json 2>/dev/null || true

# ---- bip: amplitude e duracao estavam trocadas (5.8) e nivel em metade da escala (5.10)
python3 - <<'PY'
import re
from pathlib import Path
p = Path('/usr/share/svxlink/events.d/local/RepeaterLogic.tcl')
t = p.read_text(encoding='utf-8')
new = re.sub(r'playTone (\d+) (\d+) \$tone_level', r'playTone \1 500 \2', t)
if new != t:
    new = new.replace('    playTone 1200 500 120\n', '    playTone 1200 500 220\n', 1)
    p.write_text(new, encoding='utf-8')
    print('Bip corrigido.')
PY

# ---- proximas atualizacoes deste modelo vem do canal MultiLink
echo 'https://raw.githubusercontent.com/PU1DES-sketch/SVX-server-Atualiza-ao/main/releases/manifest-multilink.json' >/etc/repeater/update_manifest_url
echo "$VERSION" >/etc/repeater/version

systemctl daemon-reload
systemctl enable --now repeater-selfheal.timer repeater-netwatch.timer repeater-status-report.timer
# Com o repetidor desativado o SvxLink nao sobe; mesmo assim acha a placa e aplica o volume.
[ ! -f /etc/repeater/tx_disabled ] || /usr/local/bin/repeater-resolve-master-audio || true
systemctl restart svxlink || echo "Aviso: o SvxLink nao subiu; veja a placa USB do Master no painel."
/usr/local/bin/repeater-status-report || echo "Aviso: o servidor ainda nao aceitou o aviso; tenta de novo a cada minuto."
echo "Atualizacao $VERSION instalada. Links continuam desligados ate voce ativar no painel."
