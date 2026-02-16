<?php
/**
 * Plugin Name: Compatible Products for WooCommerce
 * Plugin URI: https://example.com/compatible-products
 * Description: Suggests compatible products (cross-sell) based on WooCommerce product attributes. Includes Bricks Builder Query Type integration.
 * Version: 1.0.0
 * Author: Ale Aruca
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: compatible-products
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * WC requires at least: 8.0
 * WC tested up to: 9.0
 */

defined('ABSPATH') || exit;

// Plugin constants
define('COMPAT_PRODUCTS_VERSION', '1.0.0');
define('COMPAT_PRODUCTS_PLUGIN_FILE', __FILE__);
define('COMPAT_PRODUCTS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('COMPAT_PRODUCTS_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Main plugin class
 */
final class Compatible_Products {

    /**
     * Single instance
     */
    private static ?Compatible_Products $instance = null;

    /**
     * Plugin components
     */
    public $data_loader;
    public $caliber_normalizer;
    public $mount_normalizer;
    public $product_classifier;
    public $compatibility_engine;
    public $cache_handler;
    public $bricks_integration;
    public $shortcode;
    public $admin_settings;

    /**
     * Get instance
     */
    public static function instance(): Compatible_Products {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->check_requirements();
        $this->includes();
        $this->init_hooks();
    }

    /**
     * Check plugin requirements
     */
    private function check_requirements(): void {
        // Check WooCommerce
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', function() {
                echo '<div class="error"><p>';
                esc_html_e('Compatible Products requires WooCommerce to be installed and activated.', 'compatible-products');
                echo '</p></div>';
            });
            return;
        }
    }

    /**
     * Include required files
     */
    private function includes(): void {
        // Core classes
        require_once COMPAT_PRODUCTS_PLUGIN_DIR . 'includes/class-data-loader.php';
        require_once COMPAT_PRODUCTS_PLUGIN_DIR . 'includes/class-caliber-normalizer.php';
        require_once COMPAT_PRODUCTS_PLUGIN_DIR . 'includes/class-mount-normalizer.php';
        require_once COMPAT_PRODUCTS_PLUGIN_DIR . 'includes/class-product-classifier.php';
        require_once COMPAT_PRODUCTS_PLUGIN_DIR . 'includes/class-compatibility-engine.php';
        require_once COMPAT_PRODUCTS_PLUGIN_DIR . 'includes/class-cache-handler.php';
        require_once COMPAT_PRODUCTS_PLUGIN_DIR . 'includes/class-bricks-integration.php';
        require_once COMPAT_PRODUCTS_PLUGIN_DIR . 'includes/class-shortcode.php';

        // Admin
        if (is_admin()) {
            require_once COMPAT_PRODUCTS_PLUGIN_DIR . 'admin/class-admin-settings.php';
        }
    }

    /**
     * Initialize hooks
     */
    private function init_hooks(): void {
        add_action('plugins_loaded', [$this, 'init'], 20);
        add_action('init', [$this, 'load_textdomain']);
        
        // Activation/Deactivation
        register_activation_hook(__FILE__, [$this, 'activate']);
        register_deactivation_hook(__FILE__, [$this, 'deactivate']);
    }

    /**
     * Initialize plugin components
     */
    public function init(): void {
        // Check WooCommerce again after plugins loaded
        if (!class_exists('WooCommerce')) {
            return;
        }

        // Initialize components
        $this->caliber_normalizer = new Compat_Products_Caliber_Normalizer();
        $this->mount_normalizer = new Compat_Products_Mount_Normalizer();
        $this->data_loader = new Compat_Products_Data_Loader();
        $this->product_classifier = new Compat_Products_Product_Classifier();
        $this->cache_handler = new Compat_Products_Cache_Handler();
        $this->compatibility_engine = new Compat_Products_Compatibility_Engine(
            $this->data_loader,
            $this->caliber_normalizer,
            $this->mount_normalizer,
            $this->product_classifier,
            $this->cache_handler
        );
        $this->bricks_integration = new Compat_Products_Bricks_Integration($this->compatibility_engine);
        $this->shortcode = new Compat_Products_Shortcode($this->compatibility_engine);

        // Admin
        if (is_admin()) {
            $this->admin_settings = new Compat_Products_Admin_Settings($this->compatibility_engine, $this->cache_handler);
        }
    }

    /**
     * Load text domain
     */
    public function load_textdomain(): void {
        load_plugin_textdomain(
            'compatible-products',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages'
        );
    }

    /**
     * Plugin activation
     */
    public function activate(): void {
        // Set default options
        $defaults = [
            'cache_enabled' => true,
            'cache_ttl' => DAY_IN_SECONDS,
            'debug_mode' => false,
            'default_limit' => 3,
            'only_instock' => true,
        ];

        foreach ($defaults as $key => $value) {
            if (get_option('compat_products_' . $key) === false) {
                update_option('compat_products_' . $key, $value);
            }
        }

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate(): void {
        // Clear all transients
        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_compat_prod_%'");
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_compat_prod_%'");

        flush_rewrite_rules();
    }

    /**
     * Get plugin option
     */
    public static function get_option(string $key, $default = null) {
        return get_option('compat_products_' . $key, $default);
    }

    /**
     * Prevent cloning
     */
    private function __clone() {}

    /**
     * Prevent unserialization
     */
    public function __wakeup() {
        throw new \Exception('Cannot unserialize singleton');
    }
}

/**
 * Returns main plugin instance
 */
function compatible_products(): Compatible_Products {
    return Compatible_Products::instance();
}

// Initialize plugin
compatible_products();
