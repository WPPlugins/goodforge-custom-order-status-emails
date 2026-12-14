/**
 * WordPress dependencies
 */
import {
	Button,
	ColorPalette,
	Modal,
	Notice,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { useInstanceId } from '@wordpress/compose';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import IconPicker from './IconPicker';
import { statusOptions } from './orderStatuses';

const SLUG_MAX_LENGTH = 17;
const SLUG_PATTERN = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;
const LABEL_MAX_LENGTH = 50;
const COLOR_PATTERN = /^#[0-9a-f]{6}$/;
const DEFAULT_ICON = 'marker';
const MAX_TRANSITION_DAYS = 365;
const LIGHT_TEXT = '#ffffff';
const DARK_TEXT = '#1e1e1e';

/**
 * Slugs WooCommerce or WordPress use for orders. Mirrors `StatusStore::RESERVED_SLUGS`;
 * the server also rejects slugs registered by other plugins.
 */
const RESERVED_SLUGS = [
	'pending',
	'processing',
	'on-hold',
	'completed',
	'cancelled',
	'refunded',
	'failed',
	'checkout-draft',
	'draft',
	'trash',
	'auto-draft',
];

const PALETTE = [
	{
		name: __( 'Gray', 'goodforge-custom-order-status-emails' ),
		color: '#646970',
	},
	{
		name: __( 'Blue', 'goodforge-custom-order-status-emails' ),
		color: '#2271b1',
	},
	{
		name: __( 'Teal', 'goodforge-custom-order-status-emails' ),
		color: '#008a8a',
	},
	{
		name: __( 'Green', 'goodforge-custom-order-status-emails' ),
		color: '#00a32a',
	},
	{
		name: __( 'Yellow', 'goodforge-custom-order-status-emails' ),
		color: '#dba617',
	},
	{
		name: __( 'Orange', 'goodforge-custom-order-status-emails' ),
		color: '#d96d00',
	},
	{
		name: __( 'Red', 'goodforge-custom-order-status-emails' ),
		color: '#d63638',
	},
	{
		name: __( 'Purple', 'goodforge-custom-order-status-emails' ),
		color: '#8c48c4',
	},
];

/**
 * WCAG 2 relative luminance of a `#rrggbb` color.
 *
 * @param {string} hex Color.
 * @return {number} Luminance from 0 to 1.
 */
function luminance( hex ) {
	const [ red, green, blue ] = [ 1, 3, 5 ].map( ( start ) => {
		const value = parseInt( hex.slice( start, start + 2 ), 16 ) / 255;
		return value <= 0.04045
			? value / 12.92
			: ( ( value + 0.055 ) / 1.055 ) ** 2.4;
	} );

	return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
}

/**
 * Text color with the higher WCAG contrast against a background.
 * Mirrors `BadgeStyles::text_color()` so the preview matches the order list.
 *
 * @param {string} background Background color, `#rrggbb`.
 * @return {string} `#ffffff` or `#1e1e1e`.
 */
export function readableTextColor( background ) {
	if ( ! COLOR_PATTERN.test( background ) ) {
		return DARK_TEXT;
	}

	const backgroundLuminance = luminance( background );
	const lightContrast =
		( luminance( LIGHT_TEXT ) + 0.05 ) / ( backgroundLuminance + 0.05 );
	const darkContrast =
		( backgroundLuminance + 0.05 ) / ( luminance( DARK_TEXT ) + 0.05 );

	return lightContrast >= darkContrast ? LIGHT_TEXT : DARK_TEXT;
}

/**
 * Normalizes a color from the picker to lowercase `#rrggbb`, or returns an empty string.
 *
 * @param {string|undefined} color Color from the picker.
 * @return {string} Normalized color.
 */
function normalizeColor( color ) {
	let hex = ( color ?? '' ).trim().toLowerCase();

	if ( /^#[0-9a-f]{3}$/.test( hex ) ) {
		hex = `#${ [ ...hex.slice( 1 ) ]
			.map( ( digit ) => digit + digit )
			.join( '' ) }`;
	}

	// Drop an alpha channel (#rrggbbaa): statuses are always opaque.
	if ( /^#[0-9a-f]{8}$/.test( hex ) ) {
		hex = hex.slice( 0, 7 );
	}

	return COLOR_PATTERN.test( hex ) ? hex : '';
}

/**
 * Suggests a slug from a label: lowercase, every other character becomes a hyphen,
 * hyphens are collapsed and trimmed, and the result is cut to 17 characters.
 *
 * @param {string} label Label.
 * @return {string} Suggested slug.
 */
export function suggestSlug( label ) {
	return label
		.normalize( 'NFD' )
		.replace( /[̀-ͯ]/g, '' )
		.toLowerCase()
		.replace( /[^a-z0-9]+/g, '-' )
		.replace( /^-+|-+$/g, '' )
		.slice( 0, SLUG_MAX_LENGTH )
		.replace( /-+$/, '' );
}

/**
 * Status badge preview, colored like the order list badge.
 *
 * @param {Object} props       Props.
 * @param {string} props.label Label.
 * @param {string} props.color Background color, `#rrggbb`.
 * @param {string} props.icon  Dashicon name without the `dashicons-` prefix.
 * @return {import('react').ReactElement} Badge.
 */
export function StatusBadge( { label, color, icon } ) {
	return (
		<span
			className="goodforge-cose-status-badge"
			style={ {
				backgroundColor: color,
				color: readableTextColor( color ),
			} }
		>
			{ icon && (
				<span
					className={ `dashicons dashicons-${ icon }` }
					aria-hidden
				/>
			) }
			<span className="goodforge-cose-status-badge__label">
				{ label }
			</span>
		</span>
	);
}

/**
 * Checks the values against the same rules the server applies.
 *
 * @param {Object}   values        Form values.
 * @param {boolean}  isNew         Whether the status is being created.
 * @param {string[]} existingSlugs Slugs of the other statuses.
 * @param {string[]} targets       Slugs an automatic transition can move orders to.
 * @return {Object<string, string>} Error message per field; empty when valid.
 */
function validate( values, isNew, existingSlugs, targets ) {
	const errors = {};
	const label = values.label.trim();

	if ( label === '' ) {
		errors.label = __(
			'Enter a label.',
			'goodforge-custom-order-status-emails'
		);
	} else if ( label.length > LABEL_MAX_LENGTH ) {
		errors.label = sprintf(
			/* translators: %d: maximum number of characters. */
			__(
				'Use at most %d characters.',
				'goodforge-custom-order-status-emails'
			),
			LABEL_MAX_LENGTH
		);
	}

	if ( isNew ) {
		if ( values.slug === '' ) {
			errors.slug = __(
				'Enter a slug.',
				'goodforge-custom-order-status-emails'
			);
		} else if ( values.slug.length > SLUG_MAX_LENGTH ) {
			errors.slug = sprintf(
				/* translators: %d: maximum number of characters. */
				__(
					'Use at most %d characters.',
					'goodforge-custom-order-status-emails'
				),
				SLUG_MAX_LENGTH
			);
		} else if ( ! SLUG_PATTERN.test( values.slug ) ) {
			errors.slug = __(
				'Use lowercase letters, numbers and single hyphens between words.',
				'goodforge-custom-order-status-emails'
			);
		} else if ( RESERVED_SLUGS.includes( values.slug ) ) {
			errors.slug = __(
				'This slug is reserved by WooCommerce. Choose another one.',
				'goodforge-custom-order-status-emails'
			);
		} else if ( existingSlugs.includes( values.slug ) ) {
			errors.slug = __(
				'Another status already uses this slug.',
				'goodforge-custom-order-status-emails'
			);
		}
	}

	if ( ! COLOR_PATTERN.test( values.color ) ) {
		errors.color = __(
			'Choose a color.',
			'goodforge-custom-order-status-emails'
		);
	}

	if ( values.has_transition ) {
		if ( ! targets.includes( values.transition_to ) ) {
			errors.transition_to = __(
				'Choose the status orders move to.',
				'goodforge-custom-order-status-emails'
			);
		}

		const days = Number( values.transition_after_days );
		if (
			! Number.isInteger( days ) ||
			days < 1 ||
			days > MAX_TRANSITION_DAYS
		) {
			errors.transition_after_days = sprintf(
				/* translators: %d: maximum number of days. */
				__(
					'Enter a whole number of days from 1 to %d.',
					'goodforge-custom-order-status-emails'
				),
				MAX_TRANSITION_DAYS
			);
		}
	}

	return errors;
}

/**
 * Message for a REST error, including the per-field details WordPress adds to
 * `rest_invalid_param` errors.
 *
 * @param {Object} error Error thrown by apiFetch.
 * @return {string} Message.
 */
function errorMessage( error ) {
	const details = Object.values( error?.data?.params ?? {} ).filter(
		( detail ) => typeof detail === 'string'
	);
	const message =
		error?.message ??
		__(
			'The status could not be saved.',
			'goodforge-custom-order-status-emails'
		);

	return details.length ? `${ message } ${ details.join( ' ' ) }` : message;
}

/**
 * Modal form to create or edit a status.
 *
 * @param {Object}                               props               Props.
 * @param {Object|null}                          props.status        Status to edit, or null to create one.
 * @param {string[]}                             props.existingSlugs Slugs of all current statuses.
 * @param {string[]}                             props.icons         Icon names offered in the picker.
 * @param {Object<string, string>}               props.orderStatuses Labels of every order status, by slug.
 * @param {(values: Object) => Promise<unknown>} props.onSubmit      Saves the values; rejects with the REST error.
 * @param {() => void}                           props.onClose       Closes the modal.
 * @return {import('react').ReactElement} Form modal.
 */
export default function StatusForm( {
	status,
	existingSlugs,
	icons,
	orderStatuses,
	onSubmit,
	onClose,
} ) {
	const isNew = ! status;
	const instanceId = useInstanceId(
		StatusForm,
		'goodforge-cose-status-form'
	);
	const colorLabelId = `${ instanceId }-color-label`;

	const [ values, setValues ] = useState( () => ( {
		label: status?.label ?? '',
		slug: status?.slug ?? '',
		color: status?.color ?? PALETTE[ 1 ].color,
		icon: status?.icon ?? icons[ 0 ] ?? DEFAULT_ICON,
		is_paid: Boolean( status?.is_paid ),
		has_transition: Boolean( status?.transition_to ),
		transition_to: status?.transition_to ?? '',
		transition_after_days: String( status?.transition_after_days ?? '' ),
	} ) );
	const [ isSlugEdited, setIsSlugEdited ] = useState( false );
	const [ errors, setErrors ] = useState( {} );
	const [ serverError, setServerError ] = useState( '' );
	const [ isBusy, setIsBusy ] = useState( false );

	// A status can't move orders to itself.
	const targetOptions = statusOptions( orderStatuses, [ values.slug ] );

	/**
	 * Changes one field and clears its error.
	 *
	 * @param {string}  key   Field name.
	 * @param {unknown} value New value.
	 */
	const change = ( key, value ) => {
		setValues( ( previous ) => ( { ...previous, [ key ]: value } ) );
		setErrors( ( previous ) => ( { ...previous, [ key ]: undefined } ) );
	};

	/**
	 * Changes the label and, until the slug is edited by hand, the suggested slug.
	 *
	 * @param {string} label New label.
	 */
	const changeLabel = ( label ) => {
		change( 'label', label );
		if ( isNew && ! isSlugEdited ) {
			change( 'slug', suggestSlug( label ) );
		}
	};

	/**
	 * Validates and saves the form.
	 *
	 * @param {import('react').FormEvent} event Submit event.
	 */
	const submit = async ( event ) => {
		event.preventDefault();

		const found = validate(
			values,
			isNew,
			existingSlugs.filter( ( slug ) => slug !== status?.slug ),
			targetOptions.map( ( option ) => option.value )
		);
		setErrors( found );
		setServerError( '' );
		if ( Object.keys( found ).length ) {
			return;
		}

		const data = {
			label: values.label.trim(),
			color: values.color,
			icon: values.icon,
			is_paid: values.is_paid,
			transition_to: values.has_transition ? values.transition_to : null,
			transition_after_days: values.has_transition
				? Number( values.transition_after_days )
				: null,
		};
		if ( isNew ) {
			data.slug = values.slug;
		}

		setIsBusy( true );
		try {
			await onSubmit( data );
			onClose();
		} catch ( error ) {
			setServerError( errorMessage( error ) );
			setIsBusy( false );
		}
	};

	return (
		<Modal
			title={
				isNew
					? __( 'Add status', 'goodforge-custom-order-status-emails' )
					: __(
							'Edit status',
							'goodforge-custom-order-status-emails'
						)
			}
			onRequestClose={ isBusy ? () => {} : onClose }
			size="medium"
			className="goodforge-cose-status-form"
		>
			<form onSubmit={ submit } noValidate>
				{ serverError && (
					<Notice status="error" isDismissible={ false }>
						{ serverError }
					</Notice>
				) }

				<div className="goodforge-cose-status-form__preview">
					<StatusBadge
						label={
							values.label.trim() ||
							__(
								'Preview',
								'goodforge-custom-order-status-emails'
							)
						}
						color={ values.color }
						icon={ values.icon }
					/>
				</div>

				<div className="goodforge-cose-status-form__fields">
					<TextControl
						label={ __(
							'Label',
							'goodforge-custom-order-status-emails'
						) }
						value={ values.label }
						onChange={ changeLabel }
						help={
							errors.label ??
							__(
								'Shown in the order list, on order screens and to customers.',
								'goodforge-custom-order-status-emails'
							)
						}
						className={
							errors.label
								? 'goodforge-cose-status-form__field--error'
								: undefined
						}
						maxLength={ LABEL_MAX_LENGTH }
						required
						__next40pxDefaultSize
						__nextHasNoMarginBottom
					/>

					{ isNew ? (
						<TextControl
							label={ __(
								'Slug',
								'goodforge-custom-order-status-emails'
							) }
							value={ values.slug }
							onChange={ ( slug ) => {
								setIsSlugEdited( true );
								change( 'slug', slug.toLowerCase() );
							} }
							help={
								errors.slug ??
								sprintf(
									/* translators: %d: maximum number of characters. */
									__(
										'Lowercase letters, numbers and hyphens, at most %d characters. It can’t be changed later.',
										'goodforge-custom-order-status-emails'
									),
									SLUG_MAX_LENGTH
								)
							}
							className={
								errors.slug
									? 'goodforge-cose-status-form__field--error'
									: undefined
							}
							maxLength={ SLUG_MAX_LENGTH }
							required
							__next40pxDefaultSize
							__nextHasNoMarginBottom
						/>
					) : (
						<TextControl
							label={ __(
								'Slug',
								'goodforge-custom-order-status-emails'
							) }
							value={ values.slug }
							onChange={ () => {} }
							help={ __(
								'The slug is stored on every order with this status, so it can’t be changed.',
								'goodforge-custom-order-status-emails'
							) }
							disabled
							__next40pxDefaultSize
							__nextHasNoMarginBottom
						/>
					) }

					<div
						className="goodforge-cose-status-form__color"
						role="group"
						aria-labelledby={ colorLabelId }
					>
						<span
							id={ colorLabelId }
							className="goodforge-cose-field-label"
						>
							{ __(
								'Color',
								'goodforge-custom-order-status-emails'
							) }
						</span>
						<ColorPalette
							colors={ PALETTE }
							value={ values.color }
							onChange={ ( color ) =>
								change( 'color', normalizeColor( color ) )
							}
							clearable={ false }
							enableAlpha={ false }
						/>
						{ errors.color && (
							<p
								className="goodforge-cose-status-form__error"
								role="alert"
							>
								{ errors.color }
							</p>
						) }
					</div>

					{ icons.length > 0 && (
						<IconPicker
							label={ __(
								'Icon',
								'goodforge-custom-order-status-emails'
							) }
							icons={ icons }
							value={ values.icon }
							onChange={ ( icon ) => change( 'icon', icon ) }
						/>
					) }

					<ToggleControl
						label={ __(
							'Counts as paid',
							'goodforge-custom-order-status-emails'
						) }
						help={ __(
							'WooCommerce treats orders with this status as paid, for example in sales reports and analytics.',
							'goodforge-custom-order-status-emails'
						) }
						checked={ values.is_paid }
						onChange={ ( isPaid ) => change( 'is_paid', isPaid ) }
						__nextHasNoMarginBottom
					/>

					<ToggleControl
						label={ __(
							'Move orders automatically',
							'goodforge-custom-order-status-emails'
						) }
						help={ __(
							'After a number of days in this status, orders move to another status. Its emails are sent as usual.',
							'goodforge-custom-order-status-emails'
						) }
						checked={ values.has_transition }
						onChange={ ( hasTransition ) =>
							change( 'has_transition', hasTransition )
						}
						__nextHasNoMarginBottom
					/>

					{ values.has_transition && (
						<div className="goodforge-cose-status-form__transition">
							<SelectControl
								label={ __(
									'To status',
									'goodforge-custom-order-status-emails'
								) }
								value={ values.transition_to }
								options={ [
									{
										label: __(
											'Select a status',
											'goodforge-custom-order-status-emails'
										),
										value: '',
										disabled: true,
									},
									...targetOptions,
								] }
								onChange={ ( to ) =>
									change( 'transition_to', to )
								}
								help={ errors.transition_to }
								className={
									errors.transition_to
										? 'goodforge-cose-status-form__field--error'
										: undefined
								}
								__next40pxDefaultSize
								__nextHasNoMarginBottom
							/>
							<TextControl
								type="number"
								label={ __(
									'After (days)',
									'goodforge-custom-order-status-emails'
								) }
								value={ values.transition_after_days }
								onChange={ ( days ) =>
									change( 'transition_after_days', days )
								}
								help={ errors.transition_after_days }
								className={
									errors.transition_after_days
										? 'goodforge-cose-status-form__field--error'
										: undefined
								}
								min={ 1 }
								max={ MAX_TRANSITION_DAYS }
								step={ 1 }
								__next40pxDefaultSize
								__nextHasNoMarginBottom
							/>
						</div>
					) }
				</div>

				<div className="goodforge-cose-status-form__actions">
					<Button
						variant="tertiary"
						onClick={ onClose }
						disabled={ isBusy }
						__next40pxDefaultSize
					>
						{ __(
							'Cancel',
							'goodforge-custom-order-status-emails'
						) }
					</Button>
					<Button
						variant="primary"
						type="submit"
						isBusy={ isBusy }
						disabled={ isBusy }
						accessibleWhenDisabled
						__next40pxDefaultSize
					>
						{ isNew
							? __(
									'Add status',
									'goodforge-custom-order-status-emails'
								)
							: __(
									'Save status',
									'goodforge-custom-order-status-emails'
								) }
					</Button>
				</div>
			</form>
		</Modal>
	);
}
