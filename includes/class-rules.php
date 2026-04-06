<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GIODC_WFSBC_Rules {

    private static $instance = null;
    private $table;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        global $wpdb;
        $this->table = $wpdb->prefix . GIODC_WFSBC_TABLE;
    }

    public function get_all_rules() {
        global $wpdb;
        return $wpdb->get_results( "SELECT * FROM {$this->table} ORDER BY id DESC", ARRAY_A );
    }

    public function get_rule( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table} WHERE id = %d", $id ), ARRAY_A );
    }

    public function save_rule( $data, $id = null ) {
        global $wpdb;

        $insert_data = array(
            'shipping_method_id' => sanitize_text_field( $data['shipping_method_id'] ),
            'category_ids'       => wp_json_encode( array_map( 'intval', (array) $data['category_ids'] ) ),
            'cart_threshold'     => floatval( $data['cart_threshold'] ),
            'apply_to_children'  => ! empty( $data['apply_to_children'] ) ? 1 : 0,
            'active'             => ! empty( $data['active'] ) ? 1 : 0,
        );

        if ( $id ) {
            $result = $wpdb->update( $this->table, $insert_data, array( 'id' => intval( $id ) ) );
            if ( false === $result ) {
                error_log( 'Giodc WFSBC Update Error: ' . $wpdb->last_error );
                return false;
            }
            return $id;
        } else {
            $result = $wpdb->insert( $this->table, $insert_data );
            if ( false === $result ) {
                error_log( 'Giodc WFSBC Insert Error: ' . $wpdb->last_error );
                return false;
            }
            return $wpdb->insert_id;
        }
    }

    public function delete_rule( $id ) {
        global $wpdb;
        return $wpdb->delete( $this->table, array( 'id' => intval( $id ) ), array( '%d' ) );
    }

    public function get_active_rules() {
        global $wpdb;
        return $wpdb->get_results( "SELECT * FROM {$this->table} WHERE active = 1", ARRAY_A );
    }

    public function get_free_shipping_methods() {
        $methods = array();
        $shipping_zones = WC_Shipping_Zones::get_zones();

        foreach ( $shipping_zones as $zone ) {
            foreach ( $zone['shipping_methods'] as $method ) {
                if ( 'free_shipping' === $method->id ) {
                    $methods[ $method->instance_id ] = array(
                        'instance_id' => $method->instance_id,
                        'title'       => $method->title,
                        'zone_name'   => $zone['zone_name'],
                    );
                }
            }
        }

        $default_zone = new WC_Shipping_Zone( 0 );
        foreach ( $default_zone->get_shipping_methods() as $method ) {
            if ( 'free_shipping' === $method->id ) {
                $methods[ $method->instance_id ] = array(
                    'instance_id' => $method->instance_id,
                    'title'       => $method->title,
                    'zone_name'   => __( 'Rest of the World', 'giodc-woo-free-shipping-by-categories' ),
                );
            }
        }

        return $methods;
    }

    public function get_all_product_categories() {
        return get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
        ) );
    }

    public function get_category_descendants( $category_ids ) {
        $descendants = array();
        foreach ( $category_ids as $cat_id ) {
            $descendants[] = intval( $cat_id );
            $children = get_term_children( intval( $cat_id ), 'product_cat' );
            if ( ! is_wp_error( $children ) ) {
                $descendants = array_merge( $descendants, array_map( 'intval', $children ) );
            }
        }
        return array_unique( $descendants );
    }
}
