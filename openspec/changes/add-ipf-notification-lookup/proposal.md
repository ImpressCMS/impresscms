## Why

A module's notifications need two pieces of module code. The first is a lookup function in a separate file, `include/notification.inc.php`, named in `icms_version.php`. It turns a category and item id into the item's name and URL. The second is a method that triggers an event with the module id and mail tags.

For IPF modules both pieces only repeat what the handler already knows:

- **The lookup:** the item comes from `get($id)`, its name from the identifier field, and its URL from `getItemLink(true)`. content, imblogging, news and downloads each ship a lookup file of 30–55 lines that does exactly that. content's version returns nothing for its items at all.
- **Triggering an event:**
  - content's `sendNotifContentPublished()` looks the module up by directory name and builds the title and URL tags by hand.
  - It also relies on `triggerEvent()` falling back to `icms::$module`, which is the wrong module when the code runs outside the module's own pages.

The lookup code is also duplicated in the core: `Notification\Handler::triggerEvent()` and the system notifications block each include the file and call the function themselves.

This is P14 of the IPF extensions planned to slim down the content module.

## What Changes

- **New `lookup_handler` key** in a module's notification configuration. It names an IPF handler of the module, for example `'lookup_handler' => 'content'`.
  - When it is set and no `lookup_func` is set, the core gets the item through that handler and returns the identifier value as the name and `getItemLink(true)` as the URL.
  - A category can name its own handler with a `handler` key, which takes precedence over `lookup_handler`.
  - An item id of 0, the `global` category, or an item that no longer exists returns an empty name and URL, as the hand-written functions do now.
- **One core method for the lookup:** `Notification\Handler::lookupItem($module, $category, $itemId)` does the lookup. `triggerEvent()` and the system notifications block both use it.
  - A configured `lookup_file`/`lookup_func` keeps working and takes precedence, so existing modules are not affected.
- **New `notify($event, $category = 'global', $extraTags = [], $userList = [])` on IPF entities.**
  - It triggers the event for the handler's own module.
  - The item id is 0 for the `global` category and the object's id otherwise.
  - It adds standard mail tags for the item's title and URL, plus the module's extra tags.
- Not breaking.

## Capabilities

### New Capabilities
- `ipf-notifications`: the notification item lookup through an IPF handler, and triggering notification events from IPF objects.

### Modified Capabilities
<!-- none: openspec/specs/ has no existing capabilities -->

## Impact

- **Code:**
  - `htdocs/libraries/Icms/Data/Notification/Handler.php`: new `lookupItem()`, used by `triggerEvent()`.
  - `htdocs/modules/system/blocks/system_blocks.php`: the notifications block uses `lookupItem()`.
  - `htdocs/libraries/Icms/Ipf/Entity.php`: new `notify()`.
- **Tests:** unit tests in `htdocs/tests/Unit/Data/Notification` and `htdocs/tests/Unit/Ipf`.
- **Modules:** opt-in.
  - The content module (content 2.0.0, separate repository) deletes `include/notification.inc.php`.
  - In its `icms_version.php`, it replaces `lookup_file`/`lookup_func` with `'lookup_handler' => 'content'`.
  - It replaces `sendNotifContentPublished()` with `$obj->notify('content_published')`.
  - imblogging, news and downloads can drop their lookup files the same way.
- **Compatibility:** PHP 7.4 compatible. No database changes. Requires ImpressCMS 2.1; not backported to `2.0.x`.
