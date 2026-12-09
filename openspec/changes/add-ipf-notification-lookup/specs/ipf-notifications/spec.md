## Purpose

Lets an IPF module provide the notification item lookup and trigger notification events without writing a lookup file or building the standard mail tags by hand.

## ADDED Requirements

### Requirement: Lookup through an IPF handler
When a module's notification configuration has no `lookup_func` and the category has a `handler` key or the configuration has a `lookup_handler` key, the core SHALL look up a notification item through that IPF handler of the module. The category's `handler` SHALL take precedence over `lookup_handler`. For an existing item the lookup SHALL return the item's identifier value in display format as the name and `getItemLink(true)` as the URL.

#### Scenario: Module-wide handler
- **WHEN** the content module's notification configuration has `'lookup_handler' => 'content'` and a notification for item 12 of category `page` is looked up
- **THEN** the name is the display value of the identifier field of content 12 and the URL is its item URL

#### Scenario: Category handler
- **WHEN** the downloads configuration has `'lookup_handler' => 'download'` and the category `category` has `'handler' => 'category'`
- **THEN** items of category `category` are looked up through the category handler and items of other categories through the download handler

#### Scenario: Global or empty item
- **WHEN** the item id is 0 or the category is `global`
- **THEN** the lookup returns an empty name and an empty URL

#### Scenario: Deleted item
- **WHEN** the item no longer exists
- **THEN** the lookup returns an empty name and an empty URL, and no error is raised

### Requirement: Lookup function keeps precedence
When a module's notification configuration names a `lookup_func` whose file and function exist, the core SHALL use that function as before this change, also when a `lookup_handler` is set.

#### Scenario: Existing module
- **WHEN** imblogging's configuration keeps `lookup_file` and `lookup_func`
- **THEN** its notifications show the same names and URLs as before this change

### Requirement: One lookup for all callers
The core SHALL provide the item lookup as one method of the notification handler. Sending notifications and the system notifications block SHALL both use it, so a module configured with `lookup_handler` shows the item names and URLs in mails and in the block.

#### Scenario: Notifications block
- **WHEN** a user who follows content page 12 opens the notifications block, and content uses `lookup_handler`
- **THEN** the block shows the page's title linked to its URL

#### Scenario: Mail tags
- **WHEN** an event is triggered for content page 12, and content uses `lookup_handler`
- **THEN** the mail tags `X_ITEM_NAME` and `X_ITEM_URL` hold the page's title and URL

### Requirement: Triggering events from an IPF object
An IPF entity SHALL provide `notify($event, $category = 'global', $extraTags = [], $userList = [])`, which triggers the notification event for the module of the entity's handler. The item id SHALL be 0 for the category `global` and the object's id for other categories. The extra tags passed SHALL be added to standard tags: `ITEM_TITLE` and `ITEM_URL`, and `<ITEM>_TITLE` and `<ITEM>_URL`, where `<ITEM>` is the handler's item name in upper case. An extra tag with the same name SHALL replace the standard one.

#### Scenario: Global event
- **WHEN** content page 12 calls `notify('content_published')` from a block on another module's page
- **THEN** the event `content_published` of the content module is triggered for category `global` and item 0, with `CONTENT_TITLE` and `ITEM_TITLE` set to the page's title and `CONTENT_URL` and `ITEM_URL` set to its URL

#### Scenario: Item category
- **WHEN** content page 12 calls `notify('page_updated', 'page')`
- **THEN** the event is triggered for category `page` and item 12

#### Scenario: Extra tags
- **WHEN** `notify('content_published', 'global', ['ITEM_TITLE' => 'X', 'AUTHOR' => 'anna'])` is called
- **THEN** the mail tags have `ITEM_TITLE` set to `X` and `AUTHOR` set to `anna`
