/**
 * WordPress dependencies
 */
import { Button } from '@wordpress/components';
import { useInstanceId } from '@wordpress/compose';
import { __, sprintf } from '@wordpress/i18n';

/**
 * Turns an icon name into readable words, for example `calendar-alt` into "Calendar alt".
 *
 * @param {string} name Icon name.
 * @return {string} Readable name.
 */
export function humanizeIconName( name ) {
	const words = name.replace( /-/g, ' ' );
	return words.charAt( 0 ).toUpperCase() + words.slice( 1 );
}

/**
 * Grid of Dashicon toggle buttons; the selected one is pressed.
 *
 * @param {Object}                 props          Props.
 * @param {string}                 props.label    Visible group label.
 * @param {string[]}               props.icons    Icon names without the `dashicons-` prefix, in display order.
 * @param {string}                 props.value    Selected icon name.
 * @param {(icon: string) => void} props.onChange Called with the chosen icon name.
 * @return {import('react').ReactElement} Icon picker.
 */
export default function IconPicker( { label, icons, value, onChange } ) {
	const instanceId = useInstanceId(
		IconPicker,
		'goodforge-cose-icon-picker'
	);
	const labelId = `${ instanceId }-label`;

	return (
		<div className="goodforge-cose-icon-picker">
			<span id={ labelId } className="goodforge-cose-field-label">
				{ label }
			</span>
			<div
				className="goodforge-cose-icon-picker__grid"
				role="group"
				aria-labelledby={ labelId }
			>
				{ icons.map( ( icon ) => (
					<Button
						key={ icon }
						className="goodforge-cose-icon-picker__option"
						icon={ icon }
						label={ sprintf(
							/* translators: %s: icon name, for example "Calendar alt". */
							__(
								'Icon: %s',
								'goodforge-custom-order-status-emails'
							),
							humanizeIconName( icon )
						) }
						isPressed={ icon === value }
						onClick={ () => onChange( icon ) }
						__next40pxDefaultSize
					/>
				) ) }
			</div>
		</div>
	);
}
