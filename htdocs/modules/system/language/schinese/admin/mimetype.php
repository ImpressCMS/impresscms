<?php

// $Id: blauer-fisch $

define('_CO_ICMS_MIMETYPES','文件类型');
define('_CO_ICMS_MIMETYPES_DSC', '现有文件类型列表');
define('_CO_ICMS_MIMETYPE', '文件类型');
define('_CO_ICMS_MIMETYPE_CREATE', '新建文件类型');
define('_CO_ICMS_MIMETYPE_CREATE_INFO', '填写表单你以新建文件类型');
define('_CO_ICMS_MIMETYPE_DELETE_CONFIRM', '确认要删除此文件类型吗?');
define('_CO_ICMS_MIMETYPE_EDIT', '编辑文件类型');
define('_CO_ICMS_MIMETYPE_EDIT_INFO', '使用此表单编辑文件类型信息');
define('_CO_ICMS_MIMETYPE_INFO', '文件类型信息');
define('_CO_ICMS_MIMETYPE_NOT_FOUND', '未发现所选的文件类型');

define('_CO_ICMS_MIMETYPE_CREATED', '新文件类型已被创建');
define('_CO_ICMS_MIMETYPE_MODIFIED', '文件类型已被修改');

define('_CO_ICMS_MIMETYPE_NAME', '应用程序类型');
define('_CO_ICMS_MIMETYPE_NAME_DSC', "应用程序类型/名称<div style='padding-top: 8px;'><span style='font-weight: normal;'>输入与扩展名相关联的应用程序</span></div>");
define('_CO_ICMS_MIMETYPE_EXTENSION', '文件扩展名');
define('_CO_ICMS_MIMETYPE_EXTENSION_DSC', '');
define('_CO_ICMS_MIMETYPE_TYPES', "文件类型");
define("_CO_ICMS_MIMETYPE_TYPES_DSC", "Mimetypes<div style='padding-top: 8px;'><span style='font-weight: normal;'>输入与该扩展名相关的每个 MIME 类型，以空格分隔。第一个为主类型。同时添加内容检测对有效文件返回的类型（例如 .docx 的 application/zip）。</span></div>");


define('_CO_ICMS_MIMETYPES_EXPLAIN_TITLE', '什么是文件类型 ?');
define("_CO_ICMS_MIMETYPES_EXPLAIN", "每个上传的文件都通过其扩展名在此列表中识别，其内容必须与该扩展名列出的某个 MIME 类型相符。哪些组可以上传哪些类型，可在<em>上传权限</em>选项卡中按模块和上传场景设置。");

// upload contexts and permissions (2.1)
define("_CO_ICMS_MIMETYPE_CATEGORY", "类别");
define("_CO_ICMS_MIMETYPE_CATEGORY_DSC", "在权限矩阵中对 MIME 类型分组。");
define("_CO_ICMS_MIMETYPE_CAT_IMAGES", "图片");
define("_CO_ICMS_MIMETYPE_CAT_DOCUMENTS", "文档");
define("_CO_ICMS_MIMETYPE_CAT_ARCHIVES", "压缩包");
define("_CO_ICMS_MIMETYPE_CAT_AUDIO", "音频");
define("_CO_ICMS_MIMETYPE_CAT_VIDEO", "视频");
define("_CO_ICMS_MIMETYPE_CAT_TEXT", "文本和数据");
define("_CO_ICMS_MIMETYPE_CAT_OTHER", "其他");
define("_CO_ICMS_MIMETYPE_ERR_NOEXTENSION", "文件扩展名为必填项。");
define("_CO_ICMS_MIMETYPE_ERR_NOTYPES", "请至少输入一个 MIME 类型。");
define("_CO_ICMS_MIMETYPE_ERR_DUPLICATE", "另一个 MIME 类型已使用扩展名 %s。");
define("_CO_ICMS_MIMETYPE_TAB_REGISTRY", "MIME 类型");
define("_CO_ICMS_MIMETYPE_TAB_CONTEXTS", "上传场景");
define("_CO_ICMS_MIMETYPE_TAB_PERMISSIONS", "上传权限");
define("_CO_ICMS_MIMETYPE_PERMS_DSC", "选择一个模块和一个上传场景，然后勾选哪些组可以在此上传哪些文件类型。站长没有自动权限：他们和其他组一样需要权限。");
define("_CO_ICMS_MIMETYPE_PERMS_SELECT", "请选择一个模块和一个上传场景。");
define("_CO_ICMS_MIMETYPE_PERMS_ALL", "全部");
define("_CO_ICMS_MIMETYPE_PERMS_SAVED", "上传权限已保存。");
define("_CO_ICMS_MIMETYPE_PERMS_INVALID", "此上传场景不存在。");
define("_CO_ICMS_MIMETYPE_PERMS_NOWEBMASTER", "站长组在此场景中没有上传权限：站长无法在此上传文件。");
define("_CO_ICMS_UPLOADCONTEXTS", "上传场景");
define("_CO_ICMS_UPLOADCONTEXTS_DSC", "上传场景是模块中可以上传文件的位置。每个场景都有自己的权限。");
define("_CO_ICMS_UPLOADCONTEXT_HELP", "模块会声明其上传场景，这些场景在安装或更新模块时创建。每个模块还有一个 <em>default</em> 场景，用于未指定场景的上传。您可以为模块创建额外的场景，但只有当代码使用该名称上传时它才生效：模块、主题或自定义代码必须请求它，例如允许您在其偏好设置中选择场景。模块不再声明的场景会连同其权限一起保留，并标记为<em>孤立</em>；不再需要时请删除。");
define("_CO_ICMS_UPLOADCONTEXT_MODULE", "模块");
define("_CO_ICMS_UPLOADCONTEXT_MODULE_DSC", "上传所属的模块。");
define("_CO_ICMS_UPLOADCONTEXT_NAME", "场景");
define("_CO_ICMS_UPLOADCONTEXT_NAME_DSC", "代码使用的名称：小写字母、数字和下划线，最多 40 个字符。");
define("_CO_ICMS_UPLOADCONTEXT_TITLE", "标题");
define("_CO_ICMS_UPLOADCONTEXT_TITLE_DSC", "向站长显示的名称。");
define("_CO_ICMS_UPLOADCONTEXT_SOURCE", "来源");
define("_CO_ICMS_UPLOADCONTEXT_SOURCE_MODULE", "由模块声明");
define("_CO_ICMS_UPLOADCONTEXT_SOURCE_ADMIN", "由站长创建");
define("_CO_ICMS_UPLOADCONTEXT_ORPHANED", "孤立");
define("_CO_ICMS_UPLOADCONTEXT_ORPHANED_DSC", "模块不再声明此场景。其权限会保留；您可以删除它。");
define("_CO_ICMS_UPLOADCONTEXT_ACTIONS", "操作");
define("_CO_ICMS_UPLOADCONTEXT_PERMISSIONS", "权限");
define("_CO_ICMS_UPLOADCONTEXT_CREATE", "创建上传场景");
define("_CO_ICMS_UPLOADCONTEXT_CREATE_INFO", "填写此表单为模块创建上传场景。");
define("_CO_ICMS_UPLOADCONTEXT_EDIT", "编辑上传场景");
define("_CO_ICMS_UPLOADCONTEXT_EDIT_INFO", "使用此表单编辑此上传场景。");
define("_CO_ICMS_UPLOADCONTEXT_CREATED", "上传场景已创建。");
define("_CO_ICMS_UPLOADCONTEXT_MODIFIED", "上传场景已修改。");
define("_CO_ICMS_UPLOADCONTEXT_DELETE_CONFIRM", "确定要删除上传场景 %s 及其权限吗？");
define("_CO_ICMS_UPLOADCONTEXT_ERR_NAME", "无效的场景名称：%s。请使用小写字母、数字和下划线，最多 40 个字符。");
define("_CO_ICMS_UPLOADCONTEXT_ERR_MODULE", "请选择一个模块。");
define("_CO_ICMS_UPLOADCONTEXT_ERR_EXISTS", "该模块已有名为 %s 的上传场景。");
define("_CO_ICMS_UPLOADCONTEXT_ERR_NOTDELETABLE", "只能删除站长创建的场景和孤立的场景，default 场景永远不能删除。");
define("_CO_ICMS_UPLOADCONTEXT_ERR_NOTEDITABLE", "模块声明的场景不能在此编辑。");
define("_CO_ICMS_UPLOADCONTEXT_DEFAULT", "默认");
define("_CO_ICMS_UPLOADCONTEXT_AVATARS", "头像");
define("_CO_ICMS_UPLOADCONTEXT_IMAGES", "图片管理");
define("_CO_ICMS_UPLOADCONTEXT_SMILIES", "表情");
define("_CO_ICMS_UPLOADCONTEXT_TPLSETS", "模板集");
?>
