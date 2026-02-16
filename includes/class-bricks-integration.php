<?php
/**
 * Bricks Builder Integration - Custom Query Type for Compatible Products
 *
 * @package Compatible_Products
 */

defined('ABSPATH') || exit;

class Compat_Products_Bricks_Integration
{

    private Compat_Products_Compatibility_Engine $engine;

    /**
     * Constructor
     */
    public function __construct(Compat_Products_Compatibility_Engine $engine)
    {
        $this->engine = $engine;
        $this->register_hooks();
    }

    /**
     * Register hooks
     */
    private function register_hooks(): void
    {
        // Check if Bricks is active
        if (!defined('BRICKS_VERSION')) {
            return;
        }

        // Register query type
        add_filter('bricks/setup/control_options', [$this, 'register_query_type']);

        // Add controls to query panel
        add_filter('bricks/element/settings/control_groups', [$this, 'add_control_groups'], 10, 2);
        add_filter('bricks/element/controls', [$this, 'add_controls'], 10, 2);

        // Run the query
        add_filter('bricks/query/run', [$this, 'run_query'], 10, 2);

        // Convert loop object
        add_filter('bricks/query/loop_object', [$this, 'set_loop_object'], 10, 3);
    }

    /**
     * Register query type in Bricks
     */
    public function register_query_type(array $options): array
    {
        $options['queryTypes']['compatible_products'] = esc_html__('Compatible Products', 'compatible-products');
        return $options;
    }

    /**
     * Add control groups
     */
    public function add_control_groups(array $control_groups, string $element_name): array
    {
        // Only for elements with query controls
        if (!$this->is_query_element($element_name)) {
            return $control_groups;
        }

        $control_groups['compatible_products'] = [
            'title' => esc_html__('Compatible Products', 'compatible-products'),
            'tab' => 'content',
        ];

        return $control_groups;
    }

    /**
     * Add controls to query panel
     */
    public function add_controls(array $controls, string $element_name): array
    {
        // Only for elements with query controls
        if (!$this->is_query_element($element_name)) {
            return $controls;
        }

        // Source Product
        $controls['compatible_products_source'] = [
            'tab' => 'content',
            'group' => 'compatible_products',
            'label' => esc_html__('Source Product', 'compatible-products'),
            'type' => 'select',
            'options' => [
                'current' => esc_html__('Current Product', 'compatible-products'),
                'cart_first' => esc_html__('First Cart Item', 'compatible-products'),
                'cart_last' => esc_html__('Last Added to Cart', 'compatible-products'),
                'specific' => esc_html__('Specific Product ID', 'compatible-products'),
            ],
            'default' => 'current',
            'required' => [
                ['query.objectType', '=', 'compatible_products'],
            ],
        ];

        // Specific Product ID
        $controls['compatible_products_product_id'] = [
            'tab' => 'content',
            'group' => 'compatible_products',
            'label' => esc_html__('Product ID', 'compatible-products'),
            'type' => 'number',
            'placeholder' => esc_html__('Enter product ID', 'compatible-products'),
            'required' => [
                ['query.objectType', '=', 'compatible_products'],
                ['query.compatible_products_source', '=', 'specific'],
            ],
        ];

        // Number of Products
        $controls['compatible_products_limit'] = [
            'tab' => 'content',
            'group' => 'compatible_products',
            'label' => esc_html__('Number of Products', 'compatible-products'),
            'type' => 'number',
            'min' => 1,
            'max' => 24,
            'default' => 3,
            'required' => [
                ['query.objectType', '=', 'compatible_products'],
            ],
        ];

        // Only In Stock
        $controls['compatible_products_instock'] = [
            'tab' => 'content',
            'group' => 'compatible_products',
            'label' => esc_html__('Only In Stock', 'compatible-products'),
            'type' => 'checkbox',
            'default' => true,
            'required' => [
                ['query.objectType', '=', 'compatible_products'],
            ],
        ];

        // Match Types Filter
        $controls['compatible_products_match_types'] = [
            'tab' => 'content',
            'group' => 'compatible_products',
            'label' => esc_html__('Filter by Type', 'compatible-products'),
            'type' => 'select',
            'multiple' => true,
            'options' => [
                'ammo' => esc_html__('Ammunition', 'compatible-products'),
                'magazine' => esc_html__('Magazines', 'compatible-products'),
                'optic' => esc_html__('Optics', 'compatible-products'),
                'mount' => esc_html__('Mounts', 'compatible-products'),
                'suppressor' => esc_html__('Suppressors', 'compatible-products'),
                'holster' => esc_html__('Holsters', 'compatible-products'),
                'parts' => esc_html__('Parts', 'compatible-products'),
                'cleaning' => esc_html__('Cleaning', 'compatible-products'),
                'bipod' => esc_html__('Bipods', 'compatible-products'),
                'firearm' => esc_html__('Firearms', 'compatible-products'),
            ],
            'placeholder' => esc_html__('All Types', 'compatible-products'),
            'required' => [
                ['query.objectType', '=', 'compatible_products'],
            ],
        ];

        // Exclude Categories
        $controls['compatible_products_exclude_cats'] = [
            'tab' => 'content',
            'group' => 'compatible_products',
            'label' => esc_html__('Exclude Categories', 'compatible-products'),
            'type' => 'select',
            'multiple' => true,
            'options' => $this->get_product_category_options(),
            'placeholder' => esc_html__('None', 'compatible-products'),
            'required' => [
                ['query.objectType', '=', 'compatible_products'],
            ],
        ];

        return $controls;
    }

    /**
     * Run the compatible products query
     */
    public function run_query($results, $query_obj)
    {
        if ($query_obj->object_type !== 'compatible_products') {
            return $results;
        }

        $settings = $query_obj->settings;

        // Get source product ID
        $product_id = $this->get_source_product_id($settings);

        if (!$product_id) {
            return [];
        }

        // Build args
        $args = [
            'limit' => (int) ($settings['query']['compatible_products_limit'] ?? 3),
            'only_instock' => !empty($settings['query']['compatible_products_instock']),
            'exclude_categories' => $settings['query']['compatible_products_exclude_cats'] ?? [],
            'match_types' => $settings['query']['compatible_products_match_types'] ?? [],
        ];

        // Get compatible products
        return $this->engine->get_compatible_products($product_id, $args);
    }

    /**
     * Set loop object (convert ID to WC_Product)
     */
    public function set_loop_object($loop_object, $loop_key, $query_obj)
    {
        if ($query_obj->object_type !== 'compatible_products') {
            return $loop_object;
        }

        // Convert product ID to WC_Product object
        if (is_numeric($loop_object)) {
            return wc_get_product($loop_object);
        }

        return $loop_object;
    }

    /**
     * Get source product ID from settings
     */
    private function get_source_product_id(array $settings): int
    {
        $source = $settings['query']['compatible_products_source'] ?? 'current';

        switch ($source) {
            case 'current':
                // Get current product ID
                global $product;
                if ($product && is_a($product, 'WC_Product')) {
                    return $product->get_id();
                }
                // Fallback to post ID
                global $post;
                if ($post && $post->post_type === 'product') {
                    return $post->ID;
                }
                return 0;

            case 'cart_first':
                if (!WC()->cart) {
                    return 0;
                }
                $cart_items = WC()->cart->get_cart();
                $first_item = reset($cart_items);
                return $first_item ? (int) $first_item['product_id'] : 0;

            case 'cart_last':
                if (!WC()->cart) {
                    return 0;
                }
                $cart_items = WC()->cart->get_cart();
                $last_item = end($cart_items);
                return $last_item ? (int) $last_item['product_id'] : 0;

            case 'specific':
                return (int) ($settings['query']['compatible_products_product_id'] ?? 0);

            default:
                return 0;
        }
    }

    /**
     * Get product categories as options
     */
    private function get_product_category_options(): array
    {
        $categories = get_terms([
            'taxonomy' => 'product_cat',
            'hide_empty' => false,
        ]);

        if (is_wp_error($categories)) {
            return [];
        }

        $options = [];
        foreach ($categories as $category) {
            $options[$category->term_id] = $category->name;
        }

        return $options;
    }

    /**
     * Check if element supports query
     */
    private function is_query_element(string $element_name): bool
    {
        // Elements that support query loops
        $query_elements = [
            'container',
            'block',
            'div',
            'section',
        ];

        return in_array($element_name, $query_elements, true);
    }
}
