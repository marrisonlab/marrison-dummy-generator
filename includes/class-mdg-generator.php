<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class FPG_Generator {

    private static $_instance = null;

    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    /**
     * Genera il contenuto richiesto.
     *
     * @param string $type 'post', 'product_simple', 'product_variable'
     * @param int $count
     * @return int Numero di elementi creati
     */
    public function generate( $type, $count ) {
        $created_count = 0;
        for ( $i = 0; $i < $count; $i++ ) {
            switch ( $type ) {
                case 'post':
                    $this->create_post();
                    break;
                case 'product_simple':
                    $this->create_simple_product();
                    break;
                case 'product_variable':
                    $this->create_variable_product();
                    break;
            }
            $created_count++;
        }
        return $created_count;
    }

    /**
     * Genera una stringa di testo Lorem Ipsum di una data lunghezza.
     *
     * @param int $word_count Numero di parole da generare.
     * @return string
     */
    private function generate_lorem_text( $word_count = 50 ) {
        $lorem_words = [
            'lorem', 'ipsum', 'dolor', 'sit', 'amet', 'consectetur', 'adipiscing', 'elit', 'praesent', 'interdum',
            'dictum', 'mi', 'non', 'egestas', 'cras', 'sed', 'semper', 'ligula', 'maecenas', 'placerat', 'eros',
            'nec', 'suscipit', 'tincidunt', 'nunc', 'erat', 'aliquet', 'lectus', 'sed', 'commodo', 'nisl', 'ac',
            'sodales', 'scelerisque', 'mauris', 'vel', 'ultricies', 'tellus', 'aenean', 'id', 'nibh', 'congue',
            'laoreet', 'sapien', 'at', 'tempor', 'augue', 'quisque', 'in', 'enim', 'ut', 'sem', 'vulputate',
            'pellentesque', 'vivamus', 'fringilla', 'urna', 'eget', 'luctus', 'posuere', 'nulla', 'facilisi',
            'curabitur', 'aliquam', 'convallis', 'orci', 'vitae', 'consequat', 'libero', 'dignissim', 'et',
            'morbi', 'tristique', 'senectus', 'et', 'netus', 'et', 'malesuada', 'fames', 'ac', 'turpis', 'egestas',
            'vestibulum', 'ante', 'ipsum', 'primis', 'in', 'faucibus', 'orci', 'luctus', 'et', 'ultrices', 'posuere',
            'cubilia', 'curae', 'donec', 'et', 'odio', 'quis', 'massa', 'finibus', 'imperdiet', 'fusce', 'sodales',
            'gravida', 'lacinia', 'duis', 'auctor', 'erat', 'vitae', 'nisl', 'sollicitudin', 'vel', 'varius', 'est',
            'consequat'
        ];

        $output_words = [];
        $lorem_count = count($lorem_words);

        for ( $i = 0; $i < $word_count; $i++ ) {
            $output_words[] = $lorem_words[ mt_rand( 0, $lorem_count - 1 ) ];
        }

        $string = implode( ' ', $output_words );
        return ucfirst( $string );
    }

    /**
     * Assicura che le tassonomie esistano e le assegna a un post.
     *
     * @param int $post_id ID del post.
     * @param string $post_type Tipo di post.
     */
    private function assign_taxonomies( $post_id, $post_type ) {
        $taxonomies = get_object_taxonomies( $post_type );
        $is_product = ( $post_type === 'product' );

        // Categorie
        if ( in_array( 'category', $taxonomies ) ) {
            $this->maybe_create_and_assign_terms( $post_id, 'category', 'Categoria Fake' );
        }
        if ( $is_product && in_array( 'product_cat', $taxonomies ) ) {
            $this->maybe_create_and_assign_terms( $post_id, 'product_cat', 'Categoria Prodotto Fake' );
        }

        // Tag
        if ( in_array( 'post_tag', $taxonomies ) ) {
            $this->maybe_create_and_assign_terms( $post_id, 'post_tag', 'Tag Fake', false );
        }
        if ( $is_product && in_array( 'product_tag', $taxonomies ) ) {
            $this->maybe_create_and_assign_terms( $post_id, 'product_tag', 'Tag Prodotto Fake', false );
        }
    }

    /**
     * Funzione helper per creare e assegnare termini.
     *
     * @param int $post_id ID del post.
     * @param string $taxonomy Tassonomia (es. 'category').
     * @param string $term_prefix Prefisso per i nomi dei termini.
     * @param bool $is_hierarchical Se la tassonomia è gerarchica.
     */
    private function maybe_create_and_assign_terms( $post_id, $taxonomy, $term_prefix, $is_hierarchical = true ) {
        $term_names = [];
        for ( $i = 1; $i <= 5; $i++ ) {
            $term_names[] = "$term_prefix $i";
        }

        $term_ids = [];
        foreach ( $term_names as $term_name ) {
            $term = get_term_by( 'name', $term_name, $taxonomy );
            if ( ! $term ) {
                $new_term = wp_insert_term( $term_name, $taxonomy );
                if ( ! is_wp_error( $new_term ) ) {
                    $term_ids[] = $new_term['term_id'];
                }
            } else {
                $term_ids[] = $term->term_id;
            }
        }

        if ( ! empty( $term_ids ) ) {
            $terms_to_assign = array_slice( $term_ids, 0, mt_rand( 1, 3 ) ); // Assegna da 1 a 3 termini
            wp_set_object_terms( $post_id, $terms_to_assign, $taxonomy );
        }
    }

    private function create_post() {
        $post_title = $this->generate_lorem_text( mt_rand( 5, 10 ) );
        $post_content = $this->generate_lorem_text( mt_rand( 100, 300 ) );
        
        $post_data = [
            'post_title'   => $post_title,
            'post_content' => $post_content,
            'post_status'  => 'publish',
            'post_author'  => get_current_user_id(),
            'post_type'    => 'post',
        ];

        $post_id = wp_insert_post( $post_data );

        if ( $post_id && ! is_wp_error( $post_id ) ) {
            update_post_meta( $post_id, '_fpg_generated', true );
            $this->assign_random_image( $post_id );
            $this->assign_taxonomies( $post_id, 'post' );
        }
    }

    private function create_simple_product() {
        $product_name = 'Prodotto Semplice - ' . $this->generate_lorem_text( mt_rand( 3, 6 ) );
        $description = $this->generate_lorem_text( mt_rand( 80, 200 ) );

        $post_id = wp_insert_post( [
            'post_title'   => $product_name,
            'post_content' => $description,
            'post_status'  => 'publish',
            'post_type'    => 'product',
        ] );

        if ( $post_id && ! is_wp_error( $post_id ) ) {
            $product = new WC_Product_Simple( $post_id );
            $product->set_regular_price( rand( 10, 100 ) . '.' . rand( 10, 99 ) );
            $product->set_sku( 'FPG-SKU-' . $post_id );
            $product->set_manage_stock( true );
            $product->set_stock_quantity( rand( 10, 100 ) );
            $product->save();
            
            update_post_meta( $post_id, '_fpg_generated', true );
            $this->assign_random_image( $post_id );
            $this->assign_taxonomies( $post_id, 'product' );
        }
    }

    private function create_variable_product() {
        $product_name = 'Prodotto Variabile - ' . $this->generate_lorem_text( mt_rand( 3, 6 ) );
        $description = $this->generate_lorem_text( mt_rand( 80, 200 ) );
        $post_id = wp_insert_post( [
            'post_title'   => $product_name,
            'post_content' => $description,
            'post_status'  => 'publish',
            'post_type'    => 'product',
        ] );

        if ( ! $post_id || is_wp_error( $post_id ) ) return;

        $product = new WC_Product_Variable( $post_id );
        
        // Creazione attributi
        $attributes = [];
        $attribute_taxonomy = 'pa_colore'; // Assicurati che questo attributo esista in Prodotti > Attributi
        if ( ! taxonomy_exists( $attribute_taxonomy ) ) {
            // Se non esiste, lo creiamo al volo (non ideale per produzione, meglio pre-crearlo)
            register_taxonomy(
                $attribute_taxonomy,
                'product',
                [ 'label' => 'Colore', 'public' => true, 'hierarchical' => false, 'show_ui' => true ]
            );
        }
        
        $colors = ['Rosso', 'Verde', 'Blu'];
        wp_set_object_terms( $post_id, $colors, $attribute_taxonomy );

        $attribute = new WC_Product_Attribute();
        $attribute->set_name( $attribute_taxonomy );
        $attribute->set_options( $colors );
        $attribute->set_position( 0 );
        $attribute->set_visible( true );
        $attribute->set_variation( true );
        $attributes[] = $attribute;
        
        $product->set_attributes( $attributes );
        $product->save();

        // Creazione variazioni
        foreach ( $colors as $color ) {
            $variation = new WC_Product_Variation();
            $variation->set_parent_id( $post_id );
            $variation->set_attributes( [ $attribute_taxonomy => $color ] );
            $variation->set_regular_price( rand( 20, 150 ) );
            $variation->set_manage_stock( true );
            $variation->set_stock_quantity( rand( 5, 50 ) );
            $variation->set_sku( 'FPG-VAR-' . $post_id . '-' . strtoupper( substr( $color, 0, 3 ) ) );
            $variation->save();
        }

        update_post_meta( $post_id, '_fpg_generated', true );
        $this->assign_random_image( $post_id );
        $this->assign_taxonomies( $post_id, 'product' );
    }

    /**
     * Assegna un'immagine casuale dalla cartella assets/images.
     * Per performance, controlla se l'immagine è già nella libreria media.
     */
    private function assign_random_image( $post_id ) {
        $image_dir = FPG_PLUGIN_DIR . 'assets/images/';
        $images = glob( $image_dir . '*.{webp,jpg,png}', GLOB_BRACE );

        if ( empty( $images ) ) return;

        $random_image_path = $images[ array_rand( $images ) ];
        $image_name = basename( $random_image_path );

        // Controlla se l'immagine esiste già nella libreria media per evitare duplicati
        $attachment_id = post_exists( $image_name, '', '', 'attachment' );

        if ( ! $attachment_id ) {
            $upload = wp_upload_bits( $image_name, null, file_get_contents( $random_image_path ) );
            if ( ! $upload['error'] ) {
                $attachment = [
                    'post_mime_type' => $upload['type'],
                    'post_title'     => sanitize_file_name( $image_name ),
                    'post_content'   => '',
                    'post_status'    => 'inherit',
                ];
                $attachment_id = wp_insert_attachment( $attachment, $upload['file'], $post_id );
                if ( ! is_wp_error( $attachment_id ) ) {
                    require_once( ABSPATH . 'wp-admin/includes/image.php' );
                    $attachment_data = wp_generate_attachment_metadata( $attachment_id, $upload['file'] );
                    wp_update_attachment_metadata( $attachment_id, $attachment_data );
                }
            }
        }

        if ( $attachment_id ) {
            set_post_thumbnail( $post_id, $attachment_id );
        }
    }

    /**
     * Assegna categorie/termini casuali.
     */
    private function assign_random_terms( $post_id, $taxonomy ) {
        $terms = get_terms( [ 'taxonomy' => $taxonomy, 'hide_empty' => false ] );
        if ( empty( $terms ) || is_wp_error( $terms ) ) {
            // Crea termini se non esistono
            for ( $i = 1; $i <= 3; $i++ ) {
                $term_name = 'Categoria Fake ' . $i;
                if ( ! term_exists( $term_name, $taxonomy ) ) {
                    wp_insert_term( $term_name, $taxonomy );
                }
            }
            $terms = get_terms( [ 'taxonomy' => $taxonomy, 'hide_empty' => false ] );
        }
        
        if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
            $random_terms = array_rand( $terms, min( 2, count( $terms ) ) );
            $term_ids = [];
            if ( is_array( $random_terms ) ) {
                foreach ( $random_terms as $index ) {
                    $term_ids[] = $terms[ $index ]->term_id;
                }
            } else {
                $term_ids[] = $terms[ $random_terms ]->term_id;
            }
            wp_set_object_terms( $post_id, $term_ids, $taxonomy );
        }
    }

    /**
     * Cancella tutto il contenuto generato dal plugin.
     *
     * @param bool $delete_media Se cancellare anche i media associati.
     * @return int Numero di elementi cancellati.
     */
    public function delete_all_generated_content( $delete_media = false ) {
        $deleted_count = 0;

        $post_types = [ 'post' ];
        if ( class_exists( 'WooCommerce' ) ) {
            $post_types[] = 'product';
            $post_types[] = 'product_variation';
        }

        $args = [
            'post_type'      => $post_types,
            'posts_per_page' => -1,
            'meta_key'       => '_fpg_generated',
            'meta_value'     => true,
            'fields'         => 'ids',
        ];

        $generated_posts = get_posts( $args );

        if ( ! empty( $generated_posts ) ) {
            foreach ( $generated_posts as $post_id ) {
                if ( $delete_media ) {
                    $thumbnail_id = get_post_thumbnail_id( $post_id );
                    if ( $thumbnail_id ) {
                        // Controlla se l'immagine è usata da altri post
                        $attachments = get_posts( [
                            'post_type'      => 'any',
                            'posts_per_page' => -1,
                            'post_status'    => 'any',
                            'meta_query'     => [
                                [
                                    'key'     => '_thumbnail_id',
                                    'value'   => $thumbnail_id,
                                    'compare' => '=',
                                ],
                                [
                                    'key'     => 'ID',
                                    'value'   => $post_id,
                                    'compare' => '!=',
                                ],
                            ],
                        ] );

                        if ( empty( $attachments ) ) {
                            wp_delete_attachment( $thumbnail_id, true );
                        }
                    }
                }
                $result = wp_delete_post( $post_id, true );
                if ( $result ) {
                    $deleted_count++;
                }
            }
        }

        return $deleted_count;
    }
}
