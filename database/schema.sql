-- Base de la station (PostgreSQL) — à exécuter en tant que propriétaire de la base :
--   sudo -u postgres psql -c "CREATE USER rt3 WITH PASSWORD '...';" -c "CREATE DATABASE rt3 OWNER rt3;"
--   psql -h localhost -U rt3 -d rt3 -f database/schema.sql

-- Une ligne par mesure reçue de la passerelle ESP32
CREATE TABLE IF NOT EXISTS measures (
    id          SERIAL PRIMARY KEY,
    temperature REAL        NOT NULL,              -- °C
    rssi        INTEGER     NOT NULL,              -- dBm, puissance du signal LoRa reçu
    created_at  TIMESTAMP   NOT NULL DEFAULT now() -- horodatage à la réception
);
CREATE INDEX IF NOT EXISTS measures_created_at_idx ON measures (created_at DESC);

-- Comptes du panneau d'administration (mots de passe hachés en bcrypt)
CREATE TABLE IF NOT EXISTS users (
    id            SERIAL PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(20)  NOT NULL DEFAULT 'admin',
    created_at    TIMESTAMP    NOT NULL DEFAULT now()
);
