/**
 * Show or hide form rows depending on the value of other fields.
 *
 * Rows rendered by Icms\Form\Theme carry:
 *   data-icms-field="<element name>"
 *   data-icms-depends='[{"field":"mailmethod","values":["smtp","smtpauth"]}]'
 *
 * A row is shown when every condition holds and every controlling field is
 * itself shown, so dependencies can be chained. Hidden rows keep their inputs
 * enabled: their stored values are submitted unchanged.
 *
 * @copyright	http://www.impresscms.org/ The ImpressCMS Project
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 */
(function () {
	'use strict';

	if (window.icmsFormDependencies) {
		return;
	}

	function controls(form, field) {
		return Array.prototype.filter.call(form.elements, function (el) {
			return el.name === field || el.name === field + '[]';
		});
	}

	function currentValues(form, field) {
		var values = [];
		controls(form, field).forEach(function (el) {
			if (el.disabled) {
				return;
			}
			if (el.type === 'radio' || el.type === 'checkbox') {
				if (el.checked) {
					values.push(el.value);
				}
			} else if (el.tagName === 'SELECT') {
				Array.prototype.forEach.call(el.options, function (option) {
					if (option.selected) {
						values.push(option.value);
					}
				});
			} else {
				values.push(el.value);
			}
		});
		return values;
	}

	function update(form) {
		var rows = {};
		var depends = {};
		Array.prototype.forEach.call(form.querySelectorAll('tr[data-icms-field]'), function (row) {
			var name = row.getAttribute('data-icms-field');
			rows[name] = row;
			if (row.hasAttribute('data-icms-depends')) {
				try {
					depends[name] = JSON.parse(row.getAttribute('data-icms-depends'));
				} catch (e) {
					depends[name] = [];
				}
			}
		});

		var memo = {};
		var visiting = {};

		function isVisible(name) {
			if (Object.prototype.hasOwnProperty.call(memo, name)) {
				return memo[name];
			}
			if (visiting[name]) {
				// circular definition: do not hide anything because of it
				return true;
			}
			visiting[name] = true;
			var visible = (depends[name] || []).every(function (condition) {
				if (rows[condition.field] && !isVisible(condition.field)) {
					return false;
				}
				var actual = currentValues(form, condition.field);
				return actual.some(function (value) {
					return condition.values.indexOf(value) !== -1;
				});
			});
			visiting[name] = false;
			memo[name] = visible;
			return visible;
		}

		Object.keys(depends).forEach(function (name) {
			rows[name].hidden = !isVisible(name);
		});
	}

	function init() {
		Array.prototype.forEach.call(document.forms, function (form) {
			if (!form.querySelector('tr[data-icms-depends]')) {
				return;
			}
			var handler = function () {
				update(form);
			};
			form.addEventListener('change', handler);
			form.addEventListener('input', handler);
			update(form);
		});
	}

	window.icmsFormDependencies = { update: update };

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
