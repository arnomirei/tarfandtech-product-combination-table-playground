<?php
/**
 * Plugin Name: TarfandTech Product Combination Table
 * Description: An order-oriented combination table for WooCommerce product variations.
 * Version: 0.1.1
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: tarfandtech-product-combination-table
 * Domain Path: /languages
 *
 * @package TarfandTech\\ProductCombinationTable
 */

defined( 'ABSPATH' ) || exit;

define( 'TTPCT_VERSION', '0.1.1' );
define( 'TTPCT_FILE', __FILE__ );
define( 'TTPCT_PATH', plugin_dir_path( __FILE__ ) );
define( 'TTPCT_URL', plugin_dir_url( __FILE__ ) );

require_once TTPCT_PATH . 'includes/class-plugin.php';

/**
 * Initialize the plugin after all plugins have loaded.
 *
 * @return void
 */
function ttpct_init() {
	\\TarfandTech\\ProductCombinationTable\\Plugin::instance()->init();
}
add_action( 'plugins_loaded', 'ttpct_init', 20 );
