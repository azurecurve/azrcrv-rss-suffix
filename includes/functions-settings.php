<?php
/*
	settings functions - the RSS suffix setting is stored as a single
	option, shaped as:

	array(
		'rss_suffix' => "Read original post <a href='$post_url'>$post_title</a> at <a href='$site_url'>$site_title|$site_tagline</a>",
	)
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
 * Render the admin page (Settings/Instructions/Other Plugins, in tabs).
 */
function display_admin_page() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'azrcrv-rsss' ) );
	}

	echo '<div class="wrap ' . esc_attr( PLUGIN_HYPHEN ) . '-wrap">';
	echo '<h1>';
		echo '<a href="' . esc_url_raw( DEVELOPER_RAW_LINK ) . esc_attr( PLUGIN_SHORT_SLUG ) . '/"><img src="' . esc_url_raw( plugins_url( '../assets/images/logo.svg', __FILE__ ) ) . '" style="padding-right: 6px; height: 20px; width: 20px;" alt="' . esc_attr( DEVELOPER_NAME ) . '" /></a>';
		// Fixes a bug in the pre-2.0.0 plugin, which fed a dynamic runtime
		// value (get_admin_page_title()) into esc_html_e() - a function
		// meant for static, translatable literals only. The page title is
		// already translated internally by ClassicPress core, so it just
		// needs escaping and echoing, not passing through a translation
		// function a second time.
		echo esc_html( get_admin_page_title() );
	echo '</h1>';

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status flag, not a state-changing action.
	if ( isset( $_GET[ PLUGIN_HYPHEN . '-message' ] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$message_key = sanitize_key( wp_unslash( $_GET[ PLUGIN_HYPHEN . '-message' ] ) );
		render_admin_notice( $message_key );
	}

	require_once __DIR__ . '/tabs-output.php';

	echo '</div>';
}

/**
 * Show a dismissible admin notice for a given message key, set via a
 * redirect query arg after a save action.
 */
function render_admin_notice( $message_key ) {

	$messages = array(
		'settings-saved' => array( 'success', __( 'Settings saved.', 'azrcrv-rsss' ) ),
		'invalid-nonce'  => array( 'error', __( 'Security check failed - please try again.', 'azrcrv-rsss' ) ),
	);

	if ( ! isset( $messages[ $message_key ] ) ) {
		return;
	}

	list( $type, $text ) = $messages[ $message_key ];
	$css_class            = 'success' === $type ? 'notice-success' : 'notice-error';

	echo '<div class="notice ' . esc_attr( $css_class ) . ' is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
}

/**
 * Build a redirect URL back to the admin page with a status message.
 *
 * Fixes a bug in the pre-2.0.0 plugin, which built this URL with
 * add_query_arg( 'page', 'azrcrv-rsss&settings-updated', ... ) - passing a
 * raw '&' inside a single query value. That '&' gets URL-encoded as part of
 * the 'page' value instead of starting a second query argument, so the
 * "settings saved" notice never actually appeared. Building the query args
 * as a proper array avoids that entirely.
 */
function redirect_with_message( $message_key, $extra_args = array() ) {
	$args = array_merge(
		array(
			'page'                      => PLUGIN_HYPHEN,
			PLUGIN_HYPHEN . '-message' => $message_key,
		),
		$extra_args
	);
	wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
	exit;
}

/**
 * The plugin's built-in default value - unchanged from the pre-2.0.0
 * plugin, so upgrading keeps the same default suffix text.
 */
function get_builtin_settings() {
	return array(
		'rss_suffix' => "Read original post <a href='\$post_url'>\$post_title</a> at <a href='\$site_url'>\$site_title|\$site_tagline</a>",
	);
}

/**
 * Get the saved settings, merged over the built-in defaults so the
 * 'rss_suffix' key is always present even for a fresh install.
 *
 * Reads from SETTINGS_OPTION_NAME consistently (fixes a bug in the
 * pre-2.0.0 plugin, where the save handler read the pre-existing options
 * from the wrong option name - 'azr_rss_options', which nothing ever wrote
 * to - before merging the new value in and saving; get_option() returning
 * false for that key meant the merge landed on a boolean, not an array,
 * risking the write silently dropping other data on multi-value installs).
 */
function get_settings() {
	$stored = get_option( SETTINGS_OPTION_NAME, array() );

	if ( ! is_array( $stored ) ) {
		$stored = array();
	}

	return wp_parse_args( $stored, get_builtin_settings() );
}

/**
 * Persist the settings.
 */
function save_settings( $settings ) {
	update_option( SETTINGS_OPTION_NAME, $settings );
}

/**
 * Allowed HTML for the RSS suffix field. The whole point of this setting is
 * that the admin can write a suffix like:
 *
 *   <p>Read original post <a href='$post_url'>$post_title</a> at ...</p>
 *
 * so the sanitizer has to keep hyperlink (and a little basic formatting)
 * markup intact rather than stripping all tags.
 */
function get_allowed_html_for_suffix() {
	return array(
		'a'      => array(
			'href'   => true,
			'title'  => true,
			'target' => true,
			'rel'    => true,
		),
		'p'      => array(),
		'br'     => array(),
		'em'     => array(),
		'strong' => array(),
		'b'      => array(),
		'i'      => array(),
		'span'   => array( 'class' => true ),
	);
}

/**
 * Build a sanitized settings array from a submitted settings form ($_POST).
 * The caller is responsible for passing an already-unslashed array (see
 * handle_save_settings()) - fixes a bug in the pre-2.0.0 plugin, which
 * sanitized $_POST values without first calling wp_unslash(), so
 * apostrophes/quotes in a saved suffix accumulated backslashes on every
 * save; the display side then papered over this with stripslashes() rather
 * than fixing the underlying save.
 *
 * Uses wp_kses() with the allow-list above rather than sanitize_text_field()
 * - sanitize_text_field() strips ALL HTML tags, including the <a> links the
 * suffix is meant to contain, which meant every suffix saved with the
 * intended "Read original post <a href='...'>...</a>" markup lost its
 * hyperlink on save. wp_kses() strips only tags/attributes outside the
 * allow-list, so a genuine hyperlink suffix now round-trips correctly.
 */
function sanitize_settings_from_post( $post_data ) {

	$rss_suffix = '';
	if ( isset( $post_data['rss_suffix'] ) ) {
		$rss_suffix = wp_kses( $post_data['rss_suffix'], get_allowed_html_for_suffix() );
	}

	return array(
		'rss_suffix' => $rss_suffix,
	);
}

/**
 * Handle the "Save Settings" form on the Settings tab.
 */
function handle_save_settings() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permissions to perform this action.', 'azrcrv-rsss' ) );
	}

	if ( ! isset( $_POST[ PLUGIN_HYPHEN . '-nonce' ] ) || ! check_admin_referer( PLUGIN_HYPHEN . '-save-settings', PLUGIN_HYPHEN . '-nonce' ) ) {
		redirect_with_message( 'invalid-nonce' );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified above.
	$settings = sanitize_settings_from_post( wp_unslash( $_POST ) );

	save_settings( $settings );

	redirect_with_message( 'settings-saved' );
}
add_action( 'admin_post_' . PLUGIN_UNDERSCORE . '_save_settings', __NAMESPACE__ . '\\handle_save_settings' );
