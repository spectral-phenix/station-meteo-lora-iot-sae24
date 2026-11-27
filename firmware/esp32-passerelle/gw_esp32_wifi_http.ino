# include <WiFi.h>
# include <HTTPClient.h>

const char* ssid     = "<SSID de la borne>";   // retirés avant publication
const char* password = "<clé Wi-Fi>";

IPAddress local_IP(192,168,1,203);
IPAddress gateway(192,168,1,254);
IPAddress subnet(255,255,255,0);
IPAddress primaryDNS(8,8,8,8);
IPAddress secondaryDNS(1,1,1,1);

HardwareSerial FeatherSerial(2);
const int RXD2 = 16;
const int TXD2 = 17;

String buffer = "";
int paquetCount = 0;

void printSeparator() {
  Serial.println("------------------------------------");
}

bool parseTrame(String trame, float &temp, int &rssi) {
  trame.trim();
  if (!trame.startsWith("<") || !trame.endsWith(">")) return false;
  int tPos = trame.indexOf("t=");
  int rPos = trame.indexOf(":r=");
  if (tPos == -1 || rPos == -1) return false;
  String tempStr = trame.substring(tPos + 2, rPos);
  String rssiStr = trame.substring(rPos + 3, trame.length() - 1);
  temp = tempStr.toFloat();
  rssi = rssiStr.toInt();
  return true;
}

void connectWiFi() {
  WiFi.mode(WIFI_STA);
  if (!WiFi.config(local_IP, gateway, subnet, primaryDNS, secondaryDNS)) {
    Serial.println("[ERREUR] Config IP statique impossible");
  }
  WiFi.begin(ssid, password);
  Serial.print("[WIFI] Connexion à ");
  Serial.print(ssid);
  Serial.print(" ");
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }
  Serial.println();
  Serial.print("[WIFI] Connecté — IP : ");
  Serial.println(WiFi.localIP());
  Serial.print("[WIFI] Gateway  : ");
  Serial.println(WiFi.gatewayIP());
  Serial.print("[WIFI] RSSI     : ");
  Serial.print(WiFi.RSSI());
  Serial.println(" dBm");
}

void sendToRPI(float temp, int rssi) {
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("[HTTP] Erreur — WiFi non connecté");
    return;
  }

  HTTPClient http;
  String url = "http://192.168.1.103/measures.php?temperature="
                + String(temp, 2) + "&rssi=" + String(rssi);

  Serial.print("[HTTP] GET → ");
  Serial.println(url);

  http.begin(url);
  int code = http.GET();

  if (code > 0) {
    Serial.print("[HTTP] Réponse : ");
    Serial.print(code);
    Serial.print(" — ");
    Serial.println(http.getString());
  } else {
    Serial.print("[HTTP] Erreur : ");
    Serial.println(http.errorToString(code));
  }

  http.end();
}

void setup() {
  Serial.begin(115200);
  FeatherSerial.begin(115200, SERIAL_8N1, RXD2, TXD2);
  delay(1000);

  Serial.println("====================================");
  Serial.println("  ESP32 — Gateway SAÉ 2.04 IOM");
  Serial.println("====================================");

  connectWiFi();

  Serial.println("[UART] En attente de trames du Feather M0...");
  printSeparator();
}

void loop() {
  while (FeatherSerial.available()) {
    char c = FeatherSerial.read();

    if (c == '\n' || c == '\r') {
      if (buffer.length() > 0) {
        float temp;
        int rssi;
        paquetCount++;

        printSeparator();
        Serial.print("[RX #");
        Serial.print(paquetCount);
        Serial.print("] Trame brute : ");
        Serial.println(buffer);

        if (parseTrame(buffer, temp, rssi)) {
          Serial.print("[PARSE] Température : ");
          Serial.print(temp, 2);
          Serial.println(" °C");
          Serial.print("[PARSE] RSSI LoRa   : ");
          Serial.print(rssi);
          Serial.println(" dBm");

          // Avertissement si valeurs suspectes
          if (temp < -40 || temp > 85) {
            Serial.println("[WARN]  Température hors plage (-40/85°C) !");
          }
          if (rssi < -120 || rssi > 0) {
            Serial.println("[WARN]  RSSI hors plage (-120/0 dBm) !");
          }

          sendToRPI(temp, rssi);

        } else {
          Serial.println("[ERREUR] Trame invalide — parsing échoué");
        }

        buffer = "";
      }
    } else {
      buffer += c;
      if (buffer.length() > 100) buffer = "";
    }
  }
}