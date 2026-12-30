<?php
/**
 * The screen of a designed page that asks for its password (see password.php). A theme replaces it
 * with its own `elroi-password.php`.
 *
 * @package ElRoiSiteEditor
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="elroi-password" style="max-width:40rem;margin:0 auto;padding:clamp(6rem,14vw,10rem) 1.25rem 5rem">
	<h1><?php echo esc_html( wp_strip_all_tags( get_the_title( get_queried_object_id() ) ) ); ?></h1>
	<?php echo get_the_password_form( get_queried_object_id() ); // phpcs:ignore WordPress.Security.EscapeOutput -- WordPress's own form. ?>
</main>
<?php
get_footer();
