# Known Limitations & Future Work

This document transparently outlines the current architectural trade-offs, operational limitations, and planned roadmap enhancements for **CargoTrace**.

---

## 1. Current Known Limitations

### 1.1 Static Exchange Rates (Seeded Snapshot)
- **Current State:** Currency exchange rates in the `currencies` table (`exchange_rate_to_usd`) are populated by `CurrencySeeder` and managed manually by Administrators in the Currencies portal.
- **Limitation:** Rates do not automatically sync with live forex feeds (e.g., Open Exchange Rates or ECB).
- **Mitigation:** `CurrencyService` cleanly abstracts rate lookup and conversion, making it trivial to schedule a daily Artisan command (`currencies:sync`) against a forex API.

### 1.2 Manual Operator Checkpoints Instead of Live AIS Vessel Telemetry
- **Current State:** Vessel positions (`current_latitude`, `current_longitude`, `tracking_events`) are updated manually by Logistics Operators via the web console or ingested via the authenticated REST API (`POST /api/shipments/{shipment}/tracking`).
- **Limitation:** There is no real-time satellite AIS (Automatic Identification System) transponder stream polling vessel GPS coordinates automatically.

### 1.3 Synchronous Weather API Calls & Shared Hosting Network Constraints
- **Current State:** `ExternalWeatherService` invokes `https://api.open-meteo.com/v1/forecast` synchronously during tracking event creation with a 3-second timeout and deterministic latitude-based fallback.
- **Limitation:** On free shared hosting environments (such as InfinityFree) or offline local demos, outbound HTTP requests may fail or add up to 3 seconds of latency; the fallback handles this gracefully without crashing, returning baseline port weather (`Fair Weather (Port Baseline)`).

### 1.4 Tailwind CSS via CDN in Blade Layout
- **Current State:** `resources/views/layouts/app.blade.php` loads Tailwind CSS, Chart.js, Leaflet.js, and Font Awesome from CDNs so the application runs immediately without requiring a Node.js `npm run build` pipeline on shared PHP hosting.
- **Limitation:** Full offline usage without internet access will lose external CDN styling/map tiles unless assets are compiled locally via Vite (`npm run build`) and self-hosted.

### 1.5 Notification Delivery Channel
- **Current State:** Alerts are stored and rendered inside the in-app `notifications` center (`GET /notifications`).
- **Limitation:** Outbound email (`MAIL_MAILER=log`), SMS, or WhatsApp webhook notifications are not connected to an external SMTP/messaging provider in the demo environment.

### 1.6 Shared Free Hosting Constraints (InfinityFree Deployment)
- **Current State:** The live UAS demonstration is deployed on InfinityFree (Apache + PHP 8.4 + MySQL).
- **Limitation:** Free shared hosting enforces a 10 MB single-file upload limit, MySQL `max key length is 1000 bytes` (requiring `Schema::defaultStringLength(191)` and bounded varchar lengths on composite indexes), and an OpenResty browser anti-bot challenge (`__test` cookie) that blocks non-browser automated `curl`/Postman requests to the public hosted domain.

---

## 2. Planned Future Work

1. **Automated Queue-Backed Weather & Forex Sync:**
   - Move `ExternalWeatherService` calls into a queued Laravel Job (`FetchCheckpointWeatherJob`) so checkpoint submission stays sub-50ms.
   - Add scheduled Artisan command (`Schedule::command('currencies:sync')->daily()`) to refresh FX rates.
2. **Real-Time AIS & Carrier Webhook Integration:**
   - Support webhook ingestion from Maersk, MSC, and MarineTraffic/AIS feeds with HMAC signature verification.
3. **Multi-Channel Alerting (Email / Telegram / WhatsApp):**
   - Extend Laravel `Notification` classes to dispatch critical SLA breach alerts (`HIGH` / `CRITICAL` exceptions) via SMTP and messaging webhooks.
4. **PDF Bill of Lading & Customs Manifest Export:**
   - Generate downloadable PDF packing lists, commercial invoices, and shipment audit certificates using `barryvdh/laravel-dompdf`.
5. **Production Asset Bundling & Dockerized CI/CD:**
   - Compile Tailwind CSS and JS dependencies via Vite into `public/build` and run automated PHPUnit verification inside GitHub Actions on every pull request.
