"""Tests de l'API PHP du Raspberry Pi : conformité au sujet et sécurité.

Prérequis : base créée avec database/schema.sql, puis
    cd web && ALLOWED_IPS=127.0.0.1 DB_PASS=... php -S 127.0.0.1:8010
    (le test se présente comme l'ESP32 : même IP autorisée, même User-Agent)

Usage :
    python3 tests/test_api.py http://127.0.0.1:8010
    python3 tests/test_api.py http://127.0.0.1:8010 http://127.0.0.1:8011
        └ 2e adresse facultative : les versions initiales (web/versions-initiales/,
          renommées measures.php et get_temperature.php) pour démontrer leurs failles.
"""
import json
import sys
import urllib.error
import urllib.parse
import urllib.request

UA_ESP32 = "ESP32HTTPClient"
resultats = []


def get(base, chemin, ua=UA_ESP32):
    req = urllib.request.Request(base + chemin, headers={"User-Agent": ua})
    try:
        with urllib.request.urlopen(req, timeout=5) as r:
            return r.status, r.read().decode()
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode()


def mesurer(base, t, r, ua=UA_ESP32):
    return get(base, f"/measures.php?temperature={t}&rssi={r}", ua)


def lire(base, n=None):
    code, corps = get(base, "/get_temperature.php" + (f"?n={n}" if n is not None else ""))
    return code, (json.loads(corps) if code == 200 else corps)


def test(num, desc, attendu, ok):
    resultats.append((num, desc, attendu, ok))


def main():
    api = sys.argv[1].rstrip("/") if len(sys.argv) > 1 else "http://127.0.0.1:8010"
    v1 = sys.argv[2].rstrip("/") if len(sys.argv) > 2 else None

    # --- Conformité au format imposé par le sujet -----------------------------
    code, corps = mesurer(api, 23.5, -67)
    test("C1", "Insertion au format du sujet : ?temperature=23.5&rssi=-67", "200",
         code == 200 and json.loads(corps).get("ok"))
    for t in (21.1, 21.2, 21.3, 21.4, 21.5):
        mesurer(api, t, -80)
    code, d = lire(api, 3)
    test("C2", "Lecture ?n=3 : les 3 dernières, la plus récente d'abord", "21.5, 21.4, 21.3",
         code == 200 and [float(x["temperature"]) for x in d] == [21.5, 21.4, 21.3])
    for i in range(20):
        mesurer(api, 20 + i / 10, -90)
    code, d = lire(api)
    test("C3", "Lecture sans n : 20 mesures par défaut", "20 lignes", code == 200 and len(d) == 20)
    test("C4", "Chaque ligne contient temperature, rssi, created_at", "3 champs",
         code == 200 and all(set(x) == {"temperature", "rssi", "created_at"} for x in d))

    # --- Contrôles d'écriture (measures.php) ---------------------------------
    test("S1", "Température hors plage (999 °C)", "refus 400", mesurer(api, 999, -70)[0] == 400)
    test("S2", "RSSI impossible (+20 dBm)", "refus 400", mesurer(api, 22, 20)[0] == 400)
    test("S3", "Paramètre manquant", "refus 400", get(api, "/measures.php?temperature=22")[0] == 400)
    test("S4", "Valeur non numérique (?temperature=abc)", "refus 400", mesurer(api, "abc", -70)[0] == 400)
    test("S5", "Client qui n'est pas l'ESP32 (User-Agent curl)", "refus 403",
         mesurer(api, 22, -70, ua="curl/8.5.0")[0] == 403)

    # --- Lecture (get_temperature.php) ---------------------------------------
    avant = len(lire(api, 500)[1])
    injection = urllib.parse.quote("1;INSERT INTO measures(temperature,rssi) VALUES(-40,-60)")
    code, d = lire(api, injection)
    apres = len(lire(api, 500)[1])
    test("S6", "Injection SQL dans n (insertion d'une fausse mesure)", "ignorée, 1 ligne lue",
         code == 200 and len(d) == 1 and apres == avant)
    code, d = lire(api, -5)
    test("S7", "n négatif", "pas d'erreur, n ramené à 1", code == 200 and len(d) == 1)
    code, d = lire(api, 100000)
    test("S8", "n démesuré (100 000)", "plafonné à 500", code == 200 and len(d) <= 500)

    # --- Limite connue, testée pour être documentée --------------------------
    code, _ = mesurer(api, 22.22, -70, ua=UA_ESP32)
    test("L1", "LIMITE : un client qui imite le User-Agent de l'ESP32 depuis une IP autorisée",
         "accepté (le User-Agent n'authentifie pas)", code == 200)

    # --- Démonstration sur les versions initiales ----------------------------
    if v1:
        code, _ = get(v1, "/measures.php?temperature=999&rssi=5", ua="curl/8.5.0")
        test("V1", "Version initiale : n'importe qui écrit 999 °C", "accepté (faille)", code == 200)
        avant = len(lire(v1, 500)[1])
        lire(v1, injection)
        apres = len(lire(v1, 500)[1])
        test("V2", "Version initiale : l'injection SQL dans n écrit une fausse mesure",
             "1 ligne ajoutée (faille)", apres == avant + 1)

    print(f"{'N°':<4} {'Résultat':<8} {'Test':<78} Attendu")
    for num, desc, att, ok in resultats:
        print(f"{num:<4} {'OK' if ok else 'ÉCHEC':<8} {desc:<78} {att}")
    echecs = sum(not r[3] for r in resultats)
    print(f"\n{len(resultats) - echecs}/{len(resultats)} tests réussis")
    sys.exit(1 if echecs else 0)


if __name__ == "__main__":
    main()
