# Web-Based Exit Exam Preparation and Progress Tracker

St. Mary's University — Department of Computer Science

## Setup on XAMPP

1. Install PHP 8.x with PDO MySQL, mbstring and fileinfo, plus Apache and MySQL/MariaDB.
2. Clone or copy this directory into `C:\xampp\htdocs\senior-project`.
3. Copy app/config/config.example.php to app/config/config.php and adjust the database settings if needed.
4. In phpMyAdmin import `database/schema.sql`, then `database/seed_questions.sql` and `database/exit_exam_4800.sql` into the new database.
5. Check database credentials in app/config/config.php.
6. Start Apache and MySQL, then open http://localhost/senior-project/public/.

Demo accounts are for local demonstrations only.

| Role | ID | Password |
|---|---|---|
| Admin | ADMIN001 | Admin@123 |
| Instructor | STAFF018 | Staff@123 |
| Student | RCD/0253/2015 | Student@123 |

To demonstrate registration use the approved unused ID `RCD/0999/2015`. Administrators manage approved IDs and instructor subject assignments under Registration & Assignments. Replace demo accounts and IDs before deployment.

## Existing installation

To add the exit question bank to an already migrated database, back up first and import only `database/exit_exam_4800.sql`. The current installed database already includes it.

Back up the database and application first. Deploy the new code and run `database/migrations/2026_12_exam_integrity.sql` once against the existing MySQL database. The migration preserves historical records and approves existing student IDs. Assign instructor subjects in the admin panel. Older completed attempts remain readable using their original records. Older in-progress sessions have no saved question snapshots and must be restarted. Previously miscalculated scores cannot be reliably reconstructed from the old records alone.

## Exam behavior

Each new attempt stores the exact selected questions and a content snapshot. Practice gives immediate feedback and records skips. Mock answers are saved as choices are made, and the server rejects changes after the deadline. Expired attempts are finalized from saved answers when progress or reports are opened. If unattended finalization is needed, schedule `php scripts/finalize_expired.php` on the server. A failed network connection may prevent an answer from being saved before the deadline.

Readiness is 65% of the recent (up to five attempts) average plus 35% of the overall average. Completed and expired finalized attempts are included. Trend is latest score minus previous score. These are indicators, not validated predictions of national exam outcomes.

## Testing

Run `php tests/regression.php` with PDO SQLite enabled for isolated service checks. It creates a temporary database. For the optional local SQLite demonstration, build the seed database using `php tests/local_test/make_db.php` and set `SMU_DB_DRIVER=sqlite` before starting PHP. The builder replaces its local SQLite file.

See `docs/alignment-and-verification.md` for verification and remaining deployment checks.

## Deployment

Configure HTTPS on Apache or your reverse proxy, secure the database credentials, restrict filesystem access, and disable demo accounts before public use. Session cookies use HttpOnly and SameSite=Lax, with Secure enabled for direct HTTPS requests. Configure trusted proxy HTTPS handling on the server if TLS terminates at a proxy. Profile uploads require write access to `public/uploads/profiles` and protection against script execution.

The exit practice bank covers 16 courses with 300 generated questions per course. See [the question bank guide](docs/exit-question-bank.md) for course names and import instructions. Instructor content review, cross-browser accessibility testing, and the 50-user performance target still require institutional input and measured testing.
