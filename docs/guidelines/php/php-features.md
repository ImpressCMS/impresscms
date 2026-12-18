---
topic: php-features
status: proposed
since: 2.0
summary: Write PSR-12 code that runs without deprecation notices on PHP 7.4 to 8.4, using no syntax newer than PHP 7.4.
applies_to:
  - "**/*.php"
---

## Rule
New and changed code must run on every PHP version from 7.4 to 8.4 without errors or deprecation notices, so it uses no syntax or functions newer than PHP 7.4. Follow PSR-12 for formatting.

## Do / Don't
- ✓ PHP 7.4 features: typed properties, return types including `void`, arrow functions `fn ($x) => $x * 2`, `??` and `??=`
- ✓ `strpos($haystack, $needle) !== false`
- ✗ PHP 8 syntax: `match`, the nullsafe operator `?->`, named arguments, union types, constructor property promotion, attributes
- ✗ PHP 8 functions without a fallback: `str_contains()`, `str_starts_with()`, `str_ends_with()`

## Why
The supported range is PHP 7.4 to 8.4 (`.github/copilot-instructions.md`). Code that uses a PHP 8 feature fails with a parse error on PHP 7.4, the whole page included, so the newest syntax a contributor's own PHP accepts is not a safe guide.

Current state on this branch (see "Counts in Why sections" in the README): typed properties occur in 4 files, `: void` return types in 4 files, and `declare(strict_types=1)` in 1 file. There are no namespaces, no arrow functions and no `str_contains()` / `str_starts_with()` calls in the core.

To resolve: the installer still accepts PHP 7.0 (`install/page_modcheck.php` checks `version_compare(phpversion(), '7.0', '>=')`), which contradicts the supported range. Other open points: whether new core classes may use namespaces (the autoloader is built for `icms_<path>_<Class>` names), and when the minimum moves to PHP 8.
