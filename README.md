# Student Records API (PHP + PDO)

IT 110 – PHP CRUD API using PDO. A REST-style JSON API for student records backed by MySQL/MariaDB.

## Project structure

```
student-api/
├── api/students.php        Endpoint (routing + CRUD)
├── config/database.php     PDO connection (reads .env)
├── src/env.php             .env loader
├── src/http.php            respond(), readJsonBody(), CORS policy
├── src/validation.php      validateStudent(), parseListParams()
├── database/schema.sql     Database + table
├── import_students.php     One-time CLI importer
├── students_25.json        25 sample students
├── tests.http              Requests for VS Code REST Client
├── .env                    Local DB settings (do not commit)
└── .htaccess               Optional Apache URL rewriting
```

## Setup

1. Start MySQL/MariaDB (XAMPP). Run `database/schema.sql` in phpMyAdmin or the mysql client.
2. Edit `.env` to match your server (host, **port**, username, password). XAMPP is usually port 3306; change it if yours differs (e.g. 3307).
3. Check the driver: `php -m` must list `pdo_mysql`.
4. Import the sample data once (empty table only):
   `php import_students.php`  (XAMPP: `C:\xampp\php\php.exe import_students.php`), then delete the file.
5. Run the server from the project folder: `php -S 127.0.0.1:8000`

## Endpoints

| Operation | Method | URL | Success |
|---|---|---|---|
| Read all | GET | `/api/students.php` | 200 |
| Read one | GET | `/api/students.php?id=3` | 200 |
| Create | POST | `/api/students.php` | 201 |
| Update (full replace) | PUT | `/api/students.php?id=3` | 200 |
| Delete | DELETE | `/api/students.php?id=3` | 200 |

With Apache + `.htaccess`, `/api/students` and `/api/students/3` also work.

Collection extras (Exercise D): `?program=BSIT`, `?q=text` (first/last name), `?limit=1..100&offset=0..` (adds a `meta` object with `total`, `limit`, `offset`). They can be combined.

## Status codes

200 OK · 201 Created · 204 preflight · 400 bad id / malformed JSON / bad query parameter · 404 not found · 405 method not allowed (with `Allow` header) · 422 validation failed · 500 database error (generic message; details go to the server log).

## Test evidence

Run against all 25 imported students (HTTP method, result):

| # | Request | Status | Body (abridged) |
|---|---|---|---|
| 1 | GET all | 200 | `{"data":[…25 students…]}` |
| 2 | GET ?id=1 | 200 | Alyssa M. Reyes, BSIT, year 1 |
| 3 | GET ?id=999 | 404 | `{"error":"Student not found"}` |
| 4 | GET ?id=abc | 400 | `{"error":"id must be a positive integer"}` |
| 5 | POST valid | 201 | `Student created`, new `id` returned |
| 6 | POST empty first_name | 422 | `details.first_name` |
| 7 | POST program=BSBA, year_level=5 | 422 | `details.program`, `details.year_level` |
| 8 | POST malformed JSON | 400 | `Request body must be a valid JSON object` |
| 9 | PUT ?id=26 (BSCS, year 2) | 200 | `Student updated` |
| 10 | PUT ?id=999 | 404 | `Student not found` |
| 11 | DELETE ?id=26 | 200 | `Student deleted` |
| 12 | DELETE ?id=26 again | 404 | `Student not found` |
| 13 | PATCH | 405 | `Allow: GET, POST, PUT, DELETE, OPTIONS` |
| 14 | OPTIONS | 204 | empty body |
| 15 | ?program=BSIT | 200 | only BSIT students |
| 16 | ?limit=2&offset=2 | 200 | 2 rows + `meta` |
| 17 | ?q=san | 200 | Maria Santos |
| 18 | ?program=BSIS&q=a&limit=2 | 200 | filter + search + paging combined |
| 19 | ?limit=1000 / ?program=BSBA | 400 | `Invalid query parameters` |
| 20 | Run importer twice | – | second run: `The students table is not empty. Import cancelled.` |

Note: the automated run of these requests used a SQLite stand-in for the database (same PHP code, only `config/database.php` swapped) because no MySQL server was available where this was built. Re-run `tests.http` against your own MySQL/MariaDB to record your own results.

## Lab answers

**Exercise B-9: Why prepared statements?** Values are sent to the database separately from the SQL text, so user input can never be interpreted as SQL. This prevents SQL injection (e.g. `1; DROP TABLE students`) and also handles quoting and types correctly.

**Exercise C-13: `program=BSBA`, `year_level=5`** The API returns HTTP 422 `Validation failed` with `details.program: "Must be BSIT, BSIS, or BSCS."` and `details.year_level: "Must be an integer from 1 to 4."`. Nothing is written to the database.

**Exercise D-18: Authentication and authorization design (administrator role)**

- Add a `users` table (`id`, `username`, `password_hash` from `password_hash()`, `role` of `admin` or `viewer`).
- `POST /api/login` verifies the password with `password_verify()` and returns a short-lived token (JWT or random token stored server-side) with the role.
- Clients send `Authorization: Bearer <token>`; the endpoint rejects a missing/invalid/expired token with **401**.
- Authorization: `GET` is allowed for any authenticated user; `POST`, `PUT`, `DELETE` require `role = admin`, otherwise **403**.
- Serve only over HTTPS, rate-limit `/login`, log admin actions, and keep secrets in environment variables.

## Security notes

Prepared statements everywhere; server-side validation of every field; raw errors are logged, never returned; credentials live in `.env` (blocked by `.htaccess`, ignored by git); CORS allows only the origin in `ALLOWED_ORIGIN`. Before real deployment, add authentication, rate limiting, HTTPS, and move `config/` and `src/` outside the public web root.

## Completion checklist

- [x] Database created with the expected columns and constraints
- [x] PDO connection works and exceptions are handled
- [x] GET collection and GET by id return JSON
- [x] POST creates a record and returns 201
- [x] PUT updates an existing record and handles missing IDs
- [x] DELETE removes an existing record and handles missing IDs
- [x] Validation rejects invalid names, programs, and year levels
- [x] Prepared statements used for all user-controlled SQL values
- [x] Errors use consistent JSON responses and do not expose internals
- [x] Tested with valid and invalid requests
