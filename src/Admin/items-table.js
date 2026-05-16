/**
 * Items Table — admin-side interactivity.
 *
 * Handles row actions (delete, status toggle) on the Items list page.
 * Uses event delegation: one listener on the table handles all buttons.
 *
 * Event delegation is better than adding click handlers to each button
 * because it works for dynamically added rows too.
 */

'use strict';

import { deleteItem } from './index.js';

/**
 * Initialise the items table interactions.
 */
export function initItemsTable() {
	const table = document.querySelector( '.my-ep-items-table' );
	if ( ! table ) {
		return; // Not on the items page.
	}

	// One listener on the table handles all button clicks (delegation).
	table.addEventListener( 'click', async ( event ) => {
		const button = event.target.closest( '[data-action]' );
		if ( ! button ) {
			return;
		}

		const action = button.dataset.action;
		const itemId = parseInt( button.dataset.id, 10 );

		if ( ! itemId ) {
			return;
		}

		if ( 'delete' === action ) {
			const success = await deleteItem( itemId );
			if ( success ) {
				// Remove the row from the DOM without a page reload.
				button.closest( 'tr' )?.remove();
			}
		}
	} );
}