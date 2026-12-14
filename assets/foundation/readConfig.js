/**
 * Reads the boot data that AdminPage prints into the mount element's `data-config` attribute.
 *
 * @param {HTMLElement} root Mount element.
 * @return {Object} Parsed config, or an empty object when it is missing or malformed.
 */
export default function readConfig( root ) {
	try {
		const config = JSON.parse( root.dataset.config ?? '{}' );
		return config && typeof config === 'object' ? config : {};
	} catch {
		return {};
	}
}
