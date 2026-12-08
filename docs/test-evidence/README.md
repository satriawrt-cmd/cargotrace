# Automated Test Evidence — CargoTrace

This directory contains verified execution evidence of CargoTrace's automated PHPUnit/Laravel test suite.

---

## Summary

- **Command Executed:** `php artisan test`
- **Database Engine (Testing):** SQLite `:memory:` (configured in [`phpunit.xml`](../../phpunit.xml))
- **Total Tests:** `29 passed`
- **Total Assertions:** `161 assertions`
- **Execution Duration:** `23.07s`
- **Status:** All test suites passed with zero failures or skipped tests.

---

## Test Suites Covered

| Suite | File | Cases | What It Verifies |
| :--- | :--- | :---: | :--- |
| `Tests\Unit\ExampleTest` | `tests/Unit/ExampleTest.php` | 1 | Unit test runner sanity check |
| `Tests\Feature\AuthenticationTest` | `tests/Feature/AuthenticationTest.php` | 5 | Valid/invalid login, guest dashboard redirect, admin audit log 403 guard for customers, Sanctum `/api/login` token issuance |
| `Tests\Feature\EtaDelayAndExceptionTest` | `tests/Feature/EtaDelayAndExceptionTest.php` | 2 | Deterministic `EtaService` delay tiers (`ON_TIME`, `LOW`, `MEDIUM`, `HIGH`) and exception raise/resolve workflow with tracking log |
| `Tests\Feature\ExampleTest` | `tests/Feature/ExampleTest.php` | 1 | Application root HTTP health check |
| `Tests\Feature\LanguageSwitchTest` | `tests/Feature/LanguageSwitchTest.php` | 3 | Bilingual EN/ID session switching across dashboard, user management, live tracker, and shipment views |
| `Tests\Feature\MultiCurrencyAndWorldwideRoutesTest` | `tests/Feature/MultiCurrencyAndWorldwideRoutesTest.php` | 4 | USD/EUR/IDR cross-currency conversions, session currency switch, `/api/currencies/convert`, and 6-continent location coverage |
| `Tests\Feature\RestApiTest` | `tests/Feature/RestApiTest.php` | 4 | Sanctum 401 guard, paginated `/api/shipments`, operator tracking event creation (`201`), `/api/carriers` & `/api/locations` |
| `Tests\Feature\ShipmentLifecycleTest` | `tests/Feature/ShipmentLifecycleTest.php` | 4 | Shipment booking, sequential state transitions (`CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED`), terminal state immutability (`InvalidArgumentException`), and customer isolation (`403`) |
| `Tests\Feature\UserManagementAndRoleAccessTest` | `tests/Feature/UserManagementAndRoleAccessTest.php` | 5 | Admin User CRUD, 403 isolation for non-admins on users/carriers/locations, customer shipment isolation, and public Live Tracker page |

---

## Artifacts in This Folder

- [`test-results.txt`](test-results.txt) — Raw console output captured from `php artisan test`.
- [`test-results.png`](test-results.png) — Terminal output screenshot showing all 29 passing tests and 161 assertions.
