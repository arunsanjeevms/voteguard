#include <WiFi.h>
#include <HTTPClient.h>
#include <SPI.h>
#include <MFRC522.h>

// -------------------- CONFIG --------------------
const char *WIFI_SSID = "BOOVARAGAVAN";
const char *WIFI_PASSWORD = "12345678990";

// Point this to your project API endpoint.
const char *API_SCAN_URL = "http://10.151.71.104/VoteGuard/api.php?action=scan";
const char *DEVICE_ID = "ESP32_GATE_01";
const byte DATA_BLOCK = 4;

#define SS_PIN 5
#define RST_PIN 22

MFRC522 mfrc522(SS_PIN, RST_PIN);

unsigned long lastHeartbeatMs = 0;
unsigned long lastWriteWaitMsgMs = 0;
bool writeMode = false;
String pendingWriteText = "";

bool ensureReaderReady()
{
  byte version = mfrc522.PCD_ReadRegister(MFRC522::VersionReg);
  if (version == 0x00 || version == 0xFF)
  {
    Serial.println("RC522 not responding, reinitializing...");
    mfrc522.PCD_Init();
    delay(50);
    version = mfrc522.PCD_ReadRegister(MFRC522::VersionReg);
  }

  if (version == 0x00 || version == 0xFF)
  {
    Serial.println("RC522 init failed. Check 3.3V and wiring.");
    return false;
  }

  return true;
}

bool waitForCard()
{
  if (mfrc522.PICC_IsNewCardPresent() && mfrc522.PICC_ReadCardSerial())
  {
    return true;
  }
  return false;
}

void printHelp()
{
  Serial.println("Commands:");
  Serial.println("  STATUS");
  Serial.println("  RESCAN");
  Serial.println("  WRITE:<text> (max 16 chars)");
  Serial.println("  CANCELWRITE");
}

void printHeartbeat()
{
  Serial.print("Heartbeat | Mode: ");
  Serial.print(writeMode ? "WRITE_NFC" : "UID_SCAN");
  Serial.print(" | WiFi: ");
  Serial.println(WiFi.status() == WL_CONNECTED ? "CONNECTED" : "DISCONNECTED");
}

bool isDataBlockWritable(byte blockAddr)
{
  return (blockAddr + 1) % 4 != 0;
}

bool authenticateBlock(byte blockAddr, MFRC522::MIFARE_Key *key)
{
  MFRC522::StatusCode status = mfrc522.PCD_Authenticate(
      MFRC522::PICC_CMD_MF_AUTH_KEY_A,
      blockAddr,
      key,
      &(mfrc522.uid));

  if (status != MFRC522::STATUS_OK)
  {
    Serial.print("Auth failed: ");
    Serial.println(mfrc522.GetStatusCodeName(status));
    return false;
  }

  return true;
}

bool writeBlock(byte blockAddr, const String &text)
{
  if (!isDataBlockWritable(blockAddr))
  {
    Serial.println("Invalid data block");
    return false;
  }

  MFRC522::MIFARE_Key key;
  for (byte i = 0; i < 6; i++)
  {
    key.keyByte[i] = 0xFF;
  }

  if (!authenticateBlock(blockAddr, &key))
  {
    return false;
  }

  byte buffer[16];
  memset(buffer, 0, sizeof(buffer));
  for (byte i = 0; i < 16 && i < text.length(); i++)
  {
    buffer[i] = (byte)text[i];
  }

  MFRC522::StatusCode status = mfrc522.MIFARE_Write(blockAddr, buffer, 16);
  if (status != MFRC522::STATUS_OK)
  {
    Serial.print("Write failed: ");
    Serial.println(mfrc522.GetStatusCodeName(status));
    return false;
  }

  return true;
}

String uidToHex(const MFRC522::Uid *uid)
{
  String out = "";
  for (byte i = 0; i < uid->size; i++)
  {
    if (uid->uidByte[i] < 0x10)
    {
      out += "0";
    }
    out += String(uid->uidByte[i], HEX);
  }
  out.toUpperCase();
  return out;
}

// -------------------- WIFI --------------------
void connectWiFi()
{
  WiFi.mode(WIFI_STA);
  Serial.print("Connecting WiFi");
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  int retry = 0;
  while (WiFi.status() != WL_CONNECTED && retry < 20)
  {
    delay(500);
    Serial.print(".");
    retry++;
  }

  if (WiFi.status() == WL_CONNECTED)
  {
    Serial.println("\nWiFi Connected");
    Serial.println(WiFi.localIP());
  }
  else
  {
    Serial.println("\nWiFi Failed");
  }
}

// -------------------- SEND API --------------------
void sendUidToServer(const String &uid)
{
  if (WiFi.status() != WL_CONNECTED)
  {
    Serial.println("WiFi lost, reconnecting...");
    connectWiFi();
  }

  HTTPClient http;
  http.begin(API_SCAN_URL);
  http.addHeader("Content-Type", "application/json");

  String payload = "{";
  payload += "\"device_id\":\"" + String(DEVICE_ID) + "\",";
  payload += "\"uid\":\"" + uid + "\"";
  payload += "}";

  int code = http.POST(payload);

  Serial.print("HTTP Code: ");
  Serial.println(code);

  if (code > 0)
  {
    Serial.println(http.getString());
  }
  else
  {
    Serial.println("HTTP Failed");
  }

  http.end();
}

void handleSerialCommands()
{
  if (!Serial.available())
  {
    return;
  }

  String cmd = Serial.readStringUntil('\n');
  cmd.trim();
  if (cmd.length() == 0)
  {
    return;
  }

  Serial.print("RX CMD: ");
  Serial.println(cmd);

  if (cmd.equalsIgnoreCase("STATUS"))
  {
    Serial.print("Current mode: ");
    Serial.println(writeMode ? "WRITE_NFC" : "UID_SCAN");
    Serial.print("WiFi status: ");
    Serial.println(WiFi.status() == WL_CONNECTED ? "CONNECTED" : "DISCONNECTED");
    if (writeMode)
    {
      Serial.print("Pending write text: ");
      Serial.println(pendingWriteText);
    }
    return;
  }

  if (cmd.equalsIgnoreCase("RESCAN"))
  {
    mfrc522.PCD_AntennaOff();
    delay(30);
    mfrc522.PCD_AntennaOn();
    Serial.println("RF antenna reset complete.");
    return;
  }

  if (cmd.startsWith("WRITE:"))
  {
    pendingWriteText = cmd.substring(6);
    pendingWriteText.trim();

    if (pendingWriteText.length() == 0)
    {
      Serial.println("Write text is empty");
      return;
    }

    if (pendingWriteText.length() > 16)
    {
      pendingWriteText = pendingWriteText.substring(0, 16);
      Serial.println("Write text truncated to 16 chars");
    }

    writeMode = true;
    lastWriteWaitMsgMs = millis();
    Serial.print("WRITE mode armed. Tap NFC card to write block ");
    Serial.print(DATA_BLOCK);
    Serial.print(" text: ");
    Serial.println(pendingWriteText);
    return;
  }

  if (cmd.equalsIgnoreCase("CANCELWRITE"))
  {
    writeMode = false;
    pendingWriteText = "";
    Serial.println("WRITE mode cancelled");
    return;
  }

  Serial.println("Unknown command");
  printHelp();
}

// -------------------- SETUP --------------------
void setup()
{
  Serial.begin(115200);
  Serial.setTimeout(100);
  delay(300);

  Serial.println("BOOT OK | RFID UID Scan + WiFi Transfer - ESP32 + RC522");

  SPI.begin();
  mfrc522.PCD_Init();
  if (!ensureReaderReady())
  {
    Serial.println("Reader check failed at boot");
  }

  connectWiFi();
  printHelp();
  Serial.println("Scan RFID card...");
  printHeartbeat();
}

// -------------------- LOOP --------------------
void loop()
{
  handleSerialCommands();

  if (millis() - lastHeartbeatMs > 5000)
  {
    ensureReaderReady();
    printHeartbeat();
    lastHeartbeatMs = millis();
  }

  if (!waitForCard())
  {
    if (writeMode && millis() - lastWriteWaitMsgMs > 2500)
    {
      Serial.println("WRITE MODE: Tap card now.");
      lastWriteWaitMsgMs = millis();
    }
    delay(100);
    return;
  }

  String uid = uidToHex(&mfrc522.uid);

  Serial.println("CARD DETECTED");
  Serial.print("UID: ");
  Serial.println(uid);

  if (writeMode)
  {
    bool ok = writeBlock(DATA_BLOCK, pendingWriteText);
    if (ok)
    {
      Serial.println("NFC write success");
    }
    else
    {
      Serial.println("NFC write failed");
    }

    writeMode = false;
    pendingWriteText = "";
    Serial.println("Mode returned to UID_SCAN");
  }

  sendUidToServer(uid);

  mfrc522.PICC_HaltA();
  mfrc522.PCD_StopCrypto1();

  delay(1200);
}