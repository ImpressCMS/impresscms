---
topic: preloads-and-events
status: proposed
since: 2.0
summary: Hook into core behaviour with a preload class (extends icms_preload_Item) or icms_Event::attach(), never by editing core files.
---

## Rule
To react to the core, add a preload: a class that extends `icms_preload_Item` with `event<Name>()` methods, in `plugins/preloads/` for site-wide behaviour or in `modules/<dirname>/preload/` for one module. Use `icms_Event::attach()` for events that libraries trigger with `icms_Event::trigger()`. Never change core files to add behaviour that a preload or event can add.

## Do / Don't
- ✓ A site-wide preload:
  ```php
  // plugins/preloads/myfeature.php
  class IcmsPreloadMyfeature extends icms_preload_Item {
      public function eventBeforeFooter(): void {
          // ...
      }
  }
  ```
- ✓ A module preload in `modules/news/preload/news.php`, which only runs on that module's requests
- ✗ Adding a call for a module to `header.php`, `footer.php` or `include/common.php`

## Why
Current state on this branch (see "Counts in Why sections" in the README):

| Pattern | Occurrences | Files |
|---|---|---|
| `extends icms_preload_Item` | 9 | 9 |
| `triggerEvent(` (preload events fired) | 27 | 13 |
| `icms_Event::attach(` | 15 | 7 |
| `icms_Event::trigger(` | 11 | 6 |

There are two mechanisms. Preloads (`icms_preload_Handler`) are found by scanning `plugins/preloads/` and the module's `preload/` folder, and the core fires them by name with `icms::$preload->triggerEvent()`, for example `startCoreBoot`, `finishCoreBoot` and `beforeFooter`. `icms_Event` is a lighter event bus that core services use, for example `loadService`.

The class name is not free: `icms_preload_Handler::getClassName()` expects `IcmsPreload` followed by the file name with a capital first letter, so `plugins/preloads/myfeature.php` must define `IcmsPreloadMyfeature`.

Open points: whether the two mechanisms should be merged in a later version, and a list of the available preload events, which would help as a separate reference.
