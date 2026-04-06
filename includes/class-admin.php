<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GIODC_WFSBC_Admin {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'add_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'wp_ajax_giodc_wfsbc_save_rule', array( $this, 'ajax_save_rule' ) );
        add_action( 'wp_ajax_giodc_wfsbc_delete_rule', array( $this, 'ajax_delete_rule' ) );
    }

    public function add_menu() {
        add_submenu_page(
            'woocommerce',
            __( 'Free Shipping by Categories', 'giodc-woo-free-shipping-by-categories' ),
            __( 'Free Shipping by Categories', 'giodc-woo-free-shipping-by-categories' ),
            'manage_woocommerce',
            'giodc-free-shipping-by-categories',
            array( $this, 'render_page' )
        );
    }

    public function enqueue_assets( $hook ) {
        if ( 'woocommerce_page_giodc-free-shipping-by-categories' !== $hook ) {
            return;
        }

        wp_enqueue_style(
            'giodc-wfsbc-admin',
            GIODC_WFSBC_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            GIODC_WFSBC_VERSION
        );

        wp_enqueue_script(
            'giodc-wfsbc-admin',
            GIODC_WFSBC_PLUGIN_URL . 'assets/js/admin.js',
            array( 'jquery' ),
            GIODC_WFSBC_VERSION,
            true
        );

        wp_localize_script( 'giodc-wfsbc-admin', 'giodc_wfsbc', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'giodc_wfsbc_nonce' ),
        ) );
    }

    public function render_page() {
        $rules = GIODC_WFSBC_Rules::get_instance()->get_all_rules();
        $methods = GIODC_WFSBC_Rules::get_instance()->get_free_shipping_methods();
        $categories = GIODC_WFSBC_Rules::get_instance()->get_all_product_categories();
        ?>
        <div class="wrap giodc-wfsbc-wrap">
            <h1><?php esc_html_e( 'Free Shipping by Categories', 'giodc-woo-free-shipping-by-categories' ); ?></h1>
            
            <div class="giodc-wfsbc-section">
                <h2><?php esc_html_e( 'Add/Edit Rule', 'giodc-woo-free-shipping-by-categories' ); ?></h2>
                <form id="giodc-wfsbc-rule-form">
                    <input type="hidden" name="rule_id" id="rule_id" value="">
                    <?php wp_nonce_field( 'giodc_wfsbc_nonce', 'giodc_wfsbc_nonce' ); ?>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row"><label for="shipping_method_id"><?php esc_html_e( 'Free Shipping Method', 'giodc-woo-free-shipping-by-categories' ); ?></label></th>
                            <td>
                                <select name="shipping_method_id" id="shipping_method_id" required>
                                    <option value=""><?php esc_html_e( '-- Select --', 'giodc-woo-free-shipping-by-categories' ); ?></option>
                                    <?php foreach ( $methods as $method ) : ?>
                                        <option value="<?php echo esc_attr( $method['instance_id'] ); ?>">
                                            <?php echo esc_html( $method['title'] . ' (' . $method['zone_name'] . ')' ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description"><?php esc_html_e( 'Select an existing Free Shipping method from your WooCommerce shipping zones.', 'giodc-woo-free-shipping-by-categories' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="category_ids"><?php esc_html_e( 'Categories', 'giodc-woo-free-shipping-by-categories' ); ?></label></th>
                            <td>
                                <select name="category_ids[]" id="category_ids" multiple="multiple" style="height: 150px; width: 300px;" required>
                                    <?php foreach ( $categories as $cat ) : ?>
                                        <option value="<?php echo esc_attr( $cat->term_id ); ?>">
                                            <?php echo esc_html( str_repeat( '&mdash; ', count( get_ancestors( $cat->term_id, 'product_cat' ) ) ) . $cat->name ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description"><?php esc_html_e( 'Hold Ctrl/Cmd to select multiple categories.', 'giodc-woo-free-shipping-by-categories' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Apply to Children', 'giodc-woo-free-shipping-by-categories' ); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="apply_to_children" id="apply_to_children" value="1" checked>
                                    <?php esc_html_e( 'Also apply to child categories', 'giodc-woo-free-shipping-by-categories' ); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="cart_threshold"><?php esc_html_e( 'Cart Threshold', 'giodc-woo-free-shipping-by-categories' ); ?></label></th>
                            <td>
                                <input type="number" name="cart_threshold" id="cart_threshold" step="0.01" min="0" required value="50">
                                <p class="description"><?php esc_html_e( 'Minimum cart subtotal required for free shipping (e.g., 50 for 50€).', 'giodc-woo-free-shipping-by-categories' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Active', 'giodc-woo-free-shipping-by-categories' ); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="active" id="active" value="1" checked>
                                    <?php esc_html_e( 'Enable this rule', 'giodc-woo-free-shipping-by-categories' ); ?>
                                </label>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="submit">
                        <button type="submit" class="button button-primary"><?php esc_html_e( 'Save Rule', 'giodc-woo-free-shipping-by-categories' ); ?></button>
                        <button type="button" class="button" id="giodc-wfsbc-reset"><?php esc_html_e( 'Reset', 'giodc-woo-free-shipping-by-categories' ); ?></button>
                    </p>
                </form>
            </div>
            
            <div class="giodc-wfsbc-section">
                <h2><?php esc_html_e( 'Existing Rules', 'giodc-woo-free-shipping-by-categories' ); ?></h2>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Shipping Method', 'giodc-woo-free-shipping-by-categories' ); ?></th>
                            <th><?php esc_html_e( 'Categories', 'giodc-woo-free-shipping-by-categories' ); ?></th>
                            <th><?php esc_html_e( 'Threshold', 'giodc-woo-free-shipping-by-categories' ); ?></th>
                            <th><?php esc_html_e( 'Apply to Children', 'giodc-woo-free-shipping-by-categories' ); ?></th>
                            <th><?php esc_html_e( 'Active', 'giodc-woo-free-shipping-by-categories' ); ?></th>
                            <th><?php esc_html_e( 'Actions', 'giodc-woo-free-shipping-by-categories' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $rules ) ) : ?>
                            <tr>
                                <td colspan="6"><?php esc_html_e( 'No rules found. Create your first rule above.', 'giodc-woo-free-shipping-by-categories' ); ?></td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ( $rules as $rule ) : 
                                $method_info = isset( $methods[ $rule['shipping_method_id'] ] ) ? $methods[ $rule['shipping_method_id'] ] : null;
                                $cat_ids = json_decode( $rule['category_ids'], true );
                                $cat_names = array();
                                foreach ( $cat_ids as $cat_id ) {
                                    $term = get_term( $cat_id, 'product_cat' );
                                    if ( $term && ! is_wp_error( $term ) ) {
                                        $cat_names[] = $term->name;
                                    }
                                }
                            ?>
                                <tr data-rule="<?php echo esc_attr( wp_json_encode( $rule ) ); ?>">
                                    <td>
                                        <?php if ( $method_info ) : ?>
                                            <?php echo esc_html( $method_info['title'] ); ?><br>
                                            <small><?php echo esc_html( $method_info['zone_name'] ); ?></small>
                                        <?php else : ?>
                                            <?php esc_html_e( 'Method not found', 'giodc-woo-free-shipping-by-categories' ); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html( implode( ', ', $cat_names ) ); ?></td>
                                    <td><?php echo esc_html( wc_price( $rule['cart_threshold'] ) ); ?></td>
                                    <td><?php echo $rule['apply_to_children'] ? esc_html__( 'Yes', 'giodc-woo-free-shipping-by-categories' ) : esc_html__( 'No', 'giodc-woo-free-shipping-by-categories' ); ?></td>
                                    <td><?php echo $rule['active'] ? esc_html__( 'Yes', 'giodc-woo-free-shipping-by-categories' ) : esc_html__( 'No', 'giodc-woo-free-shipping-by-categories' ); ?></td>
                                    <td>
                                        <button type="button" class="button giodc-wfsbc-edit" data-id="<?php echo esc_attr( $rule['id'] ); ?>"><?php esc_html_e( 'Edit', 'giodc-woo-free-shipping-by-categories' ); ?></button>
                                        <button type="button" class="button giodc-wfsbc-delete" data-id="<?php echo esc_attr( $rule['id'] ); ?>"><?php esc_html_e( 'Delete', 'giodc-woo-free-shipping-by-categories' ); ?></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }

    public function ajax_save_rule() {
        if ( ! wp_verify_nonce( $_POST['giodc_wfsbc_nonce'] ?? '', 'giodc_wfsbc_nonce' ) ) {
            wp_send_json_error( 'Nonce verification failed' );
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( __( 'Permission denied.', 'giodc-woo-free-shipping-by-categories' ) );
        }

        $data = array(
            'shipping_method_id' => isset( $_POST['shipping_method_id'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_method_id'] ) ) : '',
            'category_ids'       => isset( $_POST['category_ids'] ) ? array_map( 'intval', wp_unslash( $_POST['category_ids'] ) ) : array(),
            'cart_threshold'     => isset( $_POST['cart_threshold'] ) ? floatval( wp_unslash( $_POST['cart_threshold'] ) ) : 0,
            'apply_to_children'  => isset( $_POST['apply_to_children'] ),
            'active'             => isset( $_POST['active'] ),
        );

        if ( empty( $data['shipping_method_id'] ) || empty( $data['category_ids'] ) ) {
            wp_send_json_error( __( 'Please fill in all required fields.', 'giodc-woo-free-shipping-by-categories' ) );
        }

        $id = isset( $_POST['rule_id'] ) ? intval( wp_unslash( $_POST['rule_id'] ) ) : null;
        if ( empty( $id ) ) {
            $id = null;
        }

        $result = GIODC_WFSBC_Rules::get_instance()->save_rule( $data, $id );

        if ( $result === false ) {
            global $wpdb;
            error_log( 'Failed to save rule. DB Error: ' . $wpdb->last_error );
            wp_send_json_error( 'Failed to save rule. DB Error: ' . $wpdb->last_error );
        } else {
            wp_send_json_success( array( 'id' => $result ) );
        }
    }

    public function ajax_delete_rule() {
        if ( ! wp_verify_nonce( $_POST['giodc_wfsbc_nonce'] ?? '', 'giodc_wfsbc_nonce' ) ) {
            wp_send_json_error( 'Nonce verification failed' );
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( __( 'Permission denied.', 'giodc-woo-free-shipping-by-categories' ) );
        }

        $id = isset( $_POST['id'] ) ? intval( wp_unslash( $_POST['id'] ) ) : 0;

        if ( ! $id ) {
            wp_send_json_error( __( 'Invalid rule ID.', 'giodc-woo-free-shipping-by-categories' ) );
        }

        $result = GIODC_WFSBC_Rules::get_instance()->delete_rule( $id );

        if ( $result ) {
            wp_send_json_success();
        } else {
            wp_send_json_error( __( 'Failed to delete rule.', 'giodc-woo-free-shipping-by-categories' ) );
        }
    }
}
