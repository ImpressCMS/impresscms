## Why

Every IPF handler repeats the same six constructor arguments: `parent::__construct($db, 'content', 'content_id', 'content_title', 'content_body', 'content')`. Most of them follow from facts IPF already knows: the module from where the handler class lives, the item from the class name (`mod_content_ContentHandler`), and the key from the item (`{item}_id`, used by 12 of the 13 IPF handlers in the bundled and community modules checked). The constructor itself carries the TODO "Autodect module", and a module that hard-codes its name (`'content'`) has to edit every handler before it can live in another directory.

On `main`, `Icms\Module\Entity::registerClassPath()` already maps `class/<Name>.php` to `mod_<module>_<Name>`, so the naming convention is fixed and module classes load without `include_once`. The constructor is the last place that still asks modules to spell it out.

This is P4 of the IPF extensions planned to slim down the content module.

## What Changes

- All arguments of `Icms\Ipf\Handler::__construct()` after `$db` become optional. A handler can be `parent::__construct($db)` or have no constructor at all.
- When the module name is not passed, IPF derives it from the directory of the module the handler class file is in (`modules/<dirname>/...`), so the handler no longer hard-codes its module name. Finding handler classes of a module installed under another directory name (`icms_getModuleHandler()` looks for `mod_<dirname>_...`) is a separate problem and not part of this change. When the class file is not inside a module directory, IPF derives it from the class-name prefix `mod_<module>_`.
- When the item name is not passed, IPF derives it from the class name: `mod_content_ContentHandler` gives `content`.
- When the key, identifier or summary field is not passed, IPF uses the value the handler class declares in its `keyName`, `identifierName` or `summaryName` property; when it declares none, the key defaults to `{item}_id`, the identifier to `{item}_title` and the summary to none.
- A handler whose module or item cannot be derived and is not passed fails with a clear error instead of a broken table name.
- Handlers that pass all six arguments behave exactly as before; a passed argument always wins over a declared property and a convention. Not breaking.

## Capabilities

### New Capabilities
- `ipf-handler-conventions`: how an IPF handler's module, item, table, key, identifier and summary are determined when they are not passed to its constructor.

### Modified Capabilities
<!-- none: openspec/specs/ has no existing capabilities -->

## Impact

- **Code**: `htdocs/libraries/Icms/Ipf/Handler.php` (constructor and a resolver for the defaults). `icms_getModuleHandler()` and the module class map stay as they are.
- **Tests**: unit tests in `htdocs/tests/Unit/Ipf`, with handler fixtures in a fake `modules/<dir>/class` layout.
- **Modules**: opt-in. The content module's handler constructor shrinks to `parent::__construct($db)` plus `public $summaryName = 'content_body';`, and its hard-coded `'content'` disappears. Other modules can drop arguments that match the conventions.
- **Compatibility**: PHP 7.4 compatible. No database changes. Requires ImpressCMS 2.1; not backported to `2.0.x`.
