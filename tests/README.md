# Project tests

## Regression checks

From the project root, run `php tests/regression.php` with PDO SQLite enabled.
The script creates an isolated temporary database and checks registration,
question selection, scoring, mock expiry, readiness and trends.
It uses the local configuration when present and the example configuration
on a fresh checkout.

## Optional SQLite demonstration

The standard installation uses XAMPP and MySQL. For an offline demonstration,
the SQLite builder imports the schema, original seed and the additional
4,800-question bank.

The builder replaces `tests/local_test/smu_exit_exam.sqlite` if it already
exists. Back up that file first if it contains data you want to keep.

Run from the project root in PowerShell.

```powershell
php tests/local_test/make_db.php
$env:SMU_DB_DRIVER = "sqlite"
php -S 127.0.0.1:8080 -t public tests/local_test/router.php
```

Open http://127.0.0.1:8080. Stop the server with Ctrl+C and remove the
environment variable with `Remove-Item Env:SMU_DB_DRIVER` when finished.
The generated SQLite file is excluded from Git.
