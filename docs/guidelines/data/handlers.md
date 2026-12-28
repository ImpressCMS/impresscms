---
topic: handlers
status: proposed
since: 2.0
summary: Get core handlers with icms::handler('icms_...') and module handlers with icms_getModuleHandler(); never instantiate handlers directly.
---

## Rule
Get a core handler with `icms::handler('icms_<name>')` and a module handler with `icms_getModuleHandler('<name>', '<dirname>')`. Never create a handler with `new`, and never use the XOOPS functions `xoops_gethandler()` or `xoops_getmodulehandler()`.

## Do / Don't
- ✓ `$member_handler = icms::handler('icms_member');`
- ✓ `$item_handler = icms_getModuleHandler('item', 'news');`
- ✗ `$member_handler = xoops_gethandler('member');`
- ✗ `$item_handler = new mod_news_ItemHandler(icms::$xoopsDB);`

## Why
Current state on this branch (see "Counts in Why sections" in the README):

| Pattern | Occurrences | Files |
|---|---|---|
| `icms::handler(` | 393 | 106 |
| `icms_getModuleHandler(` | 50 | 32 |
| `xoops_gethandler(` | 2 | 1 |
| `xoops_getmodulehandler(` | 0 | 0 |

Both functions cache one instance per handler, so all code shares the same handler and its object cache. `icms::handler()` resolves `<name>Handler` or `<name>_Handler` through the autoloader. `icms_getModuleHandler()` resolves `mod_<dirname>_<Name>Handler` for IPF modules and falls back to the module's `class/` folder for older modules. Creating a handler with `new` bypasses that cache and ties the code to the constructor signature.

The core is already consistent here; the rule mainly protects against XOOPS-era examples, which use `xoops_gethandler()`.

Open point: `icms::handler()` can also load module classes (for example `icms::handler('mod_news_Item')`) because module class paths are registered at boot. The core team can decide to make that the single way and leave `icms_getModuleHandler()` for older modules.
