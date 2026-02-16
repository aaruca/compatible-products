<?php
/**
 * Admin Settings - Settings page under WooCommerce menu
 *
 * @package Compatible_Products
 */

defined('ABSPATH') || exit;

class Compat_Products_Admin_Settings {

    private Compat_Products_Compatibility_Engine $engine;
    private Compat_Products_Cache_Handler $cache_handler;

    /**
     * Settings page slug
     */
    private const PAGE_SLUG = 'compatible-products-settings';

    /**
     * Constructor
     */
    public function __construct(
        Compat_Products_Compatibility_Engine $engine,
        Compat_Products_Cache_Handler $cache_handler
    ) {
        $this->engine = $engine;
        $this->cache_handler = $cache_handler;
        $this->register_hooks();
    }

    /**
     * Register hooks
     */
    private function register_hooks(): void {
        add_action('admin_menu', [$this, 'add_menu_page']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('wp_ajax_compat_products_test', [$this, 'ajax_test_compatibility']);
        add_action('wp_ajax_compat_products_clear_cache', [$this, 'ajax_clear_cache']);
    }

    /**
     * Add menu page under WooCommerce
     */
    public function add_menu_page(): void {
        add_submenu_page(
            'woocommerce',
            __('Compatible Products', 'compatible-products'),
            __('Compatible Products', 'compatible-products'),
            'manage_woocommerce',
            self::PAGE_SLUG,
            [$this, 'render_page']
        );
    }

    /**
     * Register settings
     */
    public function register_settings(): void {
        // Register settings
        register_setting('compat_products_settings', 'compat_products_cache_enabled', [
            'type' => 'boolean',
            'default' => true,
            'sanitize_callback' => 'rest_sanitize_boolean',
        ]);

        register_setting('compat_products_settings', 'compat_products_cache_ttl', [
            'type' => 'integer',
            'default' => DAY_IN_SECONDS,
            'sanitize_callback' => 'absint',
        ]);

        register_setting('compat_products_settings', 'compat_products_default_limit', [
            'type' => 'integer',
            'default' => 3,
            'sanitize_callback' => function($value) {
                return max(1, min(24, absint($value)));
            },
        ]);

        register_setting('compat_products_settings', 'compat_products_only_instock', [
            'type' => 'boolean',
            'default' => true,
            'sanitize_callback' => 'rest_sanitize_boolean',
        ]);

        register_setting('compat_products_settings', 'compat_products_debug_mode', [
            'type' => 'boolean',
            'default' => false,
            'sanitize_callback' => 'rest_sanitize_boolean',
        ]);

        // Settings sections
        add_settings_section(
            'compat_products_general',
            __('General Settings', 'compatible-products'),
            null,
            self::PAGE_SLUG
        );

        add_settings_section(
            'compat_products_cache',
            __('Cache Settings', 'compatible-products'),
            [$this, 'render_cache_section'],
            self::PAGE_SLUG
        );

        add_settings_section(
            'compat_products_test',
            __('Test Compatibility', 'compatible-products'),
            [$this, 'render_test_section'],
            self::PAGE_SLUG
        );

        // Settings fields - General
        add_settings_field(
            'default_limit',
            __('Default Products Count', 'compatible-products'),
            [$this, 'render_number_field'],
            self::PAGE_SLUG,
            'compat_products_general',
            [
                'name' => 'compat_products_default_limit',
                'min' => 1,
                'max' => 24,
                'description' => __('Default number of compatible products to show.', 'compatible-products'),
            ]
        );

        add_settings_field(
            'only_instock',
            __('Only In Stock', 'compatible-products'),
            [$this, 'render_checkbox_field'],
            self::PAGE_SLUG,
            'compat_products_general',
            [
                'name' => 'compat_products_only_instock',
                'description' => __('Only show products that are in stock.', 'compatible-products'),
            ]
        );

        add_settings_field(
            'debug_mode',
            __('Debug Mode', 'compatible-products'),
            [$this, 'render_checkbox_field'],
            self::PAGE_SLUG,
            'compat_products_general',
            [
                'name' => 'compat_products_debug_mode',
                'description' => __('Enable debug logging for troubleshooting.', 'compatible-products'),
            ]
        );

        // Settings fields - Cache
        add_settings_field(
            'cache_enabled',
            __('Enable Cache', 'compatible-products'),
            [$this, 'render_checkbox_field'],
            self::PAGE_SLUG,
            'compat_products_cache',
            [
                'name' => 'compat_products_cache_enabled',
                'description' => __('Cache compatibility results for faster loading.', 'compatible-products'),
            ]
        );

        add_settings_field(
            'cache_ttl',
            __('Cache Duration', 'compatible-products'),
            [$this, 'render_select_field'],
            self::PAGE_SLUG,
            'compat_products_cache',
            [
                'name' => 'compat_products_cache_ttl',
                'options' => [
                    HOUR_IN_SECONDS => __('1 Hour', 'compatible-products'),
                    6 * HOUR_IN_SECONDS => __('6 Hours', 'compatible-products'),
                    12 * HOUR_IN_SECONDS => __('12 Hours', 'compatible-products'),
                    DAY_IN_SECONDS => __('24 Hours', 'compatible-products'),
                    WEEK_IN_SECONDS => __('1 Week', 'compatible-products'),
                ],
                'description' => __('How long to keep cached results.', 'compatible-products'),
            ]
        );
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_assets(string $hook): void {
        if (!str_contains($hook, self::PAGE_SLUG)) {
            return;
        }

        wp_enqueue_style(
            'compat-products-admin',
            COMPAT_PRODUCTS_PLUGIN_URL . 'assets/css/admin.css',
            [],
            COMPAT_PRODUCTS_VERSION
        );

        wp_enqueue_script(
            'compat-products-admin',
            COMPAT_PRODUCTS_PLUGIN_URL . 'assets/js/admin.js',
            ['jquery'],
            COMPAT_PRODUCTS_VERSION,
            true
        );

        wp_localize_script('compat-products-admin', 'compatProductsAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('compat_products_admin'),
            'strings' => [
                'testing' => __('Testing...', 'compatible-products'),
                'clearing' => __('Clearing...', 'compatible-products'),
                'cleared' => __('Cache cleared!', 'compatible-products'),
                'error' => __('An error occurred.', 'compatible-products'),
            ],
        ]);
    }

    /**
     * Render settings page
     */
    public function render_page(): void {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        include COMPAT_PRODUCTS_PLUGIN_DIR . 'admin/views/settings-page.php';
    }

    /**
     * Render cache section description
     */
    public function render_cache_section(): void {
        $stats = $this->cache_handler->get_stats();
        ?>
        <p><?php esc_html_e('Configure caching to improve performance.', 'compatible-products'); ?></p>
        <div class="compat-products-cache-stats">
            <span class="stat">
                <strong><?php esc_html_e('Cached Items:', 'compatible-products'); ?></strong>
                <?php echo esc_html($stats['count']); ?>
            </span>
            <span class="stat">
                <strong><?php esc_html_e('Cache Size:', 'compatible-products'); ?></strong>
                <?php echo esc_html($stats['size_formatted']); ?>
            </span>
            <button type="button" class="button button-secondary" id="compat-products-clear-cache">
                <?php esc_html_e('Clear All Cache', 'compatible-products'); ?>
            </button>
            <span id="compat-products-cache-status"></span>
        </div>
        <?php
    }

    /**
     * Render test section
     */
    public function render_test_section(): void {
        ?>
        <p><?php esc_html_e('Test the compatibility engine with a specific product.', 'compatible-products'); ?></p>
        <div class="compat-products-test-form">
            <label for="test-product-id"><?php esc_html_e('Product ID:', 'compatible-products'); ?></label>
            <input type="number" id="test-product-id" min="1" placeholder="<?php esc_attr_e('Enter product ID', 'compatible-products'); ?>">
            <label for="test-limit"><?php esc_html_e('Limit:', 'compatible-products'); ?></label>
            <input type="number" id="test-limit" min="1" max="24" value="3">
            <button type="button" class="button button-primary" id="compat-products-test-btn">
                <?php esc_html_e('Test Compatibility', 'compatible-products'); ?>
            </button>
        </div>
        <div id="compat-products-test-results" class="compat-products-test-results"></div>
        <?php
    }

    /**
     * Render number field
     */
    public function render_number_field(array $args): void {
        $value = get_option($args['name'], 3);
        $min = $args['min'] ?? 1;
        $max = $args['max'] ?? 100;
        ?>
        <input type="number" 
               name="<?php echo esc_attr($args['name']); ?>" 
               value="<?php echo esc_attr($value); ?>"
               min="<?php echo esc_attr($min); ?>"
               max="<?php echo esc_attr($max); ?>"
               class="small-text">
        <?php if (!empty($args['description'])): ?>
            <p class="description"><?php echo esc_html($args['description']); ?></p>
        <?php endif;
    }

    /**
     * Render checkbox field
     */
    public function render_checkbox_field(array $args): void {
        $value = get_option($args['name'], false);
        ?>
        <label>
            <input type="checkbox" 
                   name="<?php echo esc_attr($args['name']); ?>" 
                   value="1" 
                   <?php checked($value, true); ?>>
            <?php if (!empty($args['description'])): ?>
                <?php echo esc_html($args['description']); ?>
            <?php endif; ?>
        </label>
        <?php
    }

    /**
     * Render select field
     */
    public function render_select_field(array $args): void {
        $value = get_option($args['name'], '');
        ?>
        <select name="<?php echo esc_attr($args['name']); ?>">
            <?php foreach ($args['options'] as $option_value => $option_label): ?>
                <option value="<?php echo esc_attr($option_value); ?>" <?php selected($value, $option_value); ?>>
                    <?php echo esc_html($option_label); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($args['description'])): ?>
            <p class="description"><?php echo esc_html($args['description']); ?></p>
        <?php endif;
    }

    /**
     * AJAX: Test compatibility
     */
    public function ajax_test_compatibility(): void {
        check_ajax_referer('compat_products_admin', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(['message' => 'Permission denied']);
        }

        $product_id = (int) ($_POST['product_id'] ?? 0);
        $limit = (int) ($_POST['limit'] ?? 3);

        if (!$product_id) {
            wp_send_json_error(['message' => 'Invalid product ID']);
        }

        $product = wc_get_product($product_id);
        if (!$product) {
            wp_send_json_error(['message' => 'Product not found']);
        }

        // Get compatible products
        $compatible_ids = $this->engine->get_compatible_products($product_id, [
            'limit' => $limit,
            'only_instock' => false, // Show all for testing
        ]);

        // Build result data
        $results = [];
        foreach ($compatible_ids as $cid) {
            $compat_product = wc_get_product($cid);
            if ($compat_product) {
                $debug = $this->engine->get_debug_info($product_id, $cid);
                $results[] = [
                    'id' => $cid,
                    'name' => $compat_product->get_name(),
                    'type' => $debug['target']['class'] ?? 'unknown',
                    'score' => $debug['score'] ?? 0,
                    'edit_url' => get_edit_post_link($cid, 'raw'),
                ];
            }
        }

        // Get source info
        $source_debug = $this->engine->get_debug_info($product_id, $product_id);

        wp_send_json_success([
            'source' => [
                'id' => $product_id,
                'name' => $product->get_name(),
                'class' => $source_debug['source']['class'] ?? 'unknown',
                'caliber' => $source_debug['source']['caliber'] ?? '',
                'model' => $source_debug['source']['model'] ?? '',
            ],
            'results' => $results,
            'count' => count($results),
        ]);
    }

    /**
     * AJAX: Clear cache
     */
    public function ajax_clear_cache(): void {
        check_ajax_referer('compat_products_admin', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(['message' => 'Permission denied']);
        }

        $deleted = $this->cache_handler->clear_all();

        wp_send_json_success([
            'deleted' => $deleted,
            'message' => sprintf(__('%d cache entries cleared.', 'compatible-products'), $deleted),
        ]);
    }
}
