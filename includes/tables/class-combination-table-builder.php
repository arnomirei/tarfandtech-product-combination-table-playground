<?php
/**
 * Builds grouped table data from WooCommerce variations.
 *
 * @package TarfandTech\ProductCombinationTable
 */

namespace TarfandTech\ProductCombinationTable\Tables;

use TarfandTech\ProductCombinationTable\Products\Product_Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Converts normalized variations into the table's primary-attribute groups.
 *
 * This class only prepares view data. It does not render HTML or mutate products.
 */
final class Combination_Table_Builder {

	/**
	 * Product data repository.
	 *
	 * @var Product_Repository
	 */
	private $product_repository;

	/**
	 * Set up the builder.
	 *
	 * @param Product_Repository $product_repository Product repository.
	 */
	public function __construct( Product_Repository $product_repository ) {
		$this->product_repository = $product_repository;
	}

	/**
	 * Build table data grouped by the selected primary variation attribute.
	 *
	 * The attribute may be supplied as "pa_color" or "attribute_pa_color".
	 * Groups and rows retain WooCommerce's original variation order.
	 *
	 * @param int    $product_id           Variable product ID.
	 * @param string $primary_attribute    Selected attribute taxonomy/name.
	 * @param string $secondary_separator Separator used between secondary attributes.
	 * @return array<string, mixed>
	 */
	public function build( $product_id, $primary_attribute, $secondary_separator = ' - ' ) {
		$attribute_key = $this->normalize_attribute_key( $primary_attribute );

		if ( '' === $attribute_key ) {
			return $this->empty_result();
		}

		$variations = $this->product_repository->get_variations( $product_id );
		$groups     = array();

		foreach ( $variations as $variation ) {
			$attributes = isset( $variation['attributes'] ) && is_array( $variation['attributes'] )
				? $variation['attributes']
				: array();

			// WooCommerce normally prefixes variation keys with "attribute_". Normalize
			// both forms so custom integrations returning unprefixed keys still match.
			$variation_attributes = array();
			foreach ( $attributes as $key => $value ) {
				$decoded_key                             = rawurldecode( (string) $key );
				$normalized_key                          = 0 === strpos( $decoded_key, 'attribute_' )
					? $decoded_key
					: 'attribute_' . $decoded_key;
				$variation_attributes[ $normalized_key ] = $value;
			}

			if ( ! array_key_exists( $attribute_key, $variation_attributes ) ) {
				continue;
			}

			$raw_primary_value = (string) $variation_attributes[ $attribute_key ];
			$group_key         = '' === $raw_primary_value ? '__any__' : $raw_primary_value;

			if ( ! isset( $groups[ $group_key ] ) ) {
				$groups[ $group_key ] = array(
					'key'          => $group_key,
					'value'        => $raw_primary_value,
					'label'        => $this->get_attribute_value_label( $attribute_key, $raw_primary_value ),
					'rows'         => array(),
					'priced_rows'  => array(),
					'inquiry_rows' => array(),
					'row_count'    => 0,
				);
			}

			$row                            = $this->prepare_row( $variation, $attribute_key, $secondary_separator );
			$groups[ $group_key ]['rows'][] = $row;

			if ( ! empty( $variation['requires_inquiry'] ) ) {
				$groups[ $group_key ]['inquiry_rows'][] = $row;
			} else {
				$groups[ $group_key ]['priced_rows'][] = $row;
			}

			++$groups[ $group_key ]['row_count'];
		}

		return array(
			'product_id'        => absint( $product_id ),
			'primary_attribute' => $attribute_key,
			'groups'            => array_values( $groups ),
			'total_rows'        => array_sum( array_column( $groups, 'row_count' ) ),
			'has_groups'        => ! empty( $groups ),
		);
	}

	/**
	 * Prepare a display-ready row without discarding the normalized source data.
	 *
	 * @param array  $variation           Normalized variation.
	 * @param string $primary_attribute  Primary attribute key.
	 * @param string $separator          Secondary attribute separator.
	 * @return array<string, mixed>
	 */
	private function prepare_row( $variation, $primary_attribute, $separator ) {
		$source_attributes = isset( $variation['attributes'] ) && is_array( $variation['attributes'] )
			? $variation['attributes']
			: array();
		$attributes        = array();
		foreach ( $source_attributes as $key => $value ) {
			$decoded_key                   = rawurldecode( (string) $key );
			$normalized_key                = 0 === strpos( $decoded_key, 'attribute_' )
				? $decoded_key
				: 'attribute_' . $decoded_key;
			$attributes[ $normalized_key ] = $value;
		}
		$secondary_values  = array();
		$secondary_details = array();

		foreach ( $attributes as $attribute_key => $value ) {
			if ( $primary_attribute === $attribute_key || '' === (string) $value ) {
				continue;
			}

			$label = $this->get_attribute_label( $attribute_key );
			$value = $this->get_attribute_value_label( $attribute_key, (string) $value );

			$secondary_details[] = array(
				'attribute' => $label,
				'value'     => $value,
			);
			$secondary_values[]  = $value;
		}

		$variation['secondary_attributes'] = $secondary_details;
		$variation['combination_title']    = implode( $separator, $secondary_values );
		$variation['primary_attribute']    = isset( $attributes[ $primary_attribute ] )
			? (string) $attributes[ $primary_attribute ]
			: '';

		return $variation;
	}

	/**
	 * Normalize a WooCommerce variation attribute key.
	 *
	 * @param string $attribute Attribute name or variation attribute key.
	 * @return string
	 */
	private function normalize_attribute_key( $attribute ) {
		// Preserve Unicode taxonomy names (including Persian slugs); taxonomy identifiers are validated at settings save time.
		if ( is_numeric( $attribute ) && absint( $attribute ) > 0 && function_exists( 'wc_get_attribute_taxonomies' ) ) {
			$attribute_id = absint( $attribute );
			foreach ( wc_get_attribute_taxonomies() as $taxonomy_object ) {
				if ( $attribute_id === absint( $taxonomy_object->attribute_id ) ) {
					$attribute = wc_attribute_taxonomy_name( $taxonomy_object->attribute_name );
					break;
				}
			}
		}

		$attribute = trim( sanitize_text_field( (string) $attribute ) );

		if ( '' === $attribute ) {
			return '';
		}

		return 0 === strpos( $attribute, 'attribute_' ) ? $attribute : 'attribute_' . $attribute;
	}

	/**
	 * Get a human-readable attribute label.
	 *
	 * @param string $attribute_key Variation attribute key.
	 * @return string
	 */
	private function get_attribute_label( $attribute_key ) {
		$attribute_name = preg_replace( '/^attribute_/', '', $attribute_key );

		if ( function_exists( 'wc_attribute_label' ) ) {
			return wc_attribute_label( $attribute_name );
		}

		return $attribute_name;
	}

	/**
	 * Resolve a stored attribute value to its visible term name where possible.
	 *
	 * @param string $attribute_key Variation attribute key.
	 * @param string $value          Stored value (usually a term slug).
	 * @return string
	 */
	private function get_attribute_value_label( $attribute_key, $value ) {
		if ( '' === $value ) {
			return __( 'Any value', 'tarfandtech-product-combination-table' );
		}

		$taxonomy = preg_replace( '/^attribute_/', '', $attribute_key );

		if ( taxonomy_exists( $taxonomy ) ) {
			$term = get_term_by( 'slug', $value, $taxonomy );

			if ( $term && ! is_wp_error( $term ) ) {
				return $term->name;
			}
		}

		return $value;
	}

	/**
	 * Return a consistent empty table-data structure.
	 *
	 * @return array<string, mixed>
	 */
	private function empty_result() {
		return array(
			'product_id'        => 0,
			'primary_attribute' => '',
			'groups'            => array(),
			'total_rows'        => 0,
			'has_groups'        => false,
		);
	}
}
