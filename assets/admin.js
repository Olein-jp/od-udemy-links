( function () {
	'use strict';

	const routes = document.getElementById( 'od-ul-routes' );
	const routeTemplate = document.getElementById( 'od-ul-route-template' );
	const couponTemplate = document.getElementById( 'od-ul-coupon-template' );
	const addRouteButton = document.getElementById( 'od-ul-add-route' );
	const emptyState = document.getElementById( 'od-ul-empty-state' );
	let uniqueIndex = Date.now();

	if ( ! routes || ! routeTemplate || ! couponTemplate || ! addRouteButton ) {
		return;
	}

	function nextIndex( prefix ) {
		uniqueIndex += 1;
		return prefix + '-' + uniqueIndex.toString();
	}

	function replacePlaceholder( html, placeholder, value ) {
		return html.split( placeholder ).join( value );
	}

	function updateEmptyState() {
		if ( emptyState ) {
			emptyState.classList.toggle( 'is-hidden', 0 < routes.children.length );
		}
	}

	function updateRouteSummary( route ) {
		const nameInput = route.querySelector( '.od-ul-route-name' );
		const pathInput = route.querySelector( '.od-ul-route-path-input' );
		const name = route.querySelector( '.od-ul-route__title' );
		const path = route.querySelector( '.od-ul-route__path' );
		const count = route.querySelector( '.od-ul-route__count' );
		const coupons = route.querySelectorAll( '.od-ul-coupon' );

		if ( name && nameInput ) {
			name.textContent = nameInput.value.trim() || '名称未設定のスラッグ';
		}

		if ( path && pathInput ) {
			path.textContent = pathInput.value.trim() || 'スラッグ未設定';
		}

		if ( count ) {
			count.textContent = 'クーポン ' + coupons.length.toString() + '件';
		}
	}

	addRouteButton.addEventListener( 'click', function () {
		const routeIndex = nextIndex( 'route' );
		const html = replacePlaceholder( routeTemplate.innerHTML, '__ROUTE__', routeIndex );

		routes.insertAdjacentHTML( 'beforeend', html );
		updateEmptyState();

		const route = routes.lastElementChild;
		if ( route ) {
			const firstInput = route.querySelector( '.od-ul-route-name' );
			if ( firstInput ) {
				firstInput.focus();
			}
		}
	} );

	routes.addEventListener( 'click', function ( event ) {
		const target = event.target;

		if ( ! ( target instanceof Element ) ) {
			return;
		}

		if ( target.classList.contains( 'od-ul-add-coupon' ) ) {
			const route = target.closest( '.od-ul-route' );
			const couponList = route ? route.querySelector( '.od-ul-coupon-list' ) : null;

			if ( ! route || ! couponList ) {
				return;
			}

			const routeIndex = route.getAttribute( 'data-route-index' );
			const couponIndex = nextIndex( 'coupon' );
			let html = replacePlaceholder( couponTemplate.innerHTML, '__ROUTE__', routeIndex );
			html = replacePlaceholder( html, '__COUPON__', couponIndex );
			couponList.insertAdjacentHTML( 'beforeend', html );
			updateRouteSummary( route );

			const coupon = couponList.lastElementChild;
			const firstInput = coupon ? coupon.querySelector( 'input[type="text"]' ) : null;
			if ( firstInput ) {
				firstInput.focus();
			}
			return;
		}

		if ( target.classList.contains( 'od-ul-remove-coupon' ) ) {
			const route = target.closest( '.od-ul-route' );
			const coupon = target.closest( '.od-ul-coupon' );

			if ( coupon ) {
				coupon.remove();
			}

			if ( route ) {
				updateRouteSummary( route );
			}
			return;
		}

		if ( target.classList.contains( 'od-ul-remove-route' ) ) {
			const route = target.closest( '.od-ul-route' );

			if ( route ) {
				route.remove();
				updateEmptyState();
			}
		}
	} );

	routes.addEventListener( 'input', function ( event ) {
		const target = event.target;

		if ( ! ( target instanceof Element ) || ( ! target.classList.contains( 'od-ul-route-name' ) && ! target.classList.contains( 'od-ul-route-path-input' ) ) ) {
			return;
		}

		const route = target.closest( '.od-ul-route' );
		if ( route ) {
			updateRouteSummary( route );
		}
	} );
}() );
