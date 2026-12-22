<?php
/**
 * WooCommerce product data access.
 *
 * @package TarfandTech\ProductCombinationTable
 */

namespace TarfandTech\ProductCombinationTable\Products;

defined( 'ABSPATH' ) || exit;

/**
 * Reads variable products and their variations through WooCommerce CRUD APIs.
 */
final class Product_Repository {

	/**
	 * Get a published variable product.
	 *
	 * @param int $product_id Product ID.
	 * @return \WC_Product_Variable|false
	 */
	public function get_variable_product( $product_id ) {
		$product_id = absint( $product_id );

		if ( ! $product_id || ! function_exists( 'wc_get_product' ) ) {
			return false;
		}

		$product = wc_get_product( $product_id );

		if ( ! $product instanceof \WC_Product_Variable || 'publish' !== $product->get_status() ) {
			return false;
		}

		return $product;
	}

	/**
	 * Return all published variations in WooCommerce child order, including rows hidden by catalog stock-visibility settings.
	 *
	 * @param int $product_id Variable product ID.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_variations( $product_id ) {
		$product = $this->get_variable_product( $product_id );

		if ( ! $product ) {
			return array();
		}

		$rows = array();

		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );

			if (
				! $variation instanceof \WC_Product_Variation ||
				(int) $product->get_id() !== (int) $variation->get_parent_id() ||
				'publish' !== $variation->get_status()
			) {
				continue;
			}

			$rows[] = $this->normalize_variation( $variation, $product );
		}

		return $rows;
	}

	/**
	 * Normalize a variation without changing source data.
	 *
	 * @param \WC_Product_Variation $variation Variation.
	 * @param \WC_Product_Variable  $parent_product Parent product.
	 * @return array<string, mixed>
	 */
	private function normalize_variation( $variation, $parent_product ) {
		$raw_price       = $variation->get_price();
		$has_valid_price = '' !== $raw_price && is_numeric( $raw_price ) && (float) $raw_price > 0;
		$is_purchasable  = $variation->is_purchasable();
		$is_in_stock     = $variation->is_in_stock();
		$backorders      = $variation->backorders_allowed();
		$can_order       = $has_valid_price && $is_purchasable && ( $is_in_stock || $backorders );
		$stock_quantity  = $variation->get_stock_quantity();
		$stock_managed   = $variation->managing_stock();
		$image_id        = $variation->get_image_id();

		if ( ! $image_id ) {
			$image_id = $parent_product->get_image_id();
		}

		$image_url     = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : false;
		$display_price = $has_valid_price
			? (float) wc_get_price_to_display( $variation, array( 'price' => (float) $raw_price ) )
			: 0;

		return array(
			'variation_id'     => (int) $variation->get_id(),
			'product_id'       => (int) $parent_product->get_id(),
			'attributes'       => $variation->get_variation_attributes(),
			'sku'              => $variation->get_sku(),
			'price'            => $raw_price,
			'display_price'    => $display_price,
			'has_valid_price'  => $has_valid_price,
			'price_html'       => $has_valid_price ? $variation->get_price_html() : '',
			'is_purchasable'   => $is_purchasable,
			'is_in_stock'      => $is_in_stock,
			'backorders'       => $backorders,
			'can_order'        => $can_order,
			'requires_inquiry' => ! $can_order,
			'stock_status'     => $variation->get_stock_status(),
			'stock_managed'    => $stock_managed,
			'stock_quantity'   => $stock_managed && null !== $stock_quantity ? (int) $stock_quantity : null,
			'image_id'         => (int) $image_id,
			'image_url'        => $image_url ? $image_url : '',
			'variation'        => $variation,
		);
	}
}
