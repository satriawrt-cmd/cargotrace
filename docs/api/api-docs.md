# CargoTrace REST API Documentation

**Version:** `v1.0`  
**Base URL (Local):** `http://localhost:8000`  
**Authentication:** Laravel Sanctum (`Authorization: Bearer <token>`)  
**Postman Collection:** [`postman_collection.json`](postman_collection.json)

---

## General Conventions

- All API endpoints are prefixed with `/api` (defined in `routes/api.php`).
- Include headers on every request:
  ```http
  Accept: application/json
  Content-Type: application/json
  ```
- Protected routes require a valid Sanctum Bearer token:
  ```http
  Authorization: Bearer <your_plain_text_token>
  ```
- **Standard HTTP Status Codes:**
  - `200 OK` — Request succeeded.
  - `201 Created` — Resource created.
  - `401 Unauthorized` — Missing or invalid Sanctum token.
  - `403 Forbidden` — Authenticated user lacks role/policy permission.
  - `404 Not Found` — Target resource does not exist.
  - `422 Unprocessable Content` — Validation error (returns field-level error bag).

---

## 1. Authentication

### `POST /api/register` *(Public)*
Registers a new account and issues a Sanctum API token.

**Request Body:**
```json
{
  "name": "Captain Nemo",
  "email": "nemo@nautilus.test",
  "password": "password123",
  "role": "customer",
  "company_name": "Nautilus Oceanic Corp",
  "phone": "+65-6789-0123"
}
```
- **Validation:** `name` (required), `email` (required, unique), `password` (required, min:8), `role` (optional: `customer`, `operator`, `admin`; defaults to `customer`).
- **Response (`201 Created`):** Returns `{ "message", "user", "token" }`.

---

### `POST /api/login` *(Public)*
Authenticates credentials and returns a Bearer token.

**Request Body:**
```json
{
  "email": "operator@cargotrace.test",
  "password": "password"
}
```
- **Response (`200 OK`):**
```json
{
  "message": "Login successful.",
  "user": { "id": 2, "name": "Elena Rostova", "role": "operator" },
  "token": "1|xYzAbCdEf..."
}
```

---

### `GET /api/user` *(Bearer Token)*
Returns the authenticated user profile.

### `POST /api/logout` *(Bearer Token)*
Revokes the active Sanctum access token (`200 OK`).

---

## 2. Shipments CRUD

### `GET /api/shipments` *(Bearer Token)*
Lists paginated shipments. Customers automatically receive only shipments they own (`Shipment::scopeForUser`); Operators and Admins see all consignments.

**Query Parameters:**
| Parameter | Type | Description |
| :--- | :--- | :--- |
| `search` | string | Matches shipment number, cargo type, carrier, origin, or destination |
| `status` | string | `CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED`, `CANCELLED` |
| `delay_status` | string | `ON_TIME` or `DELAYED` |
| `carrier_id` | integer | Filter by carrier ID |
| `origin_id` | integer | Filter by origin location ID |
| `destination_id` | integer | Filter by destination location ID |
| `date_from` / `date_to` | date | Filter by `expected_departure` range |
| `per_page` | integer | Page size (default `15`) |

---

### `POST /api/shipments` *(Bearer Token)*
Creates a new shipment and optional manifest items (`StoreShipmentRequest`). If authenticated as a customer, `customer_id` is forced to the authenticated user's ID.

**Request Body:**
```json
{
  "customer_id": 3,
  "carrier_id": 1,
  "origin_id": 1,
  "destination_id": 6,
  "cargo_type": "Optical Transceivers & Microchips",
  "weight_kg": 3200,
  "volume_cbm": 9.5,
  "expected_departure": "2026-11-05 10:00:00",
  "expected_arrival": "2026-11-20 18:00:00",
  "currency_code": "EUR",
  "shipping_cost": 4200,
  "declared_value": 110000,
  "insurance_fee": 330,
  "items": [
    {
      "item_description": "400G QSFP-DD Transceivers",
      "quantity": 500,
      "package_type": "Box",
      "weight_kg": 1200,
      "declared_value": 60000,
      "hs_code": "8517.62.00"
    }
  ]
}
```
- **Response (`201 Created`):** `{ "message": "Shipment created successfully.", "data": { ... } }`.

---

### `GET /api/shipments/{shipment}` *(Bearer Token + Policy `view`)*
Returns full shipment record including `customer`, `carrier`, `origin`, `destination`, `items`, `trackingEvents`, and `exceptions`. Returns `403` if a customer attempts to read another customer's shipment.

### `PUT /api/shipments/{shipment}` *(Bearer Token + Policy `update`)*
Updates shipment details or transitions status via `ShipmentService` (Operators cannot mutate terminal `DELIVERED`/`CANCELLED` shipments).

### `DELETE /api/shipments/{shipment}` *(Bearer Token + Policy `delete`)*
Deletes a shipment (**Admin only**). Returns `403` for Operators and Customers.

---

## 3. Tracking & Geolocation

### `GET /api/shipments/{shipment}/tracking` *(Bearer Token + Policy `view`)*
Returns chronological tracking checkpoints (`event_time ASC`) and current coordinates.

### `POST /api/shipments/{shipment}/tracking` *(Bearer Token + Policy `addTracking` — Admin/Operator only, non-terminal)*
Appends a verified tracking event and automatically fetches weather telemetry from Open-Meteo for the provided coordinates.

**Request Body:**
```json
{
  "status": "IN_TRANSIT",
  "location_name": "Bay of Bengal Maritime Corridor",
  "latitude": 12.5000,
  "longitude": 88.2000,
  "description": "Container vessel moving at 19.4 knots, engines nominal."
}
```
- **Response (`201 Created`):** `{ "message": "Tracking event logged.", "event": { ... }, "shipment": { ... } }`.

---

## 4. Incident Exceptions & SLA

### `GET /api/shipments/{shipment}/exceptions` *(Bearer Token + Policy `view`)*
Lists all recorded exceptions for the shipment.

### `POST /api/shipments/{shipment}/exceptions` *(Bearer Token + Policy `addTracking`)*
Raises a new shipment exception, logs a flagged tracking event (`is_exception = true`), and adjusts `estimated_arrival` + delay metrics.

**Request Body:**
```json
{
  "exception_type": "CUSTOMS_HOLD",
  "severity": "MEDIUM",
  "delay_impact_hours": 18,
  "root_cause": "Additional quarantine health certificate required by biosecurity authority.",
  "action_plan": "Emergency certificate expedited via trade attache."
}
```
- **Allowed `exception_type`:** `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`.
- **Allowed `severity`:** `LOW`, `MEDIUM`, `HIGH`, `CRITICAL`.

### `PATCH /api/exceptions/{exception}` *(Bearer Token + Policy `addTracking`)*
Marks an exception as `RESOLVED` with mandatory `resolution_notes`.

```json
{
  "resolution_notes": "Biosecurity certificates verified and approved by authority. Clearance granted."
}
```

---

## 5. Multi-Currency Engine

### `GET /api/currencies` *(Public)*
Lists active world currencies and their `exchange_rate_to_usd`.

### `POST /api/currencies/convert` *(Public)*
Converts an amount between any two active currencies via USD pivot rate.

**Request Body:**
```json
{
  "amount": 4850,
  "from": "EUR",
  "to": "IDR"
}
```
- **Response (`200 OK`):**
```json
{
  "original_amount": 4850,
  "from_currency": "EUR",
  "to_currency": "IDR",
  "converted_amount": 83251516.14,
  "formatted": "Rp 83,251,516"
}
```

---

## 6. Carriers & Worldwide Locations

| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/carriers` | Bearer Token | List active global carriers |
| `POST` | `/api/carriers` | Bearer Token (Admin/Op) | Register a new carrier |
| `GET` | `/api/locations` | Bearer Token | List seeded ports & hubs across 6 continents |
| `POST` | `/api/locations` | Bearer Token (Admin/Op) | Add a new port/airport/hub with coordinates |
