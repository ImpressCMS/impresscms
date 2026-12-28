## 1. Core lookup

- [ ] 1.1 Add `lookupItem(\Icms\Module\Entity $module, string $category, int $itemId): array` to `htdocs/libraries/Icms/Data/Notification/Handler.php`:
  - Order: `lookup_func` first, then the category `handler`, then `lookup_handler`.
  - Return empty values for item 0, `global`, a missing handler or a missing item.
  - Cache results per module and item.
- [ ] 1.2 Use `lookupItem()` in `triggerEvent()` for `X_ITEM_NAME`/`X_ITEM_URL`, and keep the placeholders when the result is empty
- [ ] 1.3 Use `lookupItem()` in the notifications block in `htdocs/modules/system/blocks/system_blocks.php`, and keep `_NOT_NAMENOTAVAILABLE` when the name is empty

## 2. IPF entity

- [ ] 2.1 Add `notify($event, $category = 'global', $extraTags = [], $userList = [])` to `htdocs/libraries/Icms/Ipf/Entity.php`:
  - Use the handler's module id.
  - The item id is 0 for `global` and `id()` otherwise.
  - Set the standard tags `ITEM_TITLE`, `ITEM_URL`, `<ITEM>_TITLE` and `<ITEM>_URL`, with the extra tags taking precedence.

## 3. Tests

- [ ] 3.1 Unit tests for `lookupItem()`:
  - module-wide handler;
  - category handler taking precedence;
  - `lookup_func` taking precedence;
  - item 0, the `global` category, and a deleted item;
  - a handler name that does not exist.
- [ ] 3.2 Unit tests for `notify()` with a stub notification handler:
  - module id, item id for `global` and for other categories;
  - the standard tags and extra tags overriding them;
  - a call from a context where `icms::$module` is another module.

## 4. Documentation

- [ ] 4.1 Write a guideline topic on notifications in IPF modules (`lookup_handler`, `handler`, `notify()`, and the migration from lookup files) with the `icms-guideline-draft` skill
- [ ] 4.2 Add an entry to `docs/changelog.md`

## 5. Verification

- [ ] 5.1 Run the unit test suite
- [ ] 5.2 On a local 2.1 site, with a content branch that uses `lookup_handler` and `notify()`:
  - Publish a page and check the mail in the mail catcher for the title and URL.
  - Follow a page and check the notifications block.
- [ ] 5.3 Check that imblogging (with its lookup function) sends and lists notifications as before
