<?php
namespace Icms\Db\Criteria;

// $Id: Item.php 12313 2013-09-15 21:14:35Z skenow $
//  ------------------------------------------------------------------ //
//                XOOPS - PHP Content Management System                      //
//                    Copyright (c) 2000 XOOPS.org                           //
//                       <http://www.xoops.org/>                             //
//  ------------------------------------------------------------------ //
//  This program is free software; you can redistribute it and/or modify     //
//  it under the terms of the GNU General Public License as published by     //
//  the Free Software Foundation; either version 2 of the License, or        //
//  (at your option) any later version.                                      //
//                                                                           //
//  You may not change or alter any portion of this comment or credits       //
//  of supporting developers from this source code or any supporting         //
//  source code which is considered copyrighted (c) material of the          //
//  original comment or credit authors.                                      //
//                                                                           //
//  This program is distributed in the hope that it will be useful,          //
//  but WITHOUT ANY WARRANTY; without even the implied warranty of           //
//  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the            //
//  GNU General Public License for more details.                             //
//                                                                           //
//  You should have received a copy of the GNU General Public License        //
//  along with this program; if not, write to the Free Software              //
//  Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307 USA //
//  ------------------------------------------------------------------ //
// Author: Kazumi Ono (AKA onokazu)                                          //
// URL: http://www.myweb.ne.jp/, http://www.xoops.org/, http://jp.xoops.org/ //
// Project: The XOOPS Project                                                //
// ------------------------------------------------------------------------- //
// Modified by: Nathan Dial                                                  //
// Date: 20 March 2003                                                       //
// Desc: added experimental LDAP filter generation code                      //
//       also refactored to remove about 20 lines of redundant code.         //
// ------------------------------------------------------------------------- //
/**
 * A single criteria for a database query
 *
 * @copyright	http://www.impresscms.org/ The ImpressCMS Project
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 *
 * @category	ICMS
 * @package		Database
 * @subpackage	Criteria
 *
 * @version		SVN: $Id: Item.php 12313 2013-09-15 21:14:35Z skenow $
 */
defined('ICMS_ROOT_PATH') or die('ImpressCMS root path not defined');

/**
 * A single criteria
 *
 * @category	ICMS
 * @package     Database
 * @subpackage  Criteria
 *
 * @author	    Kazumi Ono	<onokazu@xoops.org>
 * @copyright	copyright (c) 2000-2007 XOOPS.org
 */
class Item extends Element
{

	/**
	 * @var string
	 */
	private string $_prefix;

	/**
	 * @var string
	 */
	private string $_function;

	/**
	 * @var string
	 */
	private string $_column;

	/**
	 * @var string
	 */
	private string $_operator;

	/**
	 * @var string
	 */
	private string $_value;

	/**
	 * Constructor
	 *
	 * @param string $column
	 * @param string $value
	 * @param string $operator
	 */
	public function __construct(?string $column, $value = '', ?string $operator = '=', ?string $prefix = '', ?string $function = '')
	{
		$this->_prefix = $prefix ?? '';
		$this->_function = $function ?? '';
		$this->_column = $column ?? '';
		$this->_value = is_scalar($value) || $value === null ? (string) ($value ?? '') : '';
		$this->_operator = $operator ?? '=';
	}

	/**
	 * Make a sql condition string
	 *
	 * @return string
	 */
	public function render()
	{
		$clause = (!empty($this->_prefix) ? "{$this->_prefix}." : '') . $this->_column;
		if (!empty($this->_function)) {
			$clause = \sprintf($this->_function, $clause);
		}
		if (\in_array(\strtoupper($this->_operator), ['IS NULL', 'IS NOT NULL'], true)) {
			$clause .= ' ' . $this->_operator;
		} else {
			if ('' === ($value = \trim($this->_value))) {
				return '';
			}
			if (!\in_array(\strtoupper($this->_operator), ['IN', 'NOT IN'], true)) {
				if ((\substr($value, 0, 1) != '`') && (\substr($value, -1) != '`')) {
					$value = "'" . $this->escapeValue($value) . "'";
				} elseif (!\preg_match('/^[a-zA-Z0-9_\.\-`]*$/', $value)) {
					$value = '``';
				}
			}
			$clause .= " {$this->_operator} $value";
		}
		return $clause;
	}

	/**
	 * Escape a value so it can be placed safely between single quotes in a query.
	 *
	 * Values are passed in raw: callers must not escape them first, or they get escaped twice.
	 * Uses the database connection when it is available and falls back to strtr().
	 */
	private function escapeValue(string $value): string
	{
		if (\class_exists('icms', false) && \is_object(\icms::$xoopsDB) && \method_exists(\icms::$xoopsDB, 'escape')) {
			return \icms::$xoopsDB->escape($value);
		}
		return \strtr($value, ["\\" => "\\\\", "'" => "\\'", '"' => '\\"', "\0" => "\\0", "\n" => "\\n", "\r" => "\\r", "\x1a" => "\\Z"]);
	}

	/**
	 * Generate an LDAP filter from criteria
	 *
	 * @return string
	 * @author Nathan Dial ndial@trillion21.com, improved by Pierre-Eric MENUET pemen@sourceforge.net
	 */
	public function renderLdap()
	{
		$operator = $this->_operator;
		if ($operator === '>') {
			$operator = '>=';
		}
		if ($operator === '<') {
			$operator = '<=';
		}

		if ($operator === '!=' || $operator === '<>') {
			$clause = "(!(" . $this->_column . '=' . $this->_value . "))";
		} else {
			$clause = '';
			if ($operator === 'IN') {
				$newvalue = \str_replace(['(', ')'], '', $this->_value);
				$tab = \explode(',', $newvalue);
				foreach ($tab as $uid) {
					$clause .= '(' . $this->_column . '=' . $uid . ')';
				}
				$clause = '(|' . $clause . ')';
			} else {
				$clause = "(" . $this->_column . $operator . $this->_value . ")";
			}
		}
		return $clause;
	}

	/**
	 * Make a SQL "WHERE" clause
	 *
	 * @return string
	 */
	public function renderWhere()
	{
		$cond = $this->render();
		return $cond === '' ? '' : 'WHERE ' . $cond;
	}
}

