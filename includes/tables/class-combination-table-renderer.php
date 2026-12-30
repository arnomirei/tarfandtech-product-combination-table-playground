<?php
/**
 * Server-side combination table renderer.
 *
 * @package TarfandTech\ProductCombinationTable
 */

namespace TarfandTech\ProductCombinationTable\Tables;

defined( 'ABSPATH' ) || exit;

/**
 * Renders grouped variation data on product pages.
 */
final class Combination_Table_Renderer {

	/**
	 * Render a product's grouped variation table.
	 *
	 * @param array $table_data Prepared table data.
	 * @param array $saved_quantities Quantities stored in the WooCommerce session.
	 * @param array $settings Display settings.
	 * @return void
	 */
	public function render( $table_data, $saved_quantities = array(), $settings = array() ) {
		$settings = wp_parse_args(
			$settings,
			array(
				'table_title'                => __( 'Order combinations', 'tarfandtech-product-combination-table' ),
				'ordered_table_title'        => __( 'Final order', 'tarfandtech-product-combination-table' ),
				'add_button_text'            => __( 'Place final order and add to cart', 'tarfandtech-product-combination-table' ),
				'inquiry_text'               => __( 'Contact us', 'tarfandtech-product-combination-table' ),
				'rows_per_group'             => 10,
				'inquiry_rows_per_group'     => 2,
				'clear_quantities_text'      => __( 'Clear all quantities', 'tarfandtech-product-combination-table' ),
				'clear_confirm_text'         => __( 'Are you sure you want to clear all quantities entered for this product?', 'tarfandtech-product-combination-table' ),
				'advanced_enabled'           => 0,
				'advanced_option_text'       => __( 'Advanced ordering', 'tarfandtech-product-combination-table' ),
				'show_ordered_values_text'   => __( 'Show ordered values', 'tarfandtech-product-combination-table' ),
				'hide_ordered_values_text'   => __( 'Hide ordered values', 'tarfandtech-product-combination-table' ),
				'confirm_values_text'        => __( 'Confirm selected quantities', 'tarfandtech-product-combination-table' ),
				'action_button_height'       => 44,
				'action_button_font_size'    => 15,
				'no_ordered_values_text'     => __( 'No combinations have been selected yet.', 'tarfandtech-product-combination-table' ),
				'search_enabled'             => 1,
				'search_min_rows'            => 10,
				'filters_enabled'            => 1,
				'filter_in_stock'            => 1,
				'filter_out_of_stock'        => 1,
				'filter_inquiry'             => 1,
				'sorting_enabled'            => 1,
				'counter_enabled'            => 1,
				'search_placeholder'         => __( 'Search combinations…', 'tarfandtech-product-combination-table' ),
				'filter_label'               => __( 'Filter', 'tarfandtech-product-combination-table' ),
				'sort_label'                 => __( 'Sort by', 'tarfandtech-product-combination-table' ),
				'show_more_text'             => __( 'Show more', 'tarfandtech-product-combination-table' ),
				'show_less_text'             => __( 'Show less', 'tarfandtech-product-combination-table' ),
				'show_image'                 => 1,
				'show_stock'                 => 1,
				'appearance_mode'            => 'theme',
				'custom_table_color'         => '#dddddd',
				'custom_header_background'   => '#f5f5f5',
				'custom_button_background'   => '#333333',
				'custom_button_text_color'   => '#ffffff',
				'table_header_text_color'    => '#222222',
				'table_row_odd_background'   => '#ffffff',
				'table_row_even_background'  => '#f6f8fa',
				'table_row_hover_background' => '#edf4fa',
				'inquiry_row_background'     => '#fff4e5',
				'inquiry_text_color'         => '#8a4b08',
				'inquiry_action'             => 'none',
				'inquiry_url'                => '',
				'inquiry_phone'              => '',
				'custom_border_radius'       => 4,
				'column_full_number'         => __( 'No.', 'tarfandtech-product-combination-table' ),
				'column_full_combination'    => __( 'Combination', 'tarfandtech-product-combination-table' ),
				'column_full_primary'        => __( 'Primary attribute', 'tarfandtech-product-combination-table' ),
				'column_full_image'          => __( 'Image', 'tarfandtech-product-combination-table' ),
				'column_full_price'          => __( 'Unit price', 'tarfandtech-product-combination-table' ),
				'column_full_stock'          => __( 'Stock quantity', 'tarfandtech-product-combination-table' ),
				'column_full_quantity'       => __( 'Quantity', 'tarfandtech-product-combination-table' ),
				'column_full_total'          => __( 'Line total', 'tarfandtech-product-combination-table' ),
				'column_short_number'        => __( '#', 'tarfandtech-product-combination-table' ),
				'column_short_combination'   => __( 'Item', 'tarfandtech-product-combination-table' ),
				'column_short_primary'       => __( 'Attr.', 'tarfandtech-product-combination-table' ),
				'column_short_image'         => __( 'Img', 'tarfandtech-product-combination-table' ),
				'column_short_price'         => __( 'Price', 'tarfandtech-product-combination-table' ),
				'column_short_stock'         => __( 'Stock', 'tarfandtech-product-combination-table' ),
				'column_short_quantity'      => __( 'Qty', 'tarfandtech-product-combination-table' ),
				'column_short_total'         => __( 'Total', 'tarfandtech-product-combination-table' ),
			)
		);
		if ( empty( $table_data['has_groups'] ) ) {
			return;
		}

		/* translators: %s: minimum quantity allowed for this product variation. */
		$quantity_min_message = __( 'Minimum order quantity is %s.', 'tarfandtech-product-combination-table' );
		/* translators: %s: maximum quantity allowed for this product variation. */
		$quantity_max_message = __( 'Maximum order quantity is %s.', 'tarfandtech-product-combination-table' );
		/* translators: %s: required quantity increment for this product variation. */
		$quantity_step_message = __( 'Quantity must follow increments of %s.', 'tarfandtech-product-combination-table' );
		$add_button_text       = ! empty( $settings['add_button_text'] ) ? $settings['add_button_text'] : __( 'Place final order and add to cart', 'tarfandtech-product-combination-table' );
		$instance_id           = 'ttpct-table-' . absint( $table_data['product_id'] ) . '-' . wp_rand( 1000, 9999 );
		$custom_style          = sprintf( '--ttpct-header-bg:%1$s;--ttpct-header-color:%2$s;--ttpct-row-odd:%3$s;--ttpct-row-even:%4$s;--ttpct-row-hover:%5$s;--ttpct-inquiry-bg:%6$s;--ttpct-inquiry-color:%7$s;--ttpct-action-height:%8$dpx;--ttpct-action-font-size:%9$dpx;', esc_attr( $settings['custom_header_background'] ), esc_attr( $settings['table_header_text_color'] ), esc_attr( $settings['table_row_odd_background'] ), esc_attr( $settings['table_row_even_background'] ), esc_attr( $settings['table_row_hover_background'] ), esc_attr( $settings['inquiry_row_background'] ), esc_attr( $settings['inquiry_text_color'] ), min( 72, max( 32, absint( $settings['action_button_height'] ) ) ), min( 24, max( 12, absint( $settings['action_button_font_size'] ) ) ) );
		if ( 'custom' === $settings['appearance_mode'] ) {
			$custom_style .= sprintf( '--ttpct-border:%1$s;--ttpct-button-bg:%2$s;--ttpct-button-color:%3$s;--ttpct-radius:%4$dpx;', esc_attr( $settings['custom_table_color'] ), esc_attr( $settings['custom_button_background'] ), esc_attr( $settings['custom_button_text_color'] ), absint( $settings['custom_border_radius'] ) );
		}
		?>
		<section class="ttpct" data-ttpct data-product-id="<?php echo esc_attr( $table_data['product_id'] ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'ttpct_order_' . absint( $table_data['product_id'] ) ) ); ?>" data-initial-rows="<?php echo esc_attr( absint( $settings['rows_per_group'] ) ); ?>" data-inquiry-initial-rows="<?php echo esc_attr( absint( $settings['inquiry_rows_per_group'] ) ); ?>" data-clear-confirm="<?php echo esc_attr( $settings['clear_confirm_text'] ); ?>" data-quantity-invalid-message="<?php echo esc_attr__( 'Please enter a valid quantity.', 'tarfandtech-product-combination-table' ); ?>" data-quantity-min-message="<?php echo esc_attr( $quantity_min_message ); ?>" data-quantity-max-message="<?php echo esc_attr( $quantity_max_message ); ?>" data-quantity-step-message="<?php echo esc_attr( $quantity_step_message ); ?>" data-quantity-whole-message="<?php echo esc_attr__( 'Please enter a whole number.', 'tarfandtech-product-combination-table' ); ?>" data-no-ordered-values="<?php echo esc_attr( $settings['no_ordered_values_text'] ); ?>" data-hide-ordered-values="<?php echo esc_attr( $settings['hide_ordered_values_text'] ); ?>" data-ordered-primary-label="<?php esc_attr_e( 'Primary value', 'tarfandtech-product-combination-table' ); ?>" data-ordered-combination-label="<?php esc_attr_e( 'Combination', 'tarfandtech-product-combination-table' ); ?>" data-ordered-price-label="<?php esc_attr_e( 'Unit price', 'tarfandtech-product-combination-table' ); ?>" data-ordered-quantity-label="<?php esc_attr_e( 'Quantity', 'tarfandtech-product-combination-table' ); ?>" data-ordered-total-label="<?php esc_attr_e( 'Line total', 'tarfandtech-product-combination-table' ); ?>" data-ordered-number-label="<?php esc_attr_e( 'No.', 'tarfandtech-product-combination-table' ); ?>" data-ordered-image-label="<?php esc_attr_e( 'Image', 'tarfandtech-product-combination-table' ); ?>" data-ordered-stock-label="<?php esc_attr_e( 'Availability', 'tarfandtech-product-combination-table' ); ?>" data-ordered-remove-label="<?php esc_attr_e( 'Remove', 'tarfandtech-product-combination-table' ); ?>" data-currency-label="<?php echo esc_attr( get_woocommerce_currency_symbol() ); ?>" data-show-primary="<?php echo ! empty( $settings['show_primary_attribute'] ) ? '1' : '0'; ?>" data-show-image="<?php echo ! empty( $settings['show_image'] ) ? '1' : '0'; ?>" data-show-stock="<?php echo ! empty( $settings['show_stock'] ) ? '1' : '0'; ?>" data-ordered-rows-label="<?php esc_attr_e( 'Selected rows', 'tarfandtech-product-combination-table' ); ?>" style="<?php echo esc_attr( $custom_style ); ?>">
			<h2 class="ttpct__heading"><?php echo esc_html( $settings['table_title'] ); ?></h2>


			<div class="ttpct__tabs" role="tablist" aria-label="<?php esc_attr_e( 'Primary attribute values', 'tarfandtech-product-combination-table' ); ?>">
				<?php foreach ( $table_data['groups'] as $index => $group ) : ?>
					<button type="button" class="ttpct__tab<?php echo 0 === $index ? ' is-active' : ''; ?>"
						id="<?php echo esc_attr( $instance_id . '-tab-' . $index ); ?>"
						role="tab" aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>"
						aria-controls="<?php echo esc_attr( $instance_id . '-panel-' . $index ); ?>"
						tabindex="<?php echo 0 === $index ? '0' : '-1'; ?>"><?php echo esc_html( $group['label'] ); ?></button>
				<?php endforeach; ?>
			</div>

			<?php foreach ( $table_data['groups'] as $index => $group ) : ?>
				<div class="ttpct__panel" id="<?php echo esc_attr( $instance_id . '-panel-' . $index ); ?>"
					role="tabpanel" data-primary-value="<?php echo esc_attr( $group['label'] ); ?>" aria-labelledby="<?php echo esc_attr( $instance_id . '-tab-' . $index ); ?>"
					<?php echo 0 === $index ? '' : 'hidden'; ?>>

					<?php $show_table_tools = $group['row_count'] >= max( 1, absint( $settings['search_min_rows'] ) ); ?>
					<div class="ttpct__tools">
						<?php
						if ( $show_table_tools && ! empty( $settings['search_enabled'] ) ) :
							?>
							<input type="search" data-ttpct-search placeholder="<?php echo esc_attr( $settings['search_placeholder'] ); ?>" aria-label="<?php echo esc_attr( $settings['search_placeholder'] ); ?>" /><?php endif; ?>
						<?php
						if ( $show_table_tools && ! empty( $settings['filters_enabled'] ) ) :
							?>
							<label><?php echo esc_html( $settings['filter_label'] ); ?><select data-ttpct-filter><option value="all"><?php esc_html_e( 'All', 'tarfandtech-product-combination-table' ); ?></option>
							<?php
							if ( ! empty( $settings['filter_in_stock'] ) ) :
								?>
	<option value="instock"><?php esc_html_e( 'In stock', 'tarfandtech-product-combination-table' ); ?></option><?php endif; ?>
							<?php
							if ( ! empty( $settings['filter_out_of_stock'] ) ) :
								?>
	<option value="outofstock"><?php esc_html_e( 'Out of stock', 'tarfandtech-product-combination-table' ); ?></option><?php endif; ?>
							<?php
							if ( ! empty( $settings['filter_inquiry'] ) ) :
								?>
	<option value="inquiry"><?php echo esc_html( $settings['inquiry_text'] ); ?></option><?php endif; ?></select></label><?php endif; ?>
						<?php
						if ( $show_table_tools && ! empty( $settings['sorting_enabled'] ) ) :
							?>
							<label><?php echo esc_html( $settings['sort_label'] ); ?><select data-ttpct-sort><option value="default"><?php esc_html_e( 'Default order', 'tarfandtech-product-combination-table' ); ?></option><option value="name"><?php esc_html_e( 'Combination name', 'tarfandtech-product-combination-table' ); ?></option><option value="price-asc"><?php esc_html_e( 'Price: low to high', 'tarfandtech-product-combination-table' ); ?></option><option value="price-desc"><?php esc_html_e( 'Price: high to low', 'tarfandtech-product-combination-table' ); ?></option></select></label><?php endif; ?>
						<?php
						if ( ! empty( $settings['counter_enabled'] ) ) :
							?>
							<span data-ttpct-counter><?php echo esc_html( (string) $group['row_count'] ); ?></span><?php endif; ?>
					</div>
					<?php if ( ! empty( $group['rows'] ) ) : ?>
						<?php $this->render_rows_table( $group['rows'], $saved_quantities, $settings ); ?>
					<?php endif; ?>
					<button type="button" class="ttpct__more" data-ttpct-more data-more="<?php echo esc_attr( $settings['show_more_text'] ); ?>" data-less="<?php echo esc_attr( $settings['show_less_text'] ); ?>" hidden><?php echo esc_html( $settings['show_more_text'] ); ?></button>
					<div class="ttpct__summary" aria-live="polite">
						<span><?php esc_html_e( 'Total quantity', 'tarfandtech-product-combination-table' ); ?>: <strong data-ttpct-total-quantity>0</strong></span>
						<span><?php esc_html_e( 'Order total', 'tarfandtech-product-combination-table' ); ?>: <strong data-ttpct-grand-total><?php echo esc_html( trim( str_replace( get_woocommerce_currency_symbol(), '', wp_strip_all_tags( wc_price( 0 ) ) ) ) ); ?></strong></span>
					</div>
					<button type="button" class="button ttpct__confirm-values" data-ttpct-confirm disabled aria-disabled="true"><?php echo esc_html( $settings['confirm_values_text'] ); ?></button>
				</div>
			<?php endforeach; ?>

			<?php if ( ! empty( $settings['advanced_enabled'] ) ) : ?>
				<div class="ttpct__advanced-controls">
					<label><input type="checkbox" data-ttpct-advanced-toggle /> <?php echo esc_html( $settings['advanced_option_text'] ); ?></label>
					<button type="button" data-ttpct-show-ordered data-show-text="<?php echo esc_attr( $settings['show_ordered_values_text'] ); ?>" data-hide-text="<?php echo esc_attr( $settings['hide_ordered_values_text'] ); ?>" hidden><?php echo esc_html( $settings['show_ordered_values_text'] ); ?></button>
				</div>
				<div class="ttpct__ordered-view" data-ttpct-ordered-view hidden aria-live="polite">
					<h3 class="ttpct__ordered-title"><?php echo esc_html( $settings['ordered_table_title'] ); ?></h3>
					<div data-ttpct-ordered-content></div>
					<div class="ttpct__summary">
						<span><?php esc_html_e( 'Selected rows', 'tarfandtech-product-combination-table' ); ?>: <strong data-ttpct-all-rows>0</strong></span>
						<span><?php esc_html_e( 'Complete order quantity', 'tarfandtech-product-combination-table' ); ?>: <strong data-ttpct-all-quantity>0</strong></span>
						<span><?php esc_html_e( 'Complete order total', 'tarfandtech-product-combination-table' ); ?>: <strong data-ttpct-all-total><?php echo esc_html( trim( str_replace( get_woocommerce_currency_symbol(), '', wp_strip_all_tags( wc_price( 0 ) ) ) ) ); ?></strong></span>
					</div>
				</div>
			<?php endif; ?>

			<div class="ttpct__final-order ttpct__final-order--standalone">
				<button type="button" class="button alt ttpct__add-to-cart" data-ttpct-add-to-cart disabled><?php echo esc_html( $add_button_text ); ?></button>
			</div>

			<div class="ttpct__actions">
				<button type="button" class="button ttpct__clear-quantities" data-ttpct-clear disabled aria-disabled="true"><?php echo esc_html( $settings['clear_quantities_text'] ); ?></button>
				<span class="ttpct__status" data-ttpct-status role="status" aria-live="polite"></span>
			</div>
		</section>
		<?php
	}

	/**
	 * Render full and compact versions of a table column heading.
	 *
	 * @param string $full Full heading.
	 * @param string $short Compact heading for narrow screens.
	 * @return void
	 */
	private function render_column_heading( $full, $short ) {
		echo '<span class="ttpct__heading-full">' . esc_html( $full ) . '</span>';
		echo '<span class="ttpct__heading-short">' . esc_html( $short ) . '</span>';
	}

	/**
	 * Render a table of variation rows.
	 *
	 * @param array $rows Variation rows.
	 * @param array $saved_quantities Session quantities.
	 * @param array $settings  Display settings.
	 * @return void
	 */
	private function render_rows_table( $rows, $saved_quantities, $settings = array() ) {
		?>
		<?php
		$column_weights = array(
			'number'      => 6,
			'combination' => 22,
			'primary'     => 12,
			'image'       => 9,
			'price'       => 14,
			'stock'       => 11,
			'quantity'    => 10,
			'total'       => 16,
		);
		$active_columns = array( 'number', 'combination' );
		if ( ! empty( $settings['show_primary_attribute'] ) ) {
			$active_columns[] = 'primary';
		}
		if ( ! empty( $settings['show_image'] ) ) {
			$active_columns[] = 'image';
		}
		$active_columns[] = 'price';
		if ( ! empty( $settings['show_stock'] ) ) {
			$active_columns[] = 'stock';
		}
		$active_columns[] = 'quantity';
		$active_columns[] = 'total';
		$active_weight    = 0;
		foreach ( $active_columns as $column_key ) {
			$active_weight += $column_weights[ $column_key ];
		}
		?>
		<div class="ttpct__table-wrap" data-row-group="all">
			<table class="shop_table ttpct__table">
				<colgroup>
					<?php foreach ( $active_columns as $column_key ) : ?>
						<col style="width:<?php echo esc_attr( number_format( 100 * $column_weights[ $column_key ] / $active_weight, 4, '.', '' ) ); ?>%" />
					<?php endforeach; ?>
				</colgroup>
				<thead><tr>
					<th><?php $this->render_column_heading( $settings['column_full_number'], $settings['column_short_number'] ); ?></th>
					<th><?php $this->render_column_heading( $settings['column_full_combination'], $settings['column_short_combination'] ); ?></th>
					<?php if ( ! empty( $settings['show_primary_attribute'] ) ) : ?>
						<th><?php $this->render_column_heading( $settings['column_full_primary'], $settings['column_short_primary'] ); ?></th><?php endif; ?>
					<?php if ( ! empty( $settings['show_image'] ) ) : ?>
						<th><?php $this->render_column_heading( $settings['column_full_image'], $settings['column_short_image'] ); ?></th><?php endif; ?>
					<th><?php $this->render_column_heading( sprintf( '%1$s (%2$s)', $settings['column_full_price'], get_woocommerce_currency_symbol() ), $settings['column_short_price'] ); ?></th>
					<?php if ( ! empty( $settings['show_stock'] ) ) : ?>
						<th><?php $this->render_column_heading( $settings['column_full_stock'], $settings['column_short_stock'] ); ?></th><?php endif; ?>
					<th><?php $this->render_column_heading( $settings['column_full_quantity'], $settings['column_short_quantity'] ); ?></th>
					<th><?php $this->render_column_heading( sprintf( '%1$s (%2$s)', $settings['column_full_total'], get_woocommerce_currency_symbol() ), $settings['column_short_total'] ); ?></th>
				</tr></thead>
				<tbody>
					<?php foreach ( $rows as $index => $row ) : ?>
						<?php $this->render_row( $row, $index + 1, $saved_quantities, $settings ); ?>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render one variation row.
	 *
	 * @param array $row Variation row.
	 * @param int   $number Row number.
	 * @param array $saved_quantities Session quantities.
	 * @param array $settings Display settings.
	 * @return void
	 */
	private function render_row( $row, $number, $saved_quantities, $settings = array() ) {
		$stock_label = __( 'Out of stock', 'tarfandtech-product-combination-table' );
		if ( ! empty( $row['stock_managed'] ) && null !== $row['stock_quantity'] ) {
			$stock_label = (string) max( 0, (int) $row['stock_quantity'] );
			if ( (int) $row['stock_quantity'] <= 0 && ! empty( $row['backorders'] ) ) {
				$stock_label .= ' (' . __( 'Backorders allowed', 'tarfandtech-product-combination-table' ) . ')';
			}
		} elseif ( ! empty( $row['is_in_stock'] ) ) {
			$stock_label = __( 'In stock', 'tarfandtech-product-combination-table' );
		} elseif ( ! empty( $row['backorders'] ) ) {
			$stock_label = __( 'Backorders allowed', 'tarfandtech-product-combination-table' );
		}

		$can_order  = ! empty( $row['can_order'] );
		$image_url  = ! empty( $row['image_url'] ) ? $row['image_url'] : wc_placeholder_img_src( 'woocommerce_thumbnail' );
		$quantity   = isset( $saved_quantities[ $row['variation_id'] ] ) ? absint( $saved_quantities[ $row['variation_id'] ] ) : 0;
		$is_inquiry = ! empty( $row['requires_inquiry'] );
		$kind       = $is_inquiry ? 'inquiry' : ( empty( $row['is_in_stock'] ) && empty( $row['backorders'] ) ? 'outofstock' : 'instock' );
		?>
		<tr class="<?php echo $is_inquiry ? 'ttpct__row--inquiry' : ''; ?>" data-ttpct-row data-order="<?php echo esc_attr( $number ); ?>" data-kind="<?php echo esc_attr( $kind ); ?>" data-name="<?php echo esc_attr( $row['combination_title'] ); ?>" data-product-id="<?php echo esc_attr( $row['product_id'] ); ?>" data-variation-id="<?php echo esc_attr( $row['variation_id'] ); ?>" data-image-url="<?php echo esc_url( $image_url ); ?>" data-price="<?php echo esc_attr( $can_order ? (string) $row['display_price'] : '0' ); ?>" data-min-purchase="<?php echo esc_attr( isset( $row['min_purchase_quantity'] ) ? $row['min_purchase_quantity'] : 1 ); ?>" data-max-purchase="<?php echo esc_attr( isset( $row['max_purchase_quantity'] ) ? $row['max_purchase_quantity'] : -1 ); ?>" data-quantity-step="<?php echo esc_attr( isset( $row['quantity_step'] ) ? $row['quantity_step'] : 1 ); ?>">
			<td class="ttpct__number-cell"><?php echo esc_html( (string) $number ); ?></td>
			<td><?php echo esc_html( $row['combination_title'] ? $row['combination_title'] : '—' ); ?></td>
			<?php
			if ( ! empty( $settings['show_primary_attribute'] ) ) :
				?>
				<td><?php echo esc_html( isset( $row['primary_attribute'] ) ? $row['primary_attribute'] : '' ); ?></td><?php endif; ?>
			<?php
			if ( ! empty( $settings['show_image'] ) ) :
				?>
				<td><img class="ttpct__image" src="<?php echo esc_url( $image_url ); ?>" alt="" loading="lazy" /></td><?php endif; ?>
			<td>
			<?php
			if ( $is_inquiry ) {
				$action = isset( $settings['inquiry_action'] ) ? $settings['inquiry_action'] : 'none';
				if ( 'page' === $action && ! empty( $settings['inquiry_url'] ) ) {
					echo '<a class="ttpct__inquiry-link" href="' . esc_url( $settings['inquiry_url'] ) . '">' . esc_html( $settings['inquiry_text'] ) . '</a>';
				} elseif ( 'phone' === $action && ! empty( $settings['inquiry_phone'] ) ) {
					$phone = preg_replace( '/[^0-9+*#,;]/', '', (string) $settings['inquiry_phone'] );
					echo '<a class="ttpct__inquiry-link" href="' . esc_url( 'tel:' . $phone, array( 'tel' ) ) . '">' . esc_html( $settings['inquiry_text'] ) . '</a>';
				} else {
					echo '<span class="ttpct__inquiry-label">' . esc_html( $settings['inquiry_text'] ) . '</span>';
				}
			} else {
				$price_text = wp_strip_all_tags( $row['price_html'] );
				$price_text = trim( str_replace( get_woocommerce_currency_symbol(), '', $price_text ) );
				echo esc_html( $price_text ); }
			?>
			</td>
			<?php
			if ( ! empty( $settings['show_stock'] ) ) :
				?>
				<td><?php echo esc_html( $stock_label ); ?></td><?php endif; ?>
			<td>
				<?php if ( $can_order ) : ?>
					<label class="screen-reader-text" for="ttpct-qty-<?php echo esc_attr( $row['variation_id'] ); ?>"><?php esc_html_e( 'Quantity', 'tarfandtech-product-combination-table' ); ?></label>
					<input id="ttpct-qty-<?php echo esc_attr( $row['variation_id'] ); ?>" class="ttpct__quantity" data-ttpct-quantity type="number" inputmode="numeric" min="0" <?php echo isset( $row['max_purchase_quantity'] ) && (float) $row['max_purchase_quantity'] > 0 ? 'max="' . esc_attr( $row['max_purchase_quantity'] ) . '"' : ''; ?> step="<?php echo esc_attr( isset( $row['quantity_step'] ) ? $row['quantity_step'] : 1 ); ?>" data-min-purchase="<?php echo esc_attr( isset( $row['min_purchase_quantity'] ) ? $row['min_purchase_quantity'] : 1 ); ?>" data-max-purchase="<?php echo esc_attr( isset( $row['max_purchase_quantity'] ) ? $row['max_purchase_quantity'] : -1 ); ?>" data-quantity-step="<?php echo esc_attr( isset( $row['quantity_step'] ) ? $row['quantity_step'] : 1 ); ?>" value="<?php echo esc_attr( $quantity ); ?>" aria-describedby="ttpct-qty-error-<?php echo esc_attr( $row['variation_id'] ); ?>" /><span id="ttpct-qty-error-<?php echo esc_attr( $row['variation_id'] ); ?>" class="ttpct__quantity-error" data-ttpct-quantity-error hidden></span>
				<?php else : ?>
					<span aria-label="<?php esc_attr_e( 'Not available for ordering', 'tarfandtech-product-combination-table' ); ?>">—</span>
				<?php endif; ?>
			</td>
			<td><span data-ttpct-line-total><?php echo esc_html( trim( str_replace( get_woocommerce_currency_symbol(), '', wp_strip_all_tags( wc_price( 0 ) ) ) ) ); ?></span></td>
		</tr>
		<?php
	}
}
