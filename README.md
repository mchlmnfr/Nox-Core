# Nox-Core

A reusable foundation for secure enterprise applications: settings, modules, permissions, audit log and database changes. Copy it, set the identity of your system and add business modules without changing the core.

**Status: version 0.1.0, foundation only.** Sign-in, users, roles, notifications, file storage and the administration screens are not built yet. Do not use it in production.

## What it needs

- PHP 8.1.26 with `intl`, `mbstring`, `pgsql`, `sodium` and `curl`
- PostgreSQL (tested on 17)
- Apache with `mod_rewrite`
- Composer 2 and Git. Composer needs Git to apply the security fixes.

PHP 8.1 no longer receives security updates. See [SECURITY.md](SECURITY.md).

## Try it on Windows

The ready-to-use ZIP already holds every package and security fix, so it needs no Composer or Git. WampServer with PHP 8.1 and PostgreSQL must be installed.

1. Extract it outside the `www` folder, for example to `C:\NoxCore`.
2. Double-click `start-local.bat` and type the PostgreSQL administrator password when asked. The first start creates a database named `nox_core`.

The trial runs at http://localhost:8080 in development mode, without Apache. It connects as the schema owner, so use it only on your own computer. This file is not tested on Windows yet.

## Install on a server

These steps were tested on Linux containers. They are not tested on Windows with WAMP yet.

1. Install the packages. The installation stops if a security fix is missing.

   ```
   composer install --no-dev
   ```

2. Create an empty database. A database administrator then runs `core/Database/Scripts/setup_1_owner_and_schema.sql` with `psql` on it and sets both passwords with `\password`.

3. Copy `.env.example` to `.env`. Fill in the address, the database name and a key file path outside this folder.

4. Create the key, then encrypt both passwords and paste the results into `.env`. The web server account must be able to read the key file and write to `writable`.

   ```
   php spark nox:create-key
   php spark nox:encrypt-secret
   ```

5. Create the tables.

   ```
   php spark nox:migrate
   ```

6. After approval of its rights, the administrator runs `core/Database/Scripts/setup_2_application_rights.sql`.

7. Install the modules.

   ```
   php spark nox:modules install
   ```

8. Point the Apache site at the `public` folder, never at the project folder. Allow `.htaccess` there with `AllowOverride All`. Production always uses HTTPS.

`/health` answers `{"status":"ok"}` when the application and its database work.

## Folders

| Folder | Content |
| --- | --- |
| `app` | Your project's configuration, module list and default settings |
| `core` | The foundation. Do not change it in a project |
| `modules` | Your business modules |
| `patches` | Security fixes for the framework |
| `public` | The only folder the web server shows |
| `tests`, `tools` | Automated tests and checks |

## Add a module

1. Create `modules/<Name>/Manifest.php`, extending `Nox\Core\Foundation\Modules\ModuleManifest`. `core/Modules/SystemParameters/Manifest.php` is an example.
2. Add the class to `$modules` in `app/Config/Nox.php`.
3. Run `php spark nox:modules install <key>` and `php spark nox:modules enable <key>`.

Each route needs either `['permission' => 'module.resource.action']` or `['is_public' => true]`. A route with neither is refused.

To change a default setting for your project, use `$settingOverrides` in `app/Config/Nox.php`. A value outside the limits of the setting is ignored.

## Test

Tests need an empty PostgreSQL database with the schema from step 2. They delete everything in that schema. Grant `nox_core_app` to `nox_core_owner` there, so that a test can act as the application account.

Set `database.tests.hostname`, `database.tests.database`, `database.tests.username` and `database.tests.password`, then run:

```
composer install
composer test
composer check
```

`composer check` looks for missing fixes, banned features, coding standard problems and new security advisories.

## License

Apache License 2.0, see [LICENSE](LICENSE). CodeIgniter and the files taken from it are under the MIT License, see [docs/THIRD_PARTY.md](docs/THIRD_PARTY.md).
