<?php

namespace MeuMouse\Account_Genius\Appearance;

defined( 'ABSPATH' ) || exit;

/**
 * The brand the site already has in WordPress: title and tagline (Settings → General), the site logo
 * (Customizer or Site Editor) and the site icon. The panel uses them wherever the merchant left the
 * brand options of Account Genius empty (Canvas logo, sign-in panel title and text), so a new install
 * looks like the store without any setup.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Appearance
 * @author MeuMouse.com
 */
class Site_Brand {

	/**
	 * The site's brand: `name`, `tagline`, `logo` (URL), `logo_id`, `icon` (URL, square) and the admin
	 * screens where each is edited (`links`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array{name: string, tagline: string, logo: string, logo_id: int, icon: string, links: array{general: string, identity: string}}
	 */
	public static function get(): array {
		$logo_id = self::logo_id();
		$logo    = $logo_id > 0 ? wp_get_attachment_image_url( $logo_id, 'medium' ) : false;
		$icon    = get_site_icon_url( 192 );

		$brand = array(
			'name'    => self::text( (string) get_bloginfo( 'name' ) ),
			'tagline' => self::text( (string) get_bloginfo( 'description' ) ),
			'logo'    => $logo ? (string) $logo : '',
			'logo_id' => $logo ? $logo_id : 0,
			'icon'    => $icon ? (string) $icon : '',
			'links'   => array(
				'general'  => admin_url( 'options-general.php' ),
				// Block themes edit the logo and the icon in the Site Editor, classic themes in the Customizer.
				'identity' => wp_is_block_theme() ? admin_url( 'site-editor.php' ) : admin_url( 'customize.php?autofocus[section]=title_tagline' ),
			),
		);

		/**
		 * Filter the site brand the customer panel falls back to (multilingual plugins translate the
		 * title and tagline here, a brand plugin may hand its own logo).
		 *
		 * @since 3.0.0
		 * @param array $brand `name`, `tagline`, `logo`, `logo_id`, `icon`, `links`.
		 */
		return (array) apply_filters( 'Account_Genius/Appearance/Site_Brand', $brand );
	}

	/**
	 * Attachment id of the site logo: the `custom_logo` theme mod (classic themes; core maps the Site
	 * Logo block onto it), else the `site_logo` option the Site Logo block writes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return int
	 */
	public static function logo_id(): int {
		$id = (int) get_theme_mod( 'custom_logo' );

		return $id > 0 ? $id : (int) get_option( 'site_logo' );
	}

	/**
	 * Plain text of a site setting (WordPress stores the title and tagline HTML-escaped).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $value Stored value.
	 * @return string
	 */
	private static function text( string $value ): string {
		return trim( wp_specialchars_decode( $value, ENT_QUOTES ) );
	}
}
