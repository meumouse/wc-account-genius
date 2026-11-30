import '../styles/site-menu.css';
import { install, type SiteMenuConfig } from './menu';

/**
 * Entry of the site account menu (shortcode [account_genius_menu], Elementor widget): no Vue, a few
 * kilobytes on every page that shows the widget. Site_Menu\Account_Menu prints the configuration.
 */
declare global {
  interface Window {
    accountGeniusSiteMenu?: SiteMenuConfig;
  }
}

install(document, window.accountGeniusSiteMenu);
