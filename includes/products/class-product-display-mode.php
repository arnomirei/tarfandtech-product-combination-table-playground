<?php
/**
 * Per-product storefront display-mode rules.
 *
 * @package TarfandTech\\ProductCombinationTable
 */

namespace TarfandTech\\ProductCombinationTable\\Products;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves whether a variable product can use the TTPCT storefront table.
 */
final class Product_Display_Mode {

	const META_KEY       = '_ttpct_display_mode';
	const MODE_WOOCOMMERCE = 'woocommerce';
	const MODE_TTPCT       = 'ttpct';

	/**
	 * Get the configured global primary attribute ID.
	 *
	 * @return int
	 */
	public static function get_primary_attribute_id() {
		$settings = get_option( 'ttpct_settings', array() );
		return isset( $settings['primary_attribute_id'] ) ? absint( $settings['primary_attribute_id'] ) : 0;
	}

	/**
	 * Determine whether the product uses the configured primary attribute for variations.
	 *
	 * @param mixed $product Product object.
	 * @return bool
	 */
	public static function supports_table( $product ) {
		if ( ! $product instanceof \\WC_Product_Variable ) {
			return false;
		}

		$primary_attribute_id = self::get_primary_attribute_id();
		if ( ! $primary_attribute_id ) {
			return false;
		}

		foreach ( $product->get_attributes() as $attribute ) {
			if (
				$attribute instanceof \\WC_Product_Attribute &&
				(int) $attribute->get_id() === $primary_attribute_id &&
				$attribute->is_taxonomy() &&
				$attribute->get_variation()
			) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get the effective display mode, safely falling back to WooCommerce.
	 *
	 * @param mixed $product Product object or product ID.
	 * @return string
	 */
	public static function get_mode( $product ) {
		if ( is_numeric( $product ) ) {
			$product = wc_get_product( absint( $product ) );
		}

		if ( ! self::supports_table( $product ) ) {
			return self::MODE_WOOCOMMERCE;
		}

		$mode = (string) $product->get_meta( self::META_KEY, true );
		return self::MODE_TTPCT === $mode ? self::MODE_TTPCT : self::MODE_WOOCOMMERCE;
	}
}
