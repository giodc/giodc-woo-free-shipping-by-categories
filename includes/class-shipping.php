<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GIODC_WFSBC_Shipping {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_filter( 'woocommerce_package_rates', array( $this, 'maybe_hide_free_shipping' ), 999, 2 );
        // Clear shipping cache on cart update to ensure fresh calculations
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'clear_shipping_cache' ) );
    }

    public function clear_shipping_cache() {
        $packages = WC()->shipping()->get_packages();
        foreach ( $packages as $key => $package ) {
            $package_hash = 'wc_shipping_' . md5( wp_json_encode( $package ) );
            delete_transient( $package_hash );
        }
        WC()->shipping()->reset_shipping();
    }

    public function maybe_hide_free_shipping( $rates, $package ) {
        $rules = GIODC_WFSBC_Rules::get_instance()->get_active_rules();

        if ( empty( $rules ) ) {
            return $rates;
        }

        $cart_categories = $this->get_cart_categories();
        $cart_subtotal = WC()->cart->get_subtotal();
        $free_shipping_available = false;
        $free_shipping_method_ids = array();

        error_log( 'Giodc WFSBC - Available rates: ' . print_r( array_keys( $rates ), true ) );
        error_log( 'Giodc WFSBC - Cart subtotal: ' . $cart_subtotal );
        error_log( 'Giodc WFSBC - Cart categories: ' . print_r( $cart_categories, true ) );

        foreach ( $rules as $rule ) {
            $rule_categories = json_decode( $rule['category_ids'], true );
            
            if ( $rule['apply_to_children'] ) {
                $rule_categories = GIODC_WFSBC_Rules::get_instance()->get_category_descendants( $rule_categories );
            }

            $has_matching_category = ! empty( array_intersect( $cart_categories, $rule_categories ) );
            $meets_threshold = $cart_subtotal >= floatval( $rule['cart_threshold'] );

            error_log( 'Giodc WFSBC - Rule: ' . print_r( $rule, true ) );
            error_log( 'Giodc WFSBC - Has matching cat: ' . ( $has_matching_category ? 'yes' : 'no' ) );
            error_log( 'Giodc WFSBC - Meets threshold: ' . ( $meets_threshold ? 'yes' : 'no' ) );

            // Check for the configured free shipping method
            $method_id = 'free_shipping:' . $rule['shipping_method_id'];
            $alt_method_id = 'free_shipping_' . $rule['shipping_method_id'];

            $target_method = null;
            if ( isset( $rates[ $method_id ] ) ) {
                $target_method = $method_id;
            } elseif ( isset( $rates[ $alt_method_id ] ) ) {
                $target_method = $alt_method_id;
            }

            error_log( 'Giodc WFSBC - Looking for: ' . $method_id . ' or ' . $alt_method_id );
            error_log( 'Giodc WFSBC - Found: ' . ( $target_method ? $target_method : 'NOT FOUND' ) );

            if ( $target_method ) {
                if ( $has_matching_category && $meets_threshold ) {
                    $rates[ $target_method ]->label = __( 'Free Shipping', 'giodc-woo-free-shipping-by-categories' );
                    $free_shipping_available = true;
                    $free_shipping_method_ids[] = $target_method;
                    error_log( 'Giodc WFSBC - Free shipping enabled' );
                } else {
                    unset( $rates[ $target_method ] );
                    error_log( 'Giodc WFSBC - Free shipping removed (conditions not met)' );
                }
            }
        }

        // Hide all other shipping methods if free shipping is available
        if ( $free_shipping_available ) {
            error_log( 'Giodc WFSBC - Hiding other methods, keeping: ' . print_r( $free_shipping_method_ids, true ) );
            foreach ( $rates as $rate_id => $rate ) {
                if ( ! in_array( $rate_id, $free_shipping_method_ids, true ) ) {
                    unset( $rates[ $rate_id ] );
                }
            }
        }

        error_log( 'Giodc WFSBC - Final rates: ' . print_r( array_keys( $rates ), true ) );
        return $rates;
    }

    private function get_cart_categories() {
        $categories = array();
        
        foreach ( WC()->cart->get_cart() as $cart_item ) {
            $product = $cart_item['data'];
            $product_cats = get_the_terms( $product->get_id(), 'product_cat' );
            
            if ( $product_cats && ! is_wp_error( $product_cats ) ) {
                foreach ( $product_cats as $cat ) {
                    $categories[] = $cat->term_id;
                    $ancestors = get_ancestors( $cat->term_id, 'product_cat' );
                    $categories = array_merge( $categories, array_map( 'intval', $ancestors ) );
                }
            }
        }
        
        return array_unique( $categories );
    }
}
