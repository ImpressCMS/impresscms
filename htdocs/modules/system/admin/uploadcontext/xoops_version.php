<?php
/**
 * Upload contexts have no admin page of their own: they are managed in System » Mime types.
 *
 * This folder only exists because icms_getModuleHandler('uploadcontext', 'system') loads the
 * handler from modules/system/admin/uploadcontext/class/. The system admin menu, the control
 * panel blocks and the group form read this file for every folder; 'hasAdmin' => 0 and
 * 'category' => 0 keep it out of all of them.
 *
 * @copyright	The ImpressCMS Project http://www.impresscms.org/
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @package		System
 * @subpackage	Mimetypes
 * @since		2.1
 */

$modversion = array(
	'name' => defined('_MD_AM_MIMETYPES') ? _MD_AM_MIMETYPES : 'Mime types',
	'version' => "1.0",
	'description' => '',
	'author' => "The ImpressCMS Project",
	'credits' => "The ImpressCMS Project",
	'help' => "",
	'license' => "GPL see LICENSE",
	'official' => 1,
	'image' => "",
	'hasAdmin' => 0,
	'adminpath' => "admin.php?fct=mimetype",
	'category' => 0,
	'group' => defined('_MD_AM_GROUPS_MEDIA') ? _MD_AM_GROUPS_MEDIA : '');
