## Context

See proposal.md for the motivation and specs/ipf-notifications/spec.md for the behaviour.

On `main`:

- **Sending (`triggerEvent()`):** `Icms\Data\Notification\Handler::triggerEvent($category, $item_id, $event, $extra_tags, $user_list, $module_id, $omit_user_id)` works like this:
  - It falls back to `icms::$module` when no module id is given.
  - It includes `modules/<dir>/<lookup_file>` and calls `<lookup_func>($category, (int) $item_id)`.
  - It sets `X_ITEM_NAME` and `X_ITEM_URL` from the result, with placeholders when there is none.
- **The system notifications block** (`modules/system/blocks/system_blocks.php`, around line 668) repeats the include and the call. It shows `_NOT_NAMENOTAVAILABLE` when there is no function.
- **Category configuration:** categories in `$modversion['notification']['category']` have `name`, `title`, `description`, `subscribe_from`, and optionally `item_name` and `allow_bookmark`.
- **Handler loading:** `icms_getModuleHandler($name, $dirname)` loads module handlers.

2.1 must stay PHP 7.4 compatible.

## Goals / Non-Goals

**Goals:**
- An IPF module needs no lookup file and no hand-built title and URL tags.
- One place in the core does the item lookup.

**Non-Goals:**
- Declaring notification categories and events (they stay in `icms_version.php`).
- "Notify on first publication" with a `notification_sent` flag. That is P11 (publication fields), which can build on `notify()`.
- Comments' item lookup (`comments` configuration).

## Decisions

### Configuration keys instead of a fixed convention
The new keys are `lookup_handler` at module level and `handler` per category. A module with one item type sets one key. A module with several item types per category (downloads: category and download) sets `handler` per category.

*Alternative:* derive the handler from the category name. Rejected: categories are often named `global`, `article` or `category`, and those names do not have to match handler names.

### `lookupItem()` on the notification handler
It is a public method: `lookupItem(\Icms\Module\Entity $module, string $category, int $itemId): array`, returning `['name' => ..., 'url' => ...]`. Its order is:

1. The configured `lookup_func`, with the same include as now, so existing modules behave the same.
2. The configured handler.
3. Otherwise an empty array, so the callers keep their placeholders.

The method catches the case where the handler cannot be loaded or the item does not exist, and returns empty values instead of an error, because a notification for a deleted item must not break the mail run or the block. Both callers use the method. The block keeps its per-module caching by caching per module and item inside the method.

### `notify()` on the entity, not on the handler
The object knows its id, title and URL, so `$obj->notify('content_published')` reads naturally. `notify()` passes `$this->handler->getModuleInfo()->getVar('mid')` explicitly. This removes the dependency on `icms::$module`, which is wrong in blocks and in cross-module code.

The standard tags cover two kinds of mail templates:
- `ITEM_TITLE` and `ITEM_URL` for new templates;
- `<ITEM>_TITLE` and `<ITEM>_URL`, which keep content's existing templates (`CONTENT_TITLE`, `CONTENT_URL`) working without changes.

The title is taken in display format, so a formatter (P8) applies.

### No change to the event declarations
Categories and events remain in `icms_version.php`. The analysis lists declarative module definitions as P19.

## Risks / Trade-offs

- **[A module sets both `lookup_func` and `lookup_handler`]**
  - The function wins, as specified. This is documented, so that migrating means removing the function keys.
- **[The handler's `getItemLink(true)` returns HTML-escaped `&amp;` in URLs]**
  - The URL is used as is, which is the same as content's current mails. Unescaping is not part of this change.
- **[Loading a handler for every notification in the block]**
  - The handler is loaded once per module and cached by `icms_getModuleHandler()`. There is one `get()` per item, the same as the current lookup functions.

## Migration Plan

- No database changes.
- Module adoption (content 2.0.0, separate repository):
  1. Delete `include/notification.inc.php`.
  2. In `icms_version.php`, replace `lookup_file`/`lookup_func` with `'lookup_handler' => 'content'`.
  3. Replace `sendNotifContentPublished()` with `$obj->notify('content_published')` in `afterSave()`.
- Rollback: revert the change. Modules that adopted `lookup_handler` lose item names in mails until they restore their lookup function. They declare ImpressCMS 2.1 with this change through `add-module-core-requirement`.
