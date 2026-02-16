<?php
/**
 * Data Loader - Bulk loads product data with optimized SQL queries
 *
 * @package Compatible_Products
 */

defined('ABSPATH') || exit;

class Compat_Products_Data_Loader
{

    /**
     * Load all product data in bulk for a set of product IDs
     *
     * @param array $product_ids Array of product IDs
     * @return array Associative array of product data keyed by product ID
     */
    public function load_products_data(array $product_ids): array
    {
        if (empty($product_ids)) {
            return [];
        }

        // Bulk load all data in parallel
        $attributes = $this->get_products_attributes_bulk($product_ids);
        $names = $this->get_products_names_bulk($product_ids);
        $categories = $this->get_products_categories_bulk($product_ids);

        // Merge into unified structure
        $products_data = [];
        foreach ($product_ids as $pid) {
            $products_data[$pid] = [
                'id' => $pid,
                'name' => $names[$pid] ?? '',
                'categories' => $categories[$pid] ?? [],
                'attributes' => $attributes[$pid] ?? [],
            ];
        }

        return $products_data;
    }

    /**
     * Get all attributes for multiple products in a single query
     *
     * @param array $product_ids Array of product IDs
     * @return array Associative array [product_id => [attribute_slug => value]]
     */
    public function get_products_attributes_bulk(array $product_ids): array
    {
        global $wpdb;

        if (empty($product_ids)) {
            return [];
        }

        $ids_placeholder = implode(',', array_map('intval', $product_ids));

        // Query all product attribute terms
        $query = $wpdb->prepare(
            "SELECT 
                tr.object_id as product_id,
                tt.taxonomy,
                t.name as term_name,
                t.slug as term_slug
            FROM {$wpdb->term_relationships} tr
            INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
            INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
            WHERE tr.object_id IN ({$ids_placeholder})
            AND tt.taxonomy LIKE %s",
            'pa_%'
        );

        $results = $wpdb->get_results($query);

        // Organize by product_id
        $products_attributes = [];
        foreach ($results as $row) {
            $product_id = (int) $row->product_id;
            // Remove 'pa_' prefix and convert underscores to dashes for consistency
            $attr_slug = str_replace('pa_', '', $row->taxonomy);
            $attr_slug = str_replace('_', '-', $attr_slug);

            if (!isset($products_attributes[$product_id])) {
                $products_attributes[$product_id] = [];
            }

            // Handle multiple values for same attribute (store as array)
            if (isset($products_attributes[$product_id][$attr_slug])) {
                if (!is_array($products_attributes[$product_id][$attr_slug])) {
                    $products_attributes[$product_id][$attr_slug] = [$products_attributes[$product_id][$attr_slug]];
                }
                $products_attributes[$product_id][$attr_slug][] = $row->term_name;
            } else {
                $products_attributes[$product_id][$attr_slug] = $row->term_name;
            }
        }

        return $products_attributes;
    }

    /**
     * Get product names in bulk
     *
     * @param array $product_ids Array of product IDs
     * @return array Associative array [product_id => name]
     */
    public function get_products_names_bulk(array $product_ids): array
    {
        global $wpdb;

        if (empty($product_ids)) {
            return [];
        }

        $ids_placeholder = implode(',', array_map('intval', $product_ids));

        $query = "SELECT ID, post_title 
                  FROM {$wpdb->posts} 
                  WHERE ID IN ({$ids_placeholder})";

        $results = $wpdb->get_results($query);

        $names = [];
        foreach ($results as $row) {
            $names[(int) $row->ID] = $row->post_title;
        }

        return $names;
    }

    /**
     * Get product categories in bulk
     *
     * @param array $product_ids Array of product IDs
     * @return array Associative array [product_id => [category_names]]
     */
    public function get_products_categories_bulk(array $product_ids): array
    {
        global $wpdb;

        if (empty($product_ids)) {
            return [];
        }

        $ids_placeholder = implode(',', array_map('intval', $product_ids));

        $query = "SELECT tr.object_id as product_id, t.name as category_name, t.slug as category_slug
                  FROM {$wpdb->term_relationships} tr
                  INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                  INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
                  WHERE tr.object_id IN ({$ids_placeholder})
                  AND tt.taxonomy = 'product_cat'";

        $results = $wpdb->get_results($query);

        $categories = [];
        foreach ($results as $row) {
            $product_id = (int) $row->product_id;
            if (!isset($categories[$product_id])) {
                $categories[$product_id] = [];
            }
            $categories[$product_id][] = $row->category_name;
        }

        return $categories;
    }

    /**
     * Get product stock status in bulk
     *
     * @param array $product_ids Array of product IDs
     * @return array Associative array [product_id => 'instock'|'outofstock']
     */
    public function get_products_stock_status_bulk(array $product_ids): array
    {
        global $wpdb;

        if (empty($product_ids)) {
            return [];
        }

        $ids_placeholder = implode(',', array_map('intval', $product_ids));

        $query = "SELECT post_id, meta_value 
                  FROM {$wpdb->postmeta} 
                  WHERE post_id IN ({$ids_placeholder})
                  AND meta_key = '_stock_status'";

        $results = $wpdb->get_results($query);

        $stock_status = [];
        foreach ($results as $row) {
            $stock_status[(int) $row->post_id] = $row->meta_value;
        }

        return $stock_status;
    }

    /**
     * Get candidate product IDs with basic filtering
     *
     * @param int   $exclude_id Product ID to exclude
     * @param array $args Query arguments
     * @return array Array of product IDs
     */
    public function get_candidate_product_ids(int $exclude_id, array $args = []): array
    {
        $defaults = [
            'limit' => 500,
            'only_instock' => true,
            'exclude_categories' => [],
        ];
        $args = wp_parse_args($args, $defaults);

        $query_args = [
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => (int) $args['limit'],
            'post__not_in' => [$exclude_id],
            'fields' => 'ids',
            'no_found_rows' => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ];

        // Stock status filter
        if ($args['only_instock']) {
            $query_args['meta_query'] = [
                [
                    'key' => '_stock_status',
                    'value' => 'instock',
                    'compare' => '=',
                ],
            ];
        }

        // Exclude categories
        if (!empty($args['exclude_categories'])) {
            $query_args['tax_query'] = [
                [
                    'taxonomy' => 'product_cat',
                    'field' => 'term_id',
                    'terms' => array_map('intval', $args['exclude_categories']),
                    'operator' => 'NOT IN',
                ],
            ];
        }

        $query = new WP_Query($query_args);

        return $query->posts;
    }

    /**
     * Load single product data (for source product)
     *
     * @param int $product_id Product ID
     * @return array|null Product data or null if not found
     */
    public function load_single_product_data(int $product_id): ?array
    {
        $data = $this->load_products_data([$product_id]);
        return $data[$product_id] ?? null;
    }
}
