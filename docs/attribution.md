# External Libraries, APIs & Attribution

All third-party frameworks, Composer packages, frontend libraries, typography, icons, map tiles, and external APIs used in **CargoTrace** are documented below with their respective licenses and roles.

---

## 1. Backend Framework & PHP Packages (`composer.json`)

| Package | Version | License | Purpose in CargoTrace | Link |
| :--- | :--- | :--- | :--- | :--- |
| **Laravel Framework** | `^12.0` | MIT | Core MVC framework, Eloquent ORM, Blade, Validation, Gates & Policies, Migrations | [laravel.com](https://laravel.com) |
| **Laravel Sanctum** | `^4.0` | MIT | Token-based REST API authentication (`auth:sanctum`) | [laravel.com/docs/sanctum](https://laravel.com/docs/sanctum) |
| **Laravel Tinker** | `^2.10.1` | MIT | Interactive REPL for database & service inspection | [github.com/laravel/tinker](https://github.com/laravel/tinker) |
| **PHPUnit** *(dev)* | `^11.5.50` | BSD-3-Clause | Automated unit and feature test runner | [phpunit.de](https://phpunit.de) |
| **FakerPHP** *(dev)* | `^1.23` | MIT | Factory test data generation | [fakerphp.github.io](https://fakerphp.github.io) |
| **Mockery** *(dev)* | `^1.6` | BSD-3-Clause | Test mocking library | [github.com/mockery/mockery](https://github.com/mockery/mockery) |
| **Collision** *(dev)* | `^8.6` | MIT | Console error reporting during Artisan & test execution | [github.com/nunomaduro/collision](https://github.com/nunomaduro/collision) |

---

## 2. Frontend Libraries & CDN Assets (`resources/views/layouts/app.blade.php`)

| Library / Asset | Version | License | Purpose in CargoTrace | Link |
| :--- | :--- | :--- | :--- | :--- |
| **Tailwind CSS** | Play CDN (`cdn.tailwindcss.com`) / `^4.0` (Vite devDep) | MIT | Utility-first UI styling, responsive layout, Ocean Maritime palette | [tailwindcss.com](https://tailwindcss.com) |
| **Leaflet.js** | `1.9.4` | BSD-2-Clause | Interactive maritime route map, checkpoint markers, and popups | [leafletjs.com](https://leafletjs.com) |
| **OpenStreetMap / CARTO** | Standard / Voyager Tiles | ODbL | Geographic map tiles rendered inside Leaflet containers | [openstreetmap.org](https://www.openstreetmap.org) |
| **Chart.js** | Latest CDN (`cdn.jsdelivr.net/npm/chart.js`) | MIT | Operations dashboard visualizations (status doughnut & carrier bar charts) | [chartjs.org](https://www.chartjs.org) |
| **Font Awesome Free** | `6.5.1` | CC BY 4.0 / MIT | Maritime, logistics, status, and navigation iconography | [fontawesome.com](https://fontawesome.com) |
| **Plus Jakarta Sans & JetBrains Mono** | Google Fonts | SIL Open Font License 1.1 | Primary UI sans-serif typography and monospace waybill/tracking numbers | [fonts.google.com](https://fonts.google.com) |

---

## 3. External APIs & Services

| Service | Purpose | Integration Location | Fallback Behavior | Link |
| :--- | :--- | :--- | :--- | :--- |
| **Open-Meteo Weather API** | Fetches live temperature (`temperature_2m`), WMO weather code, and wind speed (`wind_speed_10m`) at checkpoint coordinates | `App\Services\ExternalWeatherService` | 3-second HTTP timeout with deterministic latitude-based fallback (`Fair Weather (Port Baseline)`) | [open-meteo.com](https://open-meteo.com) |

---

## 4. Development & Build Tooling (`package.json`)

| Tool | Version | License | Purpose |
| :--- | :--- | :--- | :--- |
| **Vite** | `^7.0.7` | MIT | Frontend asset bundler |
| **laravel-vite-plugin** | `^2.0.0` | MIT | Laravel integration for Vite |
| **Axios** | `^1.11.0` | MIT | HTTP client scaffolding |

---

## 5. Custom Application Code vs. Framework Scaffolding

- **Framework Scaffolding:** Standard Laravel 12 directory structure, default `0001_01_01_*` user/cache/jobs migrations, and Sanctum `personal_access_tokens` migration.
- **Original Project Code:** All domain migrations (`currencies`, `carriers`, `locations`, `shipments`, `shipment_items`, `tracking_events`, `shipment_exceptions`, `notifications`, `audit_logs`), Eloquent models & policies, service classes (`ShipmentService`, `TrackingService`, `EtaService`, `ExceptionService`, `CurrencyService`, `ExternalWeatherService`, `TranslationHelper`), web & REST API controllers, bilingual Blade views (`en` & `id`), Postman collection, and 29 automated tests were custom-built for the CargoTrace Web Programming 2 UAS project.
