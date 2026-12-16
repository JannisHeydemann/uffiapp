#!/bin/bash
# Eignet sich dieser Rechner als Reserve-Server der Uffni.App? Liest nur, ändert und installiert nichts, verschickt nichts
# (Ausnahme: fragt api.ipify.org nach der eigenen öffentlichen IPv4-Adresse und misst einen Abruf bei GitHub).
#   bash reserve-pruefen.sh
ok()   { echo "  OK       $*"; }
warn() { echo "  PRÜFEN   $*"; }
nein() { echo "  FEHLT    $*"; }
echo "Uffni.App – Prüfung Reserve-Server, $(date '+%d.%m.%Y %H:%M')"

echo "System"
. /etc/os-release 2>/dev/null
echo "  ${PRETTY_NAME:-unbekannt}, Kernel $(uname -r), $(systemd-detect-virt 2>/dev/null || true)"
[ "$(uname -m)" = x86_64 ] && ok "Prozessor x86_64, $(nproc) Kerne" || nein "Prozessor $(uname -m): die App läuft auf x86_64"
[ "$(nproc)" -ge 2 ] || warn "nur $(nproc) Kern"
ram=$(awk '/MemTotal/{print int($2/1024)}' /proc/meminfo); frei=$(awk '/MemAvailable/{print int($2/1024)}' /proc/meminfo)
if [ "$frei" -ge 3500 ]; then ok "Arbeitsspeicher $ram MB, verfügbar $frei MB"
elif [ "$frei" -ge 2500 ]; then warn "Arbeitsspeicher $ram MB, verfügbar $frei MB: knapp (gut wären 3500 MB frei)"
else nein "Arbeitsspeicher $ram MB, verfügbar nur $frei MB (mindestens 2500 MB)"; fi

echo "Festplatte"
platz=$(df -Pm "$HOME" | awk 'NR==2{print int($4/1024)}')
[ "$platz" -ge 60 ] && ok "$platz GB frei" || warn "nur $platz GB frei (gut wären 60 GB)"
quelle=$(findmnt -no SOURCE -T "$HOME" | sed 's/\[.*//')
if lsblk -sno TYPE "$quelle" 2>/dev/null | grep -q crypt; then ok "verschlüsselt (LUKS)"
else warn "keine Verschlüsselung erkannt (in einer virtuellen Maschine: auf dem Host nachsehen)"; fi

echo "Programme"
if command -v docker >/dev/null; then
  ok "$(docker --version)"
  docker compose version >/dev/null 2>&1 && ok "Docker Compose $(docker compose version --short 2>/dev/null)" || nein "Docker Compose"
else warn "Docker ist nicht installiert (wird eingerichtet)"; fi
for p in 80 443; do
  ss -Hltn "sport = :$p" 2>/dev/null | grep -q . && warn "Port $p ist schon belegt – was läuft dort?" || ok "Port $p frei"
done

echo "Internetanschluss"
ip4=$(curl -4 -s --max-time 10 https://api.ipify.org)
if [ -n "$ip4" ]; then
  ok "öffentliche IPv4-Adresse nach außen: $ip4"
  echo "           Bitte im Router vergleichen (FRITZ!Box: Internet > Online-Monitor)."
  echo "           Steht dort dieselbe Adresse: gut. Steht dort eine andere, 100.64–100.127.… oder „DS-Lite“: bitte melden."
else nein "keine Verbindung über IPv4"; fi
echo "  Upload bitte selbst messen, z. B. auf breitbandmessung.de (gut wären 20 Mbit/s oder mehr)."
