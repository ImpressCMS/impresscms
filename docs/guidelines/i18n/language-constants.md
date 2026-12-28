---
topic: language-constants
status: proposed
since: 2.0
summary: Put every user-visible text in a language constant defined in language/english/, never as literal text in PHP or templates.
---

## Rule
Every text a user can see is a constant defined in the English language files (`language/english/` or `modules/<dirname>/language/english/`), loaded with `icms_loadLanguageFile()`. Templates show it with `<{$smarty.const._NAME}>`. Translations are made in Crowdin, not by editing other language folders.

## Do / Don't
- ✓ `define('_MD_NEWS_NO_ITEMS', 'There are no news items yet.');` in `modules/news/language/english/main.php`
- ✓ `<p><{$smarty.const._MD_NEWS_NO_ITEMS}></p>` in a template
- ✓ `sprintf(_MD_NEWS_ITEMS_FOUND, $count)` for text with values
- ✗ `echo 'There are no news items yet.';`
- ✗ Building a sentence from fragments: `_MD_NEWS_FOUND . ' ' . $count . ' ' . _MD_NEWS_ITEMS`

## Why
Current state on this branch (see "Counts in Why sections" in the README): `icms_loadLanguageFile(` occurs 94 times in 68 files, and templates use `<{$smarty.const._…}>` 151 times in 33 files. In the English core and system-module language files the most used prefixes are `_MD_` (954 constants), `_CO_` (367), `_AM_` (328), `_US_` (149), `_MA_` (52), `_MI_` (47), `_CORE_` (45) and `_MB_` (42).

English is the base language; the other languages are maintained through Crowdin (`crowdin.yml`). A literal text cannot be translated, and a sentence built from fragments cannot be translated correctly into languages with a different word order.

Proposed naming, to be decided: `_<TYPE>_<DIRNAME>_<NAME>` for modules, where `<TYPE>` is `MI` (module information, `icms_version.php`), `MB` (blocks), `AM` (admin), `MD` (main pages) or `CO` (common to the module). The dirname part avoids clashes between modules, which define their constants in one global namespace. The core's existing constants do not all follow this, and renaming them would break translations, so the naming rule is for new constants only.
