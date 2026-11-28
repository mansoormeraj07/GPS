# TrackPro GPS – separate GPS ingestion service (gateway)

This folder is **not** part of the Laravel website. It is a separate service that runs on a
**small Linux VPS** (not on cPanel) and connects **real GPS hardware** to TrackPro.

## Why a separate service?

| Problem | Solution |
|---|---|
| Hardware trackers (Teltonika, Concox, Queclink …) open a **TCP/UDP connection to a fixed port** | cPanel shared hosting cannot keep ports open, but a VPS can |
| Every manufacturer uses its **own binary protocol** | **Traccar** (free, open source) already decodes hundreds of them |
| TrackPro must stay simple and secure | Traccar converts each message to JSON and **forwards** it to TrackPro over HTTPS |

```
GPS tracker ──TCP/UDP──▶ VPS: Traccar (this folder) ──HTTPS JSON──▶ TrackPro: /api/ingest/v1/traccar
                                                                      │
                                                    finds device by IMEI, stores it for the
                                                    company the device is lent to (source = "device")
```

TrackPro labels every position from this route as **real** (`source = device`). Simulated demo data never
passes through here.

## What you need

- A Linux VPS, e.g. Ubuntu 24.04, 1 vCPU, 1–2 GB RAM (about USD 5–10 per month). Enough for several hundred trackers.
- TrackPro already on your domain with HTTPS (Phase 9), or a test address reachable from the internet.
- The **brand and model** of your trackers, to know which port(s) to open.

## Install (outline – the exact guide for your device brand follows in Phase 10)

1. **Log in to the VPS** with SSH, then install Docker:
   ```bash
   curl -fsSL https://get.docker.com | sudo sh
   ```
2. **Copy this folder** to the VPS (for example to `/opt/trackpro-gateway`).
3. **Create a long random token** (at least 32 characters), for example:
   ```bash
   openssl rand -hex 24
   ```
   - Put it in `traccar.xml` → `forward.url` (after `?token=`), together with your TrackPro domain.
   - Put the same token in TrackPro's `.env`: `TRACCAR_FORWARD_TOKEN=...`
4. **Keep only the ports you need** in `docker-compose.yml` (for example only 5027 for Teltonika).
5. **Start it:**
   ```bash
   docker compose up -d
   docker compose logs -f traccar
   ```
6. **Firewall:** open the device port(s) to everyone, and port 8082 only to your own IP address.
7. **Traccar web page** (`http://VPS-IP:8082`): create the admin account, then add each tracker with
   **Identifier = its IMEI** (the same IMEI you registered in TrackPro).
8. **Configure each tracker** (SMS commands or the manufacturer's tool): server = VPS IP, port = its protocol's port,
   APN = from the SIM provider. TrackPro's device page shows these values.

## Check that it works

- Traccar web page: the device shows as online.
- TrackPro → Super Admin → GPS Devices → the device: connection **Online**, positions with source **device**.
- Refused messages (unknown IMEI, device still in stock) are listed on the device page and in `ingest_rejections`.

## Ports for common protocols (Traccar defaults – confirm on traccar.org/devices)

| Protocol | Example devices | Port |
|---|---|---|
| teltonika | Teltonika FMB920, FMB120, FMC130 | 5027 |
| gt06 | Concox GT06N, many low-cost trackers | 5023 |
| gl200 | Queclink GV58LAU, GV300 | 5004 |
| gps103 | Coban TK103 | 5001 |
| h02 | Sinotrack ST-901 | 5013 |
| meitrack | Meitrack T366 | 5020 |
| ruptela | Ruptela FM-Eco4 | 5046 |
| osmand (HTTP) | Traccar Client phone app | not needed – the app can send straight to TrackPro |

## Security notes

- The token in `forward.url` is a secret: anyone who has it can send positions for **registered** IMEIs.
  TrackPro still rejects unknown IMEIs and devices that are in stock. Change the token (in both places) if it leaks.
- Keep the VPS updated (`sudo apt update && sudo apt upgrade`), and restrict port 8082 to your own IP.
