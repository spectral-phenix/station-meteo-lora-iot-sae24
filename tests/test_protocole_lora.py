"""Tests du décodage LoRa, sur des trames réellement reçues pendant la SAÉ.

    python3 -m unittest tests/test_protocole_lora.py -v
"""
import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent / "outils"))
from protocole_lora import TrameInvalide, Verificateur, decoder, encoder  # noqa: E402

CLE_TEST = bytes(range(16))


class Decodage(unittest.TestCase):
    def test_trame_reelle_valide(self):
        # moniteur série du Feather M0 : HEX [00 00 00 2E 09 72] → 24,18 °C
        m = decoder(bytes.fromhex("0000002E0972"))
        self.assertEqual(m.compteur, 46)
        self.assertAlmostEqual(m.temperature, 24.18)

    def test_trame_reelle_aberrante_rejetee(self):
        # moniteur série : HEX [00 00 00 10 86 9F] → −310,73 °C, sous le zéro absolu
        with self.assertRaises(TrameInvalide):
            decoder(bytes.fromhex("00000010869F"))

    def test_big_endian(self):
        # 0x0972 = 2418 en big-endian ; lu en little-endian (0x7209) on obtiendrait 291,93 °C
        self.assertAlmostEqual(decoder(bytes.fromhex("000000010972")).temperature, 24.18)

    def test_temperature_negative(self):
        self.assertAlmostEqual(decoder(encoder(1, -5.5)).temperature, -5.5)

    def test_trame_trop_courte(self):
        with self.assertRaises(TrameInvalide):
            decoder(b"\x00\x01\x02")


class Authenticite(unittest.TestCase):
    def test_trame_signee_acceptee(self):
        v = Verificateur(CLE_TEST)
        self.assertAlmostEqual(v.verifier(encoder(1780557000, 21.37, CLE_TEST)).temperature, 21.37)

    def test_temperature_falsifiee_rejetee(self):
        # un attaquant intercepte une trame et remplace 21,37 °C par 30,00 °C
        trame = bytearray(encoder(1780557000, 21.37, CLE_TEST))
        trame[4:6] = (3000).to_bytes(2, "big")
        with self.assertRaises(TrameInvalide):
            Verificateur(CLE_TEST).verifier(bytes(trame))

    def test_trame_forgee_sans_la_cle_rejetee(self):
        with self.assertRaises(TrameInvalide):
            Verificateur(CLE_TEST).verifier(encoder(1780557000, 21.37, b"mauvaise cle"))

    def test_rejeu_rejete(self):
        v = Verificateur(CLE_TEST)
        trame = encoder(1780557000, 21.37, CLE_TEST)
        v.verifier(trame)
        with self.assertRaises(TrameInvalide):
            v.verifier(trame)     # la même trame réémise plus tard

    def test_compteur_croissant_accepte(self):
        v = Verificateur(CLE_TEST)
        v.verifier(encoder(1780557000, 21.0, CLE_TEST))
        self.assertAlmostEqual(v.verifier(encoder(1780557060, 21.5, CLE_TEST)).temperature, 21.5)

    def test_hmac_calcule_en_little_endian(self):
        # Si on calculait le HMAC sur le compteur big-endian (comme sur la trame),
        # une trame authentique de l'émetteur serait refusée.
        import hashlib, hmac, struct
        compteur, charge = 1780557000, struct.pack(">h", 2137)
        faux = hmac.new(CLE_TEST, struct.pack(">I", compteur) + charge, hashlib.sha256).digest()[:4]
        trame = struct.pack(">I", compteur) + charge + faux
        with self.assertRaises(TrameInvalide):
            Verificateur(CLE_TEST).verifier(trame)


if __name__ == "__main__":
    unittest.main()
