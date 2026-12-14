/**
 * WordPress dependencies
 */
import { ExternalLink } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * The only upsell surface of a GoodForge plugin: a feature list and one link,
 * shown on our own screen and hidden when Pro is active (ADR 0008, 0012).
 *
 * @param {Object}   props             Props.
 * @param {string}   props.summary     One-sentence summary of what Pro adds.
 * @param {string[]} props.features    Feature list.
 * @param {string}   props.url         Pro product page.
 * @param {boolean}  props.isProActive Whether Pro is active.
 * @return {import('react').ReactElement|null} Tab content.
 */
export default function ProTab( { summary, features, url, isProActive } ) {
	if ( isProActive ) {
		return null;
	}

	return (
		<div className="goodforge-pro-tab">
			<p className="goodforge-pro-tab__summary">{ summary }</p>
			<ul className="goodforge-pro-tab__features">
				{ features.map( ( feature ) => (
					<li key={ feature }>{ feature }</li>
				) ) }
			</ul>
			{ url && (
				<ExternalLink href={ url }>
					{ __( 'Learn more about Pro', 'goodforge-foundation' ) }
				</ExternalLink>
			) }
		</div>
	);
}
