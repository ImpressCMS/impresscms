<?php
// ------------------------------------------------------------------------ //
// ------------------------------------------------------------------------ //
// XOOPS - PHP Content Management System //
// Copyright (c) 2000 XOOPS.org //
// <http://www.xoops.org/> //
// ------------------------------------------------------------------------ //
// This program is free software; you can redistribute it and/or modify //
// it under the terms of the GNU General Public License as published by //
// the Free Software Foundation; either version 2 of the License, or //
// (at your option) any later version. //
// //
// You may not change or alter any portion of this comment or credits //
// of supporting developers from this source code or any supporting //
// source code which is considered copyrighted (c) material of the //
// original comment or credit authors. //
// //
// This program is distributed in the hope that it will be useful, //
// but WITHOUT ANY WARRANTY; without even the implied warranty of //
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the //
// GNU General Public License for more details. //
// //
// You should have received a copy of the GNU General Public License //
// along with this program; if not, write to the Free Software //
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA 02111-1307 USA //
// ------------------------------------------------------------------------ //
// Author: Kazumi Ono (AKA onokazu) //
// URL: http://www.myweb.ne.jp/, http://www.xoops.org/, http://jp.xoops.org/ //
// Project: The XOOPS Project //
// ------------------------------------------------------------------------- //
/**
 * Config file of the System module
 *
 * This file holds the configuration information of this module
 *
 * @copyright The ImpressCMS Project http://www.impresscms.org/
 * @license http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 *
 * @package core
 * @since 1.2
 */
defined("ICMS_ROOT_PATH") || die("ICMS root path not defined");

/**
 * General Information
 */
$modversion = [
	"name" => _MI_SYSTEM_NAME,
	"version" => "2.1.0 beta 2",
	"description" => _MI_SYSTEM_DESC,
	"author" => "fiammybe",
	"credits" => "The ImpressCMS Project",
	"help" => "",
	"license" => "GNU General Public License v2 (GPL2)",
	"official" => true,
	"dirname" => basename(__DIR__),
	"modname" => "system",

	/**
	 * Images information
	 */
	"iconsmall" => "images/icon_small.png",
	"iconbig" => "images/system_big.png",
	"image" => "images/system_slogo.png" /* for backward compatibility */,

	/**  Development information */
	"status_version" => "2.1.0",
	"status" => "Beta",
	"date" => "18 December 2026",
	"author_word" => "Introduce Composer for autoloading",
	"warning" => _CO_ICMS_WARNING_BETA,

	/**
	 * Contributors
	 */
	"developer_website_url" => "https://www.impresscms.org",
	"developer_website_name" => "ImpressCMS Core & Module developers",
	"developer_email" => "contact@impresscms.org",
];

$modversion["people"]["developers"][] =
	"[url=https://www.impresscms.org/userinfo.php?uid=168]marcan[/url] (Marc-Andr&eacute; Lanciault)";
$modversion["people"]["developers"][] =
	"[url=https://www.impresscms.org/userinfo.php?uid=1102]fiammybe[/url]";
$modversion["people"]["developers"][] =
	"[url=https://www.impresscms.org/userinfo.php?uid=54]Skenow[/url]";
$modversion["people"]["developers"][] =
	"[url=https://www.impresscms.org/userinfo.php?uid=489]Mekdrop[/url]";

$modversion["people"]["testers"][] =
	"[url=https://www.impresscms.org/userinfo.php?uid=1102]fiammybe[/url]";
$modversion["people"]["developers"][] =
	"[url=https://www.impresscms.org/userinfo.php?uid=54]Skenow[/url]";
$modversion["people"]["developers"][] =
	"[url=https://www.impresscms.org/userinfo.php?uid=489]Mekdrop[/url]";
$modversion["people"]["translators"][] = "";
$modversion["people"]["documenters"][] =
	"[url=https://www.impresscms.org/userinfo.php?uid=54]Skenow[/url]";
$modversion["people"]["documenters"][] =
	"[url=https://www.impresscms.org/userinfo.php?uid=1102]fiammybe[/url]";
// $modversion['people']['other'][] = "";

// Autotasks
$modversion["autotasks"][] = [
	"enabled" => true,
	"name" => _MI_SYSTEM_REMOVEUSERS,
	"code" => "autotask.php",
	"interval" => 1440,
];

/**
 * Manual
 */
$modversion["manual"]["wiki"][] =
	"<a href='https://www.impresscms.org/modules/simplywiki/index.php?page=Administration" .
	_LANGCODE .
	"' target='_blank'>" .
	_LANGNAME .
	"</a>";

/**
 * Administrative information
 */
$modversion["hasAdmin"] = true;
$modversion["adminindex"] = "admin.php";
$modversion["adminmenu"] = "menu.php";

/*
 * IPF Objects of this module
 */
$modversion["object_items"] = [
	1 => "adsense",
	"autotasks",
	"customtag",
	"mimetype",
	"rating",
	"modulecatalog",
	"uploadcontext",
	"themes",
];

/*
 * Upload contexts of this module, with the mime types (registry extensions) and the groups
 * that get permission when the context is created. See \Icms\File\Mimetype\ContextSynchronizer.
 */
$uploadGroups = [defined("ICMS_GROUP_ADMIN") ? ICMS_GROUP_ADMIN : 1, defined("ICMS_GROUP_USERS") ? ICMS_GROUP_USERS : 2];
$modversion["upload_contexts"] = [
	"default" => [
		"title" => "_CO_ICMS_UPLOADCONTEXT_DEFAULT",
		"mimetypes" => ["pdf", "doc", "rtf", "txt", "bmp", "gif", "jpeg", "jpg", "jpe", "png", "tiff", "tif"],
		"groups" => $uploadGroups,
	],
	"avatars" => [
		"title" => "_CO_ICMS_UPLOADCONTEXT_AVATARS",
		"mimetypes" => ["gif", "jpeg", "jpg", "jpe", "png"],
		"groups" => $uploadGroups,
	],
	"images" => [
		"title" => "_CO_ICMS_UPLOADCONTEXT_IMAGES",
		"mimetypes" => ["gif", "jpeg", "jpg", "jpe", "png", "bmp"],
		"groups" => $uploadGroups,
	],
	"smilies" => [
		"title" => "_CO_ICMS_UPLOADCONTEXT_SMILIES",
		"mimetypes" => ["gif", "jpeg", "jpg", "jpe", "png"],
		"groups" => $uploadGroups,
	],
	"tplsets" => [
		"title" => "_CO_ICMS_UPLOADCONTEXT_TPLSETS",
		"mimetypes" => ["html", "htm", "tar", "gz", "tgz"],
		"groups" => $uploadGroups,
	],
];
unset($uploadGroups);

/**
 * Install and update informations
 */
$modversion["onUpdate"] = "include/update.php";

/**
 * Search information
 */
$modversion["hasSearch"] = false;

/**
 * Menu information
 */
$modversion["hasMain"] = false;

/**
 * Blocks information
 */
$modversion["blocks"][1] = [
	"file" => "system_blocks.php",
	"name" => _MI_SYSTEM_BNAME2,
	"description" => "",
	"show_func" => "b_system_user_show",
	"template" => "system_block_user.html",
];

$modversion["blocks"][] = [
	"file" => "system_blocks.php",
	"name" => _MI_SYSTEM_BNAME3,
	"description" => "",
	"show_func" => "b_system_login_show",
	"template" => "system_block_login.html",
];

$modversion["blocks"][] = [
	"file" => "system_blocks.php",
	"name" => _MI_SYSTEM_BNAME4,
	"description" => "",
	"show_func" => "b_system_search_show",
	"template" => "system_block_search.html",
];

$modversion["blocks"][] = [
	"file" => "system_waiting.php",
	"name" => _MI_SYSTEM_BNAME5,
	"description" => "",
	"show_func" => "b_system_waiting_show",
	"edit_func" => "b_system_waiting_edit",
	"options" => "1|5",
	"template" => "system_block_waiting.html",
];

$modversion["blocks"][] = [
	"file" => "system_blocks.php",
	"name" => _MI_SYSTEM_BNAME6,
	"description" => "",
	"show_func" => "b_system_main_show",
	"template" => "system_block_mainmenu.html",
];

$modversion["blocks"][] = [
	"file" => "system_blocks.php",
	"name" => _MI_SYSTEM_BNAME7,
	"description" => "",
	"show_func" => "b_system_info_show",
	"edit_func" => "b_system_info_edit",
	"options" => "320|190|s_poweredby.gif|1",
	"template" => "system_block_siteinfo.html",
];

$modversion["blocks"][] = [
	"file" => "system_blocks.php",
	"name" => _MI_SYSTEM_BNAME8,
	"description" => "",
	"show_func" => "b_system_online_show",
	"template" => "system_block_online.html",
];

$modversion["blocks"][] = [
	"file" => "system_blocks.php",
	"name" => _MI_SYSTEM_BNAME9,
	"description" => "",
	"show_func" => "b_system_topposters_show",
	"edit_func" => "b_system_topposters_edit",
	"options" => "10|1",
	"template" => "system_block_topusers.html",
];

$modversion["blocks"][] = [
	"file" => "system_blocks.php",
	"name" => _MI_SYSTEM_BNAME10,
	"description" => "",
	"show_func" => "b_system_newmembers_show",
	"edit_func" => "b_system_newmembers_edit",
	"options" => "10|1|1",
	"template" => "system_block_newusers.html",
];

$modversion["blocks"][] = [
	"file" => "system_blocks.php",
	"name" => _MI_SYSTEM_BNAME11,
	"description" => "",
	"show_func" => "b_system_comments_show",
	"edit_func" => "b_system_comments_edit",
	"options" => "10",
	"template" => "system_block_comments.html",
];

$modversion["blocks"][] = [
	"file" => "system_blocks.php",
	"name" => _MI_SYSTEM_BNAME12,
	"description" => "",
	"show_func" => "b_system_notification_show",
	"template" => "system_block_notification.html",
];

$modversion["blocks"][] = [
	"file" => "system_blocks.php",
	"name" => _MI_SYSTEM_BNAME13,
	"description" => "",
	"show_func" => "b_system_themes_show",
	"edit_func" => "b_system_themes_edit",
	"options" => "0|80",
	"template" => "system_block_themes.html",
];

$modversion["blocks"][] = [
	"file" => "system_blocks.php",
	"name" => _MI_SYSTEM_BNAME14,
	"description" => "",
	"show_func" => "b_system_multilanguage_show",
	"template" => "system_block_multilanguage.html",
];

$modversion["blocks"][] = [
	"file" => "system_blocks.php",
	"name" => _MI_SYSTEM_BNAME18,
	"description" => "",
	"show_func" => "b_system_social_show",
	"edit_func" => "b_system_social_edit",
	"options" => "1|1|1|1|1|1|1",
	"template" => "system_block_socialbookmark.html",
];

$modversion["blocks"][] = [
	"file" => "system_admin_blocks.php",
	"name" => _MI_SYSTEM_BNAME101,
	"description" => "",
	"show_func" => "b_system_admin_warnings_show",
	"template" => "system_admin_block_warnings.html",
];

$modversion["blocks"][] = [
	"file" => "system_admin_blocks.php",
	"name" => _MI_SYSTEM_BNAME102,
	"description" => "",
	"show_func" => "b_system_admin_cp_show",
	"template" => "system_admin_block_cp.html",
];

$modversion["blocks"][] = [
	"file" => "system_admin_blocks.php",
	"name" => _MI_SYSTEM_BNAME103,
	"description" => "",
	"show_func" => "b_system_admin_modules_show",
	"template" => "system_admin_block_modules.html",
];

$modversion["blocks"][] = [
	"file" => "system_blocks.php",
	"name" => _MI_SYSTEM_BLOCK_BOOKMARKS,
	"description" => _MI_SYSTEM_BLOCK_BOOKMARKS_DESC,
	"show_func" => "b_system_bookmarks_show",
	"template" => "system_block_bookmarks.html",
];

$modversion["blocks"][] = [
	"file" => "system_admin_blocks.php",
	"name" => _MI_SYSTEM_BLOCK_CP_NEW,
	"description" => "",
	"show_func" => "b_system_admin_cp_new_show",
	"template" => "system_admin_block_cp_new.html",
];

/**
 * Templates information
 */
$modversion["templates"] = [
	["file" => "system_imagemanager.html", "description" => ""],
	["file" => "system_imagemanager2.html", "description" => ""],
	["file" => "system_userinfo.html", "description" => ""],
	["file" => "system_userform.html", "description" => ""],
	["file" => "system_rss.html", "description" => ""],
	["file" => "system_comment.html", "description" => ""],
	["file" => "system_comments_flat.html", "description" => ""],
	["file" => "system_comments_thread.html", "description" => ""],
	["file" => "system_comments_nest.html", "description" => ""],
	["file" => "system_siteclosed.html", "description" => ""],
	["file" => "system_redirect.html", "description" => ""],
	["file" => "system_dummy.html", "description" => ""],
	["file" => "system_notification_list.html", "description" => ""],
	["file" => "system_notification_select.html", "description" => ""],
	["file" => "system_block_dummy.html", "description" => ""],
	["file" => "system_privpolicy.html", "description" => ""],
	["file" => "system_error.html", "description" => ""],
	["file" => "system_adm_blockspadmin.html", "description" => ""],
	["file" => "system_adm_pagemanager_index.html", "description" => ""],
	["file" => "system_adm_blocksadmin.html", "description" => ""],
	["file" => "system_adm_modulesadmin.html", "description" => ""],
	["file" => "system_common_form.html", "description" => ""],
	["file" => "system_persistabletable_display.html", "description" => ""],
	["file" => "system_adm_customtag.html", "description" => ""],
	["file" => "system_default_form.html", "description" => ""],
	["file" => "system_adm_imagemanager.html", "description" => ""],
	["file" => "system_adm_imagemanager_imglist.html", "description" => ""],
	["file" => "system_adm_imagemanager_img.html", "description" => ""],
	["file" => "system_adm_imagemanager_editimg.html", "description" => ""],
	["file" => "system_adm_imagemanager_cloneimg.html", "description" => ""],
	["file" => "system_adm_rss.html", "description" => ""],
	["file" => "system_search.html", "description" => ""],
	["file" => "system_persistable_singleview.html", "description" => ""],
	["file" => "system_breadcrumb.html", "description" => ""],
	["file" => "system_adm_adsense.html", "description" => ""],
	["file" => "system_print.html", "description" => ""],
	["file" => "system_adm_rating.html", "description" => ""],
	["file" => "system_adm_modulemenu.html", "description" => ""],
	["file" => "system_rating_form.html", "description" => ""],
	["file" => "system_adm_mimetype.html", "description" => ""],
	["file" => "system_adm_userrank.html", "description" => ""],
	[
		"file" => "system_adm_version.html",
		"description" => "Version information template",
	],
	["file" => "system_adm_autotasks.html", "description" => ""],
	["file" => "system_adm_moduleabout.html", "description" => ""],
	["file" => "system_popup_imagemanager_cloneimg.html", "description" => ""],
	["file" => "system_popup_imagemanager_editimg.html", "description" => ""],
	["file" => "system_popup_imagemanager_img.html", "description" => ""],
	["file" => "system_popup_imagemanager_imglist.html", "description" => ""],
	["file" => "system_popup_imagemanager.html", "description" => ""],
	[
		"file" => "icms_form_elements_button_display.html",
		"description" => "Display template for a button",
	],
	[
		"file" => "icms_form_elements_checkbox_display.html",
		"description" => "Display template for a checkbox",
	],
	[
		"file" => "icms_form_elements_text_display.html",
		"description" => "Display template for a text",
	],
	[
		"file" => "icms_form_elements_password_display.html",
		"description" => "Display template for a password field",
	],
	[
		"file" => "icms_form_elements_passwordtray_display.html",
		"description" => "Display template for a passwordtray",
	],
];
