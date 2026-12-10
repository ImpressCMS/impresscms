---
topic: module-metadata
status: proposed
since: 2.0
summary: Describe a module in icms_version.php; do not add a xoops_version.php to new modules.
applies_to:
  - "modules/*/icms_version.php"
  - "modules/*/xoops_version.php"
---

## Rule
A module's metadata (`$modversion`) lives in `icms_version.php`. New modules do not ship a `xoops_version.php`, and existing modules keep theirs only as a one-line include of `icms_version.php`.

## Do / Don't
- ✓ `modules/news/icms_version.php` that defines `$modversion`
- ✓ For an existing module that still needs it: a `xoops_version.php` containing only `include __DIR__ . '/icms_version.php';`
- ✗ Metadata in `xoops_version.php` only
- ✗ Two files that each define parts of `$modversion`

## Why
The core reads `icms_version.php` first and only falls back to `xoops_version.php` when it is missing (`icms_module_Object::loadInfo()` and `icms_module_Handler`). The system module has both files, and its `xoops_version.php` only includes `icms_version.php`.

A `xoops_version.php` was useful while modules had to run on both XOOPS and ImpressCMS. ImpressCMS 2.x modules use ImpressCMS-only APIs, so the second file adds nothing but confusion about which one is authoritative.

To check before deciding: whether anything outside the core (themes, third-party installers, the module repository on impresscms.org) still looks for `xoops_version.php`.
