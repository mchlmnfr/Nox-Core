# QMS compliance

This file maps the 23 items of the QMS code review checklist to evidence in this repository. It does not claim compliance. **Every item is Pending Verification** until a QMS reviewer confirms it.

"Provisional" means the official format was not available, so a simple one was used.

| Item | Topic | Evidence | Status |
| --- | --- | --- | --- |
| 1 | Function names | `tools/CheckSource.php`. Names fixed by PHP, CodeIgniter or PHPUnit are exempt. | Pending Verification |
| 2 | Property names | Not checked automatically. Database columns are exempt. | Pending Verification |
| 3 | Boolean names | Not checked automatically. | Pending Verification |
| 4 | Constant names | Not checked automatically. | Pending Verification |
| 5 | Comment at the start of a program | `tools/CheckSource.php`. Header format is provisional. | Pending Verification |
| 6 | Unnecessary comments | Needs a reviewer. | Pending Verification |
| 7 | Comment on each block | `tools/CheckSource.php`. Format is provisional. | Pending Verification |
| 8 | Braces | `tools/CheckSource.php` | Pending Verification |
| 9 | Indentation | Needs a reviewer. | Pending Verification |
| 10 | One statement per line | Needs a reviewer. | Pending Verification |
| 11 | Local and global names | No global variables, `tools/CheckSource.php` | Pending Verification |
| 12 | Styles in linked files | `tools/CheckSource.php`. HTML emails are exempt. | Pending Verification |
| 13 | Values as parameters | Needs a reviewer. | Pending Verification |
| 14 | Separate connection settings | `.env.example`, `app/Config/Database.php` | Pending Verification |
| 15 | Encrypted connection passwords | `core/Foundation/Security/SecretBox.php`, `tests/Unit/FoundationTest.php` | Pending Verification |
| 16 | Column names without table name | `core/Database/Scripts` | Pending Verification |
| 17 | Column names without data type | `core/Database/Scripts`. The session column `timestamp`, which CodeIgniter needs, is exempt. | Pending Verification |
| 18 | GRANT statements | Only in `setup_2_application_rights.sql`, marked as needing approval. | Pending Verification |
| 19 | SQL keywords | `core/Database/Scripts` | Pending Verification |
| 20 | Schema owner | `setup_1_owner_and_schema.sql`. Names are placeholders. | Pending Verification |
| 21 | Object names | Provisional. | Pending Verification |
| 22 | Script logs | `core/Foundation/Database/ScriptRunner.php`, `tests/Integration/FoundationDatabaseTest.php` | Pending Verification |
| 23 | Script format | Provisional. | Pending Verification |

CodeIgniter's own files in `app`, `public` and `spark` keep the framework's style.
