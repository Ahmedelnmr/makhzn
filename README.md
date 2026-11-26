# Makhzn (مخزن): Inventory and Financial System

A desktop-packaged inventory and accounting system. The app runs as a Windows executable (`system.exe`) that hosts a PHP web app from the `www/` folder inside an embedded Chromium (CEF) shell, so it works offline on a shop computer.

## What's inside

- `www/`: the PHP application.
- `php/`: bundled PHP runtime.
- `cli_migrate.php`, `migrations_financial.php`, `migrations_financial_pdo.php`: database migration scripts, including the financial tables.
- `run_tests.php`, `run_scenarios.php`: test and scenario runners.
- `system.exe` and the Chromium files: the desktop launcher.

## Run

On Windows, run `system.exe`. To run the migrations from a terminal, use the bundled PHP, for example:

```bash
php\php.exe cli_migrate.php
```

## Note

The repository also contains runtime files (`debug.log`, `webcache/`, `settings.json`) that should be removed and added to `.gitignore`.

## Author

Ahmed Elnmr, https://github.com/Ahmedelnmr
