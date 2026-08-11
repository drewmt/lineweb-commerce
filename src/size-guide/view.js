function initializeSizeGuide( root ) {
	if ( root.dataset.lwcInitialized === 'true' ) {
		return;
	}
	const open = root.querySelector( '[data-lwc-size-guide-open]' );
	const close = root.querySelector( '[data-lwc-size-guide-close]' );
	const dialog = root.querySelector( '[data-lwc-size-guide-dialog]' );
	if ( ! open || ! close || ! dialog ) {
		return;
	}
	root.dataset.lwcInitialized = 'true';
	const closeDialog = () => {
		if ( typeof dialog.close === 'function' ) {
			dialog.close();
		} else {
			dialog.removeAttribute( 'open' );
			open.focus();
		}
	};
	open.addEventListener( 'click', () => {
		if ( typeof dialog.showModal === 'function' ) {
			dialog.showModal();
		} else {
			dialog.setAttribute( 'open', '' );
		}
	} );
	close.addEventListener( 'click', closeDialog );
	dialog.addEventListener( 'click', ( event ) => {
		if ( event.target === dialog ) {
			closeDialog();
		}
	} );
	dialog.addEventListener( 'close', () => open.focus() );
}

function initializeAll( scope = document ) {
	scope
		.querySelectorAll( '[data-lwc-size-guide]' )
		.forEach( initializeSizeGuide );
}

initializeAll();

new window.MutationObserver( ( mutations ) => {
	mutations.forEach( ( mutation ) =>
		mutation.addedNodes.forEach( ( node ) => {
			if ( node.nodeType === window.Node.ELEMENT_NODE ) {
				if ( node.matches?.( '[data-lwc-size-guide]' ) ) {
					initializeSizeGuide( node );
				}
				initializeAll( node );
			}
		} )
	);
} ).observe( document.documentElement, { childList: true, subtree: true } );
