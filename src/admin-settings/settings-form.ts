/**
 * Behavior of the settings forms (.clouansp-settings-form): color fields, live
 * previews, and the save bar that tells whether something changed.
 *
 * Every form works without this script. It then has a plain submit button.
 */

/**
 * Keeps the hex value next to a color input in step with the picker, and shows
 * "Default" while the input is off.
 *
 * @param input Color input inside a .clouansp-color field.
 */
function updateColorValue( input: HTMLInputElement ) {
	const output = input.nextElementSibling;
	if ( output instanceof HTMLElement && output.dataset.default ) {
		output.textContent = input.disabled
			? output.dataset.default
			: input.value.toUpperCase();
	}
}

/**
 * Applies a "Use default" checkbox to its setting, whose default is "no value":
 * the theme color for a color input, full width for the wiki content width.
 *
 * Color inputs cannot hold an empty value, so clearing a field means disabling
 * it so the browser leaves it out of the submitted form — the sanitizer then
 * stores an empty string and the default applies. Markup:
 *
 *   <input type="checkbox" class="clouansp-field-clear" data-field="the-input-id">
 *
 * @param box The checkbox.
 */
function applyDefault( box: HTMLInputElement ) {
	const input = document.getElementById( box.dataset.field ?? '' );
	if ( ! ( input instanceof HTMLInputElement ) ) {
		return;
	}
	input.disabled = box.checked;
	if ( box.checked ) {
		input.value = input.dataset.default ?? '';
	}
	updateColorValue( input );
}

/**
 * Hands the colors of a form to the previews in the same card. They are only
 * ever set as custom properties, never as markup.
 *
 * @param form
 */
function updatePreviews( form: HTMLFormElement ) {
	form.querySelectorAll< HTMLInputElement >( 'input[data-preview]' ).forEach(
		( input ) => {
			const preview = input
				.closest( '.clouansp-settings-card' )
				?.querySelector< HTMLElement >( '.clouansp-preview' );
			// An empty value removes the property: the default applies again.
			preview?.style.setProperty(
				input.dataset.preview ?? '',
				input.disabled ? '' : input.value
			);
		}
	);
}

/**
 * Remembers what a media field shows. The returned function puts it back,
 * which form.reset() cannot do: it leaves hidden inputs alone.
 *
 * @param field A .clouansp-media element.
 */
function rememberMedia( field: HTMLElement ): () => void {
	const input = field.querySelector< HTMLInputElement >( 'input' );
	const image = field.querySelector( 'img' );
	const picker = field.querySelector( '.clouansp-media-btn' );
	const remove = field.querySelector< HTMLElement >(
		'.clouansp-media-remove-btn'
	);
	if ( ! input || ! image || ! picker || ! remove ) {
		return () => {};
	}
	const value = input.value;
	const src = image.getAttribute( 'src' ) ?? '';
	const label = picker.textContent;
	const imageDisplay = image.style.display;
	const removeDisplay = remove.style.display;

	return () => {
		input.value = value;
		image.setAttribute( 'src', src );
		picker.textContent = label;
		image.style.display = imageDisplay;
		remove.style.display = removeDisplay;
	};
}

/**
 * What the form would submit now. Fields on their default are disabled and thus
 * missing here, exactly as they are in the request.
 *
 * @param form
 */
function readForm( form: HTMLFormElement ): string {
	return JSON.stringify( [ ...new FormData( form ) ] );
}

function setUpForm( form: HTMLFormElement ) {
	const bar = form.querySelector( '.clouansp-save-bar' );
	const status = bar?.querySelector< HTMLElement >(
		'.clouansp-save-bar__status'
	);
	const discard = bar?.querySelector< HTMLButtonElement >(
		'.clouansp-save-bar__discard'
	);
	if ( ! bar || ! status || ! discard ) {
		return;
	}

	const loaded = readForm( form );
	const media = [
		...form.querySelectorAll< HTMLElement >( '.clouansp-media' ),
	].map( rememberMedia );
	const defaults = form.querySelectorAll< HTMLInputElement >(
		'.clouansp-field-clear'
	);
	let changed = false;
	let submitting = false;

	function refresh() {
		updatePreviews( form );
		changed = readForm( form ) !== loaded;
		bar?.classList.toggle( 'is-unsaved', changed );
		if ( status ) {
			status.textContent = changed ? status.dataset.unsaved ?? '' : '';
		}
		if ( discard ) {
			discard.hidden = ! changed;
		}
	}

	function handleEdit( event: Event ) {
		const field = event.target;
		if ( field instanceof HTMLInputElement ) {
			if ( field.matches( '.clouansp-field-clear' ) ) {
				applyDefault( field );
			} else if ( field.type === 'color' ) {
				updateColorValue( field );
			}
		}
		refresh();
	}
	form.addEventListener( 'input', handleEdit );
	form.addEventListener( 'change', handleEdit );

	discard.addEventListener( 'click', () => {
		form.reset();
		media.forEach( ( restore ) => restore() );
		defaults.forEach( applyDefault );
		refresh();
		// The button is gone now. Keep the keyboard focus in the bar.
		bar.querySelector< HTMLElement >( '[type="submit"]' )?.focus();
	} );

	form.querySelectorAll< HTMLButtonElement >(
		'.clouansp-reset-colors'
	).forEach( ( button ) => {
		button.hidden = false;
		button.addEventListener( 'click', () => {
			button
				.closest( '.clouansp-settings-card' )
				?.querySelectorAll< HTMLInputElement >(
					'.clouansp-field-clear'
				)
				.forEach( ( box ) => {
					box.checked = true;
					applyDefault( box );
				} );
			refresh();
		} );
	} );

	form.addEventListener( 'submit', () => {
		submitting = true;
	} );
	// Coming back with the browser's Back button shows the page as it was left.
	window.addEventListener( 'pageshow', () => {
		submitting = false;
	} );
	window.addEventListener( 'beforeunload', ( event ) => {
		if ( changed && ! submitting ) {
			event.preventDefault();
			event.returnValue = '';
		}
	} );
}

document
	.querySelectorAll< HTMLFormElement >( '.clouansp-settings-form' )
	.forEach( setUpForm );
