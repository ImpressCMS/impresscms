<?php
// $Id: blauer-fisch $
//%%%%%%	Admin Module Name  Version 	%%%%%
if (!defined('_AM_DBUPDATED')) {define("_AM_DBUPDATED","数据库更新成功!");}
define("_AM_VERSION_TITLE", 'ImpressCMS 版本检查');
define("_AM_VERSION_NO_UPDATE", '现在已是最新版本的ImpressCMS !');
define("_AM_VERSION_UPDATE_NEEDED", '有新版本的ImpressCMS了! 强烈建议使用最新的版本.');
define("_AM_VERSION_MOREINFO", '更多关于新版本的信息，请点击下面的链接: ');

define("_AM_VERSION_CHECK_RSSDATA_EMPTY", '没有可用的更新.');
define("_AM_VERSION_CHANGELOG", '更新日志');
define("_AM_VERSION_WARNING", '警告');
define("_AM_VERSION_WARNING_NOT_A_FINAL", '请确认你现在运行的是"Final" 版本。其它非"Final"版本不应用在实际的网站上。如果你确实需要将ImpressCMS应用到实际的网站上，我们强烈建议你等到"Final"版本发布之后。更多信息请见<href="http://wiki.impresscms.org/index.php?title=Final_release">这里</a>.');

define("_AM_VERSION_YOUR_VERSION", '当前ImpressCMS版本:');
define("_AM_VERSION_LATEST_VERSION", '最新的ImpressCMS版本:');
// Added in ImpressCMS 1.2
define("_AM_VERSION_OP_SYSTEM", '服务器操作系统:');
define("_AM_VERSION_MYSQL_SYSTEM", 'MYSQL版本:');
define("_AM_VERSION_PHP_SYSTEM", 'PHP版本:');
define("_AM_VERSION_API_SYSTEM", 'API名称:');
define("_AM_VERSION_SYSTEM_INFO", '点击这里查看系统信息');
// Added in ImpressCMS 2.0.7
define('_AM_VERSION_UPGRADE_BUTTON', '立即升级');
define('_AM_VERSION_UPGRADE_CONFIRM', '此操作将替换网站的核心文件。您是否已备份文件和数据库？');
define('_AM_VERSION_UPGRADE_BACKUP', '请先备份您的文件和数据库。');
define('_AM_VERSION_UPGRADE_NO_PACKAGE', '没有适用于您的版本的自动升级包。请手动升级。');
define('_AM_VERSION_UPGRADE_SUCCESS', 'ImpressCMS 已升级：');
define('_AM_VERSION_UPGRADE_NEXT', '请立即更新系统模块以完成升级。这也会清除网站缓存。之后请清除浏览器缓存。');
define('_AM_VERSION_UPGRADE_UPDATE_SYSTEM', '更新系统模块');
define('_AM_VERSION_UPGRADE_PROTECTOR_UPDATED', 'Protector 的文件也已更新。');
define('_AM_VERSION_UPGRADE_UPDATE_PROTECTOR', '更新 Protector 模块');
define('_AM_VERSION_UPGRADE_PROTECTOR_SKIPPED', 'Protector 未更新。新版本包含 Protector 的更新，但本站的 Protector 与您之前的 ImpressCMS 版本不对应，或者无法检查。请使用完整安装包手动更新：将 install/modules/protector/root/ 复制到网站根目录，将 install/modules/protector/trust_path/ 复制到 trust path。');
define('_AM_VERSION_UPGRADE_NOT_REMOVED', '以下文件已不再使用，但无法删除。请手动删除：');
define('_AM_VERSION_UPGRADE_FAILED', '升级失败。');
define('_AM_VERSION_UPGRADE_COPIED', '以下文件已被替换：');
define('_AM_VERSION_UPGRADE_ERR_TOKEN', '安全令牌缺失或已过期。请重试。');
define('_AM_VERSION_UPGRADE_ERR_EXTENSION', '升级需要 PHP 的 zip 和 curl 扩展。');
define('_AM_VERSION_UPGRADE_ERR_WORKPATH', 'trust path 中的此文件夹或文件不可写：');
define('_AM_VERSION_UPGRADE_ERR_DOWNLOAD', '无法下载升级包：');
define('_AM_VERSION_UPGRADE_ERR_CHECKSUM', '下载的升级包不完整或已损坏。');
define('_AM_VERSION_UPGRADE_ERR_ZIP', '无法打开或解压升级包。');
define('_AM_VERSION_UPGRADE_ERR_UNSAFE', '升级包包含不安全的路径：');
define('_AM_VERSION_UPGRADE_ERR_CONTENT', '升级包不包含预期的版本。');
define('_AM_VERSION_UPGRADE_ERR_WRITE', '不可写：');
?>