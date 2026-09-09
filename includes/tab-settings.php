<?php
/*
	settings tab - lets the admin define the suffix appended to every item
	in the RSS feed.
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

$settings = get_settings();
?>

<p><?php esc_html_e( 'Set the suffix to be added to all items in the RSS feed. Changes apply immediately after saving.', 'azrcrv-rsss' ); ?></p>
<p><?php esc_html_e( 'HTML is allowed - including links (<a>), so you can link the suffix back to the original post or your site. Allowed tags: a, p, br, em, strong, b, i, span. Any other tags will be removed on save.', 'azrcrv-rsss' ); ?></p>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">

	<input type="hidden" name="action" value="<?php echo esc_attr( PLUGIN_UNDERSCORE ); ?>_save_settings" />
	<?php wp_nonce_field( PLUGIN_HYPHEN . '-save-settings', PLUGIN_HYPHEN . '-nonce' ); ?>

	<table class="form-table azrcrv-rsss-settings" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><label for="rss_suffix"><?php esc_html_e( 'RSS Suffix', 'azrcrv-rsss' ); ?></label></th>
				<td>
					<?php
					// Fixes a bug in the pre-2.0.0 plugin, which escaped this
					// textarea's content with esc_html() and compensated on
					// save with stripslashes(). esc_textarea() is the
					// correct function for this and needs no such
					// workaround (see functions-settings.php).
					?>
					<textarea name="rss_suffix" rows="4" cols="50" id="rss_suffix" class="large-text code"><?php echo esc_textarea( $settings['rss_suffix'] ); ?></textarea>
					<p class="description">
						<?php esc_html_e( 'Set the default suffix for RSS. The following variables can be used;', 'azrcrv-rsss' ); ?>
						<ol>
							<li>$site_title</li>
							<li>$site_tagline</li>
							<li>$site_url</li>
							<li>$post_url</li>
							<li>$post_title</li>
						</ol>
						<?php
						/*
						 * Fixes a bug in the pre-2.0.0 plugin, whose printf()
						 * call passed 5 arguments for a 4-placeholder format
						 * string (a stray, leftover 'rss-suffix' text-domain
						 * argument was silently dropped by printf, and the
						 * closing </em> tag was echoed as a bare string
						 * outside the printf() call entirely, rather than
						 * being one of the substituted arguments).
						 */
						printf(
							/* translators: 1: opening em tag, 2: example post link markup, 3: example site link markup, 4: closing em tag. */
							esc_html__( 'For example: %1$sRead original post %2$s at %3$s%4$s', 'azrcrv-rsss' ),
							'<em>',
							'&lt;a href="$post_url"&gt;$post_title&lt;/a&gt;',
							'&lt;a href="$site_url"&gt;$site_title|$site_tagline&lt;/a&gt;',
							'</em>'
						); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- all substituted values are static, developer-controlled example markup, already escaped with esc_html() on the format string.
						?>
					</p>
				</td>
			</tr>
		</tbody>
	</table>

	<?php submit_button( __( 'Save Settings', 'azrcrv-rsss' ) ); ?>
</form>
