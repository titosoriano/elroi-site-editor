<?php
/**
 * Pages with a password (Publish > Visibility > Password protected).
 *
 * WordPress hides the block editor's content behind the password, but a designed page prints its
 * fields, which WordPress knows nothing about. Until the visitor types the password:
 *
 * - elroi_content() gives every field empty, so nothing built from the fields (structured data,
 *   excerpts, search, photos in the sitemap) shows them;
 * - the page shows WordPress's password form instead of its template. A theme can design that
 *   screen with its own `elroi-password.php`.
 *
 * People who can edit the page always see it.
 *
 * @package ElRoiSiteEditor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a page's fields are hidden from this visitor until they type its password.
 *
 * @param int|WP_Post|null $post Page.
 */
function elroi_needs_password( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || '' === (string) $post->post_password || is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return false;
	}
	return post_password_required( $post ) && ! current_user_can( 'edit_post', $post->ID );
}

// Very late: a theme or plugin that picks its own template must not undo it.
add_filter(
	'template_include',
	function ( $template ) {
		if ( ! is_page() || ! elroi_template_for( get_queried_object_id() ) || ! elroi_needs_password( get_queried_object_id() ) ) {
			return $template;
		}
		$own = locate_template( 'elroi-password.php' );
		return $own ? $own : ELROI_SE_DIR . '/includes/password-page.php';
	},
	PHP_INT_MAX
);
