/**
 * Frontend JavaScript Entry Point.
 *
 * Loaded on the public-facing side of the site.
 * Keeps things minimal — frontend users don't need admin tooling.
 *
 * `myEpFrontend` is injected by wp_localize_script() in FrontendLoader.
 * It contains: restUrl and nonce (wp_rest nonce for authenticated calls).
 */

'use strict';

document.addEventListener( 'DOMContentLoaded', () => {
	initFrontendItemsList();
} );

/**
 * Load items into a frontend container via REST API.
 *
 * Usage in a template/shortcode:
 *   <div data-my-ep-items data-status="active" data-per-page="10"></div>
 */
function initFrontendItemsList() {
	const containers = document.querySelectorAll( '[data-my-ep-items]' );

	containers.forEach( async ( container ) => {
		const status  = container.dataset.status  || 'active';
		const perPage = container.dataset.perPage || '10';

		try {
			const response = await fetch(
				`${ myEpFrontend.restUrl }items?status=${ encodeURIComponent( status ) }&per_page=${ encodeURIComponent( perPage ) }`,
				{
					headers: {
						'X-WP-Nonce': myEpFrontend.nonce,
					},
				}
			);

			if ( ! response.ok ) {
				throw new Error( `HTTP ${ response.status }` );
			}

			const items = await response.json();
			renderItems( container, items.data || items );
		} catch ( err ) {
			console.error( 'Failed to load items:', err );
			container.innerHTML = '<p>Could not load items.</p>';
		}
	} );
}

/**
 * Render items into a container element.
 *
 * IMPORTANT: We use textContent (not innerHTML) for user-supplied data
 * to prevent XSS. textContent never executes HTML.
 *
 * @param {HTMLElement}  container
 * @param {Array<object>} items
 */
function renderItems( container, items ) {
	if ( ! items || ! items.length ) {
		container.innerHTML = '<p>No items found.</p>';
		return;
	}

	const list = document.createElement( 'ul' );
	list.className = 'my-ep-items-list';

	items.forEach( ( item ) => {
		const li   = document.createElement( 'li' );
		const link = document.createElement( 'a' );

		// textContent is XSS-safe (no HTML parsing).
		link.textContent = item.title;
		link.href        = `#item-${ item.id }`;

		li.appendChild( link );
		list.appendChild( li );
	} );

	container.innerHTML = '';
	container.appendChild( list );
}