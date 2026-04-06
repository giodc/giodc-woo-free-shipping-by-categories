<?php
/**
 * Plugin Name: GIODC Woo Free Shipping by Categories
 * Description: Apply free shipping to specific product categories with cart threshold.
 * Version: 1.0.1
 * Author: GIODC
 * Text Domain: giodc-woo-free-shipping-by-categories
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'GIODC_WFSBC_VERSION', '1.0.0' );
define( 'GIODC_WFSBC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GIODC_WFSBC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GIODC_WFSBC_TABLE', 'giodc_free_shipping_rules' );

class GIODC_Woo_Free_Shipping_By_Categories {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
        add_action( 'plugins_loaded', array( $this, 'init' ) );
        add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );
    }

    public function init() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            add_action( 'admin_notices', array( $this, 'wc_missing_notice' ) );
            return;
        }

        $this->maybe_create_table();

        require_once GIODC_WFSBC_PLUGIN_DIR . 'includes/class-rules.php';
        require_once GIODC_WFSBC_PLUGIN_DIR . 'includes/class-admin.php';
        require_once GIODC_WFSBC_PLUGIN_DIR . 'includes/class-shipping.php';

        GIODC_WFSBC_Rules::get_instance();
        GIODC_WFSBC_Admin::get_instance();
        GIODC_WFSBC_Shipping::get_instance();
    }

    private function maybe_create_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . GIODC_WFSBC_TABLE;
        
        if ( $wpdb->get_var( "SHOW TABLES LIKE '{$table_name}'" ) !== $table_name ) {
            $charset_collate = $wpdb->get_charset_collate();
            $sql = "CREATE TABLE {$table_name} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                shipping_method_id varchar(50) NOT NULL,
                category_ids longtext NOT NULL,
                cart_threshold decimal(10,2) NOT NULL DEFAULT '0.00',
                apply_to_children tinyint(1) NOT NULL DEFAULT 1,
                active tinyint(1) NOT NULL DEFAULT 1,
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY shipping_method_id (shipping_method_id),
                KEY active (active)
            ) {$charset_collate};";
            require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
            dbDelta( $sql );
        }
    }

    public function activate() {
        global $wpdb;
        $table_name = $wpdb->prefix . GIODC_WFSBC_TABLE;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            shipping_method_id varchar(50) NOT NULL,
            category_ids longtext NOT NULL,
            cart_threshold decimal(10,2) NOT NULL DEFAULT '0.00',
            apply_to_children tinyint(1) NOT NULL DEFAULT 1,
            active tinyint(1) NOT NULL DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY shipping_method_id (shipping_method_id),
            KEY active (active)
        ) {$charset_collate};";

        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
    }

    public function declare_hpos_compatibility() {
        if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        }
    }

    public function wc_missing_notice() {
        echo '<div class="error"><p>' . esc_html__( 'GIODC Woo Free Shipping by Categories requires WooCommerce to be installed and activated.', 'giodc-woo-free-shipping-by-categories' ) . '</p></div>';
    }
}

GIODC_Woo_Free_Shipping_By_Categories::get_instance();
