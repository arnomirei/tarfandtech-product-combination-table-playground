<?php
/**
 * Temporary order state and secure WooCommerce cart integration.
 *
 * @package TarfandTech\ProductCombinationTable
 */

namespace TarfandTech\ProductCombinationTable\Orders;

defined( 'ABSPATH' ) || exit;

/**
 * Persists product quantities in the WooCommerce session and adds validated rows to cart.
 */
final class Order_Manager {

	const SESSION_KEY = 'ttpct_order_quantities';

	/**
	 * Session key containing variation IDs added through the TTPCT table.
	 *
	 * @var string
	 */
	const CART_VARIATIONS_SESSION_KEY = 'ttpct_cart_variation_ids';

	/**
	 * Session key for recently processed add-to-cart request IDs.
	 *
	 * @var string
	 */
	const PROCESSED_REQUESTS_KEY = 'ttpct_processed_add_requests';

	/**
	 * Register AJAX endpoints for guests and signed-in customers.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'wp_ajax_ttpct_save_quantities', array( $this, 'ajax_save_quantities' ) );
		add_action( 'wp_ajax_nopriv_ttpct_save_quantities', array( $this, 'ajax_save_quantities' ) );
		add_action( 'wp_ajax_ttpct_clear_quantities', array( $this, 'ajax_clear_quantities' ) );
		add_action( 'wp_ajax_nopriv_ttpct_clear_quantities', array( $this, 'ajax_clear_quantities' ) );
		add_action( 'wp_ajax_ttpct_add_to_cart', array( $this, 'ajax_add_to_cart' ) );
		add_action( 'wp_ajax_nopriv_ttpct_add_to_cart', array( $this, 'ajax_add_to_cart' ) );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'flag_backordered_order' ), 5, 3 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'flag_backordered_order' ), 5, 2 );
		add_action( 'woocommerce_payment_complete', array( $this, 'reapply_backorder_hold_after_payment' ), 99 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'clear_temporary_order_data' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'clear_temporary_order_data' ) );
	}

	/**
	 * Get saved quantities for one product.
	 *
	 * @param int $product_id Product ID.
	 * @return array<int, int>
	 */
	public function get_product_quantities( $product_id ) {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return array();
		}

		$all        = WC()->session->get( self::SESSION_KEY, array() );
		$product_id = absint( $product_id );

		return isset( $all[ $product_id ] ) && is_array( $all[ $product_id ] )
			? $all[ $product_id ]
			: array();
	}

	/**
	 * Save the posted quantities after validating every variation against its parent.
	 *
	 * @return void
	 */
	public function ajax_save_quantities() {
		// The product ID is sanitized here; its request nonce is verified immediately below.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() validates the product-specific nonce before processing data.
		$product_id = isset( $_POST['product_id'] ) && is_scalar( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;

		if ( ! $this->verify_request( $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session has expired. Please refresh the page.', 'tarfandtech-product-combination-table' ) ), 403 );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product instanceof \WC_Product_Variable || 'publish' !== $product->get_status() ) {
			wp_send_json_error( array( 'message' => __( 'This product is not available for ordering.', 'tarfandtech-product-combination-table' ) ), 400 );
		}

		// JSON is decoded only after the product-specific nonce check; every ID and quantity is validated below.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request nonce is verified above and decoded values are individually validated before storage.
		$posted_quantities = isset( $_POST['quantities'] ) && is_string( $_POST['quantities'] ) ? wp_unslash( $_POST['quantities'] ) : null;
		$raw_quantities    = is_string( $posted_quantities ) ? json_decode( $posted_quantities, true ) : null;
		if ( ! is_array( $raw_quantities ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid quantity data.', 'tarfandtech-product-combination-table' ) ), 400 );
		}

		$saved = array();
		foreach ( $raw_quantities as $raw_variation_id => $raw_quantity ) {
			$variation_id = absint( $raw_variation_id );
			$quantity     = filter_var( $raw_quantity, FILTER_VALIDATE_INT );

			if ( ! $variation_id || false === $quantity || $quantity < 0 || $quantity > 999999 ) {
				wp_send_json_error( array( 'message' => __( 'Invalid quantity value. Please correct the selected quantities.', 'tarfandtech-product-combination-table' ) ), 400 );
			}

			// A zero quantity clears a row, even if stock availability changed after the page was loaded.
			if ( 0 === $quantity ) {
				continue;
			}

			$variation = wc_get_product( $variation_id );
			if ( ! $this->is_valid_orderable_variation( $variation, $product_id ) ) {
				wp_send_json_error( array( 'message' => __( 'One of the selected combinations is no longer available for ordering. Please refresh the table.', 'tarfandtech-product-combination-table' ) ), 400 );
			}
			$quantity_error = $this->validate_order_quantity( $variation, $quantity );
			if ( is_wp_error( $quantity_error ) ) {
				wp_send_json_error( array( 'message' => $quantity_error->get_error_message() ), 400 );
			}
			$saved[ $variation_id ] = $quantity;
		}

		$all = WC()->session->get( self::SESSION_KEY, array() );
		if ( ! is_array( $all ) ) {
			$all = array();
		}

		if ( empty( $saved ) ) {
			unset( $all[ $product_id ] );
		} else {
			$all[ $product_id ] = $saved;
		}

		WC()->session->set( self::SESSION_KEY, $all );
		if ( ! headers_sent() ) {
			WC()->session->set_customer_session_cookie( true );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Your quantities have been saved.', 'tarfandtech-product-combination-table' ),
				'count'   => array_sum( $saved ),
			)
		);
	}

	/**
	 * Clear only the temporary quantities belonging to the requested product.
	 *
	 * @return void
	 */
	public function ajax_clear_quantities() {
		// The product ID is sanitized here; its request nonce is verified immediately below.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() validates the product-specific nonce before processing data.
		$product_id = isset( $_POST['product_id'] ) && is_scalar( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;

		if ( ! $this->verify_request( $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session has expired. Please refresh the page.', 'tarfandtech-product-combination-table' ) ), 403 );
		}

		$all = WC()->session->get( self::SESSION_KEY, array() );
		if ( ! is_array( $all ) ) {
			$all = array();
		}

		unset( $all[ $product_id ] );
		WC()->session->set( self::SESSION_KEY, $all );
		if ( ! headers_sent() ) {
			WC()->session->set_customer_session_cookie( true );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Quantities for this product have been cleared.', 'tarfandtech-product-combination-table' ),
			)
		);
	}

	/**
	 * Add all saved, currently valid variations for a product to the WooCommerce cart.
	 *
	 * @return void
	 */
	public function ajax_add_to_cart() {
		// The product ID is sanitized here; its request nonce is verified immediately below.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() validates the product-specific nonce before processing data.
		$product_id = isset( $_POST['product_id'] ) && is_scalar( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;

		if ( ! $this->verify_request( $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session has expired. Please refresh the page.', 'tarfandtech-product-combination-table' ) ), 403 );
		}

		// A request ID makes retries idempotent while allowing a new intentional add action.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The product-specific nonce is verified above and the value is sanitized immediately after unslashing.
		$raw_request_id = isset( $_POST['request_id'] ) ? wp_unslash( $_POST['request_id'] ) : null;
		$request_id     = is_string( $raw_request_id ) ? sanitize_text_field( $raw_request_id ) : '';
		if ( null !== $raw_request_id && ( ! is_string( $raw_request_id ) || ! preg_match( '/^[A-Za-z0-9._:-]{16,64}$/', $request_id ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid cart request identifier.', 'tarfandtech-product-combination-table' ) ), 400 );
		}
		$request_lock = '';
		if ( '' !== $request_id ) {
			$request_lock = $this->get_request_lock_name( $product_id, $request_id );
			if ( ! $this->acquire_request_lock( $request_lock ) ) {
				wp_send_json_error( array( 'message' => __( 'This cart request is already being processed. Please wait and try again.', 'tarfandtech-product-combination-table' ) ), 409 );
			}

			// Check again while holding the atomic lock to close the concurrent replay race.
			if ( $this->has_processed_request( $product_id, $request_id ) ) {
				$this->release_request_lock( $request_lock );
				wp_send_json_success(
					array(
						'message'   => __( 'This cart request has already been processed.', 'tarfandtech-product-combination-table' ),
						'added'     => 0,
						'rejected'  => 0,
						'duplicate' => true,
						'cart_url'  => wc_get_cart_url(),
					)
				);
			}
		}

		if ( function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		if ( ! function_exists( 'WC' ) || ! WC()->cart || ! WC()->session ) {
			$this->release_request_lock( $request_lock );
			wp_send_json_error( array( 'message' => __( 'The shopping cart is not available. Please try again.', 'tarfandtech-product-combination-table' ) ), 500 );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product instanceof \WC_Product_Variable || 'publish' !== $product->get_status() ) {
			$this->release_request_lock( $request_lock );
			wp_send_json_error( array( 'message' => __( 'This product is not available for ordering.', 'tarfandtech-product-combination-table' ) ), 400 );
		}

		$quantities = $this->get_product_quantities( $product_id );
		if ( empty( $quantities ) ) {
			$this->release_request_lock( $request_lock );
			wp_send_json_error( array( 'message' => __( 'Enter a quantity for at least one available combination.', 'tarfandtech-product-combination-table' ) ), 400 );
		}

		$validated_quantities = array();
		$pending_stock_by_id  = array();
		foreach ( $quantities as $variation_id => $quantity ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $this->is_valid_orderable_variation( $variation, $product_id ) || ! is_int( $quantity ) || $quantity < 1 ) {
				$this->release_request_lock( $request_lock );
				wp_send_json_error( array( 'message' => __( 'A selected combination is no longer valid. Please review the quantities and try again.', 'tarfandtech-product-combination-table' ) ), 400 );
			}
			$quantity_error = $this->validate_order_quantity( $variation, $quantity );
			if ( is_wp_error( $quantity_error ) ) {
				$this->release_request_lock( $request_lock );
				wp_send_json_error( array( 'message' => $quantity_error->get_error_message() ), 400 );
			}
			$stock_error = $this->validate_cart_stock_limit( $variation, $quantity, $pending_stock_by_id );
			if ( is_wp_error( $stock_error ) ) {
				$this->release_request_lock( $request_lock );
				wp_send_json_error( array( 'message' => $stock_error->get_error_message() ), 400 );
			}
			$validated_quantities[ $variation_id ] = $quantity;
		}

		/*
		 * Keep a snapshot so a late WooCommerce validation failure cannot leave
		 * only part of a multi-row order in the cart while the UI treats it as
		 * a complete success. Existing cart quantities are restored as well.
		 */
		$cart_before              = WC()->cart->get_cart();
		$plugin_variations_before = WC()->session->get( self::CART_VARIATIONS_SESSION_KEY, array() );
		$added                    = 0;
		$rejected                 = 0;
		foreach ( $validated_quantities as $variation_id => $quantity ) {
			$variation = wc_get_product( $variation_id );
			try {
				if ( defined( 'TTPCT_PLAYGROUND_DIAGNOSTICS' ) && TTPCT_PLAYGROUND_DIAGNOSTICS ) {
					do_action( 'ttpct_test_before_cart_add', $product_id, $variation_id, $quantity, WC()->cart );
				}
				$cart_item_key = WC()->cart->add_to_cart(
					$product_id,
					$quantity,
					(int) $variation_id,
					$variation->get_variation_attributes()
				);
				if ( defined( 'TTPCT_PLAYGROUND_DIAGNOSTICS' ) && TTPCT_PLAYGROUND_DIAGNOSTICS ) {
					do_action( 'ttpct_test_after_cart_add', $product_id, $variation_id, $quantity, $cart_item_key, WC()->cart );
				}
			} catch ( \Throwable $exception ) {
				++$rejected;
				break;
			}

			if ( $cart_item_key ) {
				$this->remember_plugin_cart_variation( (int) $variation_id );
				++$added;
			} else {
				++$rejected;
			}
		}

		if ( $rejected > 0 || $added < 1 ) {
			$this->restore_cart_after_failed_add( $cart_before );
			WC()->session->set( self::CART_VARIATIONS_SESSION_KEY, is_array( $plugin_variations_before ) ? $plugin_variations_before : array() );
			$this->release_request_lock( $request_lock );
			wp_send_json_error(
				array(
					'message'  => __( 'The order could not be added completely. No items from this submission were kept in the cart. Stock or purchase availability may have changed; please review the quantities and try again.', 'tarfandtech-product-combination-table' ),
					'rejected' => $rejected,
				),
				400
			);
		}

		WC()->cart->calculate_totals();
		if ( '' !== $request_id ) {
			$this->mark_request_processed( $product_id, $request_id );
		}
		$this->release_request_lock( $request_lock );
		wp_send_json_success(
			array(
				'message'  => sprintf(
					/* translators: 1: number of added variation lines, 2: number of rejected variation lines. */
					__( '%1$d combination(s) added to your cart. %2$d row(s) could not be added.', 'tarfandtech-product-combination-table' ),
					$added,
					$rejected
				),
				'added'    => $added,
				'rejected' => $rejected,
				'cart_url' => wc_get_cart_url(),
			)
		);
	}

	/**
	 * Restore the cart to its pre-request state after a partial add-to-cart failure.
	 *
	 * @param array $cart_before Cart contents captured before this request.
	 * @return void
	 */
	private function restore_cart_after_failed_add( $cart_before ) {
		if ( ! function_exists( 'WC' ) || ! WC()->cart || ! is_array( $cart_before ) ) {
			return;
		}

		$current_cart = WC()->cart->get_cart();
		foreach ( $current_cart as $cart_item_key => $cart_item ) {
			if ( isset( $cart_before[ $cart_item_key ] ) ) {
				$previous_quantity = absint( $cart_before[ $cart_item_key ]['quantity'] ?? 0 );
				$current_quantity  = absint( $cart_item['quantity'] ?? 0 );
				if ( $previous_quantity !== $current_quantity ) {
					WC()->cart->set_quantity( $cart_item_key, $previous_quantity, false );
				}
			} else {
				WC()->cart->remove_cart_item( $cart_item_key );
			}
		}

		WC()->cart->calculate_totals();
	}

	/**
	 * Put an order on the native WooCommerce on-hold status when allowed backorders
	 * exceed the stock available at checkout order creation.
	 *
	 * This observes WooCommerce stock settings and never changes cart validation,
	 * quantities, stock management, or payment gateway behavior.
	 *
	 * @param mixed $order_or_id Order object or order ID.
	 * @return void
	 */
	public function flag_backordered_order( $order_or_id ) {
		$order = $order_or_id instanceof \WC_Order ? $order_or_id : wc_get_order( absint( $order_or_id ) );
		if ( ! $order instanceof \WC_Order || $order->get_meta( '_ttpct_backorder_notice_added' ) ) {
			return;
		}

		$plugin_variations = function_exists( 'WC' ) && WC()->session
			? WC()->session->get( self::CART_VARIATIONS_SESSION_KEY, array() )
			: array();
		if ( ! is_array( $plugin_variations ) || empty( $plugin_variations ) ) {
			return;
		}

		$plugin_variations = array_fill_keys( array_map( 'absint', $plugin_variations ), true );
		$stock_groups      = array();
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			$product = $item->get_product();
			if ( ! $product instanceof \WC_Product_Variation || ! isset( $plugin_variations[ $product->get_id() ] ) ) {
				continue;
			}
			if ( ! $product instanceof \WC_Product || ! $product->managing_stock() || ! $product->backorders_allowed() ) {
				continue;
			}

			$stock_id      = method_exists( $product, 'get_stock_managed_by_id' ) ? absint( $product->get_stock_managed_by_id() ) : $product->get_id();
			$stock_product = $stock_id ? wc_get_product( $stock_id ) : $product;
			if ( ! $stock_product instanceof \WC_Product ) {
				$stock_product = $product;
				$stock_id      = $product->get_id();
			}

			$stock_quantity = $stock_product->get_stock_quantity();
			if ( null === $stock_quantity || ! is_numeric( $stock_quantity ) ) {
				continue;
			}

			if ( ! isset( $stock_groups[ $stock_id ] ) ) {
				$stock_groups[ $stock_id ] = array(
					'product'   => $stock_product,
					'requested' => 0,
					'items'     => array(),
				);
			}

			$quantity = absint( $item->get_quantity() );
			$stock_groups[ $stock_id ]['requested'] += $quantity;
			$stock_groups[ $stock_id ]['items'][] = $item->get_name();
		}

		$shortages = array();
		foreach ( $stock_groups as $group ) {
			$available = (float) $group['product']->get_stock_quantity();
			if ( $group['requested'] > $available ) {
				$shortages[] = sprintf(
					/* translators: 1: product names, 2: quantity requested, 3: quantity available. */
					__( '%1$s — requested: %2$d, available at checkout: %3$s', 'tarfandtech-product-combination-table' ),
					implode( ', ', array_unique( $group['items'] ) ),
					$group['requested'],
					wc_format_stock_quantity_for_display( $available, $group['product'] )
				);
			}
		}

		if ( empty( $shortages ) ) {
			return;
		}

		$note = __( 'TTPCT stock notice: this order contains quantities that exceed the stock available when the order was placed. WooCommerce backorder settings allowed the order. Please review stock availability before fulfillment.', 'tarfandtech-product-combination-table' );
		$note .= "\n\n" . implode( "\n", $shortages );

		$order->update_meta_data( '_ttpct_backorder_notice_added', 'yes' );
		$order->add_order_note( $note, false );
		if ( 'on-hold' !== $order->get_status() ) {
			$order->update_status( 'on-hold', '', false );
		} else {
			$order->save();
		}
	}

	/**
	 * Keep a backorder-flagged order on hold if a payment gateway changes its status.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public function reapply_backorder_hold_after_payment( $order_id ) {
		$order = wc_get_order( absint( $order_id ) );
		if (
			! $order instanceof \WC_Order ||
			! $order->get_meta( '_ttpct_backorder_notice_added' ) ||
			'on-hold' === $order->get_status()
		) {
			return;
		}

		$order->update_status( 'on-hold', '', false );
	}

	/**
	 * Remember that a variation was added through the TTPCT table.
	 *
	 * This session marker scopes order notes to orders containing TTPCT-added
	 * variations without adding custom data to WooCommerce cart items.
	 *
	 * @param int $variation_id Variation ID.
	 * @return void
	 */
	private function remember_plugin_cart_variation( $variation_id ) {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}

		$variation_ids   = WC()->session->get( self::CART_VARIATIONS_SESSION_KEY, array() );
		$variation_ids   = is_array( $variation_ids ) ? $variation_ids : array();
		$variation_ids[] = absint( $variation_id );
		WC()->session->set( self::CART_VARIATIONS_SESSION_KEY, array_values( array_unique( array_filter( $variation_ids ) ) ) );
	}

	/**
	 * Clear plugin-owned temporary order data after an order is created.
	 *
	 * Supports classic checkout and the WooCommerce Store API checkout flow.
	 *
	 * @return void
	 */
	public function clear_temporary_order_data() {
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( self::SESSION_KEY, array() );
			WC()->session->set( self::PROCESSED_REQUESTS_KEY, array() );
			WC()->session->set( self::CART_VARIATIONS_SESSION_KEY, array() );
		}
	}

	/**
	 * Build the atomic lock option name for a customer-scoped cart request.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $request_id Client-generated request ID.
	 * @return string
	 */
	private function get_request_lock_name( $product_id, $request_id ) {
		$customer_id = WC()->session->get_customer_id();
		return '_ttpct_add_lock_' . hash( 'sha256', $customer_id . ':' . (int) $product_id . ':' . $request_id );
	}

	/**
	 * Atomically acquire a short-lived lock to prevent concurrent replay.
	 *
	 * @param string $lock_name Lock option name.
	 * @return bool
	 */
	private function acquire_request_lock( $lock_name ) {
		if ( add_option( $lock_name, time(), '', false ) ) {
			return true;
		}

		$locked_at = get_option( $lock_name );
		if ( is_numeric( $locked_at ) && (int) $locked_at < time() - 300 ) {
			delete_option( $lock_name );
			return add_option( $lock_name, time(), '', false );
		}

		return false;
	}

	/**
	 * Release a request lock when processing finishes.
	 *
	 * @param string $lock_name Lock option name.
	 * @return void
	 */
	private function release_request_lock( $lock_name ) {
		if ( '' !== $lock_name ) {
			delete_option( $lock_name );
		}
	}

	/**
	 * Check whether a product-scoped request ID was already processed.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $request_id Client-generated request ID.
	 * @return bool
	 */
	private function has_processed_request( $product_id, $request_id ) {
		$processed = WC()->session->get( self::PROCESSED_REQUESTS_KEY, array() );
		if ( ! is_array( $processed ) ) {
			$processed = array();
		}

		$key = hash( 'sha256', (int) $product_id . ':' . $request_id );
		if ( isset( $processed[ $key ] ) && (int) $processed[ $key ] >= time() - DAY_IN_SECONDS ) {
			return true;
		}

		unset( $processed[ $key ] );
		WC()->session->set( self::PROCESSED_REQUESTS_KEY, $processed );
		return false;
	}

	/**
	 * Remember a successfully processed product-scoped request ID.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $request_id Client-generated request ID.
	 * @return void
	 */
	private function mark_request_processed( $product_id, $request_id ) {
		$processed = WC()->session->get( self::PROCESSED_REQUESTS_KEY, array() );
		if ( ! is_array( $processed ) ) {
			$processed = array();
		}

		$key               = hash( 'sha256', (int) $product_id . ':' . $request_id );
		$processed[ $key ] = time();
		$processed         = array_slice( $processed, -20, null, true );
		WC()->session->set( self::PROCESSED_REQUESTS_KEY, $processed );
	}

	/**
	 * Verify the product-specific AJAX nonce.
	 *
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	private function verify_request( $product_id ) {
		if ( ! $product_id || ! function_exists( 'WC' ) || ! WC()->session ) {
			return false;
		}

		$nonce = isset( $_POST['nonce'] ) && is_string( $_POST['nonce'] )
			? sanitize_text_field( wp_unslash( $_POST['nonce'] ) )
			: '';
		return (bool) wp_verify_nonce( $nonce, 'ttpct_order_' . $product_id );
	}

	/**
	 * Validate positive quantities against WooCommerce's native min/max/step rules.
	 *
	 * @param \WC_Product_Variation $variation Variation.
	 * @param int                    $quantity Quantity.
	 * @return true|\WP_Error
	 */
	private function validate_order_quantity( $variation, $quantity ) {
		if ( 0 === (int) $quantity ) { return true; }
		$args = function_exists( 'wc_get_quantity_input_args' ) ? wc_get_quantity_input_args( array(), $variation ) : array();
		$minimum = isset( $args['min_value'] ) ? (float) $args['min_value'] : (float) $variation->get_min_purchase_quantity();
		$maximum = isset( $args['max_value'] ) ? (float) $args['max_value'] : (float) $variation->get_max_purchase_quantity();
		$step = isset( $args['step'] ) && (float) $args['step'] > 0 ? (float) $args['step'] : 1;
		$minimum = max( 1, $minimum );
		if ( (float) $quantity < $minimum ) {
			return new \WP_Error( 'ttpct_quantity_below_minimum', sprintf( __( 'The minimum order quantity for this combination is %s.', 'tarfandtech-product-combination-table' ), wc_format_localized_decimal( $minimum ) ) );
		}
		if ( $maximum > 0 && (float) $quantity > $maximum ) {
			return new \WP_Error( 'ttpct_quantity_above_maximum', sprintf( __( 'The maximum order quantity for this combination is %s.', 'tarfandtech-product-combination-table' ), wc_format_localized_decimal( $maximum ) ) );
		}
		$steps_from_minimum = ( (float) $quantity - $minimum ) / $step;
		if ( abs( $steps_from_minimum - round( $steps_from_minimum ) ) > 0.000001 ) {
			return new \WP_Error( 'ttpct_quantity_invalid_step', sprintf( __( 'The quantity for this combination must follow increments of %s.', 'tarfandtech-product-combination-table' ), wc_format_localized_decimal( $step ) ) );
		}
		return true;
	}

	/**
	 * Prevent adding more units to the cart than the stock remaining after existing
	 * cart quantities and other variations in this request are taken into account.
	 *
	 * Stock is normally reduced by WooCommerce when an order is created, not when
	 * an item is merely added to the cart. This check therefore reserves no stock;
	 * it only prevents this customer from exceeding the currently available amount.
	 *
	 * @param \WC_Product_Variation $variation Variation being added.
	 * @param int                   $quantity Requested quantity.
	 * @param array                 $pending_stock_by_id Quantities already validated in this request, keyed by stock owner ID.
	 * @return true|\WP_Error
	 */
	private function validate_cart_stock_limit( $variation, $quantity, &$pending_stock_by_id ) {
		if ( ! $variation instanceof \WC_Product_Variation || ! $variation->managing_stock() || $variation->backorders_allowed() ) {
			return true;
		}

		$stock_id = method_exists( $variation, 'get_stock_managed_by_id' )
			? absint( $variation->get_stock_managed_by_id() )
			: $variation->get_id();
		$stock_product = $stock_id ? wc_get_product( $stock_id ) : $variation;
		if ( ! $stock_product instanceof \WC_Product || ! $stock_product->managing_stock() ) {
			return true;
		}
		$stock_id = $stock_product->get_id();
		$stock    = $stock_product->get_stock_quantity();
		if ( null === $stock || ! is_numeric( $stock ) ) {
			return true;
		}

		$already_in_cart = 0;
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$cart_product = isset( $cart_item['data'] ) ? $cart_item['data'] : null;
			if ( ! $cart_product instanceof \WC_Product || ! $cart_product->managing_stock() ) {
				continue;
			}
			$cart_stock_id = method_exists( $cart_product, 'get_stock_managed_by_id' )
				? absint( $cart_product->get_stock_managed_by_id() )
				: $cart_product->get_id();
			if ( $stock_id === $cart_stock_id ) {
				$already_in_cart += absint( $cart_item['quantity'] ?? 0 );
			}
		}

		$pending = isset( $pending_stock_by_id[ $stock_id ] ) ? absint( $pending_stock_by_id[ $stock_id ] ) : 0;
		$available_for_request = max( 0, (float) $stock - $already_in_cart - $pending );
		if ( (float) $quantity > $available_for_request ) {
			return new \WP_Error(
				'ttpct_cart_stock_limit',
				sprintf(
					/* translators: 1: available quantity, 2: quantity requested. */
					__( 'Only %1$s unit(s) remain available for this combination after accounting for quantities already in your cart; %2$s requested.', 'tarfandtech-product-combination-table' ),
					wc_format_stock_quantity_for_display( $available_for_request, $stock_product ),
					wc_format_stock_quantity_for_display( $quantity, $stock_product )
				)
			);
		}

		$pending_stock_by_id[ $stock_id ] = $pending + absint( $quantity );
		return true;
	}

	/**
	 * Check the variation-parent relationship and current WooCommerce orderability.
	 *
	 * @param mixed $variation Variation object.
	 * @param int   $product_id Expected parent product ID.
	 * @return bool
	 */
	private function is_valid_orderable_variation( $variation, $product_id ) {
		return $variation instanceof \WC_Product_Variation
			&& (int) $variation->get_parent_id() === (int) $product_id
			&& 'publish' === $variation->get_status()
			&& '' !== $variation->get_price()
			&& is_numeric( $variation->get_price() )
			&& (float) $variation->get_price() > 0
			&& $variation->is_purchasable()
			&& ( $variation->is_in_stock() || $variation->backorders_allowed() );
	}
}
