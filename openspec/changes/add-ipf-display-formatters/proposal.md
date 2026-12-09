## Why

IPF modules often want a field to display differently from its stored value: a status code as its label, a parent id as a link, a user id as a name, a list of tags as links. IPF has no place for that. Modules therefore override `getVar()` with the same block of code, a list of field names whose display value comes from a method named after the field:

```php
public function getVar($key, $format = 's') {
    if ($format == 's' && in_array($key, array('content_pid', 'content_uid', 'content_status', ...))) {
        return call_user_func(array($this, $key));
    }
    return parent::getVar($key, $format);
}
```

content, imblogging, news, leteam and the three classes of imbuilding (the module builder, which generates this pattern for new modules) all have this override. It has drawbacks:

- The list has to be kept in step with the methods by hand. leteam ships the override with an empty list.
- A method named after a field can collide with IPF's own methods, such as a field called `id` or `summary`.
- A display method that calls `getVar($key)` for its own field recurses forever, so modules use `getVar($key, 'e')` and must remember to escape the value themselves.

This is P8 of the IPF extensions planned to slim down the content module.

## What Changes

- `Icms\Ipf\Entity::getVar($key, 's')` (and `'show'`) calls a display formatter `format<Key>($value)` when the entity class defines one, and returns its result. `<Key>` is the field name in StudlyCase: `content_status` → `formatContentStatus()`.
- The formatter receives the raw stored value of the field and returns the display value. It is responsible for escaping what it outputs.
- Every IPF place that shows values through `getVar($key)` uses formatters without further code. This covers `toArray()` and the templates that use it, table columns without a custom method, and single views.
- Inside its own formatter, `getVar($key, 's')` for the same field returns the default display value instead of recursing.
- Other formats (`e`, `n`, `p`, `f` and their long names) never call formatters, so forms, saving and raw access are unaffected.
- Formatters take precedence over the built-in display of every data type, including enum labels (`add-ipf-enum-fields`) and the owner display (`add-ipf-owner-helpers`).
- Existing `getVar()` overrides keep working, because they run before the parent's `getVar()`. Not breaking.

## Capabilities

### New Capabilities
- `ipf-display-formatters`: per-field display formatting of IPF entity values through `format<Key>()` methods.

### Modified Capabilities
<!-- none: openspec/specs/ has no existing capabilities -->

## Impact

- **Code**: `htdocs/libraries/Icms/Ipf/Entity.php` (`getVar()`, plus a per-class cache of formatter lookups). `Icms\Core\Entity` stays unchanged.
- **Tests**: unit tests in `htdocs/tests/Unit/Ipf`.
- **Modules**: opt-in.
  - The content module (content 2.0.0, separate repository) drops its `getVar()` override and renames `content_pid()`, `content_status()`, `content_visibility()`, `content_tags()` and `content_subs()` to `formatContentPid($value)` and so on. `content_uid()` goes away with `add-ipf-owner-helpers`.
  - imbuilding can generate formatters instead of the override. That is a separate change in its own repository.
- **Compatibility**: PHP 7.4 compatible. No database changes. Requires ImpressCMS 2.1; not backported to `2.0.x`.
