/* Dialogs: sign in, and the "are you sure?" before removing a post. */
(function () {
	'use strict';

	function open(dialog) {
		if (dialog && typeof dialog.showModal === 'function' && !dialog.open) {
			dialog.showModal();
		}
	}

	document.addEventListener('click', function (event) {
		var opener = event.target.closest('[data-open-dialog]');
		if (opener) {
			open(document.getElementById(opener.getAttribute('data-open-dialog')));
			return;
		}

		var closer = event.target.closest('[data-close-dialog]');
		if (closer) {
			closer.closest('dialog').close();
			return;
		}

		var remover = event.target.closest('[data-delete-post]');
		if (remover) {
			var dialog = document.getElementById('delete-dialog');
			if (!dialog) {
				return;
			}
			dialog.querySelector('[name="post_id"]').value = remover.getAttribute('data-delete-post');
			dialog.querySelector('[name="_wpnonce"]').value = remover.getAttribute('data-nonce');
			dialog.querySelector('[data-delete-title]').textContent = remover.getAttribute('data-title');
			open(dialog);
			return;
		}

		// Clicking the dimmed area outside a dialog closes it.
		if (event.target instanceof HTMLDialogElement && event.target.open) {
			var box = event.target.getBoundingClientRect();
			var inside = event.clientX >= box.left && event.clientX <= box.right &&
				event.clientY >= box.top && event.clientY <= box.bottom;
			if (!inside) {
				event.target.close();
			}
		}
	});

	// After a failed sign-in the dialog reopens with its message.
	var auto = document.querySelector('dialog[data-open-on-load]');
	if (auto) {
		open(auto);
		// Tidy the address bar so a refresh doesn't show the message again.
		if (window.history && window.history.replaceState) {
			var url = new URL(window.location.href);
			url.searchParams.delete('signin');
			window.history.replaceState(null, '', url.toString());
		}
	}
})();
