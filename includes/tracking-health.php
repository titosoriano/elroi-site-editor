<?php
/**
 * Site Health: Google tags placed once (learned on Flemington Cleaning Services, 2026-12).
 *
 * A site should have exactly one source for its Google tags. With Site Kit, the usual setup is
 * Site Kit placing the Tag Manager container (which loads Google Analytics and the lead events)
 * and Site Kit's own Analytics "place code" off. When Site Kit places both, and the container
 * also has a Google tag for the same Analytics property, every visit is counted twice. A theme
 * or another plugin printing its own Tag Manager or gtag.js snippet beside Site Kit's does the
 * same. Site Kit cannot see inside the container, so this test asks the person to check.
 *
 * @package ElRoiSiteEditor
 */

defined( 'ABSPATH' ) || exit;

/**
 * What Site Kit places on the front end.
 *
 * @return array{tagmanager: string, analytics: string} The container ID and the measurement ID
 *                                                     Site Kit prints, '' when it prints none.
 */
function elroi_site_kit_tags() {
	$gtm = (array) get_option( 'googlesitekit_tagmanager_settings', array() );
	$ga  = (array) get_option( 'googlesitekit_analytics-4_settings', array() );
	return array(
		'tagmanager' => ! empty( $gtm['useSnippet'] ) && ! empty( $gtm['containerID'] ) ? (string) $gtm['containerID'] : '',
		'analytics'  => ! empty( $ga['useSnippet'] ) && ! empty( $ga['measurementID'] ) ? (string) $ga['measurementID'] : '',
	);
}

/** Site Health test. */
function elroi_tracking_health_test() {
	$result = array(
		'label'       => 'Google tags are placed once',
		'status'      => 'good',
		'badge'       => array( 'label' => 'Analytics', 'color' => 'blue' ),
		'description' => '<p>Site Kit does not place both Google Analytics and a Tag Manager container, so visits are not counted twice by it.</p>',
		'actions'     => '',
		'test'        => 'elroi_tracking',
	);
	if ( ! defined( 'GOOGLESITEKIT_VERSION' ) ) {
		$result['description'] = '<p>Site Kit is not active. If another plugin or the theme prints Google tags, make sure only one of them does.</p>';
		return $result;
	}
	$tags = elroi_site_kit_tags();
	if ( $tags['tagmanager'] && $tags['analytics'] ) {
		$result['label']       = 'Site Kit places Google Analytics and Tag Manager: visits may be counted twice';
		$result['status']      = 'recommended';
		$result['description'] = '<p>Site Kit prints Analytics ' . esc_html( $tags['analytics'] ) . ' and Tag Manager ' . esc_html( $tags['tagmanager'] ) . '. If the Tag Manager container also has a Google tag for the same Analytics property, each page view is sent twice. Keep one source: usually Site Kit > Settings > Analytics > "Place code" off, with Analytics loaded by the container. Check with a private window: the network panel should show one <code>collect</code> request with <code>en=page_view</code> per page.</p>';
	}
	return $result;
}

add_filter(
	'site_status_tests',
	function ( $tests ) {
		$tests['direct']['elroi_tracking'] = array(
			'label' => 'Google tags placed once',
			'test'  => 'elroi_tracking_health_test',
		);
		return $tests;
	}
);
