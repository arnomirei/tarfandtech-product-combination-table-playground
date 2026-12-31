<?php
/**
 * Storefront integration.
 *
 * @package TarfandTech\ProductCombinationTable
 */

namespace TarfandTech\ProductCombinationTable\Frontend;

use TarfandTech\ProductCombinationTable\Orders\Order_Manager;
use TarfandTech\ProductCombinationTable\Products\Product_Display_Mode;
use TarfandTech\ProductCombinationTable\Products\Product_Repository;
use TarfandTech\ProductCombinationTable\Tables\Combination_Table_Builder;
use TarfandTech\ProductCombinationTable\Tables\Combination_Table_Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * Frontend hooks and rendering.
 */
final class Frontend {

	/**
	 * Repository for WooCommerce product data.
	 *
	 * @var Product_Repository
	 */
	private $product_repository;

	/**
	 * Builder for grouped variation table data.
	 *
	 * @var Combination_Table_Builder
	 */
	private $table_builder;

	/**
	 * Renderer for the storefront table.
	 *
	 * @var Combination_Table_Renderer
	 */
	private $table_renderer;

	/**
	 * Manager for temporary quantities and cart operations.
	 *
	 * @var Order_Manager
	 */
	private $order_manager;

	/**
	 * Whether a table has already been rendered in the current request.
	 *
	 * @var bool
	 */
	private $table_rendered = false;

	/**
	 * Set up storefront dependencies.
	 *
	 * @param Product_Repository        $product_repository Product repository.
	 * @param Combination_Table_Builder $table_builder Table builder.
	 * @param Order_Manager             $order_manager Session and cart manager.
	 */
	public function __construct( Product_Repository $product_repository, Combination_Table_Builder $table_builder, Order_Manager $order_manager ) {
		$this->product_repository = $product_repository;
		$this->table_builder      = $table_builder;
		$this->table_renderer     = new Combination_Table_Renderer();
		$this->order_manager      = $order_manager;
	}

	/**
	 * Register frontend hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'woocommerce_before_single_product', array( $this, 'maybe_replace_native_variation_form' ), 1 );
		add_filter( 'body_class', array( $this, 'add_table_display_body_class' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_shortcode( 'ttpct_table', array( $this, 'shortcode' ) );
		add_action( 'woocommerce_after_single_product_summary', array( $this, 'render_product_table' ), -1000 );
		add_filter( 'render_block', array( $this, 'maybe_render_short_description_in_product_summary' ), 8, 2 );
		add_filter( 'render_block', array( $this, 'maybe_render_table_before_product_tabs' ), 9, 2 );
	}

	/**
	 * Enqueue assets only on configured variable product pages.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->is_table_enabled() || ! $this->get_primary_attribute() ) {
			return;
		}

		$has_shortcode = is_singular() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'ttpct_table' );
		if ( ( ! function_exists( 'is_product' ) || ! is_product() ) && ! $has_shortcode ) {
			return;
		}
		if ( function_exists( 'is_product' ) && is_product() ) {
			$current_product = wc_get_product( get_queried_object_id() );
			if ( Product_Display_Mode::MODE_TTPCT !== Product_Display_Mode::get_mode( $current_product ) && ! $has_shortcode ) {
				return;
			}
		}
		wp_enqueue_style( 'ttpct-combination-table', TTPCT_URL . 'assets/css/combination-table.css', array(), TTPCT_VERSION );
		wp_enqueue_script( 'ttpct-combination-table', TTPCT_URL . 'assets/js/combination-table.js', array(), TTPCT_VERSION, true );

		$product_id = absint( get_queried_object_id() );
		if ( $has_shortcode && preg_match( "/\\[ttpct_table[^\\]]*product_id=[\"']([0-9]+)[\"']/", (string) get_post_field( 'post_content', get_queried_object_id() ), $matches ) ) {
			$product_id = absint( $matches[1] ); }
		wp_localize_script(
			'ttpct-combination-table',
			'ttpctPriceFormat',
			array(
				'decimals'          => wc_get_price_decimals(),
				'decimalSeparator'  => wc_get_price_decimal_separator(),
				'thousandSeparator' => wc_get_price_thousand_separator(),
				'currencySymbol'    => get_woocommerce_currency_symbol(),
				'currencyPosition'  => get_option( 'woocommerce_currency_pos', 'left' ),
			)
		);
		wp_localize_script(
			'ttpct-combination-table',
			'ttpctOrder',
			array(
				'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
				'productId'          => $product_id,
				'nonce'              => wp_create_nonce( 'ttpct_order_' . $product_id ),
				'saving'             => $this->get_settings()['status_saving_text'],
				'saved'              => $this->get_settings()['status_saved_text'],
				'adding'             => $this->get_settings()['status_cart_text'],
				'cartError'          => $this->get_settings()['status_cart_error_text'],
				'cartLabel'          => $this->get_settings()['cart_link_text'],
				'submitting'         => __( 'Submitting order…', 'tarfandtech-product-combination-table' ),
				'confirming'         => __( 'Confirming quantities…', 'tarfandtech-product-combination-table' ),
				'confirmed'          => __( 'Selected quantities confirmed.', 'tarfandtech-product-combination-table' ),
				'clearFallback'      => __( 'Clear quantities for this product?', 'tarfandtech-product-combination-table' ),
				'clearError'         => __( 'Could not clear quantities.', 'tarfandtech-product-combination-table' ),
				'clearSuccess'       => __( 'Quantities cleared.', 'tarfandtech-product-combination-table' ),
				'addFallback'        => __( 'Adding to cart…', 'tarfandtech-product-combination-table' ),
				'addError'           => __( 'Could not add items.', 'tarfandtech-product-combination-table' ),
				'quantityInvalid'    => __( 'Please enter a valid quantity.', 'tarfandtech-product-combination-table' ),
				'quantityWhole'      => __( 'Please enter a whole number.', 'tarfandtech-product-combination-table' ),
				'quantityCorrection' => __( 'Please correct the highlighted quantities before continuing.', 'tarfandtech-product-combination-table' ),
				'saveError'          => __( 'Could not save quantities.', 'tarfandtech-product-combination-table' ),
				'emptyResponse'      => __( 'The server returned an empty response.', 'tarfandtech-product-combination-table' ),
				'removeLabel'        => __( 'Remove', 'tarfandtech-product-combination-table' ),
			)
		);
	}

	/**
	 * Render the table below the product gallery and summary at full width.
	 *
	 * @return void
	 */
	public function render_product_table() {
		// Block themes render product tabs from the Product Details block, not
		// necessarily from WooCommerce's classic after-summary hook.
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			return;
		}

		$table_html = $this->get_product_table_html();
		if ( '' !== $table_html ) {
			echo $table_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Ensure the WooCommerce short description is present in block-theme product summaries.
	 *
	 * Block templates do not necessarily execute the classic single-product excerpt
	 * hook. The Product Summary block is the correct place for the excerpt because it
	 * keeps the text beside the product gallery and above the full-width TTPCT table.
	 *
	 * @param string $block_content Rendered block HTML.
	 * @param array  $block         Block data.
	 * @return string
	 */
	public function maybe_render_short_description_in_product_summary( $block_content, $block ) {
		if (
			! function_exists( 'wp_is_block_theme' ) ||
			! wp_is_block_theme() ||
			! function_exists( 'is_product' ) ||
			! is_product() ||
			! is_array( $block ) ||
			empty( $block['blockName'] ) ||
			! (
				'woocommerce/product-summary' === $block['blockName'] ||
				(
					'core/post-excerpt' === $block['blockName'] &&
					isset( $block['attrs']['__woocommerceNamespace'] ) &&
					'woocommerce/product-summary' === $block['attrs']['__woocommerceNamespace']
				)
			) ||
			! $this->is_current_product_table_active() ||
			'' !== trim( wp_strip_all_tags( $block_content ) ) ||
			false !== strpos( $block_content, 'woocommerce-product-details__short-description' )
		) {
			return $block_content;
		}

		global $product;
		if ( ! $product instanceof \WC_Product ) {
			$product = wc_get_product( get_queried_object_id() );
		}
		if ( ! $product instanceof \WC_Product ) {
			return $block_content;
		}

		$short_description = trim( (string) $product->get_short_description() );
		if ( '' === $short_description ) {
			return $block_content;
		}

		$short_description = apply_filters( 'woocommerce_short_description', $short_description );
		$excerpt_html      = '<div class="woocommerce-product-details__short-description ttpct-product-short-description">' . wp_kses_post( $short_description ) . '</div>';

		return $block_content . $excerpt_html;
	}

	/**
	 * Insert the table immediately before WooCommerce product tabs in block themes.
	 *
	 * @param string $block_content Rendered block HTML.
	 * @param array  $block         Block data.
	 * @return string
	 */
	public function maybe_render_table_before_product_tabs( $block_content, $block ) {
		if ( ! function_exists( 'wp_is_block_theme' ) || ! wp_is_block_theme() || ! function_exists( 'is_product' ) || ! is_product() || $this->table_rendered ) {
			return $block_content;
		}

		$is_product_tabs = ( is_array( $block ) && isset( $block['blockName'] ) && 'woocommerce/product-details' === $block['blockName'] ) || false !== strpos( $block_content, 'woocommerce-tabs' ) || false !== strpos( $block_content, 'wc-tabs-wrapper' );
		if ( ! $is_product_tabs ) {
			return $block_content;
		}

		$table_html = $this->get_product_table_html();
		return '' !== $table_html ? $table_html . $block_content : $block_content;
	}

	/**
	 * Build the automatic product table markup once per request.
	 *
	 * @return string
	 */
	private function get_product_table_html() {
		if ( ! $this->is_table_enabled() || empty( $this->get_settings()['automatic_display'] ) || $this->table_rendered ) {
			return '';
		}

		global $product;
		$primary_attribute = $this->get_primary_attribute();
		if ( ! ( $product instanceof \WC_Product_Variable ) || '' === $primary_attribute || Product_Display_Mode::MODE_TTPCT !== Product_Display_Mode::get_mode( $product ) ) {
			return '';
		}

		$table_data = $this->table_builder->build( $product->get_id(), $primary_attribute, $this->get_separator() );
		if ( empty( $table_data['has_groups'] ) ) {
			return '';
		}

		$saved = $this->order_manager->get_product_quantities( $product->get_id() );
		ob_start();
		echo '<div class="ttpct-product-table-section">';
		$this->table_renderer->render( $table_data, $saved, $this->get_settings() );
		echo '</div>';
		$this->table_rendered = true;
		return ob_get_clean();
	}


	/**
	 * Remove WooCommerce's native variable-product price and add-to-cart form
	 * before their summary callbacks run, only for products configured for TTPCT.
	 *
	 * @return void
	 */
	public function maybe_replace_native_variation_form() {
		if ( ! $this->is_current_product_table_active() ) {
			return;
		}

		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
	}

	/**
	 * Add a body class when the automatic table replaces the native product form.
	 *
	 * @param array $classes Existing body classes.
	 * @return array
	 */
	public function add_table_display_body_class( $classes ) {
		if ( $this->is_current_product_table_active() ) {
			$classes[] = 'ttpct-display-mode-active';
		}
		return $classes;
	}

	/**
	 * Check whether the current product is eligible for automatic table output.
	 *
	 * @return bool
	 */
	private function is_current_product_table_active() {
		if ( ! function_exists( 'is_product' ) || ! is_product() || ! $this->is_table_enabled() || empty( $this->get_settings()['automatic_display'] ) ) {
			return false;
		}

		$product = wc_get_product( get_queried_object_id() );
		if ( ! ( $product instanceof \WC_Product_Variable ) || Product_Display_Mode::MODE_TTPCT !== Product_Display_Mode::get_mode( $product ) ) {
			return false;
		}

		$table_data = $this->table_builder->build( $product->get_id(), $this->get_primary_attribute(), $this->get_separator() );
		return ! empty( $table_data['has_groups'] );
	}

	/**
	 * Get the configured store-wide primary attribute.
	 *
	 * @return int
	 */
	private function get_primary_attribute() {
		$settings = $this->get_settings();
		return isset( $settings['primary_attribute_id'] ) ? absint( $settings['primary_attribute_id'] ) : 0;
	}


	/**
	 * Render a table using [ttpct_table] or [ttpct_table product_id="123"].
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$settings = $this->get_settings();
		if ( ! $this->is_table_enabled() || empty( $settings['shortcode_enabled'] ) ) {
			return ''; }
		$atts       = shortcode_atts(
			array(
				'product_id' => 0,
				'id'         => 0,
			),
			$atts,
			'ttpct_table'
		);
		$product_id = absint( $atts['product_id'] ? $atts['product_id'] : $atts['id'] );
		if ( ! $product_id ) {
			$product_id = absint( get_queried_object_id() ); }
		$product = wc_get_product( $product_id );
		if ( ! $product instanceof \WC_Product_Variable || 'publish' !== $product->get_status() || Product_Display_Mode::MODE_TTPCT !== Product_Display_Mode::get_mode( $product ) ) {
			return ''; }
		$data = $this->table_builder->build( $product_id, $this->get_primary_attribute(), $this->get_separator() );
		if ( empty( $data['has_groups'] ) ) {
			return ''; }
		$saved = $this->order_manager->get_product_quantities( $product_id );
		ob_start();
		$this->table_renderer->render( $data, $saved, $settings );
		$this->table_rendered = true;
		return ob_get_clean();
	}

	/**
	 * Get merged frontend settings and defaults.
	 *
	 * @return array
	 */
	private function get_settings() {
		$defaults = array(
			'enabled'                  => 1,
			'automatic_display'        => 1,
			'shortcode_enabled'        => 1,
			'show_image'               => 1,
			'show_stock'               => 1,
			'show_primary_attribute'   => 1,
			'secondary_separator'      => ' - ',
			'table_title'              => __( 'Order combinations', 'tarfandtech-product-combination-table' ),
			'add_button_text'          => __( 'Add selected combinations to cart', 'tarfandtech-product-combination-table' ),
			'inquiry_text'             => __( 'Contact us', 'tarfandtech-product-combination-table' ),
			'rows_per_group'           => 10,
			'advanced_enabled'         => 1,
			'search_enabled'           => 1,
			'search_min_rows'          => 10,
			'filters_enabled'          => 1,
			'filter_in_stock'          => 1,
			'filter_out_of_stock'      => 1,
			'filter_inquiry'           => 1,
			'sorting_enabled'          => 1,
			'counter_enabled'          => 1,
			'search_placeholder'       => __( 'Search combinations…', 'tarfandtech-product-combination-table' ),
			'filter_label'             => __( 'Filter', 'tarfandtech-product-combination-table' ),
			'sort_label'               => __( 'Sort by', 'tarfandtech-product-combination-table' ),
			'show_more_text'           => __( 'Show more', 'tarfandtech-product-combination-table' ),
			'show_less_text'           => __( 'Show less', 'tarfandtech-product-combination-table' ),
			'appearance_mode'          => 'theme',
			'custom_table_color'       => '#dddddd',
			'custom_header_background' => '#f5f5f5',
			'custom_button_background' => '#333333',
			'custom_button_text_color' => '#ffffff',
			'custom_border_radius'     => 4,
			'status_saved_text'        => __( 'Quantities saved.', 'tarfandtech-product-combination-table' ),
			'status_saving_text'       => __( 'Saving quantities…', 'tarfandtech-product-combination-table' ),
			'status_cart_text'         => __( 'Adding combinations to cart…', 'tarfandtech-product-combination-table' ),
			'status_cart_error_text'   => __( 'Could not add the selected combinations.', 'tarfandtech-product-combination-table' ),
			'cart_link_text'           => __( 'View cart', 'tarfandtech-product-combination-table' ),
		);
		$saved    = get_option( 'ttpct_settings', array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
	}

	/**
	 * Determine whether the table feature is enabled.
	 *
	 * @return bool
	 */
	private function is_table_enabled() {
		return ! empty( $this->get_settings()['enabled'] );
	}

	/**
	 * Get the configured secondary-attribute separator.
	 *
	 * @return string
	 */
	private function get_separator() {
		$separator = $this->get_settings()['secondary_separator'];
		return '' !== $separator ? $separator : ' - ';
	}

	/**
	 * Retrieve normalized variation data.
	 *
	 * @param int $product_id Product ID.
	 * @return array
	 */
	public function get_product_variations( $product_id ) {
		return $this->product_repository->get_variations( $product_id );
	}

	/**
	 * Build grouped table data.
	 *
	 * @param int    $product_id Product ID.
	 * @param int    $primary_attribute WooCommerce global attribute ID.
	 * @param string $separator         Secondary attribute separator.
	 * @return array
	 */
	public function get_product_table_data( $product_id, $primary_attribute, $separator = ' - ' ) {
		return $this->table_builder->build( $product_id, $primary_attribute, $separator );
	}
}
