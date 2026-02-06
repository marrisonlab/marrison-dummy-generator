<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class FPG_Ajax {

    private static $_instance = null;

    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    private function __construct() {
        add_action( 'wp_ajax_fpg_generate_content', [ $this, 'handle_generate_content' ] );
        add_action( 'wp_ajax_fpg_delete_content', [ $this, 'handle_delete_content' ] );
    }

    public function handle_generate_content() {
        check_ajax_referer( 'fpg_nonce', 'nonce' );

        $type = isset( $_POST['type'] ) ? sanitize_text_field( $_POST['type'] ) : 'post';
        $count = isset( $_POST['count'] ) ? intval( $_POST['count'] ) : 1;

        // Sicurezza: non generare prodotti se WooCommerce non è attivo
        if ( ! class_exists( 'WooCommerce' ) && in_array( $type, [ 'product_simple', 'product_variable' ] ) ) {
            wp_send_json_error( [ 'message' => 'WooCommerce is not active.' ] );
        }
        
        // Limita il numero di elementi per singola chiamata AJAX per evitare timeout
        $count = min( $count, 10 );

        $generator = FPG_Generator::instance();
        $created_count = $generator->generate( $type, $count );

        wp_send_json_success( [ 'created' => $created_count ] );
    }

    public function handle_delete_content() {
        check_ajax_referer( 'fpg_nonce', 'nonce' );

        $delete_media = isset( $_POST['delete_media'] ) && $_POST['delete_media'] === 'true';

        $generator = FPG_Generator::instance();
        $deleted_count = $generator->delete_all_generated_content( $delete_media );

        wp_send_json_success( [ 'deleted' => $deleted_count ] );
    }
}
