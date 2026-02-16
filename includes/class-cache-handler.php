<?php
/**
 * Cache Handler - Handles caching of compatibility results
 *
 * @package Compatible_Products
 */

defined('ABSPATH') || exit;

class Compat_Products_Cache_Handler
{

    /**
     * Cache prefix
     */
    private const CACHE_PREFIX = 'compat_prod_';

    /**
     * Default TTL (24 hours)
     */
    private const DEFAULT_TTL = DAY_IN_SECONDS;

    /**
     * Check if caching is enabled
     *
     * @return bool True if enabled
     */
    public function is_enabled(): bool
    {
        return (bool) Compatible_Products::get_option('cache_enabled', true);
    }

    /**
     * Get TTL from settings
     *
     * @return int TTL in seconds
     */
    public function get_ttl(): int
    {
        return (int) Compatible_Products::get_option('cache_ttl', self::DEFAULT_TTL);
    }

    /**
     * Generate cache key
     *
     * @param int   $product_id Source product ID
     * @param array $args Query arguments
     * @return string Cache key
     */
    private function generate_key(int $product_id, array $args = []): string
    {
        $args_hash = md5(serialize($args));
        return self::CACHE_PREFIX . $product_id . '_' . $args_hash;
    }

    /**
     * Get cached results
     *
     * @param int   $product_id Source product ID
     * @param array $args Query arguments
     * @return array|null Cached results or null if not found
     */
    public function get(int $product_id, array $args = []): ?array
    {
        if (!$this->is_enabled()) {
            return null;
        }

        $key = $this->generate_key($product_id, $args);
        $cached = get_transient($key);

        if ($cached === false) {
            return null;
        }

        return $cached;
    }

    /**
     * Set cache results
     *
     * @param int   $product_id Source product ID
     * @param array $args Query arguments
     * @param array $results Results to cache
     * @return bool True on success
     */
    public function set(int $product_id, array $args, array $results): bool
    {
        if (!$this->is_enabled()) {
            return false;
        }

        $key = $this->generate_key($product_id, $args);
        return set_transient($key, $results, $this->get_ttl());
    }

    /**
     * Invalidate cache for a specific product
     *
     * @param int $product_id Product ID
     * @return int Number of deleted transients
     */
    public function invalidate(int $product_id): int
    {
        global $wpdb;

        // Delete all transients for this product
        $pattern = self::CACHE_PREFIX . $product_id . '_%';

        $deleted = $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} 
             WHERE option_name LIKE %s 
             OR option_name LIKE %s",
            '_transient_' . $pattern,
            '_transient_timeout_' . $pattern
        ));

        return $deleted;
    }

    /**
     * Clear all compatibility cache
     *
     * @return int Number of deleted transients
     */
    public function clear_all(): int
    {
        global $wpdb;

        $deleted = $wpdb->query(
            "DELETE FROM {$wpdb->options} 
             WHERE option_name LIKE '_transient_" . self::CACHE_PREFIX . "%'
             OR option_name LIKE '_transient_timeout_" . self::CACHE_PREFIX . "%'"
        );

        return $deleted;
    }

    /**
     * Get cache statistics
     *
     * @return array Cache statistics
     */
    public function get_stats(): array
    {
        global $wpdb;

        // Count cached items
        $count = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->options} 
             WHERE option_name LIKE '_transient_" . self::CACHE_PREFIX . "%'
             AND option_name NOT LIKE '_transient_timeout_%'"
        );

        // Calculate approximate size
        $size = $wpdb->get_var(
            "SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} 
             WHERE option_name LIKE '_transient_" . self::CACHE_PREFIX . "%'
             AND option_name NOT LIKE '_transient_timeout_%'"
        );

        return [
            'enabled' => $this->is_enabled(),
            'ttl' => $this->get_ttl(),
            'count' => (int) $count,
            'size_bytes' => (int) $size,
            'size_formatted' => size_format((int) $size),
        ];
    }

    /**
     * Hook into product updates to invalidate cache
     */
    public function register_hooks(): void
    {
        add_action('woocommerce_update_product', [$this, 'on_product_update']);
        add_action('woocommerce_delete_product', [$this, 'on_product_delete']);
    }

    /**
     * Handle product update
     *
     * @param int $product_id Product ID
     */
    public function on_product_update(int $product_id): void
    {
        $this->invalidate($product_id);
    }

    /**
     * Handle product delete
     *
     * @param int $product_id Product ID
     */
    public function on_product_delete(int $product_id): void
    {
        $this->invalidate($product_id);
    }
}
