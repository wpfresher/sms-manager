/**
 * SMS Manager admin: template editor (merge tags, segment counter, live preview),
 * gateway picker and the Send SMS box on the order screen.
 */
import domReady from '@wordpress/dom-ready';
import { sprintf } from '@wordpress/i18n';

const data = window.smsmAdmin || { i18n: {}, sample: {} };

const GSM_BASIC =
	'@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&\'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà';
const GSM_EXTENDED = '^{}\\[~]|€';

/**
 * Count SMS segments the same way the server does (smsm_count_segments()).
 *
 * @param {string} text The message.
 * @return {{encoding: string, characters: number, segments: number}} Count.
 */
export function countSegments( text ) {
	let gsm = true;
	let length = 0;

	for ( const char of text ) {
		if ( GSM_EXTENDED.includes( char ) ) {
			length += 2;
		} else if ( GSM_BASIC.includes( char ) ) {
			length += 1;
		} else {
			gsm = false;
			break;
		}
	}

	if ( ! gsm ) {
		// UTF-16 code units: emoji count as two.
		length = text.length;
	}

	const single = gsm ? 160 : 70;
	const multi = gsm ? 153 : 67;
	let segments = 0;

	if ( length > 0 ) {
		segments = length <= single ? 1 : Math.ceil( length / multi );
	}

	return { encoding: gsm ? 'gsm' : 'unicode', characters: length, segments };
}

/**
 * Replace merge tags with sample values.
 *
 * @param {string} text The template.
 * @return {string} Preview.
 */
function preview( text ) {
	return Object.keys( data.sample || {} ).reduce(
		( out, tag ) => out.split( tag ).join( data.sample[ tag ] ),
		text
	);
}

/**
 * Update the counter and preview of a template field.
 *
 * @param {HTMLTextAreaElement} field The field.
 */
function update( field ) {
	const rendered = preview( field.value );
	const counter = document.getElementById( field.dataset.counter || '' );
	const previewEl = document.getElementById( field.dataset.preview || '' );

	if ( counter ) {
		const count = countSegments( rendered );
		counter.textContent = field.value
			? sprintf(
					data.i18n.counter,
					count.characters,
					count.segments,
					'gsm' === count.encoding ? data.i18n.gsm : data.i18n.unicode
			  )
			: '';
		counter.classList.toggle( 'is-unicode', 'unicode' === count.encoding );
	}

	if ( previewEl ) {
		previewEl.textContent = rendered;
		previewEl.hidden = ! field.value || rendered === field.value;
	}
}

/**
 * Insert text at the cursor.
 *
 * @param {HTMLTextAreaElement} field The field.
 * @param {string}              text  The text.
 */
function insertAtCursor( field, text ) {
	const start = field.selectionStart ?? field.value.length;
	const end = field.selectionEnd ?? field.value.length;

	field.value = field.value.slice( 0, start ) + text + field.value.slice( end );
	field.selectionStart = field.selectionEnd = start + text.length;
	field.focus();
	update( field );
}

function initTemplates() {
	const fields = document.querySelectorAll( '.smsm-template' );
	let last = fields[ 0 ] || null;

	fields.forEach( ( field ) => {
		update( field );
		field.addEventListener( 'input', () => update( field ) );
		field.addEventListener( 'focus', () => {
			last = field;
		} );
	} );

	document.querySelectorAll( '.smsm-tag' ).forEach( ( button ) => {
		button.addEventListener( 'click', () => {
			if ( last ) {
				insertAtCursor( last, button.dataset.tag );
			}
		} );
	} );
}

function initGateways() {
	const radios = document.querySelectorAll( 'input[name="gateway"][data-gateway]' );
	const testMode = document.querySelector( '.smsm-wizard-test-mode' );

	const show = () => {
		const checked = document.querySelector( 'input[name="gateway"]:checked' );
		const id = checked ? checked.dataset.gateway : '';

		document.querySelectorAll( '[data-gateway-settings]' ).forEach( ( panel ) => {
			panel.hidden = panel.dataset.gatewaySettings !== id;
		} );

		radios.forEach( ( radio ) => {
			radio.closest( '.smsm-gateway-option' )?.classList.toggle( 'is-active', radio.checked );
		} );

		if ( testMode && checked ) {
			testMode.checked = !! checked.dataset.testMode;
		}
	};

	radios.forEach( ( radio ) => radio.addEventListener( 'change', show ) );
}

function initOrderBox() {
	const box = document.querySelector( '.smsm-order-box' );
	if ( ! box ) {
		return;
	}

	const template = box.querySelector( '.smsm-order-box__template' );
	const message = box.querySelector( '.smsm-order-box__message' );
	const button = box.querySelector( '.smsm-order-box__send' );
	const result = box.querySelector( '.smsm-order-box__result' );

	template?.addEventListener( 'change', () => {
		if ( template.value ) {
			message.value = template.value;
			update( message );
		}
	} );

	button?.addEventListener( 'click', async () => {
		if ( ! message.value.trim() ) {
			result.textContent = data.i18n.empty;
			return;
		}

		button.disabled = true;
		result.className = 'smsm-order-box__result';
		result.textContent = data.i18n.sending;

		const body = new window.FormData();
		body.append( 'action', 'smsm_order_send' );
		body.append( 'nonce', data.nonce );
		body.append( 'order_id', box.dataset.order );
		body.append( 'message', message.value );

		try {
			const response = await window.fetch( data.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body,
			} );
			const json = await response.json();

			result.textContent = json?.data?.message || '';
			result.classList.add( json.success ? 'is-success' : 'is-error' );

			if ( json.success ) {
				message.value = '';
				update( message );
			}
		} catch ( error ) {
			result.textContent = error.message;
			result.classList.add( 'is-error' );
		}

		button.disabled = false;
	} );
}

/**
 * Move the Screen Options tab and panel below the full-width plugin header.
 */
function initScreenMeta() {
	const main = document.querySelector( '.smsm-admin__main' );
	if ( ! main ) {
		return;
	}

	[ 'screen-meta-links', 'screen-meta' ].forEach( ( id ) => {
		const el = document.getElementById( id );
		if ( el ) {
			main.prepend( el );
		}
	} );
}

domReady( () => {
	initScreenMeta();
	initTemplates();
	initGateways();
	initOrderBox();
} );
