<?php
/**
 * Uninstall hook for Image Format Converter.
 */

// Exit if uninstall not called from WordPress.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Delete options.
delete_option( 'imgfmt_settings' );