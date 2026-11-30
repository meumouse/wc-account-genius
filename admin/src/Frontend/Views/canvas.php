<?php

/**
 * Canvas document of the customer panel: no theme header or footer, but wp_head() and wp_footer()
 * still run so gateways, analytics and cache plugins keep working. `viewport-fit=cover` lets the panel
 * draw under the notch and the home indicator: its bars pad themselves with the safe-area insets.
 * The document owns its root element, so it declares the color scheme there (Renderer::print_color_scheme()).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Frontend\Views
 * @author MeuMouse.com
 */

use MeuMouse\Account_Genius\Frontend\Renderer;

defined( 'ABSPATH' ) || exit;

// Block themes print their own viewport tag in wp_head(); a second tag would override this one.
remove_action( 'wp_head', '_block_template_viewport_meta_tag', 0 );

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
	<?php Renderer::print_color_scheme(); ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>
	<?php echo Renderer::mount_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in mount_markup(). ?>
	<?php wp_footer(); ?>
</body>
</html>
