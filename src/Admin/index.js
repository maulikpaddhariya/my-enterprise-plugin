/**
 * Admin JavaScript Entry Point.
 *
 * This file is the "starting point" Webpack reads to bundle all admin JS.
 * You import other files here and Webpack combines them into one dist file.
 *
 * `myEpAdmin` is the global object injected by wp_localize_script() in PHP.
 * It contains: ajaxUrl, restUrl, nonce, and i18n strings.
 */

'use strict';

// Import our modules.
import { initItemsTable } from './items-table.js';

// Wait for the DOM to be fully loaded before running any code.
document.addEventListener( 'DOMContentLoaded', () => {
	initItemsTable();
} );

/**
 * Example: Delete an item via REST API.
 *
 * Notice how:
 *  1. We use `myEpAdmin.nonce` — the nonce injected by PHP.
 *  2. We set 'X-WP-Nonce' header — WordPress verifies this automatically.
 *  3. We use myEpAdmin.restUrl — the correct REST base URL from PHP.
 *
 * NEVER hardcode URLs or nonces in JavaScript.
 *
 * @param {number} itemId
 * @returns {Promise<boolean>}
 */
export async function deleteItem( itemId ) {
	const confirmed = window.confirm( myEpAdmin.i18n.confirmDelete );
	if ( ! confirmed ) {
		return false;
	}

	try {
		const response = await fetch( `${ myEpAdmin.restUrl }items/${ itemId }`, {
			method: 'DELETE',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': myEpAdmin.nonce, // WordPress REST API nonce verification.
			},
		} );

		if ( ! response.ok ) {
			const error = await response.json();
			console.error( 'Delete failed:', error.message );
			return false;
		}

		return true;
	} catch ( err ) {
		console.error( 'Network error:', err );
		return false;
	}
}

/**
 * Example: Save settings via REST API.
 *
 * @param {object} data
 * @returns {Promise<object>}
 */
export async function saveSettings( data ) {
	const response = await fetch( `${ myEpAdmin.restUrl }settings`, {
		method: 'POST',
		headers: {
			'Content-Type': 'application/json',
			'X-WP-Nonce': myEpAdmin.nonce,
		},
		body: JSON.stringify( data ),
	} );

	if ( ! response.ok ) {
		throw new Error( 'Failed to save settings.' );
	}

	return response.json();
}