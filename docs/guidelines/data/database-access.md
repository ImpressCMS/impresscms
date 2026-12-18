---
topic: database-access
status: proposed
since: 2.0
summary: Read and write data through handlers and criteria; for raw SQL use prepared statements on icms::$db, never request data concatenated into SQL.
---

## Rule
Access data through the object handlers and `icms_db_criteria_*` wherever a handler exists. When raw SQL is unavoidable, use a prepared statement on `icms::$db` and get table names from `icms::$xoopsDB->prefix()`. Never put request data into an SQL string, quoted or not.

## Do / Don't
- ✓ A handler with criteria:
  ```php
  $criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item('uid', $uid));
  $items = icms_getModuleHandler('item', 'news')->getObjects($criteria);
  ```
- ✓ Raw SQL as a prepared statement:
  ```php
  $stmt = icms::$db->prepare('SELECT title FROM ' . icms::$xoopsDB->prefix('news_item') . ' WHERE uid = :uid');
  $stmt->execute([':uid' => $uid]);
  ```
- ✗ `icms::$xoopsDB->query("SELECT * FROM " . icms::$xoopsDB->prefix('news_item') . " WHERE uid = " . $_GET['uid'])`
- ✗ `icms::$xoopsDB->quoteString($_POST['title'])` inside a hand-built query, for new code

## Why
Current state on this branch (see "Counts in Why sections" in the README):

| Pattern | Occurrences | Files |
|---|---|---|
| `icms::$xoopsDB` (legacy wrapper) | 686 | 71 |
| `->query(` / `->queryF(` on it | 140 / 54 | 56 / 5 |
| `->quoteString(` | 147 | 29 |
| `icms_db_criteria_*` | 730 | 86 |
| `icms::$db` (PDO) | 4 | 4 |
| `->prepare(` | 1 | 1 |

`icms::$db` is an `icms_db_Connection`, which extends `PDO`. `icms::$xoopsDB` is `icms_db_legacy_PdoDatabase`, a XOOPS-compatible wrapper around that same connection; it adds `prefix()`, `query()`, `queryF()` and `quoteString()`. The installer only offers the `pdo.mysql` connection type, so `icms::$db` is available on every 2.x site that the installer set up. `icms::$db` is `NULL` when `XOOPS_DB_TYPE` does not start with `pdo.`, which can only happen on a site whose `mainfile.php` was written by hand or for an older version.

Handlers are themselves constructed with `icms::$xoopsDB`, so the rule does not ask anyone to stop using handlers; it is about the SQL that new code writes by hand. Almost all of that SQL today is built with string concatenation and `quoteString()`, which is where SQL injection comes from.

Options for the core team:
1. **Prepared statements on `icms::$db`** (this draft). Standard PDO, nothing new to build. The table prefix still comes from the legacy wrapper, which is awkward.
2. **Keep `icms::$xoopsDB` with `quoteString()`** as the standard. Consistent with existing code, but escaping by hand is error-prone.
3. **Add a prepared-statement API with prefix support** to the core (for example on `icms_db_Connection`) and make that the rule once it exists.

Open points: whether `prefix()` should move to `icms::$db`, and whether `queryF()` (which bypasses the read-only protection for GET requests) needs its own rule.
