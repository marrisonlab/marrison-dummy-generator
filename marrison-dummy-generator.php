<?php
/**
 * Plugin Name:       Marrison Dummy Generator
 * Plugin URI:        https://github.com/marrisonlab/marrison-dummy-generator
 * Description:       Genera post e prodotti WooCommerce in modo massivo per scopi di test e sviluppo.
 * Version:           1.0.1
 * Author:            Angelo Marra
 * Author URI:        https://marrisonlab.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       marrison-dummy-generator
 * Domain Path:       /languages
 * Requires at least: 5.0
 * Requires PHP:      7.2
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Definisco le costanti del plugin
define( 'FPG_VERSION', '1.0.1' );
define( 'FPG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FPG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * La classe principale del plugin.
 */
final class Fake_Post_Generator {

    private static $_instance = null;

    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    private function __construct() {
        add_action( 'plugins_loaded', [ $this, 'init' ] );
    }

    public function init() {
        $this->includes();
        $this->init_classes();

        // Initialize Updater
        if ( is_admin() ) {
            new MDG_Updater( __FILE__, 'marrisonlab', 'marrison-dummy-generator' );
        }

        // Mostra una notifica se WooCommerce non è attivo
        if ( ! class_exists( 'WooCommerce' ) ) {
            add_action( 'admin_notices', [ $this, 'woocommerce_not_active_notice' ] );
        }
    }

    private function includes() {
        require_once FPG_PLUGIN_DIR . 'includes/class-mdg-generator.php';
        require_once FPG_PLUGIN_DIR . 'admin/class-mdg-admin-page.php';
        require_once FPG_PLUGIN_DIR . 'includes/class-mdg-ajax.php';
        require_once FPG_PLUGIN_DIR . 'includes/class-mdg-updater.php';
    }

    private function init_classes() {
        FPG_Admin_Page::instance();
        FPG_Ajax::instance();
    }
    
    public function woocommerce_not_active_notice() {
        // Controlla se siamo nella pagina del plugin per mostrare la notifica solo lì
        $screen = get_current_screen();
        if ( $screen && 'tools_page_fake-post-generator' === $screen->id ) {
            ?>
            <div class="notice notice-warning is-dismissible">
                <p><?php _e( 'WooCommerce non è attivo. Le funzionalità di generazione prodotti sono disabilitate.', 'marrison-dummy-generator' ); ?></p>
            </div>
            <?php
        }
    }
}

// Inizializza il plugin
Fake_Post_Generator::instance();

// Hook di disinstallazione
register_uninstall_hook( __FILE__, 'fpg_uninstall' );
function fpg_uninstall() {
    // Qui si potrebbe inserire la logica per pulire le opzioni del plugin, se ce ne fossero.
    // La cancellazione dei post è gestita manualmente dal pannello.
}
