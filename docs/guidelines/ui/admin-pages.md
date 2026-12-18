---
topic: admin-pages
status: proposed
since: 2.0
summary: Admin pages check admin rights first, wrap output in icms_cp_header()/icms_cp_footer(), and list IPF objects with icms_ipf_view_Table.
applies_to:
  - "modules/*/admin/**"
---

## Rule
An admin page first stops anyone who is not an admin of the module, then wraps all its output between `icms_cp_header()` and `icms_cp_footer()`. List IPF objects with `icms_ipf_view_Table`, and protect every action that changes data with a token check.

## Do / Don't
- ✓ The access check before any output:
  ```php
  if (!is_object(icms::$user) || !is_object(icms::$module) || !icms::$user->isAdmin(icms::$module->getVar('mid'))) {
      exit('Access Denied');
  }
  icms_cp_header();
  $table = new icms_ipf_view_Table(icms_getModuleHandler('item', 'news'));
  $table->render();
  icms_cp_footer();
  ```
- ✗ `xoops_cp_header()` and `xoops_cp_footer()`
- ✗ Echoing HTML before `icms_cp_header()`, or a page without the admin check

## Why
Current state on this branch (see "Counts in Why sections" in the README):

| Pattern | Occurrences | Files |
|---|---|---|
| `icms_cp_header(` | 103 | 34 |
| `icms_cp_footer(` | 94 | 33 |
| `xoops_cp_header(` / `xoops_cp_footer(` | 0 | 0 |
| `icms_ipf_view_Table` | 14 | 11 |

The core is consistent on `icms_cp_header()` and `icms_cp_footer()`. What differs between pages is the access check (some rely on the include file that loads the page, some repeat it) and whether listings are built by hand or with `icms_ipf_view_Table`. The example check is the one used in `modules/system/admin/autotasks/main.php`.

Open points: which include a module's admin page should start with (`include/cp_header.php`, or the module's own `admin/admin_header.php`), and whether the access check belongs in that include rather than in every page.
