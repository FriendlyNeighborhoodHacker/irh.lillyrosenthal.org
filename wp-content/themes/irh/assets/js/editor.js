/* Works cited on the write/edit form: add works one at a time, with search
   through everything cited in earlier posts. */
(function () {
	'use strict';

	var form = document.getElementById('write-form');
	var list = document.getElementById('works-list');
	var empty = document.getElementById('works-empty');
	var input = document.getElementById('work-input');
	var addButton = document.getElementById('work-add');
	var suggestions = document.getElementById('work-suggestions');
	if (!form || !list || !input) {
		return;
	}

	var library = (window.IRH_EDITOR && window.IRH_EDITOR.library) || [];
	var MAX_SUGGESTIONS = 8;

	// Same idea as the server: two citations that differ only in case, quotes,
	// asterisks, spacing or a trailing period are the same work.
	function normalize(text) {
		return text
			.replace(/[*"'“”‘’]/g, '')
			.replace(/\s+/g, ' ')
			.toLowerCase()
			.replace(/^[\s.,;]+|[\s.,;]+$/g, '');
	}

	function clean(text) {
		return text.replace(/\s+/g, ' ').trim();
	}

	function currentWorks() {
		return Array.prototype.map.call(list.querySelectorAll('input[name="irh_sources[]"]'), function (hidden) {
			return hidden.value;
		});
	}

	// Show *title* as italics, building DOM nodes so nothing typed is treated as HTML.
	function renderCitation(target, text) {
		target.textContent = '';
		text.split(/(\*[^*]+\*)/).forEach(function (part) {
			if (/^\*[^*]+\*$/.test(part)) {
				var em = document.createElement('em');
				em.textContent = part.slice(1, -1);
				target.appendChild(em);
			} else if (part) {
				target.appendChild(document.createTextNode(part));
			}
		});
	}

	function refreshEmpty() {
		empty.hidden = list.children.length > 0;
	}

	function addWork(text) {
		text = clean(text);
		if (!text) {
			return;
		}
		var key = normalize(text);

		// Reuse the stored wording when this work was added before.
		for (var i = 0; i < library.length; i++) {
			if (normalize(library[i]) === key) {
				text = library[i];
				break;
			}
		}

		var already = currentWorks().some(function (work) {
			return normalize(work) === key;
		});
		if (!already) {
			var item = document.createElement('li');

			var label = document.createElement('span');
			label.className = 'works-text';
			renderCitation(label, text);

			var hidden = document.createElement('input');
			hidden.type = 'hidden';
			hidden.name = 'irh_sources[]';
			hidden.value = text;

			var remove = document.createElement('button');
			remove.type = 'button';
			remove.className = 'btn btn-small';
			remove.setAttribute('data-remove-work', '');
			remove.textContent = 'Remove';

			item.appendChild(label);
			item.appendChild(hidden);
			item.appendChild(remove);
			list.appendChild(item);
		}

		input.value = '';
		showSuggestions();
		refreshEmpty();
	}

	function showSuggestions() {
		var query = normalize(input.value);
		suggestions.textContent = '';
		if (!query) {
			suggestions.hidden = true;
			return;
		}
		var terms = query.split(' ');
		var added = currentWorks().map(normalize);
		var matches = library.filter(function (work) {
			var key = normalize(work);
			return added.indexOf(key) === -1 && terms.every(function (term) {
				return key.indexOf(term) !== -1;
			});
		}).slice(0, MAX_SUGGESTIONS);

		matches.forEach(function (work) {
			var item = document.createElement('li');
			var button = document.createElement('button');
			button.type = 'button';
			renderCitation(button, work);
			button.addEventListener('click', function () {
				addWork(work);
				input.focus();
			});
			item.appendChild(button);
			suggestions.appendChild(item);
		});
		suggestions.hidden = matches.length === 0;
	}

	input.addEventListener('input', showSuggestions);

	// Enter adds the work instead of submitting the whole post.
	input.addEventListener('keydown', function (event) {
		if (event.key === 'Enter' && !event.shiftKey) {
			event.preventDefault();
			addWork(input.value);
		}
	});

	addButton.addEventListener('click', function () {
		addWork(input.value);
		input.focus();
	});

	list.addEventListener('click', function (event) {
		var remove = event.target.closest('[data-remove-work]');
		if (remove) {
			remove.closest('li').remove();
			refreshEmpty();
			showSuggestions();
		}
	});

	// A citation typed but not yet added still counts when the post is saved.
	form.addEventListener('submit', function () {
		if (clean(input.value)) {
			addWork(input.value);
		}
	});
})();
