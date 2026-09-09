<?php
/*
	instructions tab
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
?>

<h2><?php esc_html_e( 'Instructions', 'azrcrv-rsss' ); ?></h2>

<p><?php esc_html_e( 'This plugin appends an admin-defined suffix - such as a copyright notice or a link back to the original post - to every item in the RSS feed.', 'azrcrv-rsss' ); ?></p>

<ol>
	<li><?php esc_html_e( 'Open the Settings tab and enter the suffix you want appended to each feed item.', 'azrcrv-rsss' ); ?></li>
	<li><?php esc_html_e( 'You can use the following placeholders anywhere in the suffix text: $site_title, $site_tagline, $site_url, $post_url, $post_title.', 'azrcrv-rsss' ); ?></li>
	<li><?php esc_html_e( 'Leave the RSS Suffix field blank to append nothing to feed items.', 'azrcrv-rsss' ); ?></li>
	<li><?php esc_html_e( 'Save the settings and view your RSS feed to confirm the suffix appears as expected.', 'azrcrv-rsss' ); ?></li>
</ol>

<h3><?php esc_html_e( 'Where the suffix appears', 'azrcrv-rsss' ); ?></h3>
<p>
	<?php esc_html_e( 'The suffix is appended, wrapped in a paragraph tag, to the content and excerpt of every post as it appears in the RSS feed - it does not appear on the site itself, only in feed readers.', 'azrcrv-rsss' ); ?>
</p>
