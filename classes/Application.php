<?php

namespace Papaki\PiraeusBank\WooCommerce;
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Application {
    public const PLUGIN_NAMESPACE = 'woo-payment-gateway-for-piraeus-bank';
    public const VERSION          = '3.2.1';
    private $entrypoint_path;

    public function __construct( $entrypoint ) {
        $this->entrypoint_path = $entrypoint;

        // We're in plugins_loaded already (wooshop-piraeus.php), so the table exists before any gateway loads.
        Installer::maybe_install();

        $this->init();

        add_action( 'init', [ $this, 'load_languages' ] );
        add_filter( 'woocommerce_states', [ $this, 'piraeus_woocommerce_states' ] );
        add_action( 'before_woocommerce_init', [ $this, 'declare_transactions' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_classic_checkout_script' ], 20 );

        $checkout_block = new Checkout_Block( $entrypoint );
        $checkout_block->init();
    }

    public function init() {
        add_action( 'wp', [ $this, 'piraeusbank_message' ] );
        add_filter( 'woocommerce_payment_gateways', [ $this, 'woocommerce_add_piraeusbank_gateway' ] );
        add_filter( 'plugin_action_links', [ $this, 'piraeusbank_plugin_action_links' ], 10, 2 );
    }

    public function load_languages() {
        load_plugin_textdomain( self::PLUGIN_NAMESPACE, false, dirname( plugin_basename( __FILE__ ) ) . '/../languages/' );
    }

    /**
     * Load the cardholder-name toggle on the classic checkout.
     *
     * Runs after WooCommerce's own wp_enqueue_scripts callback (priority 10), which enqueues wc-checkout
     * on every checkout page, block or shortcode. The block checkout handles the field in
     * assets/js/blocks/checkout.js, so a page with the checkout block gets no script from here.
     *
     * @return void
     */
    public function enqueue_classic_checkout_script() {
        if ( ! wp_script_is( 'wc-checkout', 'enqueued' ) ) {
            return;
        }

        $page = get_queried_object();
        if ( $page instanceof \WP_Post && has_block( 'woocommerce/checkout', $page ) ) {
            return;
        }

        // A missing setting counts as "yes", the same default the gateway's get_option() gives the field.
        $settings = get_option( 'woocommerce_piraeusbank_gateway_settings', [] );
        if ( is_array( $settings ) && ( $settings['pb_cardholder_name'] ?? 'yes' ) !== 'yes' ) {
            return;
        }

        wp_enqueue_script(
            'piraeusbank-classic-checkout',
            plugins_url( 'assets/js/classic-checkout.js', dirname( __FILE__ ) ),
            [ 'jquery', 'wc-checkout' ],
            self::VERSION,
            true
        );
    }

    public function piraeusbank_message() {
        if ( ! is_order_received_page() ) {
            return;
        }

        // wc_get_order() returns false for an unknown id, where new WC_Order() would throw.
        $order = wc_get_order( absint( get_query_var( 'order-received' ) ) );
        if ( ! $order || 'piraeusbank_gateway' !== $order->get_payment_method() ) {
            return;
        }

        $piraeusbank_message = $order->get_meta( '_piraeusbank_message', true );
        if ( empty( $piraeusbank_message ) || ! is_array( $piraeusbank_message ) ) {
            return;
        }

        $order->delete_meta_data( '_piraeusbank_message' );
        $order->save_meta_data();

        wc_add_notice( $piraeusbank_message['message'], $piraeusbank_message['message_type'] );
    }

    public function woocommerce_add_piraeusbank_gateway( $methods ) {
        $methods[] = '\Papaki\PiraeusBank\WooCommerce\WC_Piraeusbank_Gateway';
        return $methods;
    }

    public function piraeusbank_plugin_action_links( $links, $file ) {
        static $this_plugin;

        if ( ! $this_plugin ) {
            $this_plugin = plugin_basename( __FILE__ );
        }

        if ( $file == $this_plugin ) {
            $settings_link = '<a href="' . get_bloginfo( 'wpurl' ) . '/wp-admin/admin.php?page=wc-settings&tab=checkout&section=WC_Piraeusbank_Gateway">Settings</a>';
            array_unshift( $links, $settings_link );
        }
        return $links;
    }

    public function piraeus_woocommerce_states( $states ) {
        $states['CY'] = array(
            '04' => __( 'Ammochostos', 'woo-payment-gateway-for-piraeus-bank' ),
            '06' => __( 'Keryneia', 'woo-payment-gateway-for-piraeus-bank' ),
            '03' => __( 'Larnaka', 'woo-payment-gateway-for-piraeus-bank' ),
            '01' => __( 'Lefkosia', 'woo-payment-gateway-for-piraeus-bank' ),
            '02' => __( 'Lemesos', 'woo-payment-gateway-for-piraeus-bank' ),
            '05' => __( 'Pafos', 'woo-payment-gateway-for-piraeus-bank' ),
        );
        $states['DE'] = array(
            'BW' => __( 'Baden-Württemberg', 'woo-payment-gateway-for-piraeus-bank' ),
            'BY' => __( 'Bayern', 'woo-payment-gateway-for-piraeus-bank' ),
            'BE' => __( 'Berlin', 'woo-payment-gateway-for-piraeus-bank' ),
            'BB' => __( 'Brandenburg', 'woo-payment-gateway-for-piraeus-bank' ),
            'HB' => __( 'Bremen', 'woo-payment-gateway-for-piraeus-bank' ),
            'HH' => __( 'Hamburg', 'woo-payment-gateway-for-piraeus-bank' ),
            'HE' => __( 'Hessen', 'woo-payment-gateway-for-piraeus-bank' ),
            'MV' => __( 'Mecklenburg-Vorpommern', 'woo-payment-gateway-for-piraeus-bank' ),
            'NI' => __( 'Niedersachsen', 'woo-payment-gateway-for-piraeus-bank' ),
            'NW' => __( 'Nordrhein-Westfalen', 'woo-payment-gateway-for-piraeus-bank' ),
            'RP' => __( 'Rheinland-Pfalz', 'woo-payment-gateway-for-piraeus-bank' ),
            'SL' => __( 'Saarland', 'woo-payment-gateway-for-piraeus-bank' ),
            'SN' => __( 'Sachsen', 'woo-payment-gateway-for-piraeus-bank' ),
            'ST' => __( 'Sachsen-Anhalt', 'woo-payment-gateway-for-piraeus-bank' ),
            'SH' => __( 'Schleswig-Holstein', 'woo-payment-gateway-for-piraeus-bank' ),
            'TH' => __( 'Thüringen', 'woo-payment-gateway-for-piraeus-bank' ),
        );
        // __('Piraeus Bank Gateway', 'woo-payment-gateway-for-piraeus-bank')
        return $states;
    }

    /**
     * Custom function to declare compatibility with piraeusbank_transactions feature
     */
    public function declare_transactions() {
        global $wpdb;

        if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class) ) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', $this->entrypoint_path, true );
        }
    }
}
