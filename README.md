# Station météo connectée : LoRa → ESP32 → Raspberry Pi, et sécurisation de la chaîne (SAÉ 2.04)

> Chaîne IoT complète qui remonte la température d'un capteur distant jusqu'à un tableau de bord web :
> radio **LoRa**, liaison **série**, **Wi-Fi**, API **PHP** et base **PostgreSQL** sur un Raspberry Pi configuré sans écran.
> Puis analyse des failles qui permettraient de **falsifier les relevés**, et corrections.

![Arduino](https://img.shields.io/badge/Arduino-C%2B%2B-00878F?logo=arduino&logoColor=white)
![ESP32](https://img.shields.io/badge/ESP32-Wi--Fi-E7352C?logo=espressif&logoColor=white)
![LoRa](https://img.shields.io/badge/LoRa-869%2C525%20MHz-1F6FEB)
![Raspberry Pi](https://img.shields.io/badge/Raspberry%20Pi-cloud--init-C51A4A?logo=raspberrypi&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-17-4169E1?logo=postgresql&logoColor=white)
![Tests](https://img.shields.io/badge/tests-26%2F26-2ea44f)

**Contexte :** projet de 1ʳᵉ année de BUT Réseaux & Télécommunications (IUT Nord Franche-Comté, juin 2026), réalisé en trinôme en deux jours dans le cadre de la SAÉ 2.04 *« Projet intégratif — Internet des objets »*. Une SAÉ est un projet en situation professionnelle, découpé en jalons. Équipe : Antonin C., Emirkan Ö., Elvin T. (groupe 3).

**Scénario :** notre société fictive, *Air T.*, est mandatée par Météo-France après la manipulation d'un capteur de température à Roissy-Charles-de-Gaulle par des parieurs. Mission : reproduire une chaîne de mesure similaire à celle du client, en trouver les faiblesses et proposer des solutions.

![Tableau de bord des relevés](docs/images/dashboard-releves.png)
*Tableau de bord sur le Raspberry Pi : 50 dernières mesures reçues du capteur par LoRa, avec la qualité du signal (RSSI).*

*English summary at the [end of this page](#english-summary).*

---

## Sommaire

- [Architecture](#architecture)
- [Le trajet d'une mesure](#le-trajet-dune-mesure)
- [Raspberry Pi sans écran (cloud-init)](#raspberry-pi-sans-écran-cloud-init)
- [API et interface web](#api-et-interface-web)
- [Preuves de fonctionnement](#preuves-de-fonctionnement)
- [Sécurité : peut-on falsifier les relevés ?](#sécurité--peut-on-falsifier-les-relevés-)
- [Tests](#tests)
- [Relecture : ce qui a été modifié pour la publication](#relecture--ce-qui-a-été-modifié-pour-la-publication)
- [Installation](#installation)
- [Organisation](#organisation)
- [Structure du dépôt](#structure-du-dépôt)
- [English summary](#english-summary)

---

## Architecture

```mermaid
flowchart LR
    subgraph TERRAIN["Sur le terrain (fourni par les enseignants)"]
        CAP["Sonde DS18B20"] -- "OneWire" --> TX["Feather M0<br/>émetteur LoRa"]
    end
    subgraph GW["Passerelle (notre montage)"]
        RX["Feather M0<br/>récepteur LoRa"] -- "UART 115 200 bauds<br/>&lt;t=24.18:r=-95&gt;" --> ESP["ESP32<br/>192.168.1.203"]
    end
    subgraph RPI["Raspberry Pi 192.168.1.103"]
        WEB["Apache 2 + PHP<br/>measures.php<br/>get_temperature.php"] -- "SQL" --> DB[("PostgreSQL<br/>table measures")]
    end
    TX -. "LoRa 869,525 MHz<br/>6 octets" .-> RX
    ESP -- "Wi-Fi · HTTP GET" --> WEB
    PC["PC admin 192.168.1.3<br/>navigateur · SSH"] -- "Wi-Fi" --> WEB
```

| Équipement | Adresse | Rôle |
|---|---|---|
| Borne Linksys WRT54GL | 192.168.1.254 | point d'accès Wi-Fi et passerelle, partagé entre groupes |
| PC | 192.168.1.3 | administration (SSH), navigateur |
| Raspberry Pi `rt3` | 192.168.1.103 | serveur web + base de données, sous Raspberry Pi OS Lite |
| ESP32 | 192.168.1.203 | passerelle série → Wi-Fi |

| ![Schéma matériel](docs/images/schema-materiel.jpg) | ![Schéma logiciel](docs/images/schema-logiciel.jpg) |
|:---:|:---:|
| *Schéma matériel du jalon 1* | *Schéma logiciel : rôle de chaque programme* |

---

## Le trajet d'une mesure

**1. Radio LoRa → Feather M0 récepteur** ([`gw_m0_lora_rx.ino`](firmware/feather-m0-recepteur/gw_m0_lora_rx.ino))

L'émetteur envoie 6 octets sur 869,525 MHz, sous-bande où l'ARCEP autorise 10 % de temps d'émission. Par respect de la réglementation, les étudiants ne font **que de la réception**.

| Octets | 0 – 3 | 4 – 5 |
|---|---|---|
| Contenu | compteur (`uint32`) | température × 100 (`int16`, signé) |
| Exemple reçu | `00 00 00 2E` → 46 | `09 72` → 2418 → **24,18 °C** |

Les deux champs sont en **big-endian** (octet de poids fort en premier). Lu à l'envers, `09 72` donnerait 291,93 °C : c'était l'un des pièges du sujet. Le récepteur relève aussi le **RSSI**, la puissance du signal reçu en dBm, et refuse toute valeur hors de la plage de la sonde (−40 à 85 °C).

**2. Série → ESP32** ([`gw_esp32_wifi_http.ino`](firmware/esp32-passerelle/gw_esp32_wifi_http.ino))

Le M0 transmet une ligne texte par l'UART : `<t=24.18:r=-95>`. Les chevrons délimitent la trame, et l'ESP32 vérifie le format avant de l'exploiter. Câblage croisé : TX du M0 → RX2 (GPIO 16) de l'ESP32, RX ← TX2 (GPIO 17), masses communes.

**3. Wi-Fi → Raspberry Pi**

L'ESP32, en IP fixe, appelle l'API au format imposé par le sujet (les scripts de validation des enseignants l'attendent à la lettre) :

```
GET http://192.168.1.103/measures.php?temperature=24.18&rssi=-95
```

**4. Base de données → tableau de bord**

[`measures.php`](web/measures.php) contrôle puis insère la mesure dans PostgreSQL. [`get_temperature.php?n=24`](web/get_temperature.php) renvoie les *n* dernières en JSON (20 par défaut), et [`dashboard.php`](web/dashboard.php) les affiche avec Chart.js.

---

## Raspberry Pi sans écran (cloud-init)

Le Pi tourne sous **Raspberry Pi OS Lite** : pas d'interface graphique, donc moins de paquets et moins de surface d'attaque. Il est configuré **sans écran ni clavier** grâce à cloud-init. Les fichiers déposés sur la partition de démarrage de la carte microSD s'appliquent au premier boot :

- [`user-data`](raspberry/cloud-init/user-data) : nom d'hôte `rt3`, utilisateur, fuseau horaire, SSH activé, bus matériels (SPI, I²C, série, OneWire) ;
- [`network-config`](raspberry/cloud-init/network-config) : Wi-Fi en IP fixe 192.168.1.103/24 (format Netplan).

Ensuite, tout se fait en **SSH** : installation d'Apache 2, PHP et PostgreSQL ([état des services](raspberry/statut-services.txt), jalon 3).

| ![Connexion SSH au Raspberry Pi](docs/images/raspberry-ssh.png) | ![Le Pi joint Internet](docs/images/raspberry-acces-internet.png) |
|:---:|:---:|
| *Connexion SSH depuis le PC de la salle* | *Le Pi joint Internet par la borne (ping 8.8.8.8)* |

---

## API et interface web

| Page | Rôle |
|---|---|
| `measures.php?temperature=…&rssi=…` | écriture d'une mesure (ESP32 uniquement, valeurs contrôlées) |
| `get_temperature.php[?n=…]` | les *n* dernières mesures en JSON, 20 par défaut, 500 au maximum |
| `dashboard.php` | tableau de bord : moyenne, min, max, RSSI moyen, courbe, tableau |
| `login.php` → `admin.php` | panneau d'administration : statistiques, purge des mesures, gestion des comptes |

Base : [`database/schema.sql`](database/schema.sql), avec deux tables, `measures` et `users` (mots de passe hachés en **bcrypt**).

| ![Connexion administrateur](docs/images/admin-connexion.png) | ![Panneau d'administration](docs/images/admin-panneau.png) |
|:---:|:---:|
| *Connexion : `password_verify()` sur une empreinte bcrypt, rôle vérifié* | *Administration (capture refaite avec des données de démonstration)* |

---

## Preuves de fonctionnement

| ![Moniteur série du Feather M0](docs/images/feather-m0-moniteur-serie.png) | ![Moniteur série de l'ESP32](docs/images/esp32-moniteur-serie.png) |
|:---:|:---:|
| *Feather M0 : trames LoRa reçues. Les trames aberrantes (−310,73 °C) sont rejetées, la valide (24,18 °C) est transmise à l'ESP32* | *ESP32 : trame série décodée, requête HTTP envoyée, réponse 200* |

| ![Capture tcpdump sur le Raspberry Pi](docs/images/tcpdump-requete-esp32.png) | ![Flux HTTP dans Wireshark](docs/images/wireshark-flux-http.png) |
|:---:|:---:|
| *`tcpdump -i wlan0 port 80` sur le Pi : la requête de l'ESP32 arrive* | *Wireshark : la requête et la réponse sont **lisibles en clair** sur le Wi-Fi* |

La dernière capture est aussi une preuve de faiblesse : n'importe quel appareil connecté à la borne peut lire, puis rejouer, ces requêtes.

---

## Sécurité : peut-on falsifier les relevés ?

C'est la question du client. Elle se pose à chaque maillon de la chaîne.

### Failles trouvées et corrigées pendant la SAÉ

Les premières versions sont conservées dans [`web/versions-initiales/`](web/versions-initiales) pour comparaison. Les tests [S6](#tests), [V1](#tests) et [V2](#tests) démontrent ces failles et leur correction.

| Faille de la version initiale | Démonstration | Correction |
|---|---|---|
| **Injection SQL** dans `get_temperature.php` : `n` collé tel quel dans la requête | `?n=1;INSERT INTO measures(temperature,rssi) VALUES(-40,-60)` **écrit une fausse mesure en passant par la page de lecture** | `intval()` + requête préparée `pg_query_params()` |
| `measures.php` accepte n'importe quel client et n'importe quelle valeur | 999 °C enregistré depuis n'importe quel PC | liste blanche d'IP, User-Agent attendu, plages plausibles (température, RSSI) |

### Faiblesses qui restent, et contre-mesures

| Maillon | Faiblesse | Ce qu'un attaquant peut faire | Contre-mesure |
|---|---|---|---|
| Capteur | accès physique | chauffer ou refroidir la sonde : **c'est l'attaque de Roissy**, et aucun chiffrement ne la détecte | détection d'anomalies : variation maximale par minute, comparaison avec des stations voisines ; boîtier scellé |
| LoRa | trames ni signées ni chiffrées (format simple) | émettre ses propres trames avec une fausse température | **HMAC** + compteur anti-rejeu : implémenté dans [`protocole_lora.py`](outils/protocole_lora.py), voir ci-dessous |
| Wi-Fi + HTTP | HTTP en clair, clé Wi-Fi partagée entre groupes | lire les requêtes (voir la capture Wireshark) et les rejouer | HTTPS, ou signature HMAC de chaque requête avec un horodatage |
| `measures.php` | IP et User-Agent ne sont pas des preuves d'identité | n'importe quel client imite le User-Agent (test L1) ; l'IP s'usurpe sur le même réseau | jeton secret ou signature HMAC partagée avec l'ESP32 |
| Plage 15 – 30 °C | adaptée à la démonstration en salle | refuserait de vraies températures d'hiver ou d'été à Roissy | plage configurable (fait) + contrôle de variation |
| Panneau admin | pas de jeton CSRF ni de limite de tentatives de connexion | une page piégée visitée par un admin connecté peut vider la table | jeton CSRF, cookies `HttpOnly`/`SameSite`, blocage après N échecs |
| Raspberry Pi | mot de passe `rt3` imposé par le sujet, `sudo` sans mot de passe | — | clés SSH uniquement, mot de passe fort, `sudo` avec mot de passe, pare-feu |

### Authentifier les trames LoRa

Le sujet prévoyait un **format avancé** (868 MHz) : les 6 octets habituels, suivis de 4 octets de **HMAC-SHA256** calculés avec une clé secrète partagée, le compteur étant l'heure Unix de l'émetteur. Notre récepteur ne gérait que le format simple. [`outils/protocole_lora.py`](outils/protocole_lora.py) implémente la vérification complète, testée dans [`tests/test_protocole_lora.py`](tests/test_protocole_lora.py) :

- **authenticité** : une trame modifiée, ou forgée sans la clé, est rejetée ;
- **anti-rejeu** : une trame valide réémise plus tard est rejetée, car son compteur n'avance pas ;
- **endianness** : l'émetteur calcule le HMAC sur le compteur tel qu'il est stocké dans sa mémoire (little-endian, processeur ARM), alors que la trame le transporte en big-endian. Le vérificateur doit donc remettre le compteur en little-endian, sinon toutes les vraies trames seraient refusées.

```bash
python3 outils/protocole_lora.py "00 00 00 2E 09 72"   # compteur = 46  température = 24.18 °C
python3 outils/protocole_lora.py "00 00 00 10 86 9F"   # REJETÉE : température impossible (-310.73 °C)
```

Avec seulement 4 octets de HMAC, un attaquant a une chance sur 4 milliards de deviner une signature valide par trame. C'est suffisant ici, car le débit LoRa limite le nombre d'essais.

---

## Tests

**API** ([`tests/test_api.py`](tests/test_api.py)) : 15 tests contre le serveur PHP + PostgreSQL. Le dernier argument, facultatif, pointe vers les versions initiales pour démontrer leurs failles.

```bash
python3 tests/test_api.py http://127.0.0.1:8010 http://127.0.0.1:8011
```

| N° | Test | Attendu | Résultat |
|---|---|---|:---:|
| C1 | Insertion au format du sujet `?temperature=23.5&rssi=-67` | 200 | ✅ |
| C2 | `?n=3` : les 3 dernières, la plus récente d'abord | ordre correct | ✅ |
| C3 | Sans `n` : 20 mesures par défaut | 20 lignes | ✅ |
| C4 | Champs `temperature`, `rssi`, `created_at` | présents | ✅ |
| S1 | Température hors plage (999 °C) | refus 400 | ✅ |
| S2 | RSSI impossible (+20 dBm) | refus 400 | ✅ |
| S3 | Paramètre manquant | refus 400 | ✅ |
| S4 | Valeur non numérique | refus 400 | ✅ |
| S5 | Client qui n'est pas l'ESP32 | refus 403 | ✅ |
| S6 | Injection SQL dans `n` | ignorée | ✅ |
| S7 | `n` négatif | ramené à 1 | ✅ |
| S8 | `n` = 100 000 | plafonné à 500 | ✅ |
| L1 | **Limite** : faux client imitant le User-Agent | accepté → documenté | ✅ |
| V1 | Version initiale : n'importe qui écrit 999 °C | faille confirmée | ✅ |
| V2 | Version initiale : l'injection SQL écrit une fausse mesure | faille confirmée | ✅ |

**Protocole LoRa** ([`tests/test_protocole_lora.py`](tests/test_protocole_lora.py)) : 11 tests, dont 2 sur des trames réellement reçues pendant la SAÉ.

```bash
python3 -m unittest tests/test_protocole_lora.py -v
```

Dernière exécution : 27 novembre 2026, PHP 8.3 et PostgreSQL 16 — **26/26 tests réussis**.

---

## Relecture : ce qui a été modifié pour la publication

| Modification | Raison |
|---|---|
| Identifiants de la base dans `web/config.php` (non versionné) et `db.php`, au lieu d'être écrits en dur dans 5 pages | une seule configuration à changer, aucun secret dans le dépôt |
| `get_temperature.php` : `n` borné entre 1 et 500, erreur SQL gérée | avec `n` négatif, la version rendue plantait (erreur 500) ; un `n` énorme chargeait toute la table |
| `measures.php` : valeurs non numériques refusées explicitement, plages et IP autorisées configurables | message d'erreur clair, et plages adaptables hors de la salle de TP |
| Schéma SQL reconstitué ([`schema.sql`](database/schema.sql)) et script de création du premier admin ([`creer_admin.php`](outils/creer_admin.php)) | absents du rendu : impossible de réinstaller le projet sans eux |
| Clé Wi-Fi de la salle et empreinte du mot de passe retirées | ne pas publier de secrets, même de TP |
| Ajout de `protocole_lora.py`, `simulateur_esp32.py` et des tests | vérification du format avancé, démonstration sans matériel, preuves |

Le code des microcontrôleurs est publié tel que rendu, à l'exception des identifiants Wi-Fi.

---

## Installation

Sur le Raspberry Pi, ou sur n'importe quel Debian ou Ubuntu :

```bash
sudo apt install apache2 php libapache2-mod-php php-pgsql postgresql
sudo -u postgres psql -c "CREATE USER rt3 WITH PASSWORD 'mot-de-passe-fort';" -c "CREATE DATABASE rt3 OWNER rt3;"
psql -h localhost -U rt3 -d rt3 -f database/schema.sql

sudo cp web/*.php /var/www/html/
sudo cp web/config.example.php /var/www/html/config.php     # puis l'adapter
php outils/creer_admin.php elvin                            # premier compte admin
```

Sans le matériel LoRa : `python3 outils/simulateur_esp32.py http://192.168.1.103` envoie des mesures comme le ferait l'ESP32. L'IP du PC qui lance le script doit figurer dans `ALLOWED_IPS`.

Microcontrôleurs : Arduino IDE avec les cartes *Adafruit SAMD* (Feather M0) et *esp32*, plus la bibliothèque *RadioHead*.

---

## Organisation

Deux jours, cinq jalons, organisation par tableau Trello. Chaque carte correspond à un module : Raspberry Pi, ESP32, Feather M0 et site web, avec checklist, échéance et responsable. Le document complet est dans [`docs/organisation-trello.pdf`](docs/organisation-trello.pdf).

| Jalon | Rendu |
|---|---|
| 1 | carte mentale, organisation, schémas matériel et logiciel |
| 2 | fichiers cloud-init |
| 3 | état des services Apache 2 et PostgreSQL |
| 4 | captures validant chaque flux (moniteurs série, tcpdump, Wireshark) |
| 5 | projet complet |

---

## Structure du dépôt

```
├── firmware/
│   ├── feather-m0-recepteur/   réception LoRa, décodage big-endian, envoi série
│   └── esp32-passerelle/       réception série, Wi-Fi, requête HTTP
├── raspberry/
│   ├── cloud-init/             user-data, network-config (configuration headless)
│   └── statut-services.txt     Apache 2 et PostgreSQL actifs (jalon 3)
├── web/                        API PHP, tableau de bord, administration
│   └── versions-initiales/     versions vulnérables, conservées pour l'analyse
├── database/schema.sql
├── outils/                     protocole_lora.py, simulateur_esp32.py, creer_admin.php
├── tests/                      test_api.py, test_protocole_lora.py
└── docs/                       captures, schémas, organisation Trello
```

---

## English summary

**Connected weather station and security review**, built in two days by a team of three during the first year of a networking & telecommunications degree (BUT R&T, France). Scenario: a client whose airport temperature sensor was tampered with by gamblers asks for a similar chain to be rebuilt and hardened.

- **Data path**: DS18B20 probe → Feather M0 (LoRa, 869.525 MHz, 6-byte big-endian frame) → Feather M0 receiver → UART `<t=24.18:r=-95>` → ESP32 → Wi-Fi HTTP GET → Raspberry Pi (Apache, PHP 8.4, PostgreSQL 17) → JSON API, Chart.js dashboard and admin panel (bcrypt accounts).
- **Headless Raspberry Pi OS Lite** provisioned with cloud-init, administered over SSH.
- **Security**: an SQL injection in the read endpoint that could *write* forged temperatures, plus an unauthenticated write endpoint, were found and fixed. The remaining weaknesses are documented with countermeasures: physical tampering, unsigned LoRa frames, cleartext HTTP, spoofable User-Agent/IP checks, no CSRF protection.
- **LoRa frame authentication**: a Python reference implementation of the HMAC-SHA256 + anti-replay frame format, including the little-endian/big-endian pitfall of the transmitter.
- **26 automated tests** (API compliance, security and protocol), all passing.
