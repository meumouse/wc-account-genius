<?php

/**
 * Appearance: token schema, compiled stylesheet, validation and the build defaults.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Appearance\Token_Schema;

defined( 'ABSPATH' ) || exit;

$account_genius_container  = account_genius()->container();
$account_genius_appearance = $account_genius_container->get( 'appearance' );
$account_genius_tokens     = $account_genius_container->get( 'appearance.tokens' )->tokens();

delete_option( 'account_genius_appearance' );

// Schema.
account_genius_check( isset( $account_genius_tokens['color.primary'] ), 'the primary color token exists' );
account_genius_check_same( '--ag-color-primary', $account_genius_tokens['color.primary']['var'] ?? null, 'color tokens map to the Tailwind theme variables' );
account_genius_check_same( '--ag-spacing', $account_genius_tokens['spacing.base']['var'] ?? null, 'the spacing token drives the Tailwind spacing scale' );

// Build defaults (app/src/styles/tailwind.css @theme) match the schema.
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
$account_genius_css_source = (string) file_get_contents( ACCOUNT_GENIUS_DIR . 'app/src/styles/tailwind.css' );

foreach ( $account_genius_tokens as $account_genius_key => $account_genius_token ) {
	if ( 'color' !== $account_genius_token['type'] ) {
		continue;
	}

	$account_genius_theme_var = '--' . substr( $account_genius_token['var'], strlen( '--ag-' ) );

	account_genius_check(
		1 === preg_match( '/' . preg_quote( $account_genius_theme_var, '/' ) . ':\s*' . preg_quote( $account_genius_token['default'], '/' ) . ';/i', $account_genius_css_source ),
		"tailwind.css @theme has {$account_genius_theme_var}: {$account_genius_token['default']}"
	);
}

// Compiled stylesheet.
$account_genius_css = $account_genius_appearance->customer_css();

account_genius_check( str_starts_with( $account_genius_css, '#ag-customer{' ), 'the stylesheet is scoped to the customer mount point' );
account_genius_check( str_contains( $account_genius_css, '--ag-color-primary:#008aff;' ), 'global tokens compile with their defaults' );
account_genius_check( str_contains( $account_genius_css, '--ag-button-primary-bg:var(--ag-color-primary);' ), 'component tokens reference global tokens through var()' );
account_genius_check( str_contains( $account_genius_css, '#ag-customer[data-ag-theme="dark"]{' ), 'dark colors compile for data-ag-theme="dark"' );
account_genius_check( str_contains( $account_genius_css, '@media (prefers-color-scheme:dark){#ag-customer[data-ag-theme="auto"]' ), 'the auto scheme follows the device' );
account_genius_check( str_contains( $account_genius_css, '--ag-card-shadow:var(--ag-shadow-card);' ), 'shadow references resolve to the shadow token' );
account_genius_check( str_starts_with( $account_genius_appearance->admin_css(), '#ag-admin{' ), 'the admin stylesheet is scoped to the admin mount point' );
account_genius_check( str_contains( $account_genius_appearance->admin_css(), '--ag-color-primary:#0a8cff;' ), 'the admin stylesheet carries the admin theme' );
account_genius_check( ! str_contains( $account_genius_appearance->customer_css(), '#0a8cff' ), 'the admin theme never reaches the customer stylesheet' );

// Saving.
$account_genius_saved = $account_genius_appearance->save( array(
	'tokens'     => array( 'color.primary' => '#FF5500', 'radius.card' => '1rem' ),
	'components' => array( 'button.primary.bg' => '{color.secondary}', 'card.padding' => '2rem' ),
	'layout'     => array( 'color_scheme' => 'dark', 'dashboard_widgets' => array( 'stats', 'nope', 'welcome' ) ),
) );

account_genius_check( is_array( $account_genius_saved ), 'valid appearance values save', $account_genius_saved );

$account_genius_stored = $account_genius_appearance->get();
account_genius_check_same( '#ff5500', $account_genius_stored['tokens']['color.primary'] ?? null, 'colors are normalized to lowercase' );
account_genius_check( ! isset( $account_genius_stored['tokens']['radius.card'] ), 'values equal to the default are not stored' );
account_genius_check_same( '{color.secondary}', $account_genius_stored['components']['button.primary.bg'] ?? null, 'component properties accept token references' );
account_genius_check_same( array( 'stats', 'welcome' ), $account_genius_stored['layout']['dashboard_widgets'] ?? null, 'unknown dashboard widgets are dropped' );
account_genius_check( str_contains( $account_genius_appearance->customer_css(), '--ag-color-primary:#ff5500;' ), 'the cached stylesheet refreshes after a save' );
account_genius_check( str_contains( $account_genius_appearance->customer_css(), '--ag-button-primary-bg:var(--ag-color-secondary);' ), 'component overrides compile' );
account_genius_check_same( 'dark', $account_genius_appearance->layout()['color_scheme'], 'layout values are read back with defaults' );

$account_genius_invalid = $account_genius_appearance->save( array(
	'tokens'     => array( 'color.primary' => 'red;}body{display:none' ),
	'components' => array( 'button.nope' => '#fff' ),
	'layout'     => array( 'nav_position' => 'diagonal' ),
) );

account_genius_check( is_wp_error( $account_genius_invalid ) && 422 === ( $account_genius_invalid->get_error_data()['status'] ?? 0 ), 'invalid appearance values answer 422' );
account_genius_check_same(
	array( 'tokens.color.primary', 'components.button.nope', 'layout.nav_position' ),
	array_keys( $account_genius_invalid->get_error_data()['fields'] ?? array() ),
	'every invalid value is named'
);

// Layout options: groups, text and URL options.
$account_genius_layout_schema = account_genius()->container()->get( 'appearance' )->for_client();
$account_genius_layout_groups = array_unique( array_column( $account_genius_layout_schema['layout'], 'group' ) );

account_genius_check( isset( $account_genius_layout_schema['layout_groups']['canvas'], $account_genius_layout_schema['layout_groups']['general'] ), 'the editor receives the layout groups' );
account_genius_check( ! in_array( null, $account_genius_layout_groups, true ) && in_array( 'canvas', $account_genius_layout_groups, true ), 'every layout option belongs to a group' );
account_genius_check_same( 'app', $account_genius_appearance->layout()['canvas_shell'], 'Canvas mode defaults to the dashboard layout' );
account_genius_check_same( 'app', $account_genius_appearance->layout()['canvas_mobile_nav'], 'the Canvas dashboard is an app on phones by default (tab bar)' );
account_genius_check_same( 'cards', $account_genius_appearance->layout()['classic_shell'], 'Classic mode defaults to the cards layout' );
account_genius_check_same( 'divided', $account_genius_appearance->layout()['nav_style'], 'the navigation defaults to rows with dividers' );
account_genius_check( str_contains( $account_genius_appearance->customer_css(), '--ag-panel-sidebar-width:' ), 'the Classic panel tokens compile' );
account_genius_check(
	array() === array_filter( array_keys( account_genius()->container()->get( 'appearance.components' )->components() ), fn( $id ) => ! preg_match( '/^[a-z0-9-]+$/', (string) $id ) ),
	'component ids are kebab-case (they become --ag-<id>-<property> variables)'
);

$account_genius_appearance->save( array(
	'layout' => array(
		'sidebar_card_title' => '<b>Need help?</b>',
		'sidebar_card_url'   => 'javascript:alert(1)',
		'canvas_footer_text' => '© Store',
	),
) );
$account_genius_layout = $account_genius_appearance->layout();

account_genius_check_same( 'Need help?', $account_genius_layout['sidebar_card_title'], 'text options are stripped of HTML' );
account_genius_check_same( '', $account_genius_layout['sidebar_card_url'], 'URL options refuse unsafe schemes' );
account_genius_check_same( '© Store', $account_genius_layout['canvas_footer_text'], 'text options keep plain text' );

account_genius_check_same( null, Token_Schema::sanitize_value( array( 'type' => 'length' ), '10px; color: red' ), 'lengths reject extra declarations' );
account_genius_check_same( 'rgb(0 0 0 / 0.5)', Token_Schema::sanitize_value( array( 'type' => 'color' ), 'rgb(0 0 0 / 0.5)' ), 'modern rgb() colors are accepted' );

$account_genius_appearance->reset();
account_genius_check_same( array(), $account_genius_appearance->get()['tokens'], 'reset clears every override' );

// Payload for the editor.
$account_genius_client = $account_genius_appearance->for_client();
account_genius_check( ! empty( $account_genius_client['components'] ) && isset( $account_genius_client['components'][0]['properties'][0]['var'] ), 'the editor payload lists component properties with their variables' );
account_genius_check( isset( $account_genius_client['variables']['light']['--ag-color-primary'] ), 'the editor payload carries the resolved variables' );
