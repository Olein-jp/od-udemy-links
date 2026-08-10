( function () {
	'use strict';

	const rules = document.getElementById( 'od-ul-rules' );
	const template = document.getElementById( 'od-ul-rule-template' );
	const addButton = document.getElementById( 'od-ul-add-rule' );

	if ( ! rules || ! template || ! addButton ) {
		return;
	}

	addButton.addEventListener( 'click', function () {
		const index = 'new-' + Date.now().toString();
		const html = template.innerHTML.split( '__INDEX__' ).join( index );
		rules.insertAdjacentHTML( 'beforeend', html );
	} );

	rules.addEventListener( 'click', function ( event ) {
		if ( ! event.target.classList.contains( 'od-ul-remove-rule' ) ) {
			return;
		}

		const rule = event.target.closest( '.od-ul-rule' );

		if ( rule ) {
			rule.remove();
		}
	} );
}() );
