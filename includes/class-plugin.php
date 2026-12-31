<?php
/**
 * Main plugin bootstrap.
 *
 * @package TarfandTech\\ProductCombinationTable
 */

namespace TarfandTech\\ProductCombinationTable;

defined( 'ABSPATH' ) || exit;

/**
 * Coordinates plugin initialization.
 */
final class Plugin {

	/**
	 * Shared plugin instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Return the shared instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize integrations.
	 *
	 * @return void
	 */
	public function init() {
		/*
		 * Keep the bundled catalog synchronized when WordPress switches locale
		 * (including switch_to_locale() in multilingual admin workflows/tests).
		 * Load it before components create localized default option values.
		 */
		add_action( 'change_locale', array( $this, 'load_translation_catalog' ) );
		$this->load_translation_catalog();

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
			return;
		}

		$this->load_components();
	}

	/**
	 * Load the bundled translation catalog for the active locale.
	 *
	 * @param string|null $locale Locale to load; defaults to the current locale.
	 * @return void
	 */
	public function load_translation_catalog( $locale = null ) {
		$domain   = 'tarfandtech-product-combination-table';
		$locale   = $locale ? $locale : ( function_exists( 'determine_locale' ) ? determine_locale() : get_locale() );
		$mo_file  = TTPCT_PATH . 'languages/' . $domain . '-' . $locale . '.mo';

		if ( is_readable( $mo_file ) ) {
			load_textdomain( $domain, $mo_file );
		}
	}

	/**
	 * Load admin and frontend components.
	 *
	 * @return void
	 */
	private function load_components() {
		require_once TTPCT_PATH . 'includes/products/class-product-repository.php';
		require_once TTPCT_PATH . 'includes/products/class-product-display-mode.php';
		require_once TTPCT_PATH . 'includes/tables/class-combination-table-builder.php';
		require_once TTPCT_PATH . 'includes/tables/class-combination-table-renderer.php';
		require_once TTPCT_PATH . 'includes/orders/class-order-manager.php';
		require_once TTPCT_PATH . 'admin/class-admin.php';
		require_once TTPCT_PATH . 'frontend/class-frontend.php';

		$product_repository = new Products\\Product_Repository();
		$table_builder      = new Tables\\Combination_Table_Builder( $product_repository );
		$order_manager      = new Orders\\Order_Manager();

		( new Admin\\Admin() )->init();
		$order_manager->init();
		( new Frontend\\Frontend( $product_repository, $table_builder, $order_manager ) )->init();
	}

	/**
	 * Display a dependency notice when WooCommerce is inactive.
	 *
	 * @return void
	 */
	public function woocommerce_missing_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>';
		echo esc_html__(
			'TarfandTech Product Combination Table requires WooCommerce to be installed and active.',
			'tarfandtech-product-combination-table'
		);
		echo '</p></div>';
	}
}
