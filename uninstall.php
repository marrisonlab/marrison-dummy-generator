<?php
// if uninstall.php is not called by WordPress, die
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    die;
}

// In questo caso, non facciamo nulla alla disinstallazione automatica
// per evitare cancellazioni accidentali di dati. La cancellazione
// è un'azione manuale che l'utente deve compiere dal pannello del plugin.
// Si potrebbero cancellare le opzioni del plugin se ce ne fossero.
// delete_option( 'fpg_options' );
