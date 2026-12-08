# CargoTrace — Database Data Dictionary

This document defines every table, column, data type, constraint, index, and domain rule in the **CargoTrace** relational schema, derived directly from `database/migrations/`.

---

## Table of Contents

1. [`users`](#1-users)
2. [`currencies`](#2-currencies)
3. [`carriers`](#3-carriers)
4. [`locations`](#4-locations)
5. [`shipments`](#5-shipments)
6. [`shipment_items`](#6-shipment_items)
7. [`tracking_events`](#7-tracking_events)
8. [`shipment_exceptions`](#8-shipment_exceptions)
9. [`notifications`](#9-notifications)
10. [`audit_logs`](#10-audit_logs)
11. [Framework Infrastructure Tables](#11-framework-infrastructure-tables)

---

## 1. `users`

Stores authenticated platform accounts across three RBAC roles (`admin`, `operator`, `customer`).

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | `AUTO_INCREMENT` | `PRIMARY KEY` | Unique user identifier |
| `name` | `varchar(255)` | No | — | — | Full display name |
| `email` | `varchar(255)` | No | — | `UNIQUE` | Login email address |
| `email_verified_at` | `timestamp` | Yes | `NULL` | — | Email verification timestamp |
| `password` | `varchar(255)` | No | — | — | Bcrypt-hashed password (12 rounds) |
| `role` | `varchar(255)` | No | `'customer'` | Enum values: `admin`, `operator`, `customer` | Role-Based Access Control (RBAC) role |
| `phone` | `varchar(255)` | Yes | `NULL` | — | Contact phone number |
| `company_name` | `varchar(255)` | Yes | `NULL` | — | Organization / consignee company name |
| `preferred_currency` | `varchar(3)` | No | `'USD'` | ISO 4217 code | Default display currency code |
| `remember_token` | `varchar(100)` | Yes | `NULL` | — | Laravel session remember token |
| `created_at` | `timestamp` | Yes | `NULL` | — | Record creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Last update timestamp |

---

## 2. `currencies`

Stores global currencies and USD-relative exchange rates for multi-currency billing and conversion.

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | `AUTO_INCREMENT` | `PRIMARY KEY` | Unique currency identifier |
| `code` | `varchar(3)` | No | — | `UNIQUE` | ISO 4217 currency code (`USD`, `EUR`, `IDR`, `GBP`, `JPY`, `SGD`, `AUD`, `CAD`, `CNY`, `AED`, `CHF`) |
| `name` | `varchar(255)` | No | — | — | Full currency name |
| `symbol` | `varchar(10)` | No | — | — | Display symbol (`$`, `€`, `Rp`, `£`, `¥`, `S$`, `A$`, `C$`, `AED`, `CHF`) |
| `exchange_rate_to_usd` | `decimal(16, 6)` | No | `1.000000` | — | Units of this currency per 1 USD |
| `is_active` | `tinyint(1)` | No | `1` (`true`) | — | Whether the currency is active in switchers |
| `created_at` | `timestamp` | Yes | `NULL` | — | Record creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Last update timestamp |

---

## 3. `carriers`

Master registry of maritime, air, and multimodal freight carriers.

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | `AUTO_INCREMENT` | `PRIMARY KEY` | Unique carrier identifier |
| `name` | `varchar(255)` | No | — | — | Carrier company name (e.g., Maersk Line, MSC) |
| `code` | `varchar(20)` | No | — | `UNIQUE` | Standard SCAC / IATA carrier code (`MAEU`, `MSCU`, `CMDU`, `HLCU`, `DHLG`, `EKAC`) |
| `contact_email` | `varchar(255)` | Yes | `NULL` | — | Carrier dispatch/support email |
| `contact_phone` | `varchar(255)` | Yes | `NULL` | — | Carrier contact phone |
| `service_type` | `varchar(255)` | No | `'SEA_FREIGHT'` | Values: `SEA_FREIGHT`, `AIR_FREIGHT`, `MULTIMODAL` | Transport mode classification |
| `tracking_url_template` | `varchar(255)` | Yes | `NULL` | — | External tracking URL pattern with `{code}` placeholder |
| `is_active` | `tinyint(1)` | No | `1` (`true`) | — | Operational availability flag |
| `created_at` | `timestamp` | Yes | `NULL` | — | Record creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Last update timestamp |

---

## 4. `locations`

Global ports, airports, and logistics hubs spanning 6 continents with geodesic coordinates.

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | `AUTO_INCREMENT` | `PRIMARY KEY` | Unique location identifier |
| `name` | `varchar(255)` | No | — | — | Facility / port name |
| `code` | `varchar(10)` | No | — | `UNIQUE` | UN/LOCODE identifier (`SGSIN`, `NLRTM`, `IDTPP`, `USLAX`, etc.) |
| `city` | `varchar(255)` | No | — | — | City name |
| `country` | `varchar(255)` | No | — | — | Country name |
| `continent` | `varchar(255)` | No | — | — | Continent (`Asia`, `Europe`, `North America`, `South America`, `Africa`, `Oceania`) |
| `type` | `varchar(255)` | No | `'SEAPORT'` | Values: `SEAPORT`, `AIRPORT`, `LOGISTICS_HUB` | Hub category |
| `latitude` | `decimal(10, 7)` | No | — | Range: `-90` to `90` | WGS84 latitude |
| `longitude` | `decimal(10, 7)` | No | — | Range: `-180` to `180` | WGS84 longitude |
| `timezone` | `varchar(255)` | No | `'UTC'` | — | IANA timezone identifier |
| `created_at` | `timestamp` | Yes | `NULL` | — | Record creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Last update timestamp |

---

## 5. `shipments`

Core consignment entity tracking route, lifecycle state, SLA delay metrics, live coordinates, and multi-currency financials.

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | `AUTO_INCREMENT` | `PRIMARY KEY` | Unique shipment identifier |
| `shipment_number` | `varchar(50)` | No | — | `UNIQUE`, `INDEX` | Public tracking / waybill code (`CT-YYYY-XXXXXX`) |
| `customer_id` | `bigint unsigned` | No | — | `FK -> users.id` (`ON DELETE CASCADE`) | Owner customer account |
| `carrier_id` | `bigint unsigned` | No | — | `FK -> carriers.id` (`ON DELETE RESTRICT`) | Assigned freight carrier |
| `origin_id` | `bigint unsigned` | No | — | `FK -> locations.id` (`ON DELETE RESTRICT`) | Origin port/hub |
| `destination_id` | `bigint unsigned` | No | — | `FK -> locations.id` (`ON DELETE RESTRICT`) | Destination port/hub (must differ from `origin_id`) |
| `cargo_type` | `varchar(255)` | No | — | — | Cargo classification / summary |
| `weight_kg` | `decimal(10, 2)` | No | `0.00` | — | Gross weight in kilograms |
| `volume_cbm` | `decimal(10, 2)` | No | `0.00` | — | Volume in cubic meters |
| `expected_departure` | `datetime` | No | — | — | Scheduled ETD |
| `actual_departure` | `datetime` | Yes | `NULL` | — | Recorded departure timestamp (auto-set on `IN_TRANSIT`) |
| `expected_arrival` | `datetime` | No | — | — | Baseline SLA ETA |
| `estimated_arrival` | `datetime` | No | — | — | Dynamic ETA updated by delays/exceptions |
| `actual_arrival` | `datetime` | Yes | `NULL` | — | Recorded arrival timestamp (auto-set on `DELIVERED`) |
| `current_status` | `varchar(50)` | No | `'CREATED'` | `INDEX(current_status, delay_status)` | State machine status: `CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED`, `CANCELLED` |
| `delay_status` | `varchar(50)` | No | `'ON_TIME'` | `INDEX(current_status, delay_status)` | SLA state: `ON_TIME`, `DELAYED` |
| `delay_hours` | `int` | No | `0` | — | Computed delay in whole hours (`ceil`) |
| `delay_severity` | `varchar(50)` | No | `'NONE'` | — | Severity tier: `NONE`, `LOW` (1–6h), `MEDIUM` (7–24h), `HIGH` (>24h) |
| `delay_reason` | `text` | Yes | `NULL` | — | Human-readable delay explanation |
| `current_location_name` | `varchar(255)` | Yes | `NULL` | — | Latest checkpoint/vessel location name |
| `current_latitude` | `decimal(10, 7)` | Yes | `NULL` | — | Latest reported latitude |
| `current_longitude` | `decimal(10, 7)` | Yes | `NULL` | — | Latest reported longitude |
| `currency_code` | `varchar(3)` | No | `'USD'` | — | Transaction currency code |
| `shipping_cost` | `decimal(14, 2)` | No | `0.00` | — | Base freight cost in `currency_code` |
| `declared_value` | `decimal(14, 2)` | No | `0.00` | — | Declared customs value of goods |
| `insurance_fee` | `decimal(14, 2)` | No | `0.00` | — | Cargo insurance premium |
| `total_cost` | `decimal(14, 2)` | No | `0.00` | — | Computed total (`shipping_cost + insurance_fee`) |
| `special_instructions` | `text` | Yes | `NULL` | — | Handling / cold-chain / customs notes |
| `created_at` | `timestamp` | Yes | `NULL` | — | Record creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Last update timestamp |

---

## 6. `shipment_items`

Line-item cargo manifest entries belonging to a parent shipment (`1:N`).

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | `AUTO_INCREMENT` | `PRIMARY KEY` | Unique item identifier |
| `shipment_id` | `bigint unsigned` | No | — | `FK -> shipments.id` (`ON DELETE CASCADE`) | Parent shipment ID |
| `item_description` | `varchar(255)` | No | — | — | Item / commodity description |
| `quantity` | `int` | No | `1` | — | Number of units/packages |
| `package_type` | `varchar(255)` | No | `'Box'` | Values: `Box`, `Pallet`, `Container`, `Crate`, `Drum` | Packaging format |
| `weight_kg` | `decimal(10, 2)` | No | `0.00` | — | Item line weight (kg) |
| `declared_value` | `decimal(14, 2)` | No | `0.00` | — | Item line declared value |
| `hs_code` | `varchar(20)` | Yes | `NULL` | — | Harmonized System customs tariff code |
| `created_at` | `timestamp` | Yes | `NULL` | — | Record creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Last update timestamp |

---

## 7. `tracking_events`

Chronological checkpoint telemetry, geolocation coordinates, and Open-Meteo weather snapshots for a shipment.

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | `AUTO_INCREMENT` | `PRIMARY KEY` | Unique event identifier |
| `shipment_id` | `bigint unsigned` | No | — | `FK -> shipments.id` (`ON DELETE CASCADE`), `INDEX(shipment_id, event_time)` | Parent shipment ID |
| `status` | `varchar(255)` | No | — | — | Event status (`BOOKED`, `IN_TRANSIT`, `CUSTOMS_HOLD`, `DELIVERED`, etc.) |
| `location_name` | `varchar(255)` | No | — | — | Checkpoint / maritime corridor name |
| `latitude` | `decimal(10, 7)` | Yes | `NULL` | — | Checkpoint latitude |
| `longitude` | `decimal(10, 7)` | Yes | `NULL` | — | Checkpoint longitude |
| `event_time` | `datetime` | No | — | `INDEX(shipment_id, event_time)` | Timestamp when event occurred |
| `description` | `text` | No | — | — | Operational log message |
| `is_exception` | `tinyint(1)` | No | `0` (`false`) | — | Flag indicating an exception/incident checkpoint |
| `created_by_user_id` | `bigint unsigned` | Yes | `NULL` | `FK -> users.id` (`ON DELETE SET NULL`) | Operator/Admin who logged the event |
| `weather_summary` | `varchar(255)` | Yes | `NULL` | — | Weather condition from Open-Meteo or fallback |
| `weather_temperature` | `decimal(5, 2)` | Yes | `NULL` | — | Ambient temperature (°C) at checkpoint coordinates |
| `created_at` | `timestamp` | Yes | `NULL` | — | Record creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Last update timestamp |

---

## 8. `shipment_exceptions`

SLA incident tickets raised during transit, tracking root cause, remediation plan, and resolution.

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | `AUTO_INCREMENT` | `PRIMARY KEY` | Unique exception identifier |
| `shipment_id` | `bigint unsigned` | No | — | `FK -> shipments.id` (`ON DELETE CASCADE`), `INDEX(shipment_id, status)` | Affected shipment ID |
| `tracking_event_id` | `bigint unsigned` | Yes | `NULL` | `FK -> tracking_events.id` (`ON DELETE SET NULL`) | Associated timeline checkpoint |
| `exception_type` | `varchar(255)` | No | — | Values: `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE` | Standardized incident category |
| `severity` | `varchar(255)` | No | `'MEDIUM'` | Values: `LOW`, `MEDIUM`, `HIGH`, `CRITICAL` | Incident impact severity |
| `status` | `varchar(255)` | No | `'OPEN'` | `INDEX(shipment_id, status)` | Workflow state: `OPEN`, `INVESTIGATING`, `RESOLVED` |
| `detected_at` | `datetime` | No | — | — | Incident detection timestamp |
| `resolved_at` | `datetime` | Yes | `NULL` | — | Incident closure timestamp |
| `root_cause` | `text` | No | — | — | Detailed cause description |
| `action_plan` | `text` | Yes | `NULL` | — | Mitigation / action plan |
| `resolution_notes` | `text` | Yes | `NULL` | — | Mandatory notes recorded upon resolution |
| `reported_by_user_id` | `bigint unsigned` | Yes | `NULL` | `FK -> users.id` (`ON DELETE SET NULL`) | User who raised the exception |
| `resolved_by_user_id` | `bigint unsigned` | Yes | `NULL` | `FK -> users.id` (`ON DELETE SET NULL`) | User who resolved the exception |
| `created_at` | `timestamp` | Yes | `NULL` | — | Record creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Last update timestamp |

---

## 9. `notifications`

In-app alerts dispatched to customers/operators on status updates, delays, and exception resolutions.

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | `AUTO_INCREMENT` | `PRIMARY KEY` | Unique notification identifier |
| `user_id` | `bigint unsigned` | No | — | `FK -> users.id` (`ON DELETE CASCADE`), `INDEX(user_id, read_at)` | Recipient user ID |
| `shipment_id` | `bigint unsigned` | Yes | `NULL` | `FK -> shipments.id` (`ON DELETE SET NULL`) | Related shipment ID |
| `type` | `varchar(255)` | No | `'INFO'` | Values: `INFO`, `DELAY_ALERT`, `EXCEPTION_ALERT`, `STATUS_UPDATE`, `DELIVERY_SUCCESS` | Alert classification |
| `title` | `varchar(255)` | No | — | — | Notification headline |
| `message` | `text` | No | — | — | Notification body text |
| `action_url` | `varchar(255)` | Yes | `NULL` | — | Deep link to shipment detail view |
| `read_at` | `timestamp` | Yes | `NULL` | `INDEX(user_id, read_at)` | Timestamp when user marked as read (`NULL` = unread) |
| `created_at` | `timestamp` | Yes | `NULL` | — | Record creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Last update timestamp |

---

## 10. `audit_logs`

Immutable security and compliance trail capturing critical mutations, actor metadata, and JSON diffs.

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | `AUTO_INCREMENT` | `PRIMARY KEY` | Unique log entry identifier |
| `user_id` | `bigint unsigned` | Yes | `NULL` | `FK -> users.id` (`ON DELETE SET NULL`) | Actor user ID (`NULL` if system/deleted user) |
| `action` | `varchar(100)` | No | — | `INDEX(action)` | Action name (`LOGIN`, `CREATE_SHIPMENT`, `UPDATE_STATUS`, `ADD_TRACKING_EVENT`, `RAISE_EXCEPTION`, `RESOLVE_EXCEPTION`, etc.) |
| `entity_type` | `varchar(100)` | No | — | `INDEX(entity_type, entity_id)` | Target domain entity (`Shipment`, `ShipmentException`, `User`, etc.) |
| `entity_id` | `bigint unsigned` | Yes | `NULL` | `INDEX(entity_type, entity_id)` | Target record primary key |
| `old_values` | `json` | Yes | `NULL` | — | Snapshot before mutation |
| `new_values` | `json` | Yes | `NULL` | — | Snapshot after mutation |
| `ip_address` | `varchar(45)` | Yes | `NULL` | — | Client IPv4 or IPv6 address |
| `user_agent` | `text` | Yes | `NULL` | — | Client browser/API User-Agent string |
| `created_at` | `timestamp` | No | `CURRENT_TIMESTAMP` | — | Immutable log timestamp |

---

## 11. Framework Infrastructure Tables

Standard Laravel 12 & Sanctum tables included in migrations:

- **`personal_access_tokens`**: Laravel Sanctum API bearer tokens (`id`, `tokenable_type`, `tokenable_id`, `name`, `token` [unique 64], `abilities`, `last_used_at`, `expires_at`, timestamps).
- **`sessions`**: Database-backed HTTP session storage (`id` [PK], `user_id` [indexed], `ip_address`, `user_agent`, `payload`, `last_activity` [indexed]).
- **`password_reset_tokens`**: Password recovery tokens (`email` [PK], `token`, `created_at`).
- **`cache` & `cache_locks`**: Database cache store (`key` [PK], `value`/`owner`, `expiration` [indexed]).
- **`jobs`, `job_batches`, `failed_jobs`**: Laravel queue worker tables.
- **`migrations`**: Tracks executed schema migration batches.
