<?php
/*
	RSS suffix filter - appends the admin-defined suffix (with placeholder
	substitution) to feed content.
*/

/**
 * Declare the Namespace.
 */
namespace azurecurve\RSSSuffix;

/**
 * Prevent direct access.
 */
if ( ! defined( 'ABSPATH' ) ) {
	die();
}

/**
 * Append the configured suffix to feed content.
 *
 * Hooked on both 'the_excerpt_rss' and 'the_content' (as in the pre-2.0.0
 * plugin) - the is_feed() check means it's a no-op outside of feed
 * requests, so hooking 'the_content' doesn't affect normal page/post
 * rendering.
 *
 * Fixes a bug in the pre-2.0.0 plugin, which called get_permalink( $post->ID )
 * and read $post->post_title without checking that $post was actually a
 * valid WP_Post object; in an edge-case feed context with no post in scope,
 * that fatals on PHP 8. Also drops the stripslashes() workaround that was
 * papering over the save-side unslashing bug fixed in functions-settings.php.
 */
function append_rss_suffix( $content ) {

	if ( ! is_feed() ) {
		return $content;
	}

	global $post;

	if ( ! ( $post instanceof \WP_Post ) ) {
		return $content;
	}

	$settings   = get_settings();
	$rss_suffix = $settings['rss_suffix'];

	if ( '' === trim( (string) $rss_suffix ) ) {
		return $content;
	}

	$replacements = array(
		'$site_url'     => get_site_url(),
		'$site_title'   => get_bloginfo( 'name' ),
		'$site_tagline' => get_bloginfo( 'description' ),
		'$post_url'     => get_permalink( $post->ID ),
		'$post_title'   => $post->post_title,
	);

	$rss_suffix = str_replace( array_keys( $replacements ), array_values( $replacements ), $rss_suffix );

	return $content . '<p>' . $rss_suffix . '</p>';
}
add_filter( 'the_excerpt_rss', __NAMESPACE__ . '\\append_rss_suffix' );
add_filter( 'the_content', __NAMESPACE__ . '\\append_rss_suffix' );
