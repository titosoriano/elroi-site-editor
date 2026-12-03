<?php
/**
 * Site Health: Rank Math actually prints the SEO tags.
 *
 * Rank Math turns off its whole front end (titles, meta descriptions, Open Graph, schema,
 * sitemap) until the site is connected to a Rank Math account or registration is skipped
 * (option `rank_math_registration_skip`). A site can then look finished and send search engines
 * no description at all. This test is critical while that happens, and offers a button that
 * sets the option, the same as "Skip" in Rank Math's setup wizard.
 *
 * @package ElRoiSiteEditor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether Rank Math is active but prints nothing on the front end: no account connected and
 * registration not skipped. False when Rank Math is not active.
 */
function elroi_rank_math_blocked() {
	if ( ! defined( 'RANK_MATH_VERSION' ) ) {
		return false;
	}
	if ( class_exists( '\RankMath\Helper' ) && method_exists( '\RankMath\Helper', 'is_invalid_registration' ) ) {
		return (bool) \RankMath\Helper::is_invalid_registration();
	}
	// Older Rank Math: the same rule as Conditional::is_invalid_registration().
	if ( ( defined( 'RANK_MATH_REGISTRATION_SKIP' ) && RANK_MATH_REGISTRATION_SKIP ) || get_option( 'rank_math_registration_skip' ) ) {
		return false;
	}
	$data = get_option( 'rank_math_connect_data', false );
	return ! ( is_array( $data ) && ! empty( $data['connected'] ) && ! empty( $data['api_key'] ) );
}

/** Site Health test. */
function elroi_rank_math_health_test() {
	$result = array(
		'label'       => 'Rank Math prints titles, descriptions and schema',
		'status'      => 'good',
		'badge'       => array( 'label' => 'SEO', 'color' => 'blue' ),
		'description' => '<p>Rank Math is connected to an account or its registration was skipped, so every page gets its SEO title, meta description, social tags and structured data.</p>',
		'actions'     => '',
		'test'        => 'elroi_rank_math',
	);
	if ( ! defined( 'RANK_MATH_VERSION' ) ) {
		$result['description'] = '<p>Rank Math is not active (see ElRoi recommended plugins).</p>';
		return $result;
	}
	if ( elroi_rank_math_blocked() ) {
		$result['label']       = 'Rank Math is active but prints no SEO tags';
		$result['status']      = 'critical';
		$result['description'] = '<p>Rank Math switches off its titles, meta descriptions, social tags, structured data and sitemap until the site is connected to a Rank Math account or registration is skipped. Search engines see pages without descriptions until then.</p>';
		if ( current_user_can( 'manage_options' ) ) {
			$result['actions'] = '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=elroi_rank_math_skip' ), 'elroi_rank_math_skip' ) ) . '">Turn Rank Math on without an account</a> or connect an account in Rank Math > Dashboard.';
		}
	}
	return $result;
}

add_filter(
	'site_status_tests',
	function ( $tests ) {
		$tests['direct']['elroi_rank_math'] = array(
			'label' => 'Rank Math prints SEO tags',
			'test'  => 'elroi_rank_math_health_test',
		);
		return $tests;
	}
);

add_action(
	'admin_post_elroi_rank_math_skip',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Only administrators can change this.' );
		}
		check_admin_referer( 'elroi_rank_math_skip' );
		update_option( 'rank_math_registration_skip', 1 );
		wp_safe_redirect( admin_url( 'site-health.php' ) );
		exit;
	}
);

// Administrators also see it on the Dashboard, where a finished-looking site would hide it.
add_action(
	'admin_notices',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || ! current_user_can( 'manage_options' ) || ! elroi_rank_math_blocked() ) {
			return;
		}
		echo '<div class="notice notice-error"><p><strong>Rank Math prints no SEO tags yet.</strong> Without a connected account or a skipped registration, pages have no SEO title, description or schema. <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=elroi_rank_math_skip' ), 'elroi_rank_math_skip' ) ) . '">Turn it on without an account</a> or connect one in Rank Math > Dashboard.</p></div>';
	}
);

/*
 * Rank Math's database tables (learned on Flemington Cleaning Services, 2026-12).
 *
 * Rank Math creates the tables of the 404 Monitor, Redirections and Link Counter modules when
 * they are switched on in its own screens. Turned on any other way (an import, WP-CLI, a
 * migration, a host's one-click install), the modules show as active while their tables do not
 * exist: redirects are saved with id 0 and never answer, and nothing is logged. Site Health
 * reports it and offers a button that creates them through Rank Math's own installer.
 *
 * A static llms.txt file left in the site folder (Hostinger Tools wrote one) is served by the
 * web server before WordPress runs, so Rank Math's LLMS Txt module never answers; Site Health
 * reports that too.
 */

/**
 * Rank Math modules that are on but whose database tables are missing: module => missing tables.
 *
 * @return array<string, string[]>
 */
function elroi_rank_math_missing_tables() {
	global $wpdb;
	if ( ! defined( 'RANK_MATH_VERSION' ) ) {
		return array();
	}
	$need = array(
		'404-monitor'  => array( 'rank_math_404_logs' ),
		'redirections' => array( 'rank_math_redirections', 'rank_math_redirections_cache' ),
		'link-counter' => array( 'rank_math_internal_links', 'rank_math_internal_meta' ),
	);
	$on   = (array) get_option( 'rank_math_modules', array() );
	$out  = array();
	foreach ( $need as $module => $tables ) {
		if ( ! in_array( $module, $on, true ) ) {
			continue;
		}
		foreach ( $tables as $t ) {
			$name = $wpdb->prefix . $t;
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $name ) ) ) !== $name ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$out[ $module ][] = $name;
			}
		}
	}
	return $out;
}

/**
 * Create the missing tables with Rank Math's own installer. Returns the modules still missing some.
 *
 * @return array<string, string[]>
 */
function elroi_rank_math_create_tables() {
	$missing = elroi_rank_math_missing_tables();
	if ( $missing && class_exists( '\RankMath\Installer' ) && method_exists( '\RankMath\Installer', 'create_tables' ) ) {
		\RankMath\Installer::create_tables( array_keys( $missing ) );
	}
	return elroi_rank_math_missing_tables();
}

/** Path of a static llms.txt that hides Rank Math's, or ''. */
function elroi_static_llms_txt() {
	if ( ! defined( 'RANK_MATH_VERSION' ) || ! in_array( 'llms-txt', (array) get_option( 'rank_math_modules', array() ), true ) ) {
		return '';
	}
	$file = ABSPATH . 'llms.txt';
	return (string) apply_filters( 'elroi_static_llms_txt', is_file( $file ) ? $file : '' );
}

/** Site Health test: Rank Math's module tables and llms.txt. */
function elroi_rank_math_tables_health_test() {
	$result = array(
		'label'       => 'Rank Math redirects, 404 log and link counter work',
		'status'      => 'good',
		'badge'       => array( 'label' => 'SEO', 'color' => 'blue' ),
		'description' => '<p>Every active Rank Math module that keeps data has its database tables.</p>',
		'actions'     => '',
		'test'        => 'elroi_rank_math_tables',
	);
	$missing = elroi_rank_math_missing_tables();
	if ( $missing ) {
		$result['label']       = 'Rank Math modules are on without their database tables';
		$result['status']      = 'critical';
		$result['description'] = '<p>These modules are on but their tables were never created, so redirects do not answer and nothing is logged: ' . esc_html( implode( ', ', array_keys( $missing ) ) ) . '. This happens when modules are turned on outside Rank Math\'s own screens (an import, WP-CLI, a migration).</p>';
		if ( current_user_can( 'manage_options' ) ) {
			$result['actions'] = '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=elroi_rank_math_tables' ), 'elroi_rank_math_tables' ) ) . '">Create the missing tables</a> (Rank Math\'s own installer; nothing is deleted).';
		}
		return $result;
	}
	$llms = elroi_static_llms_txt();
	if ( $llms ) {
		$result['label']       = 'A static llms.txt file hides Rank Math\'s';
		$result['status']      = 'recommended';
		$result['description'] = '<p>The file <code>llms.txt</code> in the site folder is served instead of the one Rank Math\'s LLMS Txt module builds from the pages, so AI tools read an old list. Move the file out of the site folder (keep a copy) and check <code>/llms.txt</code> again.</p>';
	}
	return $result;
}

add_filter(
	'site_status_tests',
	function ( $tests ) {
		$tests['direct']['elroi_rank_math_tables'] = array(
			'label' => 'Rank Math module tables',
			'test'  => 'elroi_rank_math_tables_health_test',
		);
		return $tests;
	}
);

add_action(
	'admin_post_elroi_rank_math_tables',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Only administrators can change this.' );
		}
		check_admin_referer( 'elroi_rank_math_tables' );
		elroi_rank_math_create_tables();
		wp_safe_redirect( admin_url( 'site-health.php' ) );
		exit;
	}
);
