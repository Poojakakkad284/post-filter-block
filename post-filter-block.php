<?php
/**
 * Plugin Name: Post Filter Block
 * Description: Gutenberg block that lists posts (and events) and allows filtering by a "Difficulty Level" custom field. Also registers an "event" custom post type with a Difficulty Level metabox. Shows featured images and supports column/grid view.
 * Version: 1.0.0
 * Author: Pooja Kakkad
 * Text Domain: post-filter-block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PFB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PFB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PFB_VERSION', '1.1.0' );
define( 'PFB_TEXT_DOMAIN', 'post-filter-block' );

/**
 * Include required files.
 */
require_once PFB_PLUGIN_DIR . 'includes/class-pfb-cpt.php';
require_once PFB_PLUGIN_DIR . 'includes/class-pfb-block.php';
require_once PFB_PLUGIN_DIR . 'includes/class-pfb-api.php';

new PFB_CPT();
new PFB_Block();
new PFB_API();