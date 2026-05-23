# Bambu IoT Gateway

Node.js alapú IoT gateway, amely a CodeIgniter 4 gyártásirányítási rendszer és a Bambu Lab 3D nyomtatók között közvetít.

## Cél

A gateway REST API-n fogad kéréseket a CI4 rendszertől, API-kulccsal védi a végpontokat, és a nyomtatókkal MQTT-n, FTP-n illetve kamera streamen keresztül kommunikál. Központi naplózással rögzíti a fontosabb műveleteket és hibákat.

## Fő komponensek

| Komponens | Szerep |
|-----------|--------|
| **REST API** | Nyomtató-állapot, parancsok, fájlfeltöltés (`/api/v1`) |
| **MQTT** | Valós idejű állapot és nyomtatóparancsok |
| **FTP** | G-code / projektfájl feltöltés a nyomtatóra |
| **Kamera stream** | MJPEG stream (nyomtató és külső RTSP kamera) |
| **API-kulcs** | Bejövő REST hívások védelme (`x-api-key` fejléc vagy `apiKey` query paraméter) |

A `GET /api/v1/health` végpont publikus; minden más `/api/v1` útvonal védett.

## Környezeti változók

Másold a sablont, majd töltsd ki:

```bash
cp .env.example .env
```

### Kötelező

| Változó | Leírás |
|---------|--------|
| `API_KEY` | Bejövő REST auth és CI4 API hívások kulcsa |

### CI4 integráció

| Változó | Leírás |
|---------|--------|
| `CI4_API_URL` | Nyomtatólista végpont URL-je |
| `CI4_CAMERA_API_BASE_URL` | Külső kamerák API alap URL-je |

### Szerver

| Változó | Alapértelmezés | Leírás |
|---------|----------------|--------|
| `PORT` | `3000` | HTTP port |
| `NODE_ENV` | `development` | Környezet |
| `LOG_LEVEL` | `INFO` | `ERROR`, `WARN`, `INFO`, `DEBUG` |
| `UPLOADS_DIRECTORY` | `./uploads` | Ideiglenes feltöltések |

### MQTT / FTP / kamera (opcionális felülírás)

| Változó | Alapértelmezés |
|---------|----------------|
| `MQTT_PORT` | `8883` |
| `MQTT_PROTOCOL` | `mqtts` |
| `MQTT_USERNAME` | `bblp` |
| `MQTT_CONNECT_TIMEOUT_MS` | `5000` |
| `MQTT_KEEPALIVE_SECONDS` | `30` |
| `MQTT_RECONNECT_MAX_DELAY_MS` | `10000` |
| `FTP_PORT` | `990` |
| `FTP_USER` | `bblp` |
| `CAMERA_TLS_PORT` | `6000` |
| `CAMERA_RTSP_PORT` | `554` |
| `CAMERA_STREAM_PATH` | `/stream1` |

### Docker (Cloudflare tunnel)

| Változó | Leírás |
|---------|--------|
| `TUNNEL_TOKEN` | Cloudflared tunnel token (csak `docker compose` esetén) |

> A Node önmagában nem tölti be a `.env` fájlt. Helyi futtatásnál exportáld a változókat, vagy használd a Docker Compose-ot, amely a projekt gyökerében lévő `.env`-ből olvas.

## Telepítés

```bash
npm install
```

## Futtatás

```bash
npm start
```

Indulás előtt állítsd be az `API_KEY`-t (és a CI4 URL-eket). A szolgáltatás alapértelmezetten a `PORT` porton figyel.

## Tesztek

```bash
npm test
```

Jest és Supertest alapú unit és integrációs tesztek (API-kulcs, health, payload builder).

## Docker

A `docker-compose.yml` két szolgáltatást indít: a gateway-t és opcionálisan a Cloudflare tunnelt.

```bash
docker compose up --build
```

A compose a `.env` fájlból veszi az `API_KEY`, `CI4_API_URL`, `CI4_CAMERA_API_BASE_URL` és `TUNNEL_TOKEN` értékeket. A gateway a `3000` porton érhető el.