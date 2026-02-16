<?php
/**
 * Shortcode - [compatible_products] shortcode for non-Bricks usage
 *
 * @package Compatible_Products
 */

defined('ABSPATH') || exit;

class Compat_Products_Shortcode
{

    private Compat_Products_Compatibility_Engine $engine;

    /**
     * Constructor
     */
    public function __construct(Compat_Products_Compatibility_Engine $engine)
    {
        $this->engine = $engine;
        $this->register();
    }

    /**
     * Register shortcode
     */
    public function register(): void
    {
        add_shortcode('compatible_products', [$this, 'render']);
    }

    /**
     * Render shortcode
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public function render($atts): string
    {
        $atts = shortcode_atts([
            'id' => 0,            // Product ID (0 = current product)
            'limit' => 3,         // Number of products
            'class' => '',        // Additional CSS class
            'columns' => 3,       // Grid columns
            'instock' => 'yes',   // Only in stock
            'types' => '',        // Filter by types (comma-separated)
        ], $atts, 'compatible_products');

        // Get product ID
        $product_id = (int) $atts['id'];
        if (!$product_id) {
            global $product, $post;
            if ($product && is_a($product, 'WC_Product')) {
                $product_id = $product->get_id();
            } elseif ($post && $post->post_type === 'product') {
                $product_id = $post->ID;
            }
        }

        if (!$product_id) {
            return '';
        }

        // Build args
        $args = [
            'limit' => (int) $atts['limit'],
            'only_instock' => $atts['instock'] === 'yes',
            'match_types' => !empty($atts['types']) ? array_map('trim', explode(',', $atts['types'])) : [],
        ];

        // Get compatible products
        $product_ids = $this->engine->get_compatible_products($product_id, $args);

        if (empty($product_ids)) {
            return '';
        }

        // Build output
        $wrapper_class = 'compatible-products-grid';
        if (!empty($atts['class'])) {
            $wrapper_class .= ' ' . esc_attr($atts['class']);
        }

        $columns = (int) $atts['columns'];
        $columns = max(1, min(6, $columns)); // Clamp between 1-6

        ob_start();
        ?>
        <div class="<?php echo esc_attr($wrapper_class); ?>" style="--cp-columns: <?php echo $columns; ?>">
            <ul class="products columns-<?php echo $columns; ?>">
                <?php
                foreach ($product_ids as $pid) {
                    $product = wc_get_product($pid);
                    if (!$product) {
                        continue;
                    }

                    // Use WooCommerce template
                    wc_setup_product_data($pid);
                    wc_get_template_part('content', 'product');
                }
                wp_reset_postdata();
                ?>
            </ul>
        </div>
        <?php

        $output = ob_get_clean();

        return $output;
    }
}
