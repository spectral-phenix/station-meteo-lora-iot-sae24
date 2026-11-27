"""Simule la passerelle ESP32 : envoie une mesure toutes les N secondes au Raspberry Pi.

Permet de tester l'API et le tableau de bord sans le matériel LoRa.
    python3 outils/simulateur_esp32.py http://192.168.1.103 --intervalle 5
Le Raspberry doit autoriser l'IP de la machine qui lance le script (ALLOWED_IPS).
"""
import argparse
import math
import random
import time
import urllib.request

p = argparse.ArgumentParser(description=__doc__.splitlines()[0])
p.add_argument("url", help="adresse du Raspberry Pi, ex. http://192.168.1.103")
p.add_argument("--intervalle", type=float, default=5, help="secondes entre deux mesures")
p.add_argument("--nombre", type=int, default=0, help="nombre de mesures (0 = sans fin)")
a = p.parse_args()

i = 0
while a.nombre == 0 or i < a.nombre:
    temperature = round(24 + 0.3 * math.sin(i / 6) + random.uniform(-0.05, 0.05), 2)
    rssi = random.randint(-105, -85)
    req = urllib.request.Request(f"{a.url.rstrip('/')}/measures.php?temperature={temperature}&rssi={rssi}",
                                 headers={"User-Agent": "ESP32HTTPClient"})
    try:
        with urllib.request.urlopen(req, timeout=5) as r:
            print(f"{temperature:6.2f} °C  {rssi} dBm  → {r.status} {r.read().decode()}")
    except Exception as e:
        print(f"{temperature:6.2f} °C  {rssi} dBm  → erreur : {e}")
    i += 1
    time.sleep(a.intervalle)
