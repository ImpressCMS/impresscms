<?php
// $Id: blauer-fisch $
define("_ER_UP_MIMETYPELOAD", "加载MIME类型定义时出错。");
define("_ER_UP_FILENOTFOUND", "未发现文件");
define("_ER_UP_INVALIDFILESIZE", "文件尺寸无效");
define("_ER_UP_FILENAMEEMPTY", "空文件名");
define("_ER_UP_NOFILEUPLOADED", "没有文件被上传");
define("_ER_UP_ERROROCCURRED", "发生错误: Error #%s");
define("_ER_UP_UPLOADDIRNOTSET", "上传目录未设置");
define("_ER_UP_FAILEDOPENDIR", "不能打开目录: %s");
define("_ER_UP_FAILEDOPENDIRWRITE", "不能获得写入权限打开目录: %s");
define("_ER_UP_FILESIZETOOLARGE", "文件尺寸太大 (最大 %u bytes): %u bytes");
define("_ER_UP_FILEWIDTHTOOLARGE", "文件宽度太大 (最大 %u px): %u px");
define("_ER_UP_FILEHEIGHTTOOLARGE", "文件高度太大 (最大 %u px): %u px");
define("_ER_UP_MIMETYPENOTALLOWED", "MIME 类型不允许: %s");
define("_ER_UP_FAILEDFETCHIMAGESIZE", "不能获知图片 %s 的尺寸, 跳过尺寸检查..");
define("_ER_UP_UNKNOWNFILETYPEREJECTED", "拒绝：未知文件类型");
define("_ER_UP_ERRORSRETURNED", "上传时出错");
define("_ER_UP_INVALIDIMAGEFILE", "无效图片文件");
define("_ER_UP_SUSPICIOUSREFUSED", "拒绝上传可疑图片文件");
define("_ER_UP_INVALIDFILENAME", "无效文件名");
define("_ER_UP_FAILEDSAVEFILE", "保存文件%s失败");
// added in 1.3
define("_ER_UP_PARTIALLY", "只能分块上传文件");
define("_ER_UP_NO_TMP_DIR", "丢失了一个临时文件夹，请联系管理员。");
define("_ER_UP_CANT_WRITE", "文件写入磁盘时出错，请联系管理员。");
define("_ER_UP_CONTENTMISMATCH", "此文件的内容与其扩展名 %s 不符（检测到的类型：%s）。");
define("_ER_UP_CONTENTCHECKUNAVAILABLE", "上传已停用：服务器无法检查文件内容（缺少 PHP 扩展 fileinfo）。");
define("_ER_UP_DENIEDTYPE", "出于安全原因，从不接受扩展名为 %s 的文件。");
define("_ER_UP_NOTPERMITTED", "您无权在此上传扩展名为 %s 的文件。");
define("_ER_UP_NOTSUPPORTED", "此处无法上传扩展名为 %s 的文件。");
?>