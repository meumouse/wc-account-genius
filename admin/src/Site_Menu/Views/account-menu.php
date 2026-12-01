<?php
/**
 * Site account menu (shortcode [account_genius_menu] and the Elementor widget).
 *
 * Classes are Tailwind utilities from the `styles/site-menu.css` entry, which scans this file.
 * Colors come from the appearance tokens compiled on `.ag-site-menu`, except the button, which
 * takes the color and font of the theme header around it.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Site_Menu
 * @author MeuMouse.com
 *
 * @var array $view Template data: id, atts, user, items, icons, account_url, register.
 */

use MeuMouse\Account_Genius\Icons\Icon_Ref;
use MeuMouse\Account_Genius\Site_Menu\Account_Menu;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- included by Account_Menu::render(): local variables of that method, not globals.

$ag_id       = (string) $view['id'];
$ag_atts     = (array) $view['atts'];
$ag_user     = $view['user'];
$ag_icons    = (array) $view['icons'];
$ag_account  = (string) $view['account_url'];
$ag_size     = (int) $ag_atts['avatar_size'];
$ag_name     = $ag_user ? ( '' !== $ag_user['first_name'] ? $ag_user['first_name'] : $ag_user['display_name'] ) : '';
$ag_root     = trim( 'ag-site-menu ag:relative ag:inline-flex ag:align-middle ' . $ag_atts['class'] );
$ag_trigger  = 'ag:flex ag:min-h-11 ag:max-w-full ag:items-center ag:gap-3 ag:rounded-full ag:text-left ag:transition-[opacity,scale] ag:duration-(--ag-duration) ag:hover:opacity-80 ag:active:scale-[0.98] ag:focus-visible:outline-2 ag:focus-visible:outline-offset-2 ag:focus-visible:outline-current';
$ag_panel    = 'ag-site-menu__panel ag:my-2 ag:w-72 ag:max-w-[calc(100vw-1.5rem)] ag:max-h-[min(32rem,calc(100dvh-6rem))] ag:overflow-y-auto ag:overscroll-contain ag:rounded-(--ag-dropdown-radius) ag:border ag:border-(--ag-dropdown-border) ag:bg-(--ag-dropdown-bg) ag:text-text ag:shadow-(--ag-dropdown-shadow) ag:focus:outline-none'
	. ' ag:max-sm:my-0 ag:max-sm:w-full ag:max-sm:max-w-none ag:max-sm:max-h-[85dvh] ag:max-sm:rounded-b-none ag:max-sm:rounded-t-(--ag-drawer-radius) ag:max-sm:border-x-0 ag:max-sm:border-b-0 ag:max-sm:pb-[env(safe-area-inset-bottom)]';
$ag_item     = 'ag:flex ag:w-full ag:items-center ag:gap-3 ag:rounded-[calc(var(--ag-dropdown-radius)-4px)] ag:px-3 ag:py-2 ag:text-sm ag:max-sm:min-h-11 ag:transition-colors ag:focus-visible:outline-none';
$ag_button   = 'ag:inline-flex ag:h-10 ag:w-full ag:items-center ag:justify-center ag:gap-2 ag:rounded-(--ag-button-radius) ag:px-4 ag:text-sm ag:leading-none ag:[font-weight:var(--ag-button-font-weight)] ag:[text-transform:var(--ag-button-text-transform)] ag:transition-colors ag:focus-visible:outline-2 ag:focus-visible:outline-offset-2 ag:focus-visible:outline-primary ag:active:scale-[0.97]';
$ag_greeting = __( 'Hello,', 'wc-account-genius' );

/** Avatar, or the person icon in its placeholder circle for visitors. */
$ag_avatar = function () use ( $ag_user, $ag_size, $ag_icons ): string {
	$style = sprintf( 'width:%1$dpx;height:%1$dpx;font-size:%2$dpx', $ag_size, (int) round( $ag_size * 0.38 ) );
	$base  = 'ag:inline-flex ag:shrink-0 ag:items-center ag:justify-center ag:overflow-hidden ag:rounded-(--ag-avatar-radius) ag:bg-(--ag-avatar-bg) ag:text-(--ag-avatar-text) ag:font-semibold';

	if ( ! $ag_user ) {
		return sprintf( '<span class="%s" style="%s" data-ag-component="avatar">%s</span>', esc_attr( $base ), esc_attr( $style ), Account_Menu::icon( $ag_icons, Icon_Ref::boxicons( 'user' ), (int) round( $ag_size * 0.5 ) ) );
	}

	return sprintf(
		'<span class="%s" style="%s" data-ag-component="avatar"><img src="%s" alt="" width="%d" height="%d" class="ag:size-full ag:object-cover" loading="lazy" decoding="async"></span>',
		esc_attr( $base ),
		esc_attr( $style ),
		esc_url( $ag_user['avatar'] ),
		$ag_size,
		$ag_size
	);
};

/** Greeting and name (or "Sign in") beside the avatar. */
$ag_label = function ( string $title ) use ( $ag_atts, $ag_greeting ): string {
	if ( ! $ag_atts['name'] ) {
		return '';
	}

	$greeting = $ag_atts['greeting'] ? sprintf( '<span class="ag:block ag:text-xs ag:opacity-70">%s</span>', esc_html( $ag_greeting ) ) : '';

	return sprintf( '<span class="ag:flex ag:min-w-0 ag:flex-col ag:leading-tight">%s<span class="ag:block ag:max-w-40 ag:truncate ag:font-semibold">%s</span></span>', $greeting, esc_html( $title ) );
};

$ag_chevron = Account_Menu::icon( $ag_icons, Icon_Ref::boxicons( 'chevron-down' ), 16, 'ag:opacity-70' );
?>
<?php if ( ! $ag_user && 'link' === $ag_atts['guest'] ) : ?>
	<div class="<?php echo esc_attr( $ag_root ); ?>" data-ag-theme="<?php echo esc_attr( $ag_atts['theme'] ); ?>" data-ag-component="site-menu">
		<a href="<?php echo esc_url( $ag_account ); ?>" class="<?php echo esc_attr( $ag_trigger ); ?>" data-ag-action="site-menu-sign-in">
			<?php
			echo $ag_atts['avatar'] ? $ag_avatar() : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
			echo $ag_label( __( 'Sign in', 'wc-account-genius' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
			?>
		</a>
	</div>
<?php else : ?>
	<div class="<?php echo esc_attr( $ag_root ); ?>" data-ag-site-menu data-ag-theme="<?php echo esc_attr( $ag_atts['theme'] ); ?>" data-ag-component="site-menu">
		<button
			id="<?php echo esc_attr( $ag_id ); ?>-trigger"
			type="button"
			class="<?php echo esc_attr( $ag_trigger ); ?>"
			popovertarget="<?php echo esc_attr( $ag_id ); ?>"
			<?php if ( $ag_user ) : ?>
				aria-haspopup="menu"
				aria-label="<?php echo esc_attr( sprintf( /* translators: %s: customer first name */ __( '%s, account menu', 'wc-account-genius' ), $ag_name ) ); ?>"
			<?php else : ?>
				aria-label="<?php esc_attr_e( 'Sign in or create an account', 'wc-account-genius' ); ?>"
			<?php endif; ?>
			aria-expanded="false"
			data-ag-href="<?php echo esc_url( $ag_account ); ?>"
			data-ag-action="site-menu-toggle"
			style="anchor-name: --<?php echo esc_attr( $ag_id ); ?>"
		>
			<?php
			echo $ag_atts['avatar'] ? $ag_avatar() : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
			echo $ag_label( $ag_user ? $ag_name : __( 'Sign in', 'wc-account-genius' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
			echo $ag_chevron; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Account_Menu::icon() escapes the attributes; the SVG body is sanitized data.
			?>
		</button>
		<div
			id="<?php echo esc_attr( $ag_id ); ?>"
			popover="auto"
			class="<?php echo esc_attr( $ag_panel ); ?>"
			data-ag-align="<?php echo esc_attr( $ag_atts['align'] ); ?>"
			data-ag-component="dropdown"
			style="position-anchor: --<?php echo esc_attr( $ag_id ); ?>"
		>
			<span aria-hidden="true" class="ag:mx-auto ag:mt-2 ag:block ag:h-1 ag:w-10 ag:rounded-full ag:bg-border ag:sm:hidden"></span>

			<?php if ( $ag_user ) : ?>
				<?php if ( $ag_atts['header'] ) : ?>
					<div class="ag:border-b ag:border-(--ag-dropdown-border) ag:px-4 ag:py-3">
						<p class="ag:truncate ag:text-sm ag:font-semibold ag:text-text"><?php echo esc_html( $ag_user['display_name'] ); ?></p>
						<p class="ag:truncate ag:text-xs ag:text-muted"><?php echo esc_html( $ag_user['email'] ); ?></p>
					</div>
				<?php endif; ?>

				<div role="menu" aria-labelledby="<?php echo esc_attr( $ag_id ); ?>-trigger" class="ag:p-1" data-ag-menu>
					<?php foreach ( $view['items'] as $ag_index => $ag_entry ) : ?>
						<?php if ( $ag_entry['danger'] && $ag_index > 0 ) : ?>
							<hr class="ag:my-1 ag:h-px ag:border-0 ag:bg-(--ag-dropdown-border)">
						<?php endif; ?>
						<a
							href="<?php echo esc_url( $ag_entry['url'] ); ?>"
							role="menuitem"
							tabindex="-1"
							class="<?php echo esc_attr( $ag_item . ( $ag_entry['danger'] ? ' ag:text-danger ag:hover:bg-danger/10 ag:focus-visible:bg-danger/10' : ' ag:text-(--ag-dropdown-item-text) ag:hover:bg-(--ag-dropdown-item-hover-bg) ag:focus-visible:bg-(--ag-dropdown-item-hover-bg)' ) ); ?>"
							data-ag-action="site-menu-item"
							data-ag-item="<?php echo esc_attr( $ag_entry['id'] ); ?>"
							<?php if ( $ag_entry['new_tab'] ) : ?>
								target="_blank" rel="noopener"
							<?php endif; ?>
						>
							<?php
							if ( $ag_atts['icons'] ) {
								echo Account_Menu::icon( $ag_icons, (array) $ag_entry['icon'], 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Account_Menu::icon() escapes the attributes; the SVG body is sanitized data.
							}
							?>
							<span class="ag:min-w-0 ag:flex-1 ag:truncate"><?php echo esc_html( $ag_entry['label'] ); ?></span>
							<?php if ( $ag_atts['counts'] && '' !== $ag_entry['count'] ) : ?>
								<span class="ag:min-w-6 ag:rounded-(--ag-radius-badge) ag:bg-(--ag-nav-count-bg) ag:px-1.5 ag:py-0.5 ag:text-center ag:text-xs ag:tabular-nums ag:text-(--ag-nav-count-text)" data-ag-count="<?php echo esc_attr( $ag_entry['count'] ); ?>" hidden></span>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<div class="ag:grid ag:gap-3 ag:p-4">
					<div>
						<p class="ag:text-sm ag:font-semibold ag:text-text"><?php esc_html_e( 'Welcome!', 'wc-account-genius' ); ?></p>
						<p class="ag:mt-1 ag:text-sm ag:text-muted"><?php esc_html_e( 'Sign in to follow your orders and manage your account.', 'wc-account-genius' ); ?></p>
					</div>
					<a href="<?php echo esc_url( $ag_account ); ?>" class="<?php echo esc_attr( $ag_button . ' ag:bg-(--ag-button-primary-bg) ag:text-(--ag-button-primary-text) ag:hover:bg-(--ag-button-primary-hover-bg)' ); ?>" data-ag-action="site-menu-sign-in">
						<?php echo Account_Menu::icon( $ag_icons, Icon_Ref::boxicons( 'arrow-in-right-square-half' ), 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped attributes, sanitized SVG body. ?>
						<?php esc_html_e( 'Sign in', 'wc-account-genius' ); ?>
					</a>
					<?php if ( $view['register'] ) : ?>
						<a href="<?php echo esc_url( add_query_arg( 'action', 'register', $ag_account ) ); ?>" class="<?php echo esc_attr( $ag_button . ' ag:border ag:border-(--ag-button-outline-border) ag:text-(--ag-button-outline-text) ag:hover:border-(--ag-button-outline-hover-border) ag:hover:text-(--ag-button-outline-hover-border)' ); ?>" data-ag-action="site-menu-register">
							<?php echo Account_Menu::icon( $ag_icons, Icon_Ref::boxicons( 'user-plus' ), 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped attributes, sanitized SVG body. ?>
							<?php esc_html_e( 'Create account', 'wc-account-genius' ); ?>
						</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
<?php endif; ?>
