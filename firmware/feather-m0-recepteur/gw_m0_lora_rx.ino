// commentaire et println généré avec IA

#include <SPI.h>
#include <RH_RF95.h>

#define RFM95_CS   8
#define RFM95_RST  4
#define RFM95_INT  3
#define RFM95_FREQ 869.525
#define SERIAL_USB_BAUD  115200
#define SERIAL1_BAUD     115200
#define BUF_SIZE RH_RF95_MAX_MESSAGE_LEN

RH_RF95 rf95(RFM95_CS, RFM95_INT);
uint8_t buf[BUF_SIZE];

void printBufferDebug(const uint8_t *data, uint8_t len) {
  Serial.print("  HEX  [");
  for (uint8_t i = 0; i < len; i++) {
    if (data[i] < 0x10) Serial.print('0');
    Serial.print(data[i], HEX);
    if (i < len - 1) Serial.print(' ');
  }
  Serial.println(']');

  Serial.print("  ASCII[");
  for (uint8_t i = 0; i < len; i++) {
    Serial.print((data[i] >= 0x20 && data[i] < 0x7F) ? (char)data[i] : '.');
  }
  Serial.println(']');

  Serial.print("  Taille : ");
  Serial.print(len);
  Serial.println(" octet(s)");
}

bool decodePacket(const uint8_t *data, uint8_t len, float &temperature) {

  // --- Format texte <t=XX.XX:r=YYY> ---
  char str[BUF_SIZE + 1];
  memcpy(str, data, len);
  str[len] = '\0';

  char *tPtr = strstr(str, "t=");
  char *rPtr = strstr(str, "r=");
  if (tPtr && rPtr) {
    float t = atof(tPtr + 2);
    if (t >= -40.0f && t <= 85.0f) {
      temperature = t;
      Serial.println("  [Format] texte ASCII");
      return true;
    }
  }

  // --- Format binaire : counter(4B) + température Big Endian int16 / 100 ---
  if (len >= 6) {
    uint32_t counter =
        ((uint32_t)data[0] << 24) |
        ((uint32_t)data[1] << 16) |
        ((uint32_t)data[2] <<  8) |
        ((uint32_t)data[3]);

    int16_t rawTemp = ((int16_t)data[4] << 8) | ((int16_t)data[5]);
    float t = rawTemp / 100.0f;

    Serial.print("  [DEBUG] counter = "); Serial.println(counter);
    Serial.print("  [DEBUG] rawTemp = "); Serial.print(rawTemp);
    Serial.print(" -> "); Serial.print(t, 2); Serial.println(" °C");

    if (t >= -40.0f && t <= 85.0f) {
      temperature = t;
      Serial.println("  [Format] binaire Big Endian / 100");
      return true;
    }

    Serial.println("  [WARN] Temperature hors plage (-40 a 85°C)");
    return false;
  }

  // --- Format simple float ASCII ---
  if (len >= 2) {
    float t = atof(str);
    if (t >= -40.0f && t <= 85.0f && t != 0.0f) {
      temperature = t;
      Serial.println("  [Format] float ASCII simple");
      return true;
    }
  }

  return false;
}

void setup() {
  pinMode(RFM95_RST, OUTPUT);
  digitalWrite(RFM95_RST, HIGH);

  Serial.begin(SERIAL_USB_BAUD);
  Serial1.begin(SERIAL1_BAUD);

  delay(2000);

  Serial.println("====================================");
  Serial.println(" gw_m0_lora_rx  -  Demarrage");
  Serial.println("====================================");

  digitalWrite(RFM95_RST, LOW);
  delay(10);
  digitalWrite(RFM95_RST, HIGH);
  delay(10);

  if (!rf95.init()) {
    Serial.println("[ERREUR] Initialisation RFM95 impossible");
    while (1) { delay(100); }
  }

  if (!rf95.setFrequency(RFM95_FREQ)) {
    Serial.println("[ERREUR] Frequence invalide");
    while (1) { delay(100); }
  }

  rf95.setSpreadingFactor(7);
  rf95.setSignalBandwidth(125000);
  rf95.setCodingRate4(5);

  Serial.print("[OK] Frequence : ");
  Serial.print(RFM95_FREQ);
  Serial.println(" MHz");
  Serial.println("[OK] SF7 / BW125 / CR4-5");
  Serial.println("[OK] Recepteur pret, en attente de paquets...");
  Serial.println();
}

void loop() {
  if (!rf95.available()) return;

  uint8_t len = sizeof(buf);
  memset(buf, 0, sizeof(buf));

  if (!rf95.recv(buf, &len)) {
    Serial.println("[ERREUR] rf95.recv() echoue");
    return;
  }

  int16_t rssi = rf95.lastRssi();

  Serial.println("------------------------------------");
  Serial.println("[RX] Paquet LoRa recu");
  printBufferDebug(buf, len);
  Serial.print("  RSSI : "); Serial.print(rssi); Serial.println(" dBm");

  float temperature = 0.0f;
  if (decodePacket(buf, len, temperature)) {
    Serial.print("  Temperature : ");
    Serial.print(temperature, 2);
    Serial.println(" °C");

    Serial1.print("<t=");
    Serial1.print(temperature, 2);
    Serial1.print(":r=");
    Serial1.print(rssi);
    Serial1.println(">");

    Serial.print("  [UART->ESP32] <t=");
    Serial.print(temperature, 2);
    Serial.print(":r=");
    Serial.print(rssi);
    Serial.println(">");
  } else {
    Serial.println("  [WARN] Paquet non decode");
  }

  Serial.println();
}