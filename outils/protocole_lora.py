"""Décodage des trames LoRa de la station, et vérification d'authenticité.

Deux formats envoyés par le capteur (Feather M0 + sonde DS18B20) :

  Simple (869,525 MHz), 6 octets :
      compteur  uint32 big-endian   (4 octets)
      température int16 big-endian, en centièmes de °C   (2 octets)

  Avancé (868,000 MHz), 10 octets : les 6 octets ci-dessus, suivis de
      hmac      4 premiers octets d'un HMAC-SHA256
  Le compteur est l'heure Unix (epoch) de l'émetteur.

Piège d'endianness : sur la trame, le compteur est écrit en big-endian, mais
l'émetteur calcule le HMAC sur la variable en mémoire du microcontrôleur
(SAMD21, little-endian). Pour vérifier, il faut donc réordonner le compteur
en little-endian avant de recalculer le HMAC.

Utilisation en ligne de commande :
    python3 protocole_lora.py "00 00 00 2E 09 72"
    python3 protocole_lora.py "<10 octets>" --cle 00112233445566778899AABBCCDDEEFF
"""
import argparse
import hashlib
import hmac
import struct
from dataclasses import dataclass

TEMP_MIN, TEMP_MAX = -40.0, 85.0   # plage de mesure de la sonde DS18B20
TAILLE_HMAC = 4


@dataclass
class Mesure:
    compteur: int
    temperature: float


class TrameInvalide(ValueError):
    pass


def decoder(trame: bytes) -> Mesure:
    """Décode les 6 premiers octets (commun aux deux formats)."""
    if len(trame) < 6:
        raise TrameInvalide(f"trame trop courte ({len(trame)} octets)")
    compteur, brut = struct.unpack(">Ih", trame[:6])       # > = big-endian
    temperature = brut / 100
    if not TEMP_MIN <= temperature <= TEMP_MAX:
        raise TrameInvalide(f"température impossible pour la sonde : {temperature:.2f} °C")
    return Mesure(compteur, temperature)


def calculer_hmac(cle: bytes, compteur: int, charge: bytes) -> bytes:
    """HMAC tel que calculé par l'émetteur : compteur en little-endian (mémoire du M0)."""
    donnees = struct.pack("<I", compteur) + charge
    return hmac.new(cle, donnees, hashlib.sha256).digest()[:TAILLE_HMAC]


def encoder(compteur: int, temperature: float, cle: bytes | None = None) -> bytes:
    """Construit une trame (utile pour les tests et pour simuler un capteur)."""
    charge = struct.pack(">h", int(temperature * 100))
    trame = struct.pack(">I", compteur) + charge
    if cle is not None:
        trame += calculer_hmac(cle, compteur, charge)
    return trame


class Verificateur:
    """Vérifie les trames du format avancé : authenticité puis anti-rejeu."""

    def __init__(self, cle: bytes):
        self.cle = cle
        self.dernier_compteur = -1

    def verifier(self, trame: bytes) -> Mesure:
        if len(trame) != 6 + TAILLE_HMAC:
            raise TrameInvalide(f"format avancé attendu (10 octets), reçu {len(trame)}")
        mesure = decoder(trame)
        attendu = calculer_hmac(self.cle, mesure.compteur, trame[4:6])
        # compare_digest : comparaison en temps constant (pas d'indice par le temps de réponse)
        if not hmac.compare_digest(attendu, trame[6:]):
            raise TrameInvalide("HMAC invalide : trame modifiée ou émise sans la clé")
        if mesure.compteur <= self.dernier_compteur:
            raise TrameInvalide(f"rejeu : compteur {mesure.compteur} déjà vu ou plus ancien")
        self.dernier_compteur = mesure.compteur
        return mesure


def _hex(texte: str) -> bytes:
    return bytes.fromhex(texte.replace(" ", "").replace(":", ""))


if __name__ == "__main__":
    p = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    p.add_argument("trame", help='octets en hexadécimal, ex. "00 00 00 2E 09 72"')
    p.add_argument("--cle", help="clé HMAC en hexadécimal (format avancé)")
    a = p.parse_args()
    trame = _hex(a.trame)
    try:
        m = Verificateur(_hex(a.cle)).verifier(trame) if a.cle else decoder(trame)
        print(f"compteur = {m.compteur}  température = {m.temperature:.2f} °C")
    except TrameInvalide as e:
        print(f"REJETÉE : {e}")
