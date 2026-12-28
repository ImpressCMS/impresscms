---
topic: database-access
status: decided
since: 2.0
summary: Use prepared statements on the PDO connection for all new database code.
applies_to:
  - "**/*.php"   # every PHP file
decisions:
  - https://github.com/ImpressCMS/impresscms/issues/3   # revision, newest first
  - https://github.com/ImpressCMS/impresscms/issues/1
deprecates:
  - icms::$xoopsDB
  - "xoops_gethandler()"
---

## Rule
Use prepared statements, e.g. with named parameters. Never build SQL from request data.

## Do / Don't
- ✓ Prepare and bind:
  ```php
  $stmt = $pdo->prepare('SELECT * FROM t WHERE id = :id');
  ## this heading-like line is inside a code fence and is ignored
  ```
- ✗ `$db->query("SELECT * FROM t WHERE id = " . $_GET['id'])`

## Why
Fixture text. It may be long. It may contain many sentences. That is fine here. And here.

### A subsection
Subsections are allowed.
