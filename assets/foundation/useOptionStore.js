/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { useDispatch } from '@wordpress/data';
import { useCallback, useEffect, useMemo, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';

/**
 * Loads and saves an OptionStore through its REST route (ADR 0007, 0009).
 *
 * apiFetch sends the REST nonce automatically through core's nonce middleware.
 *
 * @param {string} path REST path, for example `/goodforge/v1/cose/settings`.
 * @return {{values: Object|null, isLoading: boolean, isDirty: boolean, isSaving: boolean, update: (key: string, value: unknown) => void, save: () => Promise<void>, discard: () => void}} Store state and actions.
 */
export default function useOptionStore( path ) {
	const [ saved, setSaved ] = useState( null );
	const [ values, setValues ] = useState( null );
	const [ isSaving, setIsSaving ] = useState( false );
	const { createErrorNotice, createSuccessNotice } =
		useDispatch( noticesStore );

	useEffect( () => {
		let isActive = true;

		const load = async () => {
			try {
				const data = await apiFetch( { path } );
				if ( isActive ) {
					setSaved( data );
					setValues( data );
				}
			} catch ( error ) {
				if ( isActive ) {
					createErrorNotice(
						error?.message ??
							__(
								'The settings could not be loaded.',
								'goodforge-foundation'
							)
					);
				}
			}
		};

		load();

		return () => {
			isActive = false;
		};
	}, [ path, createErrorNotice ] );

	const isDirty = useMemo(
		() =>
			saved !== null &&
			JSON.stringify( saved ) !== JSON.stringify( values ),
		[ saved, values ]
	);

	const update = useCallback( ( key, value ) => {
		setValues( ( previous ) => ( { ...previous, [ key ]: value } ) );
	}, [] );

	const discard = useCallback( () => setValues( saved ), [ saved ] );

	const save = useCallback( async () => {
		setIsSaving( true );
		try {
			const data = await apiFetch( {
				path,
				method: 'POST',
				data: values,
			} );
			setSaved( data );
			setValues( data );
			createSuccessNotice(
				__( 'Settings saved.', 'goodforge-foundation' ),
				{ type: 'snackbar' }
			);
		} catch ( error ) {
			createErrorNotice(
				error?.message ??
					__(
						'The settings could not be saved.',
						'goodforge-foundation'
					)
			);
		} finally {
			setIsSaving( false );
		}
	}, [ path, values, createErrorNotice, createSuccessNotice ] );

	return {
		values,
		isLoading: values === null,
		isDirty,
		isSaving,
		update,
		save,
		discard,
	};
}
