---
topic: forms
status: proposed
since: 2.0
summary: Build forms with getForm() on IPF objects or with icms_form_Theme and icms_form_elements_*, always with a security token.
applies_to:
  - "**/*.php"
---

## Rule
For an IPF object, use `$object->getForm()`. Otherwise build the form with `icms_form_Theme` and `icms_form_elements_*`, passing `true` for `$addtoken`. Do not write `<form>` HTML in PHP.

## Do / Don't
- ✓ `$form = $itemObj->getForm(_AM_NEWS_EDIT_ITEM, 'additem');`
- ✓ A form with a token:
  ```php
  $form = new icms_form_Theme(_AM_NEWS_SETTINGS, 'settings', 'settings.php', 'post', true);
  $form->addElement(new icms_form_elements_Text(_AM_NEWS_TITLE, 'title', 50, 255, $title));
  $form->addElement(new icms_form_elements_Button('', 'submit', _SUBMIT, 'submit'));
  $form->display();
  ```
- ✗ `new icms_form_Theme($title, 'settings', 'settings.php')` without the token argument
- ✗ `echo '<form method="post" action="settings.php">…';`

## Why
Current state on this branch (see "Counts in Why sections" in the README):

| Pattern | Occurrences | Files |
|---|---|---|
| `new icms_form_elements_*` | 580 | 41 |
| `new icms_form_Theme` | 32 | 20 |
| `->getForm(` | 16 | 8 |
| `icms_ipf_form_Base` | 10 | 4 |

The form classes render consistently with the theme, escape values, and can carry the security token. `icms_form_Base::__construct()` adds the token only when its fifth argument `$addtoken` is true, and it defaults to `false`, so a form built without it posts without a token. IPF forms that use `icms_ipf_form_Secure` always include one. See the topic `security-tokens` for checking the token on the receiving side.

Open points: whether the default of `$addtoken` should change to `true` in the core (a behaviour change for existing code), and whether hand-written forms in Smarty templates are acceptable when the template includes the token.
