# Upload permissions (webmasters)

Since ImpressCMS 2.1 you decide, per module, which groups may upload which file types. Everything is managed in **System » Mime types**, which has three tabs.

## How an upload is checked

Every upload goes through these checks, in this order. The first one that fails refuses the file, with its own error message.

1. **Known type**: the file extension must be in the mime type list (the *Mime types* tab).
2. **Content**: the content of the file must match one of the mime types listed for its extension. A program renamed to `photo.jpg` is refused. This needs the PHP extension *fileinfo*; see [Servers without fileinfo](#servers-without-fileinfo).
3. **Never-accepted types**: PHP scripts are always refused, whatever the permissions.
4. **Permission**: one of the groups of the user must have permission for this file type, in this module and upload context.
5. **What the code supports**: some upload forms only handle certain types (an avatar has to be an image). A file type that the form does not support is refused, even with permission.
6. **Size and dimensions**: the existing limits of the upload form.

> **Webmasters have no automatic rights.** The webmasters group follows the permissions like any other group. If you remove its permissions in a context, webmasters cannot upload there either.

## Tab 1: Mime types

This is the list of file types that ImpressCMS knows. Each entry has:

- **File extension**, for example `pdf`. Each extension appears only once.
- **Mimetypes**: the types accepted for this extension, separated by spaces. The first is the main type. The others are types that content detection may report for a valid file. For example, older servers report a `.docx` file as `application/zip`, so `application/zip` is listed for `docx`.
- **Category**: images, documents, archives, audio, video, text and data, or other. Used to group the permission matrix.

If a valid file is refused with *"The content of this file does not match its extension"*, the message shows the detected type. Add that type to the entry if you trust it.

Deleting an entry also deletes every permission for it, in every module.

## Tab 2: Upload contexts

An upload context is a place within a module where files are uploaded, for example `news/attachments`. Each context has its own permissions.

- **Contexts declared by a module** are created when the module is installed or updated, with the default permissions the module suggests.
- **Every module has a `default` context**, used for uploads that do not name a context. A newly installed module that does not declare a `default` context gets a copy of the permissions of the system module's `default` context. Set that one to decide what new modules may accept.
- The system module has these contexts:

  | Context | Used by |
  |---|---|
  | `default` | uploads in the system module that name no context |
  | `avatars` | avatar uploads, by users and in the admin |
  | `images` | the image manager and the image browser of the editor |
  | `smilies` | smilie uploads |
  | `tplsets` | template set imports and template uploads |

### Creating your own contexts

You can create extra contexts for any module (**Create an upload context**). Use lower case letters, digits and underscores, at most 40 characters.

**A context you create only takes effect when code uploads with its name.** ImpressCMS cannot guess which upload form should use it: a module, a theme or your own code has to ask for it. Some modules let you choose a context in their preferences, and modules can list all contexts, including yours. A context that no code uses has no effect.

You can edit and delete the contexts you created. Deleting a context also deletes its permissions.

### Orphaned contexts

When a module update no longer declares a context, the context is not deleted: it keeps its permissions and is marked **orphaned**. If a later update declares it again, it is restored with its permissions. Delete an orphaned context when you are sure it is no longer needed.

The `default` context and contexts that a module currently declares cannot be deleted. They disappear when the module is uninstalled.

## Tab 3: Upload permissions

1. Choose a module, then a context.
2. Tick, per group, the file types that group may upload there. The **all** checkbox in a category row ticks or unticks the whole category for that group.
3. Save. The matrix replaces all permissions of that context.

A notice appears when the webmasters group has no permission at all in a system context.

## Servers without fileinfo

When the PHP extension *fileinfo* is missing, the content of files cannot be checked. A warning then appears in the control panel and on the system information page. The system preference **Uploads without content detection** decides what happens:

- **Fall back to checking the extension only** (default): uploads are checked on extension, permissions and, for images, image integrity.
- **Reject all uploads**: every upload is refused until fileinfo is available.

Ask your host to enable fileinfo; it is part of most PHP installations.

## After upgrading from 2.0

The system module update moves the old settings to the new model:

- The old per-type permission ("View permission") becomes the `default` context of every module. A module that you had named in the old *"modules allowed to use this mimetype"* lists keeps exactly the types that named it; a module that no list named gets all the old permissions.
- The system contexts `avatars`, `images`, `smilies` and `tplsets` get the types these uploads accepted until now, for the groups that had the old permission.
- The update lists every context that ends up without any permission. Check those in the *Upload permissions* tab.
- The old settings are kept in the table `system_mimetype_legacy`.

Run the system module update right after updating the files: until it has run, uploads are refused.
