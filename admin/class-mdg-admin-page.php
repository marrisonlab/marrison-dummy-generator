<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class FPG_Admin_Page {

    private static $_instance = null;

    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    private function __construct() {
        add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
    }

    public function add_admin_menu() {
        add_management_page(
            'Marrison Dummy Generator',
            'Fake Content',
            'manage_options',
            'fake-post-generator',
            [ $this, 'render_admin_page' ]
        );
    }

    public function enqueue_scripts( $hook ) {
        if ( 'tools_page_fake-post-generator' !== $hook ) {
            return;
        }
        wp_enqueue_style( 'fpg-admin-css', FPG_PLUGIN_URL . 'admin/assets/css/mdg-admin.css', [], FPG_VERSION );
        wp_enqueue_script( 'fpg-admin-js', FPG_PLUGIN_URL . 'admin/assets/js/mdg-admin.js', [ 'jquery' ], FPG_VERSION, true );
        
        // Passa dati al JS
        wp_localize_script( 'fpg-admin-js', 'fpg_ajax_obj', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'fpg_nonce' ),
        ] );
    }

    public function render_admin_page() {
        ?>
        <div class="wrap">
            <h1><?php _e( 'Marrison Dummy Generator', 'marrison-dummy-generator' ); ?></h1>
            <p><?php _e( 'Usa questo strumento per generare contenuti finti per testare il tuo sito. Il contenuto può essere cancellato in qualsiasi momento.', 'marrison-dummy-generator' ); ?></p>

            <div id="fpg-generator-panel" class="card">
                <h2><?php _e( 'Genera Contenuti', 'marrison-dummy-generator' ); ?></h2>
                <form id="fpg-generate-form">
                    <table class="form-table">
                        <tbody>
                            <tr>
                                <th scope="row"><label for="fpg-type"><?php _e( 'Tipo di contenuto', 'fake-post-generator' ); ?></label></th>
                                <td>
                                    <select id="fpg-type" name="fpg-type">
                                        <option value="post"><?php _e( 'Post', 'fake-post-generator' ); ?></option>
                                        <?php if ( class_exists( 'WooCommerce' ) ) : ?>
                                        <option value="product_simple"><?php _e( 'Prodotto Semplice (WooCommerce)', 'fake-post-generator' ); ?></option>
                                        <option value="product_variable"><?php _e( 'Prodotto Variabile (WooCommerce)', 'fake-post-generator' ); ?></option>
                                        <?php endif; ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="fpg-amount"><?php _e( 'Quantità', 'fake-post-generator' ); ?></label></th>
                                <td><input name="fpg-amount" type="number" id="fpg-amount" value="10" class="small-text"></td>
                            </tr>
                        </tbody>
                    </table>
                    <p class="submit">
                        <button type="submit" id="fpg-generate-button" class="button button-primary">
                            <?php _e( 'Genera', 'fake-post-generator' ); ?>
                        </button>
                    </p>
                </form>
                <div id="fpg-progress-container" style="display: none;">
                    <p><strong><?php _e( 'Generazione in corso...', 'fake-post-generator' ); ?></strong></p>
                    <div class="fpg-progress-bar">
                        <div id="fpg-progress-bar-inner"></div>
                    </div>
                    <p id="fpg-progress-text"></p>
                </div>
            </div>

            <div id="fpg-delete-panel" class="card">
                <h2><?php _e( 'Cancella Contenuti', 'fake-post-generator' ); ?></h2>
                <p><?php _e( 'Questo comando cancellerà <strong>tutti</strong> i post e i prodotti creati da questo plugin. Questa azione è irreversibile.', 'fake-post-generator' ); ?></p>
                <p>
                    <label>
                        <input type="checkbox" id="fpg-delete-media" name="fpg-delete-media" value="true">
                        <?php _e( 'Cancella anche le immagini associate (solo se non usate altrove)', 'fake-post-generator' ); ?>
                    </label>
                </p>
                <button id="fpg-delete-button" class="button button-danger">
                    <?php _e( 'Cancella tutto il contenuto generato', 'fake-post-generator' ); ?>
                </button>
                <p id="fpg-delete-status" style="display: none;"></p>
            </div>
        </div>
        <?php
    }
}
