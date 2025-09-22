<?php
/**
 * Plugin Name: Image Format Converter
 * Plugin URI:  https://github.com/sadathimel/image-format-converter
 * Description: Converts images between JPG/JPEG, PNG, and WebP formats in the WordPress admin.
 * Version: 1.0.0
 * Requires at least: 5.0
 * Tested up to: 6.8
 * Requires PHP: 7.2
 * Author: sadathimel
 * Author URI: https://github.com/sadathimel
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: image-format-converter
 * Domain Path: /languages
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define constants.
define( 'IMGfmt_VERSION', '1.0.0' );
define( 'IMGfmt_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'IMGfmt_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Load includes.
require_once IMGfmt_PLUGIN_DIR . 'includes/imgfmt-converter-functions.php';

// Load admin.
if ( is_admin() ) {
    require_once IMGfmt_PLUGIN_DIR . 'admin/class-imgfmt-admin.php';
    new IMGfmt_Admin();
}