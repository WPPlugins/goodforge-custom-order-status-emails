/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { useDispatch } from '@wordpress/data';
import { useCallback, useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';
import { addQueryArgs } from '@wordpress/url';

/**
 * A status as the REST API returns it.
 *
 * @typedef {Object} Status
 * @property {string}      slug                  Unprefixed slug, immutable.
 * @property {string}      label                 Label.
 * @property {string}      color                 Badge background color, `#rrggbb`.
 * @property {string}      icon                  Dashicon name without the `dashicons-` prefix.
 * @property {boolean}     is_paid               Whether WooCommerce treats orders with this status as paid.
 * @property {string|null} deleting_to           While the status is being deleted: the status its orders move to.
 * @property {string|null} transition_to         Status orders move to automatically, or null for no rule.
 * @property {number|null} transition_after_days Days before orders move automatically, or null for no rule.
 */

/**
 * Result of `remove()`.
 *
 * @typedef {Object} RemoveResult
 * @property {'deleted'|'deleting'|'in-use'|'error'} outcome      `deleted`: gone at once. `deleting`: orders are
 *                                                                moving in the background. `in-use`: orders use the
 *                                                                status and no target was given. `error`: shown as a notice.
 * @property {number}                                [orderCount] Number of orders, when `in-use`.
 */

/**
 * Options of `remove()`.
 *
 * @typedef {Object} RemoveOptions
 * @property {string} [reassignTo]  Status the orders move to before the status is deleted.
 * @property {string} [targetLabel] Label of that status, for the success notice.
 */

/**
 * Loads and changes the custom order statuses through `/goodforge/v1/cose/statuses`.
 *
 * Every change is saved immediately. `create` and `update` reject with the REST error so the
 * form can show it inline; `remove` and `reorder` report errors as notices themselves, except
 * the "in use" error of `remove`, which it returns so the delete dialog can ask for a target.
 *
 * @param {string} path REST path of the collection, for example `/goodforge/v1/cose/statuses`.
 * @return {{statuses: Status[]|null, isLoading: boolean, hasLoadError: boolean, isSaving: boolean, deletedSlugs: string[], create: (status: Status) => Promise<Status>, update: (slug: string, changes: Object) => Promise<Status>, remove: (slug: string, options?: RemoveOptions) => Promise<RemoveResult>, reorder: (ordered: Status[]) => Promise<void>}} State and actions.
 */
export default function useStatuses( path ) {
	const [ statuses, setStatuses ] = useState( null );
	const [ hasLoadError, setHasLoadError ] = useState( false );
	const [ pending, setPending ] = useState( 0 );
	const [ deletedSlugs, setDeletedSlugs ] = useState( [] );
	const { createErrorNotice, createSuccessNotice } =
		useDispatch( noticesStore );

	useEffect( () => {
		let isActive = true;

		const load = async () => {
			try {
				const data = await apiFetch( { path } );
				if ( isActive ) {
					setStatuses( Array.isArray( data ) ? data : [] );
				}
			} catch ( error ) {
				if ( isActive ) {
					setHasLoadError( true );
					createErrorNotice(
						error?.message ??
							__(
								'The statuses could not be loaded.',
								'goodforge-custom-order-status-emails'
							)
					);
				}
			}
		};

		if ( path ) {
			load();
		} else {
			setHasLoadError( true );
		}

		return () => {
			isActive = false;
		};
	}, [ path, createErrorNotice ] );

	/**
	 * Runs a write request while counting it as pending.
	 *
	 * @param {Object} options apiFetch options.
	 * @return {Promise<unknown>} Response.
	 */
	const write = useCallback(
		async ( options ) => {
			setPending( ( count ) => count + 1 );
			try {
				return await apiFetch( { path, ...options } );
			} finally {
				setPending( ( count ) => count - 1 );
			}
		},
		[ path ]
	);

	const create = useCallback(
		async ( status ) => {
			const created = await write( { method: 'POST', data: status } );
			setStatuses( ( previous ) => [ ...( previous ?? [] ), created ] );
			createSuccessNotice(
				__( 'Status added.', 'goodforge-custom-order-status-emails' ),
				{ type: 'snackbar' }
			);
			return created;
		},
		[ write, createSuccessNotice ]
	);

	const update = useCallback(
		async ( slug, changes ) => {
			const updated = await write( {
				path: `${ path }/${ encodeURIComponent( slug ) }`,
				method: 'PATCH',
				data: changes,
			} );
			setStatuses( ( previous ) =>
				( previous ?? [] ).map( ( status ) =>
					status.slug === slug ? updated : status
				)
			);
			createSuccessNotice(
				__( 'Status saved.', 'goodforge-custom-order-status-emails' ),
				{ type: 'snackbar' }
			);
			return updated;
		},
		[ path, write, createSuccessNotice ]
	);

	const remove = useCallback(
		async ( slug, { reassignTo, targetLabel } = {} ) => {
			const itemPath = `${ path }/${ encodeURIComponent( slug ) }`;

			try {
				// apiFetch resolves with the parsed body only, so the body tells the outcome apart:
				// a deleted status has `deleted: true` (200), one being deleted has `deleting_to` (202).
				const data = await write( {
					path: reassignTo
						? addQueryArgs( itemPath, { reassign_to: reassignTo } )
						: itemPath,
					method: 'DELETE',
				} );

				if ( data?.deleted ) {
					setDeletedSlugs( ( previous ) => [ ...previous, slug ] );
					setStatuses( ( previous ) =>
						( previous ?? [] ).filter(
							( status ) => status.slug !== slug
						)
					);
					createSuccessNotice(
						__(
							'Status deleted.',
							'goodforge-custom-order-status-emails'
						),
						{ type: 'snackbar' }
					);
					return { outcome: 'deleted' };
				}

				setStatuses( ( previous ) =>
					( previous ?? [] ).map( ( status ) =>
						status.slug === slug ? data : status
					)
				);
				createSuccessNotice(
					sprintf(
						/* translators: %s: label of the status the orders move to. */
						__(
							'Orders are moving to %s in the background. The status is removed when they’re done.',
							'goodforge-custom-order-status-emails'
						),
						targetLabel ?? reassignTo
					),
					{ type: 'snackbar' }
				);
				return { outcome: 'deleting' };
			} catch ( error ) {
				if (
					error?.code === 'goodforge_cose_status_in_use' &&
					! reassignTo
				) {
					return {
						outcome: 'in-use',
						orderCount: Number( error?.data?.order_count ?? 0 ),
					};
				}

				createErrorNotice(
					error?.message ??
						__(
							'The status could not be deleted.',
							'goodforge-custom-order-status-emails'
						)
				);
				return { outcome: 'error' };
			}
		},
		[ path, write, createErrorNotice, createSuccessNotice ]
	);

	const reorder = useCallback(
		async ( ordered ) => {
			const previous = statuses;
			setStatuses( ordered );

			try {
				const data = await write( {
					method: 'PUT',
					data: { slugs: ordered.map( ( status ) => status.slug ) },
				} );
				if ( Array.isArray( data ) ) {
					setStatuses( data );
				}
			} catch ( error ) {
				setStatuses( previous );
				createErrorNotice(
					error?.message ??
						__(
							'The new order could not be saved.',
							'goodforge-custom-order-status-emails'
						)
				);
			}
		},
		[ statuses, write, createErrorNotice ]
	);

	return {
		statuses,
		isLoading: statuses === null && ! hasLoadError,
		hasLoadError,
		isSaving: pending > 0,
		deletedSlugs,
		create,
		update,
		remove,
		reorder,
	};
}
