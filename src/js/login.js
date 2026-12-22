/**
 * Phone and code form: sends a code, checks it, then logs in, links a number, or hands a token to the
 * form around it. Events are delegated, so forms added to the page later work too.
 */
const data = window.smsmLogin || { ajaxUrl: '', nonce: '', i18n: {} };
const FORM = '[data-smsm="form"]';

const part = ( form, name ) => form.querySelector( `[data-smsm="${ name }"]` );
const valueOf = ( form, name ) => part( form, name )?.value.trim() || '';

/**
 * Show a message, and announce it to screen readers.
 *
 * @param {HTMLElement} form The form.
 * @param {string}      text The message.
 * @param {string}      type info, error or success.
 */
function say( form, text, type = 'info' ) {
	const message = part( form, 'message' );
	message.textContent = text;
	message.classList.toggle( 'is-error', type === 'error' );
	message.classList.toggle( 'is-success', type === 'success' );
}

/**
 * Mark the field an error is about and move the focus to it.
 *
 * @param {HTMLElement} form  The form.
 * @param {string}      field The field name.
 * @param {string}      text  The message.
 */
function fail( form, field, text ) {
	const input = part( form, field );
	say( form, text, 'error' );
	input?.setAttribute( 'aria-invalid', 'true' );
	input?.focus();
}

/**
 * Show one step of the form.
 *
 * @param {HTMLElement} form The form.
 * @param {string}      step phone, code, register or done.
 */
function show( form, step ) {
	[ 'phone', 'code', 'register' ].forEach( ( name ) => {
		const element = part( form, `step-${ name }` );
		if ( element ) {
			element.hidden = name !== step;
		}
	} );
	form.dataset.step = step;
}

/**
 * Call admin-ajax.php. An expired nonce, from a cached page, is replaced once.
 *
 * @param {string}  action The action, without prefix.
 * @param {Object}  values The values.
 * @param {boolean} retry  Whether to try again with a new nonce.
 * @return {Promise<Object>} The data of the answer.
 */
async function request( action, values = {}, retry = true ) {
	const body = new URLSearchParams( {
		...values,
		action: `smsm_otp_${ action }`,
		nonce: data.nonce,
	} );

	let response;
	let answer;
	try {
		response = await window.fetch( data.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body,
		} );
		answer = await response.json();
	} catch {
		throw new Error( data.i18n.error );
	}

	if ( response.status === 403 && retry ) {
		data.nonce = ( await request( 'nonce', {}, false ) ).nonce;
		return request( action, values, false );
	}

	if ( ! answer?.success ) {
		const error = new Error( answer?.data?.message || data.i18n.error );
		error.wait = answer?.data?.wait || 0;
		error.code = answer?.data?.code || '';
		throw error;
	}

	return answer.data;
}

/**
 * Count down until a new code can be requested.
 *
 * @param {HTMLElement} form    The form.
 * @param {number}      seconds Seconds to wait.
 */
function countDown( form, seconds ) {
	const button = part( form, 'resend' );
	const end = Date.now() + seconds * 1000;

	window.clearInterval( form.smsmTimer );

	const tick = () => {
		const left = Math.ceil( ( end - Date.now() ) / 1000 );
		button.disabled = left > 0;
		button.textContent =
			left > 0 ? data.i18n.wait.replace( '%d', left ) : data.i18n.resend;
		if ( left <= 0 ) {
			window.clearInterval( form.smsmTimer );
		}
	};

	form.smsmTimer = window.setInterval( tick, 1000 );
	tick();
}

/**
 * Render the Cloudflare Turnstile check, when the site uses it.
 *
 * @param {HTMLElement} form The form.
 */
function renderTurnstile( form ) {
	const box = part( form, 'turnstile' );
	if ( box && window.turnstile && ! box.dataset.widget ) {
		box.dataset.widget = window.turnstile.render( box, {
			sitekey: box.dataset.sitekey,
		} );
	}
}

/**
 * Get the values every request needs.
 *
 * @param {HTMLElement} form The form.
 * @return {Object} The values.
 */
function common( form ) {
	return {
		purpose: form.dataset.purpose,
		country: valueOf( form, 'country' ),
		phone: valueOf( form, 'phone' ),
	};
}

const actions = {
	async send( form ) {
		if ( ! valueOf( form, 'phone' ) ) {
			fail( form, 'phone', data.i18n.phone );
			return;
		}

		const box = part( form, 'turnstile' );
		const widget = box?.dataset.widget;

		try {
			const answer = await request( 'send', {
				...common( form ),
				turnstile: widget ? window.turnstile.getResponse( widget ) : '',
			} );

			show( form, 'code' );
			say( form, answer.message );
			countDown( form, answer.resend );
			part( form, 'code' ).value = '';
			part( form, 'code' ).focus();
		} catch ( error ) {
			if ( error.wait && form.dataset.step === 'code' ) {
				countDown( form, error.wait );
			}
			if ( form.dataset.step === 'code' ) {
				say( form, error.message, 'error' );
			} else {
				fail( form, 'phone', error.message );
			}
		} finally {
			if ( widget ) {
				window.turnstile.reset( widget );
			}
		}
	},

	resend( form ) {
		if ( part( form, 'turnstile' ) ) {
			// The security check has to be done again, on the first step.
			return actions.back( form );
		}
		return actions.send( form );
	},

	back( form ) {
		show( form, 'phone' );
		say( form, '' );
		part( form, 'phone' ).focus();
	},

	async verify( form ) {
		const code = valueOf( form, 'code' );
		if ( ! code ) {
			fail( form, 'code', data.i18n.code );
			return;
		}

		try {
			const answer = await request( 'verify', {
				...common( form ),
				code,
				redirect: form.dataset.redirect || '',
			} );
			finish( form, answer );
		} catch ( error ) {
			fail( form, 'code', error.message );
		}
	},

	async register( form ) {
		if ( ! valueOf( form, 'email' ) ) {
			fail( form, 'email', data.i18n.email );
			return;
		}

		try {
			const answer = await request( 'register', {
				...common( form ),
				email: valueOf( form, 'email' ),
				name: valueOf( form, 'name' ),
				token: form.smsmToken || '',
				redirect: form.dataset.redirect || '',
			} );
			finish( form, answer );
		} catch ( error ) {
			fail( form, 'email', error.message );
		}
	},
};

/**
 * Handle a correct code.
 *
 * @param {HTMLElement} form   The form.
 * @param {Object}      answer The answer of the server.
 */
function finish( form, answer ) {
	if ( answer.redirect ) {
		form.smsmLeaving = true;
		if (
			answer.redirect.split( '#' )[ 0 ] ===
			window.location.href.split( '#' )[ 0 ]
		) {
			window.location.reload();
		} else {
			window.location.assign( answer.redirect );
		}
		return;
	}

	if ( answer.step === 'register' ) {
		form.smsmToken = answer.token;
		show( form, 'register' );
		say( form, '' );
		part( form, 'name' ).focus();
		return;
	}

	const phone = part( form, 'verified-phone' );
	const token = part( form, 'token' );
	if ( phone && token ) {
		phone.value = answer.phone;
		token.value = answer.token;
	}

	// The text can name the old number.
	const description = part( form, 'description' );
	if ( description ) {
		description.hidden = true;
	}

	show( form, 'done' );
	say( form, answer.message, 'success' );
	part( form, 'message' ).focus();
	form.dispatchEvent(
		new window.CustomEvent( 'smsm:verified', {
			bubbles: true,
			detail: answer,
		} )
	);
}

/**
 * Run an action once at a time.
 *
 * @param {HTMLElement} form The form.
 * @param {string}      name The action.
 */
async function run( form, name ) {
	if ( form.getAttribute( 'aria-busy' ) === 'true' ) {
		return;
	}

	form.setAttribute( 'aria-busy', 'true' );
	form.querySelectorAll( '[aria-invalid]' ).forEach( ( input ) =>
		input.removeAttribute( 'aria-invalid' )
	);

	try {
		await actions[ name ]( form );
	} finally {
		if ( ! form.smsmLeaving ) {
			form.removeAttribute( 'aria-busy' );
		}
	}
}

document.addEventListener( 'click', ( event ) => {
	const button = event.target.closest( 'button[data-smsm]' );
	const form = button?.closest( FORM );

	if ( form && actions[ button.dataset.smsm ] ) {
		event.preventDefault();
		run( form, button.dataset.smsm );
	}
} );

// Enter runs the current step and never submits a form around this one.
document.addEventListener(
	'keydown',
	( event ) => {
		const form = event.target.closest?.( FORM );
		if (
			! form ||
			event.key !== 'Enter' ||
			event.target.tagName !== 'INPUT'
		) {
			return;
		}

		event.preventDefault();
		event.stopPropagation();
		run(
			form,
			{ code: 'verify', register: 'register' }[ form.dataset.step ] ||
				'send'
		);
	},
	true
);

// Check the code as soon as it is complete, also when the phone fills it in.
document.addEventListener( 'input', ( event ) => {
	const input = event.target.closest?.( '[data-smsm="code"]' );
	if (
		input &&
		input.value.replace( /\D/g, '' ).length === input.maxLength
	) {
		run( input.closest( FORM ), 'verify' );
	}
} );

document.addEventListener( 'focusin', ( event ) => {
	const form = event.target.closest?.( FORM );
	if ( form ) {
		renderTurnstile( form );
	}
} );

window.addEventListener( 'load', () =>
	document.querySelectorAll( FORM ).forEach( renderTurnstile )
);
