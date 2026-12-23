# Security

## Known risk

This project stays on PHP 8.1.26 by decision of its owner. PHP 8.1 has reached its end of life, so new flaws in PHP itself are not fixed. CodeIgniter fixes its current advisories only in versions that need PHP 8.2 or later.

## CodeIgniter 4.6.5

28 published advisories affect this version. `tools/advisories.json` records what was done about each one.

- **18 are fixed here.** The fixes in `patches/codeigniter4-framework` are ported from CodeIgniter 4.7. Each has a test in `tests/Security/PortedFixTest.php` that fails without the fix.
- **10 concern features that this project bans.** `composer check` fails when code uses one:
  - the View parser, including `renderString()`
  - `deleteBatch()`
  - file sessions
  - `auto_link()`
  - Auto Routing
  - filters limited to HTTP methods

Composer continues silently when its patch plugin is turned off, for example when it runs as root. For that reason `tools/CheckPatches.php` runs after every install and stops it if any fix is missing.

Run `composer check` regularly. It fails when a new advisory appears that nobody has handled.

## Rules in the code

- Every route is closed unless it is public on purpose or names a permission.
- A permission counts only for an active user, through an active role, in an enabled module.
- The application's database account cannot change tables or the audit log.
- Passwords in `.env` are encrypted. Production refuses plain ones.
- The audit log hides passwords, tokens and similar fields by name.
- Error pages show a reference and no details. The log holds the same reference.

## Report a problem

Report a vulnerability privately to the owner of this repository. Do not open a public issue.
