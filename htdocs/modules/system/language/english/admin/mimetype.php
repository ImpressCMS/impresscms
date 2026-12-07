<?php

define('_CO_ICMS_MIMETYPES','Mime types');
define('_CO_ICMS_MIMETYPES_DSC', 'Here is a list of the mime types available in the system.');
define('_CO_ICMS_MIMETYPE', 'Mime type');
define('_CO_ICMS_MIMETYPE_CREATE', 'Create a mime type');
define('_CO_ICMS_MIMETYPE_CREATE_INFO', 'Simply fill this form in order to add a mime type.');
define('_CO_ICMS_MIMETYPE_DELETE_CONFIRM', 'Do you really want to delete this mime type from the system ?');
define('_CO_ICMS_MIMETYPE_EDIT', 'Edit a mime type');
define('_CO_ICMS_MIMETYPE_EDIT_INFO', 'Use this form to edit the information of this mime type.');
define('_CO_ICMS_MIMETYPE_INFO', 'Mime type information');
define('_CO_ICMS_MIMETYPE_NOT_FOUND', 'The selected mime type was not found.');

define('_CO_ICMS_MIMETYPE_CREATED', 'The mime type was successfully created.');
define('_CO_ICMS_MIMETYPE_MODIFIED', 'The mime type was successfully modified.');

define('_CO_ICMS_MIMETYPE_NAME', 'Application Type');
define('_CO_ICMS_MIMETYPE_NAME_DSC', "Application Type/Name<div style='padding-top: 8px;'><span style='font-weight: normal;'>Enter application associated with this extension.</span></div>");
define('_CO_ICMS_MIMETYPE_EXTENSION', 'File Extension');
define('_CO_ICMS_MIMETYPE_EXTENSION_DSC', '');
define('_CO_ICMS_MIMETYPE_TYPES', "Mimetypes");
define("_CO_ICMS_MIMETYPE_TYPES_DSC", "Mimetypes<div style='padding-top: 8px;'><span style='font-weight: normal;'>Enter each mimetype associated with the file extension, separated with a space. The first one is the main type. Also add the types that content detection reports for valid files (for example application/zip for .docx).</span></div>");


define('_CO_ICMS_MIMETYPES_EXPLAIN_TITLE', 'What are Mime Types ?');
define("_CO_ICMS_MIMETYPES_EXPLAIN", "Every uploaded file is identified by its extension in this list, and its content must match one of the mime types listed for that extension. Who may upload which types is set per module and per upload context, in the <em>Upload permissions</em> tab.");

// upload contexts and permissions (2.1)
define("_CO_ICMS_MIMETYPE_CATEGORY", "Category");
define("_CO_ICMS_MIMETYPE_CATEGORY_DSC", "Groups the mime types in the permission matrix.");
define("_CO_ICMS_MIMETYPE_CAT_IMAGES", "Images");
define("_CO_ICMS_MIMETYPE_CAT_DOCUMENTS", "Documents");
define("_CO_ICMS_MIMETYPE_CAT_ARCHIVES", "Archives");
define("_CO_ICMS_MIMETYPE_CAT_AUDIO", "Audio");
define("_CO_ICMS_MIMETYPE_CAT_VIDEO", "Video");
define("_CO_ICMS_MIMETYPE_CAT_TEXT", "Text and data");
define("_CO_ICMS_MIMETYPE_CAT_OTHER", "Other");
define("_CO_ICMS_MIMETYPE_ERR_NOEXTENSION", "The file extension is required.");
define("_CO_ICMS_MIMETYPE_ERR_NOTYPES", "Enter at least one mime type.");
define("_CO_ICMS_MIMETYPE_ERR_DUPLICATE", "Another mime type already uses the extension %s.");
define("_CO_ICMS_MIMETYPE_TAB_REGISTRY", "Mime types");
define("_CO_ICMS_MIMETYPE_TAB_CONTEXTS", "Upload contexts");
define("_CO_ICMS_MIMETYPE_TAB_PERMISSIONS", "Upload permissions");
define("_CO_ICMS_MIMETYPE_PERMS_DSC", "Choose a module and an upload context, then tick which groups may upload which file types there. Webmasters have no automatic rights: they need permissions like any other group.");
define("_CO_ICMS_MIMETYPE_PERMS_SELECT", "Select a module and an upload context.");
define("_CO_ICMS_MIMETYPE_PERMS_ALL", "all");
define("_CO_ICMS_MIMETYPE_PERMS_SAVED", "The upload permissions were saved.");
define("_CO_ICMS_MIMETYPE_PERMS_INVALID", "This upload context does not exist.");
define("_CO_ICMS_MIMETYPE_PERMS_NOWEBMASTER", "The webmasters group has no upload permission in this context: webmasters cannot upload files here.");
define("_CO_ICMS_UPLOADCONTEXTS", "Upload contexts");
define("_CO_ICMS_UPLOADCONTEXTS_DSC", "Upload contexts are the places within a module where files can be uploaded. Each context has its own permissions.");
define("_CO_ICMS_UPLOADCONTEXT_HELP", "Modules declare their upload contexts, which are created when the module is installed or updated. Every module also has a <em>default</em> context, used for uploads that do not name a context. You can create extra contexts for a module, but such a context only takes effect when code uploads with its name: a module, theme or custom code has to ask for it, for example by letting you choose a context in its preferences. A context that its module no longer declares is kept with its permissions and marked <em>orphaned</em>; delete it when it is no longer needed.");
define("_CO_ICMS_UPLOADCONTEXT_MODULE", "Module");
define("_CO_ICMS_UPLOADCONTEXT_MODULE_DSC", "The module the uploads belong to.");
define("_CO_ICMS_UPLOADCONTEXT_NAME", "Context");
define("_CO_ICMS_UPLOADCONTEXT_NAME_DSC", "Name used by the code: lower case letters, digits and underscores, at most 40 characters.");
define("_CO_ICMS_UPLOADCONTEXT_TITLE", "Title");
define("_CO_ICMS_UPLOADCONTEXT_TITLE_DSC", "Name shown to webmasters.");
define("_CO_ICMS_UPLOADCONTEXT_SOURCE", "Origin");
define("_CO_ICMS_UPLOADCONTEXT_SOURCE_MODULE", "Declared by the module");
define("_CO_ICMS_UPLOADCONTEXT_SOURCE_ADMIN", "Created by a webmaster");
define("_CO_ICMS_UPLOADCONTEXT_ORPHANED", "orphaned");
define("_CO_ICMS_UPLOADCONTEXT_ORPHANED_DSC", "The module no longer declares this context. Its permissions are kept; you can delete it.");
define("_CO_ICMS_UPLOADCONTEXT_ACTIONS", "Actions");
define("_CO_ICMS_UPLOADCONTEXT_PERMISSIONS", "Permissions");
define("_CO_ICMS_UPLOADCONTEXT_CREATE", "Create an upload context");
define("_CO_ICMS_UPLOADCONTEXT_CREATE_INFO", "Fill in this form to create an upload context for a module.");
define("_CO_ICMS_UPLOADCONTEXT_EDIT", "Edit an upload context");
define("_CO_ICMS_UPLOADCONTEXT_EDIT_INFO", "Use this form to edit this upload context.");
define("_CO_ICMS_UPLOADCONTEXT_CREATED", "The upload context was created.");
define("_CO_ICMS_UPLOADCONTEXT_MODIFIED", "The upload context was modified.");
define("_CO_ICMS_UPLOADCONTEXT_DELETE_CONFIRM", "Do you really want to delete the upload context %s and its permissions?");
define("_CO_ICMS_UPLOADCONTEXT_ERR_NAME", "Invalid context name: %s. Use lower case letters, digits and underscores, at most 40 characters.");
define("_CO_ICMS_UPLOADCONTEXT_ERR_MODULE", "Select a module.");
define("_CO_ICMS_UPLOADCONTEXT_ERR_EXISTS", "The module already has an upload context named %s.");
define("_CO_ICMS_UPLOADCONTEXT_ERR_NOTDELETABLE", "Only contexts created by a webmaster and orphaned contexts can be deleted, and never the default context.");
define("_CO_ICMS_UPLOADCONTEXT_ERR_NOTEDITABLE", "Contexts declared by a module cannot be edited here.");
define("_CO_ICMS_UPLOADCONTEXT_DEFAULT", "Default");
define("_CO_ICMS_UPLOADCONTEXT_AVATARS", "Avatars");
define("_CO_ICMS_UPLOADCONTEXT_IMAGES", "Image manager");
define("_CO_ICMS_UPLOADCONTEXT_SMILIES", "Smilies");
define("_CO_ICMS_UPLOADCONTEXT_TPLSETS", "Template sets");
?>
