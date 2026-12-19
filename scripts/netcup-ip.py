#!/usr/bin/env python3
"""
IP-Nachführung für uffni.app (Cron alle 5 Minuten).

Der Server steht am Heimanschluss mit wechselnder IPv4. www.uffni.app und community.rundumuffni.de zeigen per CNAME
auf DuckDNS (das die Fritz!Box nachführt), der Apex uffni.app kann aber kein CNAME sein und hat einen festen A-Eintrag
bei netcup. Dieses Skript vergleicht die öffentliche IP mit dem A-Eintrag auf dem netcup-Nameserver und ändert ihn
nur bei Abweichung über die netcup-CCP-DNS-API. Jede Änderung und jeder Fehler geht per Mail an den Admin
(run-setup.sh admin-hinweis), Fehler höchstens 1× je Tag.

Zugangsdaten: secrets/netcup.json {"kundennummer", "apikey", "apipasswort"} (CCP → Stammdaten → API).
Aufruf: scripts/netcup-ip.py [--probe [--test-ip 1.2.3.4]]
        (--probe = nur prüfen und anzeigen, nichts ändern, keine Mail; --test-ip spielt einen IP-Wechsel durch)
Nach dem Umzug auf den netcup-Server (feste IP) wird das Skript überflüssig → Cron-Zeile entfernen.
"""
import ipaddress
import json
import os
import subprocess
import sys
import urllib.request
from datetime import datetime

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SECRETS = os.path.join(ROOT, 'secrets', 'netcup.json')
ZUSTAND = os.path.join(ROOT, 'rss', 'netcup-ip.zustand')
API = 'https://ccp.netcup.net/run/webservice/servers/endpoint.php?JSON'
DOMAIN = 'uffni.app'
HOSTS = ['@']                     # nur der Apex; www läuft per CNAME über DuckDNS
NAMESERVER = 'root-dns.netcup.net'
IP_QUELLEN = ['https://api.ipify.org', 'https://ipv4.icanhazip.com', 'https://ipv4.wtfismyip.com/text']
UA = 'UffiApp-IP-Nachfuehrung/1.0'
PROBE = '--probe' in sys.argv
TEST_IP = sys.argv[sys.argv.index('--test-ip') + 1] if PROBE and '--test-ip' in sys.argv else None


def log(text):
    print(f'{datetime.now():%Y-%m-%d %H:%M:%S} {text}', flush=True)


def melden(betreff, text):
    log(f'MAIL: {betreff}')
    if PROBE:
        return
    try:
        subprocess.run([os.path.join(ROOT, 'scripts', 'run-setup.sh'), 'admin-hinweis', f'Uffni.App: {betreff}',
                        f'{text}\n\nZeit: {datetime.now():%d.%m.%Y %H:%M}\nProtokoll: ~/humhub-setup/rss/netcup-ip.log'],
                       cwd=ROOT, timeout=120, capture_output=True, check=True)
    except Exception as e:  # noqa: BLE001
        log(f'Mail konnte nicht verschickt werden: {e}')


def oeffentliche_ip():
    """IPv4 aus mehreren Quellen; nur verwenden, wenn mindestens zwei übereinstimmen."""
    gefunden = []
    for url in IP_QUELLEN:
        try:
            req = urllib.request.Request(url, headers={'User-Agent': UA})
            ip = urllib.request.urlopen(req, timeout=10).read().decode().strip()
            gefunden.append(str(ipaddress.IPv4Address(ip)))
        except Exception:  # noqa: BLE001
            continue
    for ip in gefunden:
        if gefunden.count(ip) >= 2:
            return ip
    raise RuntimeError(f'öffentliche IP nicht eindeutig: {gefunden or "keine Antwort"}')


def dns_a(host):
    name = DOMAIN if host == '@' else f'{host}.{DOMAIN}'
    out = subprocess.run(['dig', '+short', '+time=5', '+tries=2', 'A', name, f'@{NAMESERVER}'],
                         capture_output=True, text=True, timeout=30).stdout.split()
    return sorted(out)


def api(action, param):
    body = json.dumps({'action': action, 'param': param}).encode()
    req = urllib.request.Request(API, data=body, headers={'Content-Type': 'application/json', 'User-Agent': UA})
    antwort = json.loads(urllib.request.urlopen(req, timeout=30).read())
    if antwort.get('status') != 'success':
        raise RuntimeError(f'{action}: {antwort.get("statuscode")} {antwort.get("longmessage") or antwort.get("shortmessage")}')
    return antwort.get('responsedata')


def nachfuehren(ip):
    z = json.load(open(SECRETS))
    basis = {'customernumber': z['kundennummer'], 'apikey': z['apikey']}
    sitzung = api('login', {**basis, 'apipassword': z['apipasswort']})['apisessionid']
    basis['apisessionid'] = sitzung
    try:
        eintraege = api('infoDnsRecords', {**basis, 'domainname': DOMAIN})['dnsrecords']
        geaendert = []
        for e in eintraege:
            if e['type'] == 'A' and e['hostname'] in HOSTS and e['destination'] != ip:
                geaendert.append((e['hostname'], e['destination']))
                e['destination'] = ip
        if not geaendert:
            if PROBE:
                log(f'PROBE: Anmeldung ok, A-Eintrag bei netcup stimmt ({ip}), nichts zu tun')
            return []
        if PROBE:
            log(f'PROBE: würde ändern {geaendert} → {ip}')
            return geaendert
        api('updateDnsRecords', {**basis, 'domainname': DOMAIN,
                                 'dnsrecordset': {'dnsrecords': [e for e in eintraege
                                                                 if e['type'] == 'A' and e['hostname'] in HOSTS]}})
        return geaendert
    finally:
        try:
            api('logout', basis)
        except Exception:  # noqa: BLE001
            pass


def fehler_tag(neu=None):
    try:
        alt = open(ZUSTAND).read().strip()
    except OSError:
        alt = ''
    if neu is not None and not PROBE:
        with open(ZUSTAND, 'w') as f:
            f.write(neu)
    return alt


def main():
    heute = f'{datetime.now():%Y-%m-%d}'
    try:
        ip = TEST_IP or oeffentliche_ip()
        ist = {h: dns_a(h) for h in HOSTS}
        if all(v == [ip] for v in ist.values()) and not PROBE:
            if fehler_tag():
                fehler_tag('')
            return
        if PROBE:
            log(f'öffentliche IP {ip}, netcup-Nameserver {ist}')
        geaendert = nachfuehren(ip)
        if geaendert and not PROBE:
            alt = ', '.join(f'{h} {d}' for h, d in geaendert)
            log(f'GEÄNDERT: {alt} → {ip}')
            melden('IP-Adresse geändert', f'Die öffentliche IP hat sich geändert, der A-Eintrag von {DOMAIN} wurde '
                   f'bei netcup nachgeführt:\n{alt} → {ip}\n\nnetcup braucht etwa 7 Minuten, Resolver bis zu 5 Minuten '
                   f'(TTL 300), bis {DOMAIN} wieder überall erreichbar ist.')
        elif not geaendert and not PROBE:
            log(f'API-Eintrag stimmt schon ({ip}), Nameserver noch nicht aktuell: {ist}')
        fehler_tag('')
    except Exception as e:  # noqa: BLE001
        log(f'FEHLER: {e}')
        if fehler_tag() != heute:
            fehler_tag(heute)
            melden('IP-Nachführung gestört', f'Die IP-Nachführung für {DOMAIN} (scripts/netcup-ip.py) schlägt fehl:\n{e}\n\n'
                   f'Ändert sich in dieser Zeit die IP, ist {DOMAIN} nicht erreichbar (www/community laufen über DuckDNS weiter).')
        sys.exit(1)


if __name__ == '__main__':
    main()
