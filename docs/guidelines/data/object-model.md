---
topic: object-model
status: proposed
since: 2.0
summary: New persistent objects extend icms_ipf_Object with an icms_ipf_Handler; icms_core_Object is for existing core classes only.
---

## Rule
Model new persistent data as an `icms_ipf_Object` subclass with an `icms_ipf_Handler`, declaring every field with `initVar()`. Do not create new subclasses of `icms_core_Object` or `icms_core_ObjectHandler`.

## Do / Don't
- ✓ An IPF object and handler in a module:
  ```php
  class mod_news_Item extends icms_ipf_Object {
      public function __construct(&$handler) {
          parent::__construct($handler);
          $this->quickInitVar('item_id', XOBJ_DTYPE_INT, true);
          $this->quickInitVar('title', XOBJ_DTYPE_TXTBOX, true);
      }
  }
  class mod_news_ItemHandler extends icms_ipf_Handler {
      public function __construct(&$db) {
          parent::__construct($db, 'item', 'item_id', 'title', 'summary', 'news');
      }
  }
  ```
- ✗ `class NewsItem extends icms_core_Object` with a hand-written `icms_core_ObjectHandler` that builds its own SQL
- ✗ `XoopsObject` and `XoopsObjectHandler`

## Why
Current state on this branch (see "Counts in Why sections" in the README):

| Pattern | Classes |
|---|---|
| `extends icms_core_Object` | 17 |
| `extends icms_core_ObjectHandler` | 17 |
| `extends icms_ipf_Object` | 12 |
| `extends icms_ipf_Handler` | 12 |
| references to `XoopsObject` | 5 (in 4 files) |

The IPF (ImpressCMS Persistable Framework) gives an object its storage, forms (`getForm()`), admin tables (`icms_ipf_view_Table`), permissions and SEO support from one field definition. `icms_core_Object` only holds variables, so every class built on it needs a hand-written handler with its own SQL. The older core classes (users, groups, modules, configuration) are still built on `icms_core_Object`; this rule does not ask to convert them.

Options for the core team:
1. **IPF for all new persistent objects** (this draft).
2. **IPF for module objects, `icms_core_Object` still allowed in the core libraries**, where IPF features are rarely needed.
