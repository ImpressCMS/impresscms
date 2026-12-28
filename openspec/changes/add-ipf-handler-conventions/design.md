## Context

See proposal.md for the motivation and specs/ipf-handler-conventions/spec.md for the behaviour.

`Icms\Ipf\Handler::__construct($db, $itemname, $keyname, $idenfierName, $summaryName, $modulename)` on `main` sets the item, table (`{module}_{item}`, or just `{item}` for `system`), key, object class (`mod_{module}_{Item}`, falling back to `{Module}{Item}`, or `icms_{item}_Object` for module `icms`), identifier, summary, page, module path and URL, and upload path and URL. `identifierName`, `_moduleName` and `_uploadPath` are typed `string`; `keyName`, `summaryName` and `className` are untyped (`keyName` can be an array for composite keys).

Handlers are created by `icms_getModuleHandler($name, $module_dir)`, which tries `mod_{module_dir}_{Name}Handler` and then `{Module}{Name}Handler`, always as `new $class(icms::$xoopsDB)`; the class files are found through the class map of `Icms\Module\Entity::registerClassPath()`.

Inventory of IPF handler constructors in `content`, `downloads`, `events`, `imblogging`, `news` and `simplecart` (13 calls): the key is `{item}_id` in 12; the identifier is `{item}_title` in 4, `title` in 3, other names in 6; the summary varies; 12 hard-code the module name, imblogging derives it with `basename(dirname(__DIR__))` to support clones.

2.1 must stay PHP 7.4 compatible.

## Goals / Non-Goals

**Goals:**
- `parent::__construct($db)` (or no constructor) is enough for a handler that follows the conventions.
- No hard-coded module name in handlers.
- Identical results for handlers that pass all arguments.

**Non-Goals:**
- Changing how `icms_getModuleHandler()` finds handler classes or the class-map prefix. Installing one module twice under different directories also needs distinct class names, which PHP requires within one request; that is a separate problem.
- Discovering the identifier from the entity's declared fields (see Decisions).
- Namespaced module classes (3.0).

## Decisions

### Optional arguments with `null` meaning "not passed"
The signature becomes `__construct($db, $itemname = null, $keyname = null, $idenfierName = null, $summaryName = null, $modulename = null)`. `null` means "derive"; any other value, including `''` for the summary, is used as given. Today callers always pass all six, so the existing paths are unchanged.

### Module from the class file's directory, then from the class name
`ReflectionClass::getFileName()` of `static::class` is compared with `ICMS_MODULES_PATH`; the first path segment below it is the module directory. Paths, URLs and the table then follow the directory the module is actually in, which a class-name prefix cannot express (the class name stays `mod_content_...` wherever the files are). When the file is not below the modules folder (tests, unusual setups), the `mod_<module>_` prefix of the class name is used. The reflection lookup runs once per handler instance; handlers are cached by `icms_getModuleHandler()`, so once per request per handler.
*Alternative:* the class-name prefix only. Rejected: imblogging already derives its module from its directory by hand (`basename(dirname(__DIR__))`); the convention should give the same result.
*Alternative:* `icms::$module`. Rejected: it is the module of the current page, not of the handler (blocks, search and cross-module handlers).

### Item from the class name
Strip the namespace, the `mod_<module>_` prefix (case-insensitive, since the class map lower-cases names) and the `Handler` suffix, then lower-case. `mod_content_ContentHandler` → `content`. For legacy names without the prefix (`ContentPageHandler`) no item is derived and the error requirement applies.

### Field names as overridable class properties, conventions as the last fallback
A handler states what differs by declaring the property, for example:

```php
class mod_news_ArticleHandler extends \Icms\Ipf\Handler {
    public string $identifierName = 'title';
    public $summaryName = 'description';
}
```

The constructor only fills a property that is still at the parent's default (`''` for `identifierName`, `null` for `keyName` and `summaryName`): passed argument > declared property > convention (`{item}_id`, `{item}_title`, no summary). A redeclared property must keep the parent's type (`string` for `identifierName`); this is documented.
*Alternative:* find the identifier by creating a prototype entity in the constructor and looking for `{item}_title`, `title`, `name`. Rejected: entity constructors may ask `icms_getModuleHandler()` for their own handler, which is not cached yet while it is being constructed, so this can recurse; it also costs an object per handler.
*Alternative:* convention-only identifier. Rejected: `{item}_title` matches only 4 of 13 handlers.

### Errors as exceptions
When the module or item cannot be derived, the constructor throws an `\InvalidArgumentException` naming the class and the missing value. Today such a handler silently gets a table like `prefix_` or `prefix_system_`; failing early is safer and only affects handlers that use the new optional form.

## Risks / Trade-offs

- [A module directory name differs from what its handler class prefix suggests, and code relied on the hard-coded name] → Only when the module leaves out the module argument; the derived directory name is the one paths and URLs need anyway.
- [Reflection on every handler construction] → One `ReflectionClass` per handler instance, cached by `icms_getModuleHandler()`; negligible.
- [A child class redeclares a typed property with another type] → PHP raises a fatal error at class load; documented, and a unit test fixture shows the right form.
- [Handlers created directly with `new` outside `icms_getModuleHandler()`] → Same behaviour; the derivation does not depend on how the handler is created.

## Migration Plan

- No database changes.
- Module adoption (content 2.0.0, separate repository): replace `parent::__construct($db, 'content', 'content_id', 'content_title', 'content_body', 'content')` by `parent::__construct($db)` and declare `public $summaryName = 'content_body';`. Other modules drop only the arguments that match the conventions.
- Rollback: revert the change; modules that adopted the short form need ImpressCMS 2.1 with this change (declared through `add-module-core-requirement`).
