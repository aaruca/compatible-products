<?php
/**
 * Compatibility Engine - Core matching logic for compatible products
 *
 * @package Compatible_Products
 */

defined('ABSPATH') || exit;

class Compat_Products_Compatibility_Engine
{

    private Compat_Products_Data_Loader $data_loader;
    private Compat_Products_Caliber_Normalizer $caliber_normalizer;
    private Compat_Products_Mount_Normalizer $mount_normalizer;
    private Compat_Products_Product_Classifier $classifier;
    private Compat_Products_Cache_Handler $cache_handler;

    /**
     * Constructor
     */
    public function __construct(
        Compat_Products_Data_Loader $data_loader,
        Compat_Products_Caliber_Normalizer $caliber_normalizer,
        Compat_Products_Mount_Normalizer $mount_normalizer,
        Compat_Products_Product_Classifier $classifier,
        Compat_Products_Cache_Handler $cache_handler
    ) {
        $this->data_loader = $data_loader;
        $this->caliber_normalizer = $caliber_normalizer;
        $this->mount_normalizer = $mount_normalizer;
        $this->classifier = $classifier;
        $this->cache_handler = $cache_handler;
    }

    /**
     * Get compatible products for a source product
     *
     * @param int   $product_id Source product ID
     * @param array $args Query arguments
     * @return array Array of compatible product IDs ordered by score
     */
    public function get_compatible_products(int $product_id, array $args = []): array
    {
        $defaults = [
            'limit' => (int) Compatible_Products::get_option('default_limit', 3),
            'only_instock' => (bool) Compatible_Products::get_option('only_instock', true),
            'exclude_categories' => [],
            'match_types' => [], // Empty = all types
            'candidate_limit' => 500, // Max products to scan
        ];
        $args = wp_parse_args($args, $defaults);

        // Check cache first
        $cached = $this->cache_handler->get($product_id, $args);
        if ($cached !== null) {
            return $cached;
        }

        // Load source product data
        $source_data = $this->data_loader->load_single_product_data($product_id);
        if (!$source_data) {
            return [];
        }

        // Normalize source product
        $source = $this->normalize_product_data($source_data);

        // Get candidate product IDs
        $candidate_ids = $this->data_loader->get_candidate_product_ids($product_id, [
            'limit' => $args['candidate_limit'],
            'only_instock' => $args['only_instock'],
            'exclude_categories' => $args['exclude_categories'],
        ]);

        if (empty($candidate_ids)) {
            return [];
        }

        // Bulk load all candidate data
        $candidates_data = $this->data_loader->load_products_data($candidate_ids);

        // Score each candidate
        $scored = [];
        foreach ($candidates_data as $pid => $data) {
            $target = $this->normalize_product_data($data);

            // Filter by match types if specified
            if (!empty($args['match_types']) && !in_array($target['class'], $args['match_types'], true)) {
                continue;
            }

            $score = $this->calculate_score($source, $target);

            if ($score > 0) {
                // Bonus for same manufacturer
                if (!empty($source['manufacturer']) && $source['manufacturer'] === $target['manufacturer']) {
                    $score += 1;
                }

                $scored[$pid] = $score;
            }
        }

        // Sort by score descending
        arsort($scored);

        // Get top N product IDs
        $results = array_slice(array_keys($scored), 0, $args['limit']);

        // Cache results
        $this->cache_handler->set($product_id, $args, $results);

        return $results;
    }

    /**
     * Normalize product data for comparison
     *
     * @param array $raw_data Raw product data from data loader
     * @return array Normalized product data
     */
    private function normalize_product_data(array $raw_data): array
    {
        $attrs = $raw_data['attributes'] ?? [];
        $name = strtolower($raw_data['name'] ?? '');
        $categories = strtolower(implode(' ', $raw_data['categories'] ?? []));

        // Get caliber - try attribute first, then extract from name
        $caliber_raw = $attrs['caliber-gauge'] ?? '';
        if (is_array($caliber_raw)) {
            $caliber_raw = $caliber_raw[0] ?? '';
        }
        $caliber = $this->caliber_normalizer->normalize($caliber_raw);
        if (empty($caliber)) {
            $extracted = $this->classifier->extract_caliber_from_name($name);
            if ($extracted) {
                $caliber = $this->caliber_normalizer->normalize($extracted);
            }
        }

        // Get model - try attribute first, then extract from name
        $model = strtolower($attrs['model'] ?? '');
        if (empty($model)) {
            $model = $this->classifier->extract_model_from_name($name) ?? '';
        }

        // Get model-fit
        $model_fit = strtolower($attrs['model-fit'] ?? '');
        if (empty($model_fit)) {
            // Try to extract from name for holsters/magazines
            $extracted_models = $this->classifier->extract_multiple_models($name);
            $model_fit = implode(' ', $extracted_models);
        }

        // Classify product
        $class = $this->classifier->classify($raw_data);

        return [
            'id' => $raw_data['id'],
            'name' => $name,
            'class' => $class,
            'caliber' => $caliber,
            'model' => $model,
            'model_fit' => $model_fit,
            'brand_fit' => strtolower($attrs['brand-fit'] ?? ''),
            'manufacturer' => strtolower($attrs['manufacturer'] ?? ''),
            'product_type' => strtolower($attrs['product-type'] ?? ''),
            'atf_type' => strtolower($attrs['atf-type'] ?? ''),
            'action' => strtolower($attrs['action'] ?? ''),
            'mount_type' => $this->mount_normalizer->normalize($attrs['mount-type'] ?? ''),
            'thread_pattern' => strtolower($attrs['thread-pattern'] ?? ''),
            'style' => strtolower($attrs['style'] ?? ''),
            'categories' => $categories,
            'is_long_gun' => $this->classifier->is_long_gun($raw_data),
            'is_ar_platform' => $this->classifier->is_ar_platform($raw_data),
        ];
    }

    /**
     * Calculate compatibility score between source and target
     *
     * @param array $source Normalized source product
     * @param array $target Normalized target product
     * @return int Compatibility score (0 = not compatible)
     */
    private function calculate_score(array $source, array $target): int
    {
        $score = 0;

        switch ($source['class']) {
            case Compat_Products_Product_Classifier::CLASS_FIREARM:
                $score = $this->score_firearm($source, $target);
                break;

            case Compat_Products_Product_Classifier::CLASS_MAGAZINE:
                $score = $this->score_magazine($source, $target);
                break;

            case Compat_Products_Product_Classifier::CLASS_OPTIC:
                $score = $this->score_optic($source, $target);
                break;

            case Compat_Products_Product_Classifier::CLASS_MOUNT:
                $score = $this->score_mount($source, $target);
                break;

            case Compat_Products_Product_Classifier::CLASS_AMMO:
                $score = $this->score_ammo($source, $target);
                break;

            case Compat_Products_Product_Classifier::CLASS_SUPPRESSOR:
                $score = $this->score_suppressor($source, $target);
                break;

            case Compat_Products_Product_Classifier::CLASS_HOLSTER:
                $score = $this->score_holster($source, $target);
                break;

            case Compat_Products_Product_Classifier::CLASS_HANDGUARD:
            case Compat_Products_Product_Classifier::CLASS_PARTS:
                $score = $this->score_parts($source, $target);
                break;

            case Compat_Products_Product_Classifier::CLASS_CLEANING:
                $score = $this->score_cleaning($source, $target);
                break;

            case Compat_Products_Product_Classifier::CLASS_BIPOD:
                $score = $this->score_bipod($source, $target);
                break;
        }

        // Apply filter for extensibility
        return apply_filters('compatible_products_score', $score, $source['id'], $target['id']);
    }

    /**
     * Score compatibility for firearms
     */
    private function score_firearm(array $source, array $target): int
    {
        $score = 0;
        $target_class = $target['class'];

        // Ammunition - same caliber
        if ($target_class === Compat_Products_Product_Classifier::CLASS_AMMO) {
            if (!empty($source['caliber']) && $source['caliber'] === $target['caliber']) {
                return 10;
            }
        }

        // Magazines
        if ($target_class === Compat_Products_Product_Classifier::CLASS_MAGAZINE) {
            // By specific model match
            if (!empty($source['model']) && $this->model_matches($source['model'], $target)) {
                return 9;
            }
            // By caliber as fallback
            if (!empty($source['caliber']) && $source['caliber'] === $target['caliber']) {
                return 5;
            }
        }

        // Suppressors - by thread pattern
        if ($target_class === Compat_Products_Product_Classifier::CLASS_SUPPRESSOR) {
            if (!empty($source['thread_pattern']) && $source['thread_pattern'] === $target['thread_pattern']) {
                return 8;
            }
        }

        // Optics for long guns
        if ($target_class === Compat_Products_Product_Classifier::CLASS_OPTIC && $source['is_long_gun']) {
            return 6;
        }

        // Mounts for long guns
        if ($target_class === Compat_Products_Product_Classifier::CLASS_MOUNT && $source['is_long_gun']) {
            return 5;
        }

        // Handguards for AR platform
        if ($target_class === Compat_Products_Product_Classifier::CLASS_HANDGUARD && $source['is_ar_platform']) {
            if (!empty($source['style']) && $source['style'] === $target['style']) {
                return 6;
            }
            return 4;
        }

        // Holsters by model
        if ($target_class === Compat_Products_Product_Classifier::CLASS_HOLSTER) {
            if (!empty($source['model']) && $this->model_matches($source['model'], $target)) {
                return 8;
            }
        }

        // Bipods for long guns
        if ($target_class === Compat_Products_Product_Classifier::CLASS_BIPOD && $source['is_long_gun']) {
            return 5;
        }

        // Cleaning supplies
        if ($target_class === Compat_Products_Product_Classifier::CLASS_CLEANING) {
            if (!empty($source['caliber'])) {
                if ($this->caliber_normalizer->is_cleaning_compatible($target['name'], $source['caliber'])) {
                    return 6;
                }
            }
            return 3; // Generic cleaning supplies
        }

        return $score;
    }

    /**
     * Score compatibility for magazines
     */
    private function score_magazine(array $source, array $target): int
    {
        $target_class = $target['class'];

        // Ammunition - same caliber
        if ($target_class === Compat_Products_Product_Classifier::CLASS_AMMO) {
            if (!empty($source['caliber']) && $source['caliber'] === $target['caliber']) {
                return 10;
            }
        }

        // Firearms that match this magazine
        if ($target_class === Compat_Products_Product_Classifier::CLASS_FIREARM) {
            // Check if target firearm model matches this magazine's model/model_fit
            if (!empty($source['model']) && $this->model_matches($source['model'], $target)) {
                return 9;
            }
            if (!empty($source['model_fit']) && $this->model_matches($source['model_fit'], $target)) {
                return 9;
            }
            // Fallback to caliber + brand
            if (!empty($source['caliber']) && $source['caliber'] === $target['caliber']) {
                if (!empty($source['brand_fit']) && str_contains($target['manufacturer'], $source['brand_fit'])) {
                    return 6;
                }
            }
        }

        return 0;
    }

    /**
     * Score compatibility for optics
     */
    private function score_optic(array $source, array $target): int
    {
        $target_class = $target['class'];

        // Mounts that fit this optic
        if ($target_class === Compat_Products_Product_Classifier::CLASS_MOUNT) {
            // By mount type
            if (
                !empty($source['mount_type']) &&
                $this->mount_normalizer->are_compatible($source['mount_type'], $target['mount_type'])
            ) {
                return 8;
            }
            // By model fit
            if (!empty($source['model']) && str_contains($target['model_fit'], $source['model'])) {
                return 9;
            }
            // Generic adapter/ring
            if (str_contains($target['product_type'], 'ring') || str_contains($target['product_type'], 'mount')) {
                return 4;
            }
        }

        return 0;
    }

    /**
     * Score compatibility for mounts
     */
    private function score_mount(array $source, array $target): int
    {
        $target_class = $target['class'];

        // Optics that fit this mount
        if ($target_class === Compat_Products_Product_Classifier::CLASS_OPTIC) {
            if (
                !empty($source['mount_type']) &&
                $this->mount_normalizer->are_compatible($source['mount_type'], $target['mount_type'])
            ) {
                return 8;
            }
            if (!empty($source['model_fit']) && str_contains($target['name'], $source['model_fit'])) {
                return 9;
            }
        }

        // Firearms that use this mount
        if ($target_class === Compat_Products_Product_Classifier::CLASS_FIREARM) {
            if (!empty($source['model_fit']) && $this->model_matches($source['model_fit'], $target)) {
                return 7;
            }
        }

        return 0;
    }

    /**
     * Score compatibility for ammunition
     */
    private function score_ammo(array $source, array $target): int
    {
        $target_class = $target['class'];

        // Firearms that use this ammo
        if ($target_class === Compat_Products_Product_Classifier::CLASS_FIREARM) {
            if (!empty($source['caliber']) && $source['caliber'] === $target['caliber']) {
                return 10;
            }
        }

        // Magazines for this caliber
        if ($target_class === Compat_Products_Product_Classifier::CLASS_MAGAZINE) {
            if (!empty($source['caliber']) && $source['caliber'] === $target['caliber']) {
                return 8;
            }
        }

        return 0;
    }

    /**
     * Score compatibility for suppressors
     */
    private function score_suppressor(array $source, array $target): int
    {
        $target_class = $target['class'];

        // Firearms with matching thread pattern
        if ($target_class === Compat_Products_Product_Classifier::CLASS_FIREARM) {
            if (!empty($source['thread_pattern']) && $source['thread_pattern'] === $target['thread_pattern']) {
                return 10;
            }
            // Fallback to caliber
            if (!empty($source['caliber']) && $source['caliber'] === $target['caliber']) {
                return 7;
            }
        }

        return 0;
    }

    /**
     * Score compatibility for holsters
     */
    private function score_holster(array $source, array $target): int
    {
        $target_class = $target['class'];

        // Firearms that fit this holster
        if ($target_class === Compat_Products_Product_Classifier::CLASS_FIREARM) {
            if (!empty($source['model_fit']) && $this->model_matches($source['model_fit'], $target)) {
                return 10;
            }
            // Brand fit + similar caliber
            if (!empty($source['brand_fit']) && str_contains($target['manufacturer'], $source['brand_fit'])) {
                return 6;
            }
        }

        // Magazines for same firearm
        if ($target_class === Compat_Products_Product_Classifier::CLASS_MAGAZINE) {
            if (!empty($source['model_fit']) && $this->model_matches($source['model_fit'], $target)) {
                return 5;
            }
        }

        return 0;
    }

    /**
     * Score compatibility for parts/handguards
     */
    private function score_parts(array $source, array $target): int
    {
        $target_class = $target['class'];

        // Firearms
        if ($target_class === Compat_Products_Product_Classifier::CLASS_FIREARM) {
            // Same style (M-LOK, Picatinny)
            if (!empty($source['style']) && $source['style'] === $target['style']) {
                return 8;
            }
            // Same model/platform
            if (!empty($source['model']) && $this->model_matches($source['model'], $target)) {
                return 7;
            }
        }

        // Other parts for same platform
        if (
            $target_class === Compat_Products_Product_Classifier::CLASS_PARTS ||
            $target_class === Compat_Products_Product_Classifier::CLASS_HANDGUARD
        ) {
            if (!empty($source['model']) && $source['model'] === $target['model']) {
                return 5;
            }
        }

        return 0;
    }

    /**
     * Score compatibility for cleaning supplies
     */
    private function score_cleaning(array $source, array $target): int
    {
        $target_class = $target['class'];

        // Firearms that this cleaning kit works with
        if ($target_class === Compat_Products_Product_Classifier::CLASS_FIREARM) {
            if (!empty($target['caliber'])) {
                if ($this->caliber_normalizer->is_cleaning_compatible($source['name'], $target['caliber'])) {
                    return 8;
                }
            }
            // Generic cleaning supplies match any gun type
            if (str_contains($source['name'], 'handgun') && !$target['is_long_gun']) {
                return 5;
            }
            if (str_contains($source['name'], 'rifle') && $target['is_long_gun']) {
                return 5;
            }
        }

        return 0;
    }

    /**
     * Score compatibility for bipods
     */
    private function score_bipod(array $source, array $target): int
    {
        $target_class = $target['class'];

        // Rifles
        if ($target_class === Compat_Products_Product_Classifier::CLASS_FIREARM && $target['is_long_gun']) {
            // Mount type compatible
            if (
                !empty($source['mount_type']) &&
                $this->mount_normalizer->are_compatible($source['mount_type'], $target['style'])
            ) {
                return 7;
            }
            // Precision rifles get higher score
            if (str_contains($target['action'], 'bolt')) {
                return 6;
            }
            return 5;
        }

        return 0;
    }

    /**
     * Check if a model string matches target product
     *
     * @param string $model Model to match
     * @param array  $target Target product data
     * @return bool True if matches
     */
    private function model_matches(string $model, array $target): bool
    {
        if (empty($model)) {
            return false;
        }

        // Check in target model
        if (str_contains($target['model'], $model)) {
            return true;
        }

        // Check in target model_fit
        if (str_contains($target['model_fit'], $model)) {
            return true;
        }

        // Check in target name
        if (str_contains($target['name'], $model)) {
            return true;
        }

        return false;
    }

    /**
     * Get compatibility debug info for a product pair
     *
     * @param int $source_id Source product ID
     * @param int $target_id Target product ID
     * @return array Debug information
     */
    public function get_debug_info(int $source_id, int $target_id): array
    {
        $source_data = $this->data_loader->load_single_product_data($source_id);
        $target_data = $this->data_loader->load_single_product_data($target_id);

        if (!$source_data || !$target_data) {
            return ['error' => 'Product not found'];
        }

        $source = $this->normalize_product_data($source_data);
        $target = $this->normalize_product_data($target_data);
        $score = $this->calculate_score($source, $target);

        return [
            'source' => $source,
            'target' => $target,
            'score' => $score,
        ];
    }
}
