## Purpose

Lets an IPF handler leave out constructor arguments that follow from its class name and location, so a handler states only what differs from the conventions and does not hard-code its module name.

## ADDED Requirements

### Requirement: Optional constructor arguments
An IPF handler SHALL be constructible with only the database connection. Each of the item name, key field, identifier field, summary field and module name SHALL be optional. A value that is passed SHALL always be used as given.

#### Scenario: All arguments passed
- **WHEN** a handler calls `parent::__construct($db, 'content', 'content_id', 'content_title', 'content_body', 'content')`
- **THEN** its item, key, identifier, summary, module, table and object class are the same as before this change

#### Scenario: Only the database
- **WHEN** the handler class `mod_content_ContentHandler` in `modules/content/class/ContentHandler.php` calls `parent::__construct($db)`
- **THEN** its item is `content`, its module is `content`, its table is the prefixed `content_content`, its key is `content_id`, its identifier is `content_title` and its object class is `mod_content_Content`

### Requirement: Module name from the module directory
When no module name is passed, the handler SHALL use the name of the module directory that contains the handler's class file (the directory directly under the modules folder). When the class file is not inside the modules folder, the handler SHALL use the module part of its class name (`mod_<module>_<Item>Handler`).

#### Scenario: Directory name differs from the class prefix
- **WHEN** the class file of `mod_content_ContentHandler` is `modules/pages/class/ContentHandler.php` and the handler is constructed with only the database
- **THEN** its module is `pages`, its table is the prefixed `pages_content`, and its module path and URL point to `modules/pages/`

#### Scenario: System module handler
- **WHEN** a handler class file lives in `modules/system/admin/<name>/class/` and no module name is passed
- **THEN** its module is `system`

### Requirement: Item name from the class name
When no item name is passed, the handler SHALL use its class name without the `mod_<module>_` prefix and without the `Handler` suffix, in lower case.

#### Scenario: Item from class name
- **WHEN** `mod_downloads_CategoryHandler` is constructed without an item name
- **THEN** its item is `category`

### Requirement: Declared field names
When no key, identifier or summary field is passed, the handler SHALL use the value its class declares for `keyName`, `identifierName` or `summaryName`. When the class declares none, the key SHALL be `{item}_id`, the identifier SHALL be `{item}_title`, and the handler SHALL have no summary field.

#### Scenario: Declared identifier
- **WHEN** `mod_news_ArticleHandler` declares `identifierName` as `title` and `summaryName` as `description`, and is constructed with only the database
- **THEN** its key is `article_id`, its identifier is `title` and its summary is `description`

#### Scenario: Declared composite key
- **WHEN** a handler declares `keyName` as an array of two field names and is constructed with only the database
- **THEN** its key is that array, as it would be when passed

#### Scenario: Passed value wins over declared value
- **WHEN** a handler declares `identifierName` as `title` and calls `parent::__construct($db, 'article', 'article_id', 'headline')`
- **THEN** its identifier is `headline`

### Requirement: Clear error when the conventions do not apply
When the module or the item cannot be determined from the arguments, the class file location or the class name, constructing the handler SHALL fail with an error that names the handler class and the missing value, instead of creating a handler with an empty or wrong table name.

#### Scenario: Class outside the conventions
- **WHEN** a handler class named `ContentPageHandler` outside the modules folder is constructed with only the database
- **THEN** construction fails with an error naming `ContentPageHandler` and the missing module name
