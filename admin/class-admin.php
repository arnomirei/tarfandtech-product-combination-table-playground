<?php
/**
 * Administration settings and tabbed configuration.
 *
 * @package TarfandTech\ProductCombinationTable
 */

namespace TarfandTech\ProductCombinationTable\Admin;

use TarfandTech\ProductCombinationTable\Products\Product_Display_Mode;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and renders the plugin settings.
 */
final class Admin {
	const OPTION      = 'ttpct_settings';
	const TEXT_DOMAIN = 'tarfandtech-product-combination-table';

	/**
	 * Default values for every setting, including all editable text.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'                    => 1,
			'primary_attribute_id'       => 0,
			'table_title'                => __( 'Order combinations', 'tarfandtech-product-combination-table' ),
			'ordered_table_title'        => __( 'Final order', 'tarfandtech-product-combination-table' ),
			'add_button_text'            => __( 'Place final order and add to cart', 'tarfandtech-product-combination-table' ),
			'inquiry_text'               => __( 'Contact us', 'tarfandtech-product-combination-table' ),
			'secondary_separator'        => ' - ',
			'automatic_display'          => 1,
			'shortcode_enabled'          => 1,
			'show_image'                 => 1,
			'show_stock'                 => 1,
			'show_primary_attribute'     => 1,
			'rows_per_group'             => 10,
			'inquiry_rows_per_group'     => 2,
			'advanced_enabled'           => 1,
			'advanced_option_text'       => __( 'Advanced ordering', 'tarfandtech-product-combination-table' ),
			'show_ordered_values_text'   => __( 'Show ordered values', 'tarfandtech-product-combination-table' ),
			'hide_ordered_values_text'   => __( 'Hide ordered values', 'tarfandtech-product-combination-table' ),
			'confirm_values_text'        => __( 'Confirm selected quantities', 'tarfandtech-product-combination-table' ),
			'action_button_height'       => 44,
			'action_button_font_size'    => 15,
			'no_ordered_values_text'     => __( 'No combinations have been selected yet.', 'tarfandtech-product-combination-table' ),
			'clear_quantities_text'      => __( 'Clear all quantities', 'tarfandtech-product-combination-table' ),
			'clear_confirm_text'         => __( 'Are you sure you want to clear all quantities entered for this product?', 'tarfandtech-product-combination-table' ),
			'search_enabled'             => 1,
			'search_min_rows'            => 10,
			'filters_enabled'            => 1,
			'filter_in_stock'            => 1,
			'filter_out_of_stock'        => 1,
			'filter_inquiry'             => 1,
			'sorting_enabled'            => 1,
			'counter_enabled'            => 1,
			'show_more_text'             => __( 'Show more', 'tarfandtech-product-combination-table' ),
			'show_less_text'             => __( 'Show less', 'tarfandtech-product-combination-table' ),
			'search_placeholder'         => __( 'Search combinations…', 'tarfandtech-product-combination-table' ),
			'filter_label'               => __( 'Filter', 'tarfandtech-product-combination-table' ),
			'sort_label'                 => __( 'Sort by', 'tarfandtech-product-combination-table' ),
			'status_saved_text'          => __( 'Quantities saved.', 'tarfandtech-product-combination-table' ),
			'status_saving_text'         => __( 'Saving quantities…', 'tarfandtech-product-combination-table' ),
			'status_cart_text'           => __( 'Adding combinations to cart…', 'tarfandtech-product-combination-table' ),
			'status_cart_error_text'     => __( 'Could not add the selected combinations.', 'tarfandtech-product-combination-table' ),
			'cart_link_text'             => __( 'View cart', 'tarfandtech-product-combination-table' ),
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
		);
	}

	/**
	 * Register administration hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'initialize_default_settings' ), 5 );
		add_action( 'admin_init', array( $this, 'register_settings' ), 10 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_color_picker' ) );
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_product_data_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_product_data_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_product_display_mode' ) );
	}

	/**
	 * Store localized defaults once on a fresh installation.
	 * Existing settings are never rewritten when the site language changes.
	 *
	 * @return void
	 */
	public function initialize_default_settings() {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defaults() );
		}
	}


	/**
	 * Load the WordPress color picker on this plugin's settings screen only.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_color_picker( $hook_suffix ) {
		if ( false === strpos( $hook_suffix, 'ttpct-settings' ) ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', "jQuery(function($){ $('.ttpct-color-field').wpColorPicker(); });" );
	}

	/**
	 * Register the plugin settings menu.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_submenu_page( 'woocommerce', __( 'Product Combination Table', 'tarfandtech-product-combination-table' ), __( 'Combination Table', 'tarfandtech-product-combination-table' ), 'manage_options', 'ttpct-settings', array( $this, 'render_settings_page' ) );
	}

	/**
	 * Register the plugin settings option.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting( 'ttpct_settings_group', self::OPTION, array( $this, 'sanitize_settings' ) );
	}

	/**
	 * Sanitize settings and validate the selected WooCommerce attribute ID.
	 *
	 * @param mixed $input Submitted settings.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$input            = is_array( $input ) ? $input : array();
		$out              = self::defaults();
		$valid_attributes = array();
		if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
			foreach ( wc_get_attribute_taxonomies() as $attribute ) {
				$valid_attributes[ absint( $attribute->attribute_id ) ] = wc_attribute_taxonomy_name( $attribute->attribute_name );
			}
		}
		$submitted_id                = isset( $input['primary_attribute_id'] ) ? absint( $input['primary_attribute_id'] ) : 0;
		$out['primary_attribute_id'] = isset( $valid_attributes[ $submitted_id ] ) ? $submitted_id : 0;

		$boolean_keys = array( 'enabled', 'automatic_display', 'shortcode_enabled', 'show_image', 'show_stock', 'show_primary_attribute', 'advanced_enabled', 'search_enabled', 'filters_enabled', 'filter_in_stock', 'filter_out_of_stock', 'filter_inquiry', 'sorting_enabled', 'counter_enabled' );
		foreach ( $boolean_keys as $key ) {
			$out[ $key ] = ! empty( $input[ $key ] ) ? 1 : 0;
		}
		$text_keys = array( 'table_title', 'ordered_table_title', 'add_button_text', 'inquiry_text', 'advanced_option_text', 'show_ordered_values_text', 'hide_ordered_values_text', 'confirm_values_text', 'no_ordered_values_text', 'clear_quantities_text', 'clear_confirm_text', 'show_more_text', 'show_less_text', 'search_placeholder', 'filter_label', 'sort_label', 'status_saved_text', 'status_saving_text', 'status_cart_text', 'status_cart_error_text', 'cart_link_text', 'column_full_number', 'column_full_combination', 'column_full_primary', 'column_full_image', 'column_full_price', 'column_full_stock', 'column_full_quantity', 'column_full_total', 'column_short_number', 'column_short_combination', 'column_short_primary', 'column_short_image', 'column_short_price', 'column_short_stock', 'column_short_quantity', 'column_short_total' );
		foreach ( $text_keys as $key ) {
			$value       = isset( $input[ $key ] ) ? sanitize_text_field( wp_unslash( $input[ $key ] ) ) : '';
			$out[ $key ] = '' !== $value ? $value : self::defaults()[ $key ];
		}
		$separator                      = isset( $input['secondary_separator'] ) ? sanitize_text_field( wp_unslash( $input['secondary_separator'] ) ) : '';
		$out['secondary_separator']     = '' !== $separator ? $separator : self::defaults()['secondary_separator'];
		$out['action_button_height']    = isset( $input['action_button_height'] ) ? min( 72, max( 32, absint( $input['action_button_height'] ) ) ) : self::defaults()['action_button_height'];
		$out['action_button_font_size'] = isset( $input['action_button_font_size'] ) ? min( 24, max( 12, absint( $input['action_button_font_size'] ) ) ) : self::defaults()['action_button_font_size'];
		$out['rows_per_group']          = isset( $input['rows_per_group'] ) ? min( 100, max( 1, absint( $input['rows_per_group'] ) ) ) : 10;
		$out['inquiry_rows_per_group']  = isset( $input['inquiry_rows_per_group'] ) ? min( 100, max( 0, absint( $input['inquiry_rows_per_group'] ) ) ) : 2;
		$out['search_min_rows']         = isset( $input['search_min_rows'] ) ? min( 100, max( 1, absint( $input['search_min_rows'] ) ) ) : 10;
		$out['appearance_mode']         = isset( $input['appearance_mode'] ) && 'custom' === $input['appearance_mode'] ? 'custom' : 'theme';
		foreach ( array( 'custom_table_color', 'custom_header_background', 'custom_button_background', 'custom_button_text_color', 'table_header_text_color', 'table_row_odd_background', 'table_row_even_background', 'table_row_hover_background', 'inquiry_row_background', 'inquiry_text_color' ) as $key ) {
			$out[ $key ] = isset( $input[ $key ] ) ? sanitize_hex_color( $input[ $key ] ) : self::defaults()[ $key ];
			if ( ! $out[ $key ] ) {
				$out[ $key ] = self::defaults()[ $key ];
			}
		}
		$out['inquiry_action']       = isset( $input['inquiry_action'] ) && in_array( $input['inquiry_action'], array( 'none', 'page', 'phone' ), true ) ? $input['inquiry_action'] : 'none';
		$out['inquiry_url']          = isset( $input['inquiry_url'] ) ? esc_url_raw( wp_unslash( $input['inquiry_url'] ) ) : '';
		$out['inquiry_phone']        = isset( $input['inquiry_phone'] ) ? sanitize_text_field( wp_unslash( $input['inquiry_phone'] ) ) : '';
		$out['custom_border_radius'] = isset( $input['custom_border_radius'] ) ? min( 24, absint( $input['custom_border_radius'] ) ) : 4;
		return $out;
	}

	/**
	 * Get merged settings and defaults.
	 *
	 * @return array
	 */
	private function settings() {
		return wp_parse_args( get_option( self::OPTION, array() ), self::defaults() );
	}

	/**
	 * Render one settings field row.
	 *
	 * @param string $key Field key.
	 * @param string $label Field label.
	 * @param string $type Field type.
	 * @param string $description Optional field description.
	 * @return void
	 */
	private function field( $key, $label, $type = 'text', $description = '' ) {
		$s     = $this->settings();
		$value = isset( $s[ $key ] ) ? $s[ $key ] : '';
		$name  = self::OPTION . '[' . $key . ']';
		echo '<tr data-ttpct-field-row="' . esc_attr( $key ) . '"><th scope="row"><label for="ttpct-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'checkbox' === $type ) {
			echo '<input type="checkbox" id="ttpct-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( 1, (int) $value, false ) . ' />';
		} elseif ( 'attribute_id' === $type ) {
			echo '<select id="ttpct-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '"><option value="0">' . esc_html__( '— Select an attribute —', 'tarfandtech-product-combination-table' ) . '</option>';
			if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
				foreach ( wc_get_attribute_taxonomies() as $attribute ) {
					echo '<option value="' . esc_attr( $attribute->attribute_id ) . '" ' . selected( (int) $value, (int) $attribute->attribute_id, false ) . '>' . esc_html( $attribute->attribute_label ) . '</option>';
				}
			}
			echo '</select>';
		} elseif ( 'number' === $type ) {
			echo '<input type="number" min="1" max="100" class="small-text" id="ttpct-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" />';
		} elseif ( 'number_zero' === $type ) {
			echo '<input type="number" min="0" max="100" class="small-text" id="ttpct-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" />';
		} elseif ( 'button_height' === $type ) {
			echo '<input type="number" min="32" max="72" step="1" class="small-text" id="ttpct-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" />';
		} elseif ( 'button_font_size' === $type ) {
			echo '<input type="number" min="12" max="24" step="1" class="small-text" id="ttpct-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" />';
		} elseif ( 'color' === $type ) {
			echo '<input type="text" class="ttpct-color-field" id="ttpct-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" data-default-color="' . esc_attr( self::defaults()[ $key ] ) . '" />';
		} elseif ( 'select_inquiry_action' === $type ) {
			echo '<select id="ttpct-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">';
			$options = array(
				'none'  => __( 'Text only (no link)', 'tarfandtech-product-combination-table' ),
				'page'  => __( 'Open a page', 'tarfandtech-product-combination-table' ),
				'phone' => __( 'Call a phone number', 'tarfandtech-product-combination-table' ),
			);
			foreach ( $options as $option => $label ) {
				echo '<option value="' . esc_attr( $option ) . '" ' . selected( $value, $option, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'select_appearance' === $type ) {
			echo '<select id="ttpct-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '"><option value="theme" ' . selected( $value, 'theme', false ) . '>' . esc_html__( 'Match active theme', 'tarfandtech-product-combination-table' ) . '</option><option value="custom" ' . selected( $value, 'custom', false ) . '>' . esc_html__( 'Custom appearance', 'tarfandtech-product-combination-table' ) . '</option></select>';
		} else {
			echo '<input type="text" class="regular-text" id="ttpct-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" />';
		}
		if ( $description ) {
			echo '<p class="description">' . esc_html( $description ) . '</p>'; }
		echo '</td></tr>';
	}


	/**
	 * Render editable column headings in a table-free three-column layout.
	 *
	 * @return void
	 */
	private function render_heading_settings() {
		$columns  = array(
			'number'      => __( 'Row number', 'tarfandtech-product-combination-table' ),
			'combination' => __( 'Combination', 'tarfandtech-product-combination-table' ),
			'primary'     => __( 'Primary attribute', 'tarfandtech-product-combination-table' ),
			'image'       => __( 'Image', 'tarfandtech-product-combination-table' ),
			'price'       => __( 'Unit price', 'tarfandtech-product-combination-table' ),
			'stock'       => __( 'Stock', 'tarfandtech-product-combination-table' ),
			'quantity'    => __( 'Quantity', 'tarfandtech-product-combination-table' ),
			'total'       => __( 'Line total', 'tarfandtech-product-combination-table' ),
		);
		$settings = $this->settings();
		?>
		<div class="ttpct-heading-grid" style="max-width:750px;">
			<div class="ttpct-heading-grid__header" style="display:grid;grid-template-columns:minmax(0,0.25fr) minmax(0,0.5fr) minmax(0,0.25fr);gap:16px;padding:12px 14px;background:#f0f0f1;font-weight:600;text-align:center;">
				<span><?php esc_html_e( 'Header title', 'tarfandtech-product-combination-table' ); ?></span>
				<span><?php esc_html_e( 'Full title', 'tarfandtech-product-combination-table' ); ?></span>
				<span><?php esc_html_e( 'Short title', 'tarfandtech-product-combination-table' ); ?></span>
			</div>
			<?php foreach ( $columns as $key => $label ) : ?>
				<div class="ttpct-heading-grid__row" style="display:grid;grid-template-columns:minmax(0,0.25fr) minmax(0,0.5fr) minmax(0,0.25fr);gap:16px;align-items:center;padding:12px 14px;border-bottom:1px solid #dcdcde;">
					<strong><?php echo esc_html( $label ); ?></strong>
					<?php /* translators: %s: the column heading label. */ ?>
					<label class="screen-reader-text" for="ttpct-column-full-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( sprintf( __( 'Full title for %s', 'tarfandtech-product-combination-table' ), $label ) ); ?></label>
					<input class="regular-text" type="text" id="ttpct-column-full-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPTION . '[column_full_' . $key . ']' ); ?>" value="<?php echo esc_attr( $settings[ 'column_full_' . $key ] ); ?>" />
					<?php /* translators: %s: the column heading label. */ ?>
					<label class="screen-reader-text" for="ttpct-column-short-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( sprintf( __( 'Short title for %s', 'tarfandtech-product-combination-table' ), $label ) ); ?></label>
					<input class="regular-text" type="text" id="ttpct-column-short-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPTION . '[column_short_' . $key . ']' ); ?>" value="<?php echo esc_attr( $settings[ 'column_short_' . $key ] ); ?>" />
				</div>
			<?php endforeach; ?>
		</div>
		<style>
			.ttpct-heading-grid__row input { width:100%;max-width:100%;min-width:0;box-sizing:border-box; }
			@media (max-width: 782px) {
				.ttpct-heading-grid__header,
				.ttpct-heading-grid__row { grid-template-columns: minmax(0,1fr) !important; }
				.ttpct-heading-grid__header span:not(:first-child) { display:none; }
				.ttpct-heading-grid__row input { width:100%;max-width:none; }
			}
		</style>
		<?php
	}

	/**
	 * Build the URL for a settings tab.
	 *
	 * @param string $tab Tab key.
	 * @return string
	 */
	private function tab_url( $tab ) {
		return add_query_arg(
			array(
				'page' => 'ttpct-settings',
				'tab'  => $tab,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Render the tabbed settings screen.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tabs   = array(
			'general'    => __( 'General', 'tarfandtech-product-combination-table' ),
			'advanced'   => __( 'Advanced ordering', 'tarfandtech-product-combination-table' ),
			'headings'   => __( 'Column headings', 'tarfandtech-product-combination-table' ),
			'display'    => __( 'Display & behavior', 'tarfandtech-product-combination-table' ),
			'appearance' => __( 'Appearance', 'tarfandtech-product-combination-table' ),
			'help'       => __( 'Help & information', 'tarfandtech-product-combination-table' ),
		);
		$active = 'general';
		?>
		<div class="wrap ttpct-admin">
			<h1><?php esc_html_e( 'TarfandTech Product Combination Table', 'tarfandtech-product-combination-table' ); ?></h1>
			<form action="options.php" method="post">
				<?php settings_fields( 'ttpct_settings_group' ); ?>
				<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Settings sections', 'tarfandtech-product-combination-table' ); ?>" role="tablist">
					<?php foreach ( $tabs as $key => $label ) : ?>
						<button type="button" class="nav-tab<?php echo $active === $key ? ' nav-tab-active' : ''; ?>" id="ttpct-tab-<?php echo esc_attr( $key ); ?>" role="tab" aria-controls="ttpct-panel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $active === $key ? 'true' : 'false'; ?>" tabindex="<?php echo $active === $key ? '0' : '-1'; ?>" data-ttpct-admin-tab="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php endforeach; ?>
				</nav>
				<?php foreach ( $tabs as $key => $label ) : ?>
					<section id="ttpct-panel-<?php echo esc_attr( $key ); ?>" class="ttpct-admin-panel" role="tabpanel" aria-labelledby="ttpct-tab-<?php echo esc_attr( $key ); ?>" data-ttpct-admin-panel="<?php echo esc_attr( $key ); ?>" <?php echo $active === $key ? '' : 'hidden'; ?>>
						<?php if ( 'headings' === $key ) : ?>
							<?php $this->render_heading_settings(); ?>
						<?php elseif ( 'help' !== $key ) : ?>
							<table class="form-table"><tbody>
							<?php
							switch ( $key ) {
								case 'advanced':
									$this->field( 'advanced_enabled', __( 'Enable advanced ordering system', 'tarfandtech-product-combination-table' ), 'checkbox' );
									$this->field( 'advanced_option_text', __( 'Customer-facing advanced ordering label', 'tarfandtech-product-combination-table' ) );
									$this->field( 'show_ordered_values_text', __( 'Show ordered values label', 'tarfandtech-product-combination-table' ) );
									$this->field( 'hide_ordered_values_text', __( 'Hide ordered values label', 'tarfandtech-product-combination-table' ) );
									$this->field( 'ordered_table_title', __( 'Final order section title', 'tarfandtech-product-combination-table' ) );
									$this->field( 'add_button_text', __( 'Final order button text', 'tarfandtech-product-combination-table' ) );
									$this->field( 'confirm_values_text', __( 'Confirm selected quantities button text', 'tarfandtech-product-combination-table' ) );
									$this->field( 'action_button_height', __( 'Action button height (px)', 'tarfandtech-product-combination-table' ), 'button_height' );
									$this->field( 'action_button_font_size', __( 'Action button font size (px)', 'tarfandtech-product-combination-table' ), 'button_font_size' );
									$this->field( 'no_ordered_values_text', __( 'Empty advanced-order message', 'tarfandtech-product-combination-table' ) );
									$this->field( 'clear_quantities_text', __( 'Clear quantities button text', 'tarfandtech-product-combination-table' ) );
									$this->field( 'clear_confirm_text', __( 'Clear quantities confirmation', 'tarfandtech-product-combination-table' ) );
									break;
								case 'display':
									$this->field( 'automatic_display', __( 'Automatically display on product pages', 'tarfandtech-product-combination-table' ), 'checkbox' );
									$this->field( 'shortcode_enabled', __( 'Enable shortcode', 'tarfandtech-product-combination-table' ), 'checkbox', '[ttpct_table] and [ttpct_table product_id="98"]' );
									$this->field( 'show_image', __( 'Show variation image', 'tarfandtech-product-combination-table' ), 'checkbox' );
									$this->field( 'show_stock', __( 'Show stock quantity column', 'tarfandtech-product-combination-table' ), 'checkbox', __( 'Shows the current WooCommerce stock quantity for stock-managed variations; otherwise shows stock status.', 'tarfandtech-product-combination-table' ) );
									$this->field( 'show_primary_attribute', __( 'Show primary attribute column', 'tarfandtech-product-combination-table' ), 'checkbox' );
									$this->field( 'rows_per_group', __( 'Initial rows per group', 'tarfandtech-product-combination-table' ), 'number' );
									$this->field( 'inquiry_rows_per_group', __( 'Initial inquiry rows per group (0 to disable)', 'tarfandtech-product-combination-table' ), 'number_zero' );
									$this->field( 'search_enabled', __( 'Enable table search', 'tarfandtech-product-combination-table' ), 'checkbox' );
									$this->field( 'search_min_rows', __( 'Minimum rows before search, filters and sorting are shown', 'tarfandtech-product-combination-table' ), 'number' );
									$this->field( 'filters_enabled', __( 'Enable filters', 'tarfandtech-product-combination-table' ), 'checkbox' );
									$this->field( 'filter_in_stock', __( 'Allow in-stock filter', 'tarfandtech-product-combination-table' ), 'checkbox' );
									$this->field( 'filter_out_of_stock', __( 'Allow out-of-stock filter', 'tarfandtech-product-combination-table' ), 'checkbox' );
									$this->field( 'filter_inquiry', __( 'Allow inquiry filter', 'tarfandtech-product-combination-table' ), 'checkbox' );
									$this->field( 'sorting_enabled', __( 'Enable sorting', 'tarfandtech-product-combination-table' ), 'checkbox' );
									$this->field( 'counter_enabled', __( 'Show row counter', 'tarfandtech-product-combination-table' ), 'checkbox' );
									$this->field( 'search_placeholder', __( 'Search placeholder text', 'tarfandtech-product-combination-table' ) );
									$this->field( 'filter_label', __( 'Filter label', 'tarfandtech-product-combination-table' ) );
									$this->field( 'sort_label', __( 'Sort label', 'tarfandtech-product-combination-table' ) );
									$this->field( 'show_more_text', __( 'Show more text', 'tarfandtech-product-combination-table' ) );
									$this->field( 'show_less_text', __( 'Show less text', 'tarfandtech-product-combination-table' ) );
									break;
								case 'appearance':
									$this->field( 'appearance_mode', __( 'Appearance mode', 'tarfandtech-product-combination-table' ), 'select_appearance' );
									$this->field( 'custom_table_color', __( 'Table border color', 'tarfandtech-product-combination-table' ), 'color' );
									$this->field( 'custom_header_background', __( 'Table header background', 'tarfandtech-product-combination-table' ), 'color' );
									$this->field( 'table_header_text_color', __( 'Table header text color', 'tarfandtech-product-combination-table' ), 'color' );
									$this->field( 'table_row_odd_background', __( 'Odd row background', 'tarfandtech-product-combination-table' ), 'color' );
									$this->field( 'table_row_even_background', __( 'Even row background', 'tarfandtech-product-combination-table' ), 'color' );
									$this->field( 'table_row_hover_background', __( 'Row hover background', 'tarfandtech-product-combination-table' ), 'color' );
									$this->field( 'inquiry_row_background', __( 'Inquiry row background', 'tarfandtech-product-combination-table' ), 'color' );
									$this->field( 'inquiry_text_color', __( 'Inquiry text color', 'tarfandtech-product-combination-table' ), 'color' );
									$this->field( 'custom_button_background', __( 'Button background', 'tarfandtech-product-combination-table' ), 'color' );
									$this->field( 'custom_button_text_color', __( 'Button text color', 'tarfandtech-product-combination-table' ), 'color' );
									$this->field( 'custom_border_radius', __( 'Border radius (px)', 'tarfandtech-product-combination-table' ), 'number' );
									break;
								default:
											$this->field( 'enabled', __( 'Enable combination table', 'tarfandtech-product-combination-table' ), 'checkbox' );
											$this->field( 'primary_attribute_id', __( 'Primary global attribute', 'tarfandtech-product-combination-table' ), 'attribute_id', __( 'One global WooCommerce attribute groups variation rows across the store. Persian attribute slugs are supported.', 'tarfandtech-product-combination-table' ) );
											$this->field( 'table_title', __( 'Table title', 'tarfandtech-product-combination-table' ) );
											$this->field( 'inquiry_text', __( 'Inquiry text for zero-price or unavailable variations', 'tarfandtech-product-combination-table' ) );
										$this->field( 'inquiry_action', __( 'Action when inquiry text is clicked', 'tarfandtech-product-combination-table' ), 'select_inquiry_action' );
										$this->field( 'inquiry_url', __( 'Inquiry page URL', 'tarfandtech-product-combination-table' ), 'text', __( 'Used when the action above is Open a page.', 'tarfandtech-product-combination-table' ) );
										$this->field( 'inquiry_phone', __( 'Inquiry phone number', 'tarfandtech-product-combination-table' ), 'text', __( 'Used when the action above is Call a phone number. Include country/area code where needed.', 'tarfandtech-product-combination-table' ) );
											$this->field( 'secondary_separator', __( 'Secondary attribute separator', 'tarfandtech-product-combination-table' ) );
									break;
							}
							?>
							</tbody></table>
						<?php else : ?>
							<table class="form-table"><tbody>
							<tr><th scope="row"><?php esc_html_e( 'Shortcode', 'tarfandtech-product-combination-table' ); ?></th><td><code>[ttpct_table]</code><p><?php esc_html_e( 'Displays the current variable product table in product context.', 'tarfandtech-product-combination-table' ); ?></p><code>[ttpct_table product_id="98"]</code><p><?php esc_html_e( 'Displays the table for the specified published variable product.', 'tarfandtech-product-combination-table' ); ?></p></td></tr>
							<tr><th scope="row"><?php esc_html_e( 'Data source', 'tarfandtech-product-combination-table' ); ?></th><td><?php esc_html_e( 'Products, variations, prices, stock and cart operations are managed by WooCommerce. Temporary quantities are stored in the WooCommerce session.', 'tarfandtech-product-combination-table' ); ?></td></tr>
							<tr><th scope="row"><?php esc_html_e( 'Support', 'tarfandtech-product-combination-table' ); ?></th><td><?php esc_html_e( 'Version 1.0 settings are global. Only one primary global attribute can be selected for the store.', 'tarfandtech-product-combination-table' ); ?></td></tr>
							</tbody></table>
						<?php endif; ?>
					</section>
				<?php endforeach; ?>
				<?php submit_button( __( 'Save settings', 'tarfandtech-product-combination-table' ) ); ?>
			</form>
		</div>
		<script>
		(function () {
			'use strict';
			var root = document.querySelector('.ttpct-admin');
			if (!root) { return; }
			var tabs = Array.prototype.slice.call(root.querySelectorAll('[data-ttpct-admin-tab]'));
			var panels = Array.prototype.slice.call(root.querySelectorAll('[data-ttpct-admin-panel]'));
			function activate(key, focus) {
				tabs.forEach(function (tab) {
					var active = tab.getAttribute('data-ttpct-admin-tab') === key;
					tab.classList.toggle('nav-tab-active', active);
					tab.setAttribute('aria-selected', active ? 'true' : 'false');
					tab.setAttribute('tabindex', active ? '0' : '-1');
					if (active && focus) { tab.focus(); }
				});
				panels.forEach(function (panel) {
					panel.hidden = panel.getAttribute('data-ttpct-admin-panel') !== key;
				});
			}
			var inquiryAction = root.querySelector('#ttpct-inquiry_action');
			function updateInquiryFields() {
				if (!inquiryAction) { return; }
				var action = inquiryAction.value;
				var urlRow = root.querySelector('[data-ttpct-field-row="inquiry_url"]');
				var phoneRow = root.querySelector('[data-ttpct-field-row="inquiry_phone"]');
				if (urlRow) { urlRow.hidden = action !== 'page'; }
				if (phoneRow) { phoneRow.hidden = action !== 'phone'; }
			}
			if (inquiryAction) {
				inquiryAction.addEventListener('change', updateInquiryFields);
				updateInquiryFields();
			}
			tabs.forEach(function (tab, index) {
				tab.addEventListener('click', function () {
					activate(tab.getAttribute('data-ttpct-admin-tab'), false);
				});
				tab.addEventListener('keydown', function (event) {
					var next = index;
					if (event.key === 'ArrowRight' || event.key === 'ArrowDown') { next = (index + 1) % tabs.length; }
					else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') { next = (index - 1 + tabs.length) % tabs.length; }
					else if (event.key === 'Home') { next = 0; }
					else if (event.key === 'End') { next = tabs.length - 1; }
					else { return; }
					event.preventDefault();
					activate(tabs[next].getAttribute('data-ttpct-admin-tab'), true);
				});
			});
		}());
		</script>
		<?php
	}

	/**
	 * Add the per-product TTPCT display-mode tab.
	 *
	 * @param array $tabs WooCommerce product data tabs.
	 * @return array
	 */
	public function add_product_data_tab( $tabs ) {
		$tabs['ttpct_display_mode'] = array(
			'label'    => __( 'TTPCT Display', 'tarfandtech-product-combination-table' ),
			'target'   => 'ttpct_display_mode_data',
			'class'    => array( 'show_if_variable' ),
			'priority' => 75,
		);
		return $tabs;
	}

	/**
	 * Render the per-product display-mode panel.
	 *
	 * @return void
	 */
	public function render_product_data_panel() {
		global $post;

		if ( ! $post instanceof \WP_Post ) {
			return;
		}

		$product = wc_get_product( $post->ID );
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$supported = Product_Display_Mode::supports_table( $product );
		$mode      = $supported ? (string) $product->get_meta( '_ttpct_display_mode', true ) : 'woocommerce';
		if ( ! in_array( $mode, array( 'woocommerce', 'ttpct' ), true ) ) {
			$mode = 'woocommerce';
		}
		?>
		<div id="ttpct_display_mode_data" class="panel woocommerce_options_panel hidden">
			<div class="options_group">
				<?php wp_nonce_field( 'ttpct_save_product_display_mode', 'ttpct_display_mode_nonce' ); ?>
				<p class="form-field">
					<label for="ttpct_display_mode"><?php esc_html_e( 'Variation display method', 'tarfandtech-product-combination-table' ); ?></label>
					<select id="ttpct_display_mode" name="_ttpct_display_mode" class="select short" <?php disabled( ! $supported ); ?>>
						<option value="woocommerce" <?php selected( $mode, 'woocommerce' ); ?>><?php esc_html_e( 'Default WooCommerce variation form', 'tarfandtech-product-combination-table' ); ?></option>
						<option value="ttpct" <?php selected( $mode, 'ttpct' ); ?>><?php esc_html_e( 'TTPCT combination table', 'tarfandtech-product-combination-table' ); ?></option>
					</select>
					<span class="description">
						<?php
						if ( $supported ) {
							esc_html_e( 'Choose which variation interface customers see on this product page.', 'tarfandtech-product-combination-table' );
						} else {
							esc_html_e( 'To enable the TTPCT table, select the configured global primary attribute in Product data → Attributes and enable Used for variations.', 'tarfandtech-product-combination-table' );
						}
						?>
					</span>
				</p>
			</div>
			<p class="form-field">
				<button type="submit" class="button button-primary" id="ttpct-save-display-mode"><?php esc_html_e( 'Update', 'woocommerce' ); ?></button>
				<span class="description"><?php esc_html_e( 'Save this selection together with the product.', 'tarfandtech-product-combination-table' ); ?></span>
			</p>
		</div>
		<?php
	}

	/**
	 * Save the per-product display mode on the WooCommerce product object before it is persisted.
	 *
	 * @param \\WC_Product $product Product being saved.
	 * @return void
	 */
	public function save_product_display_mode( $product ) {
		if ( ! $product instanceof \\WC_Product ) {
			return;
		}

		$product_id = absint( $product->get_id() );
		if ( ! $product_id || ! current_user_can( 'edit_post', $product_id ) ) {
			return;
		}

		if (
			! isset( $_POST['ttpct_display_mode_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ttpct_display_mode_nonce'] ) ), 'ttpct_save_product_display_mode' )
		) {
			return;
		}

		$supported = Product_Display_Mode::supports_table( $product );
		$requested = isset( $_POST['_ttpct_display_mode'] ) ? sanitize_key( wp_unslash( $_POST['_ttpct_display_mode'] ) ) : 'woocommerce';
		$mode      = $supported && 'ttpct' === $requested ? 'ttpct' : 'woocommerce';

		$product->update_meta_data( Product_Display_Mode::META_KEY, $mode );
	}
}
