# Upload permissions (module developers)

Since ImpressCMS 2.1, upload permissions are set per module, per **upload context** and per group. This page explains how a module declares its contexts, uploads files in a context, and asks which types are allowed. For the webmaster side, see [upload-permissions.md](upload-permissions.md).

## Declaring upload contexts

Declare the places where your module accepts uploads in `icms_version.php`:

```php
$modversion['upload_contexts'] = [
    'attachments' => [
        'title'     => '_MI_MYMODULE_UPLOAD_ATTACHMENTS',   // language constant name, or plain text
        'mimetypes' => ['pdf', 'zip', 'category:images'],  // registry extensions and/or whole categories
        'groups'    => [ICMS_GROUP_ADMIN, ICMS_GROUP_USERS],
    ],
    'cover' => [
        'title'     => '_MI_MYMODULE_UPLOAD_COVER',
        'mimetypes' => ['jpg', 'jpeg', 'png', 'webp'],
        'groups'    => [ICMS_GROUP_ADMIN],
    ],
];
```

- **Names**: lower case letters, digits and underscores, at most 40 characters. Invalid names are skipped and reported in the install log.
- **title**: give the *name* of a language constant as a string, so it is translated when shown. Plain text also works.
- **mimetypes**: extensions from the mimetype registry, or `category:<name>` for a whole category (`images`, `documents`, `archives`, `audio`, `video`, `text`, `other`). An extension that is not in the registry is skipped and reported.
- **groups**: the groups that get these types when the context is **created**.

What happens on install, update and uninstall:

| Event | Effect |
|---|---|
| Install | Declared contexts are created with their defaults. Without a `default` declaration, the module's `default` context gets a copy of the permissions of the system module's `default` context. |
| Update | New contexts are created with their defaults. **Existing contexts keep their permissions**: defaults are never applied again. A context that is no longer declared is kept and marked orphaned. A context declared again is restored. |
| Uninstall | All contexts of the module and their permissions are deleted. |

Every module always has a `default` context.

## Uploading in a context

```php
$uploader = new icms_file_MediaUploadHandler($uploadDir, ['application/pdf', 'application/zip'], $maxSize);
$uploader->setUploadContext('mymodule', 'attachments');
if ($uploader->fetchMedia('attachment') && $uploader->upload()) {
    // saved as $uploader->getSavedFileName()
} else {
    echo $uploader->getErrors();
}
```

- Without `setUploadContext()`, the upload belongs to the `default` context of the current module (or of the system module when there is no current module).
- An unknown context falls back to `default`; in debug mode a notice names the unknown context.
- **The `$allowedMimeTypes` argument is intersected with the permissions.** A file is accepted only when the user may upload its type in the context **and** at least one accepted type of its registry entry is in your list. Use the list for what your code can technically handle; leave it empty to let the permissions alone decide.
- **There is no webmaster bypass.**

The checks, in order, each with its own error message: known extension; content matches the extension (PHP `fileinfo`); not a denied type; permission in the context; supported by your list; then the existing size, dimension and image checks.

### IPF modules

`enableUpload()` and the deprecated `setUploaderConfig()` take a context as their last argument:

```php
$this->enableUpload(['image/gif', 'image/jpeg', 'image/png'], 512000, 800, 600, 'cover');
```

Without a context, the item name of the handler is used (for example `post` for a `post` handler). When the module has no context with that name, `default` applies. Declare a context with that name, or pass the one you want.

## Asking what is allowed

`\Icms\File\Mimetype\Service` (legacy name `icms_file_mimetype_Service`) answers with the same rules the uploader applies, so what you show is exactly what an upload accepts.

```php
use Icms\File\Mimetype\Service;

$mimetypes = Service::getInstance();

// registry entries the current user may upload, keyed by extension
$allowed = $mimetypes->getAllowed('mymodule', 'attachments');

// one extension or mime type
if ($mimetypes->isAllowed('pdf', 'mymodule', 'attachments')) { /* ... */ }
if ($mimetypes->isAllowed('application/pdf', 'mymodule', 'attachments')) { /* ... */ }

// for <input type="file" accept="...">, for example ".pdf,.zip"
$accept = $mimetypes->getAcceptAttribute('mymodule', 'attachments');

// all contexts of a module (declared, webmaster-created and orphaned), with translated titles
foreach ($mimetypes->getContexts('mymodule') as $name => $context) {
    echo $name, ': ', $context['title'], $context['orphaned'] ? ' (orphaned)' : '', "\n";
}
```

Every method takes an optional array of group ids as last argument. It defaults to the groups of the current user, or the anonymous group for visitors.

`getContexts()` lets you offer the webmaster a choice of context in your module preferences, including contexts the webmaster created. Those contexts only work when your code uploads with their name.

## Deprecated

- `icms_Utils::mimetypes()`: uploads resolve types through the registry. Use `Service::getEntryForExtension()`.
- `SystemMimetypeHandler::AllowedMimeTypes()`, `AllowedModules()` and `UserCanUpload()`: wrappers over the service, for the `default` context of the current module. Use `Service::getAllowed()` and `Service::isAllowed()`.
- The `use_extension` permission and the `dirname` column of `system_mimetype` no longer exist.

All are removed in 2.2.
