/**
 * WordPress dependencies
 */
import { _n, sprintf } from '@wordpress/i18n';

/**
 * Every order status, as slug (without `wc-`) to label: the list from the settings page, with
 * the custom statuses added, renamed or deleted since the page loaded applied.
 *
 * @param {Object<string, string>}                initial      `orderStatuses` from the settings page.
 * @param {import('./useStatuses').Status[]|null} statuses     Current custom statuses.
 * @param {string[]}                              deletedSlugs Custom statuses deleted since the page loaded.
 * @return {Object<string, string>} Labels by slug.
 */
export function mergeOrderStatuses( initial, statuses, deletedSlugs ) {
	const merged = {};

	for ( const [ slug, label ] of Object.entries( initial ?? {} ) ) {
		if ( ! deletedSlugs.includes( slug ) ) {
			merged[ slug ] = label;
		}
	}

	for ( const status of statuses ?? [] ) {
		merged[ status.slug ] = status.label;
	}

	return merged;
}

/**
 * SelectControl options for the order statuses, without the excluded slugs.
 *
 * @param {Object<string, string>} orderStatuses Labels by slug.
 * @param {string[]}               exclude       Slugs to leave out.
 * @return {{label: string, value: string}[]} Options, in list order.
 */
export function statusOptions( orderStatuses, exclude ) {
	return Object.entries( orderStatuses )
		.filter( ( [ slug ] ) => ! exclude.includes( slug ) )
		.map( ( [ value, label ] ) => ( { label, value } ) );
}

/**
 * Short and accessible descriptions of a status's automatic transition.
 *
 * @param {import('./useStatuses').Status} status        Status.
 * @param {Object<string, string>}         orderStatuses Labels by slug.
 * @return {{visible: string, accessible: string}|null} Texts, or null without a rule.
 */
export function ruleSummary( status, orderStatuses ) {
	const to = status.transition_to;
	const days = status.transition_after_days;

	if ( ! to || ! days ) {
		return null;
	}

	const label = orderStatuses[ to ] ?? to;

	return {
		visible: sprintf(
			/* translators: 1: status label, 2: number of days. */
			_n(
				'→ %1$s after %2$d day',
				'→ %1$s after %2$d days',
				days,
				'goodforge-custom-order-status-emails'
			),
			label,
			days
		),
		accessible: sprintf(
			/* translators: 1: status label, 2: number of days. */
			_n(
				'Moves to %1$s after %2$d day',
				'Moves to %1$s after %2$d days',
				days,
				'goodforge-custom-order-status-emails'
			),
			label,
			days
		),
	};
}
