<?php

/**
 * Canvas document of the customer panel: no theme header or footer, but wp_head() and wp_footer()
 * still run so gateways, analytics and cache plugins keep working.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Frontend\Views
 * @author MeuMouse.com
 */

use MeuMouse\Account_Genius\Frontend\Renderer;

defined( 'ABSPATH' ) || exit;

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>
	<?php echo Renderer::mount_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in mount_markup(). ?>
	<?php wp_footer(); ?>
</body>
</html>
