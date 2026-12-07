# KMT — Kanisa la Mennonite Tanzania · Church Management System

## Module 3A: Dynamic Organizational Registration & Management

Official hierarchy (fixed at four levels, with no limit on the number of units):

```
KMT BARAZA KUU  →  DAYOSISI  →  JIMBO  →  TAWI
```

No Dioceses, Majimbo or Matawi are hard-coded, seeded or set in config. Every unit is
registered through the application and stored in the database. A new unit appears right away
in dashboards, the organizational tree, reports, user assignments, membership forms and
finance forms. You don't need to change code or the database.

---

## 1. Installation

Requirements: PHP 8.2+, Composer, MySQL 8 (or MariaDB 10.6+).

```bash
composer install
cp .env.example .env          # then set DB_* and KMT_ADMIN_* values
php artisan key:generate
php artisan migrate
php artisan db:seed           # creates ONLY the initial KMT Super Administrator
php artisan serve             # http://localhost:8000
```

Sign in with `KMT_ADMIN_EMAIL` / `KMT_ADMIN_PASSWORD` from `.env` and change the password.
Then open **Usajili wa Dayosisi / Diocese Management** and register the first Diocese.

Run the tests (in-memory SQLite):

```bash
php artisan test
```

> The UI loads Tailwind CSS and Alpine.js from a CDN so it runs without a Node build step.
> For offline or production use, compile them with Vite.

---

## 2. Database design (`database/migrations`)

| Table | Purpose / key constraints |
|---|---|
| `dioceses` | `code` UNIQUE, `name` UNIQUE, geography, contacts, Bishop (`leader_*`), `registration_date`, `is_active`, `created_by`/`updated_by`, timestamps, soft deletes |
| `majimbo` | **`diocese_id` FK → dioceses (RESTRICT)**, `code` UNIQUE, same descriptive columns |
| `tawis` | **`jimbo_id` FK → majimbo (RESTRICT)**, `code` UNIQUE (Tawi registration number) |
| `organizational_transfers` | `unit_type`, `jimbo_id`/`tawi_id`, `from_/to_diocese_id`, `from_/to_jimbo_id` (all FKs), `reason`, `requested_by`, `reviewed_by`, `status`, `transferred_at` |
| `organizational_registration_documents` | polymorphic (`diocese`/`jimbo`/`tawi`), private file path, type, uploader, soft deletes |
| `organizational_history` | **append-only** history; `diocese_id`/`jimbo_id` = lineage *at the time of the event*; `transfer_id` |
| `audit_logs` | every important action (user, action, old/new values, IP, user agent) |
| `code_sequences` | concurrency-safe counters for registration numbers |
| `users` (+ `role`, `diocese_id`, `jimbo_id`, `tawi_id`) | each administrator is assigned to exactly one unit matching their role |
| `members`, `financial_transactions` | minimal consumers of the hierarchy (via `tawi_id` FK) |

Design rules:

* **A Tawi stores only `jimbo_id`.** Its Diocese is always derived through the Jimbo, so the two
  can never disagree. One Diocese → many Majimbo → many Matawi (`Diocese::tawis()` is a
  has-many-through).
* Codes are **unique across all rows, including soft-deleted ones**, so a Diocese code can
  never be registered twice. Codes are permanent and do not change when a unit is transferred.
* Unit names are unique per parent (a Diocese name is unique nationally).
* Units are never hard-deleted. They are deactivated. A parent with active children cannot be
  deactivated, and nothing can be registered under, or activated beneath, an inactive parent.

Code formats (configurable in `.env` / `config/kmt.php`): `KMT-DAY-001`, `KMT-JMB-0001`,
`KMT-TAW-00001`, `KMT-MSH-000001`. A Diocese code may also be entered by hand at
registration (it is validated as unique). The generator skips values that are already taken.

---

## 3. Features → where they live

| Requirement | Implementation |
|---|---|
| A. Diocese registration menu | `DioceseController`, `resources/views/dioceses/*`, sidebar "Usajili wa Dayosisi / Diocese Management" |
| B. Jimbo registration inside each Diocese | `GET /dioceses/{diocese}/majimbo/create` → `JimboController` |
| C. Tawi registration inside each Jimbo | `GET /majimbo/{jimbo}/tawis/create` → `TawiController` (Tawi page shows membership & finance) |
| D. Automatic hierarchy | FK relationships + scoped queries (`visibleTo()`), live JSON options `org/options/*`, `<x-org-selector>` cascading component |
| E. Organizational dashboard | `/organization` → stats, inactive units, recently registered, per-Diocese report, **searchable expand/collapse tree** |
| Level dashboards | Diocese / Jimbo / Tawi show pages (users land on their own level after login) |
| F. Transfers | `TransferService`, `TransferController`, `/transfers` |
| G. Database | see §2 |
| H. Security | Policies in `app/Policies`, FormRequest `authorize()`, scope checks in `User::covers*()` / `canAssign()`, `AuditLogger` |
| Documents | private `local` disk, download only through `DocumentController` after authorization |
| History | `OrganizationActivity::record()` writes history **and** the audit log in one call |

### Using the hierarchy in other modules (projects, reports, …)

```blade
{{-- any form: cascading Dayosisi → Jimbo → Tawi, limited to the user's scope --}}
<x-org-selector level="tawi" />        {{-- or level="jimbo" / level="diocese" --}}
```

```php
// any query: only units/records the current user may see
Tawi::query()->visibleTo($user)->active()->get();
Member::query()->visibleTo($user);
// always re-validate on the backend:
abort_unless($user->coversTawi($tawi), 403);
```

---

## 4. Permission matrix

| Action | Super / National Admin | Diocese Admin | Jimbo Admin | Tawi Admin |
|---|---|---|---|---|
| Register / edit / (de)activate Diocese | ✅ | ❌ (view own) | ❌ | ❌ |
| Register Jimbo | any active Diocese | own Diocese | ❌ | ❌ |
| Edit / (de)activate Jimbo | ✅ | own Diocese | ❌ (view own) | ❌ |
| Register Tawi | ✅ | any Jimbo in own Diocese | own Jimbo | ❌ |
| Edit Tawi information | ✅ | own Diocese | own Jimbo | own Tawi |
| (De)activate Tawi | ✅ | own Diocese | own Jimbo | ❌ |
| Request Tawi transfer | ✅ | own Diocese | own Jimbo | ❌ |
| Request Jimbo transfer | ✅ | own Diocese | ❌ | ❌ |
| Approve Tawi transfer **within one Diocese** | ✅ | that Diocese | ❌ | ❌ |
| Approve cross-Diocese Tawi / any Jimbo transfer | ✅ | ❌ | ❌ | ❌ |
| Assign users | Super: all roles · National: Diocese/Jimbo/Tawi admins | Jimbo/Tawi admins in own Diocese | Tawi admins in own Jimbo | ❌ |
| Audit log | ✅ | ❌ | ❌ | ❌ |

* Nobody can approve a transfer they requested (except Super Admin).
* A user's scope is derived through relationships, so after an approved transfer the
  administrators follow the unit automatically. The previous parent's administrators lose
  access, and the history keeps a record of the old ownership.

---

## 5. Transfer workflow

1. An authorized administrator opens a Tawi or Jimbo and clicks **Omba Uhamisho**, chooses the
   new parent and gives a reason. The structure **does not change** while the request is pending.
   Only one pending request per unit is allowed.
2. The approver approves (optional notes) or rejects (reason required). The requester or a
   national administrator may cancel.
3. On approval, inside one locked DB transaction, the system:
   * confirms the structure hasn't changed since the request (stale requests are refused);
   * updates the parent foreign key;
   * writes `transferred_out` (lineage = old parent) and `transferred_in` (lineage = new parent)
     history entries, plus `parent_transferred` on every Tawi when a whole Jimbo moves;
   * writes audit log entries.

Earlier history is never rewritten. The old parent's history still shows the unit up to the
transfer.

---

## 6. Notes & next steps

* `members` and `financial_transactions` are deliberately minimal. They exist to show that the
  hierarchy feeds those modules. Extend them in their own modules.
* A **Project Management** module is not part of 3A. Link it with a `tawi_id` / `jimbo_id` /
  `diocese_id` FK and use `<x-org-selector>` / `visibleTo()` as shown above.
* Session-based web authentication. Add 2FA and password-reset mail when the authentication
  module is built.
