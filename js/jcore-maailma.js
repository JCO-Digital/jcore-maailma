( function () {
	const toast = document.getElementById( 'jcore-copy-toast' );
	if ( ! toast ) {
		return;
	}

	const copiedText = toast.textContent;
	let timeout;

	// navigator.clipboard only exists on HTTPS; plain HTTP sites use the old way.
	const copy = ( text ) => {
		if ( window.navigator.clipboard ) {
			return window.navigator.clipboard.writeText( text );
		}
		const area = document.createElement( 'textarea' );
		area.value = text;
		area.style.position = 'fixed';
		area.style.opacity = '0';
		document.body.appendChild( area );
		area.select();
		const copied = document.execCommand( 'copy' );
		area.remove();
		return copied
			? Promise.resolve()
			: Promise.reject( new Error( 'copy failed' ) );
	};

	const show = ( message ) => {
		toast.textContent = message;
		toast.classList.add( 'show' );
		clearTimeout( timeout );
		timeout = setTimeout( () => {
			toast.classList.remove( 'show' );
		}, 2000 );
	};

	// Delegated, so rows that Quick Edit replaces keep working.
	document.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( '.jcore-copy-slug' );
		if ( ! button ) {
			return;
		}
		event.preventDefault();
		copy( button.textContent )
			.then( () => show( copiedText ) )
			.catch( () => show( toast.dataset.error ) );
	} );
} )();
