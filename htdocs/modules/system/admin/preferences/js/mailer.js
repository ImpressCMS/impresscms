/**
 * Mail preferences: show only the preferences that apply to the selected
 * delivery method (and, for SMTP with OAuth2, the selected service).
 *
 * The script tag carries a data-fields attribute with a JSON map of
 * "preference name" => ["method", "method:service", ...]
 * (Icms\Messaging\OAuth\Provider\Factory::fieldMap()). Preferences that are
 * not in the map always show. Without JavaScript every preference shows.
 */
(function () {
	'use strict';

	var script = document.currentScript;
	var map;
	try {
		map = JSON.parse(script.getAttribute('data-fields') || '{}');
	} catch (e) {
		return;
	}
	var form = document.getElementById('pref_form');
	if (!form || !form.elements.mailmethod) {
		return;
	}

	function value(name) {
		var field = form.elements[name];
		return field ? field.value : '';
	}

	function row(name) {
		var field = form.querySelector('[name="' + name + '"], [data-mailer-field="' + name + '"]');
		// the row of the form table itself, also when an element renders a table of its own
		var tr = field ? field.closest('tr') : null;
		while (tr && !tr.closest('table').classList.contains('outer')) {
			tr = tr.parentNode.closest('tr');
		}
		return tr;
	}

	function update() {
		var method = value('mailmethod');
		var variant = method + ':' + value('smtpoauth_provider');
		Object.keys(map).forEach(function (name) {
			var tr = row(name);
			if (tr) {
				var applies = map[name].indexOf(method) !== -1 || map[name].indexOf(variant) !== -1;
				tr.style.display = applies ? '' : 'none';
			}
		});
	}

	form.elements.mailmethod.addEventListener('change', update);
	if (form.elements.smtpoauth_provider) {
		form.elements.smtpoauth_provider.addEventListener('change', update);
	}
	update();
})();
