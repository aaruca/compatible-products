<?php
/**
 * Product Classifier - Classifies products into categories for matching rules
 *
 * @package Compatible_Products
 */

defined('ABSPATH') || exit;

class Compat_Products_Product_Classifier
{

    /**
     * Product class constants
     */
    public const CLASS_FIREARM = 'firearm';
    public const CLASS_MAGAZINE = 'magazine';
    public const CLASS_OPTIC = 'optic';
    public const CLASS_MOUNT = 'mount';
    public const CLASS_AMMO = 'ammo';
    public const CLASS_SUPPRESSOR = 'suppressor';
    public const CLASS_HOLSTER = 'holster';
    public const CLASS_HANDGUARD = 'handguard';
    public const CLASS_PARTS = 'parts';
    public const CLASS_CLEANING = 'cleaning';
    public const CLASS_BIPOD = 'bipod';
    public const CLASS_OTHER = 'other';

    /**
     * Keywords for each product class (product-type attribute)
     */
    private array $type_keywords = [
        self::CLASS_SUPPRESSOR => ['suppressor', 'silencer'],
        self::CLASS_MOUNT => ['mount', 'adaptor', 'adapter', 'ring', 'light mount', '1-piece base', 'base', 'riser'],
        self::CLASS_OPTIC => [
            'scope',
            'red dot',
            'optic',
            'rangefinder',
            'low power variable',
            'lpvo',
            'dot sights',
            'binocular',
            'monocular',
            'reflex',
            'holographic',
            'prism'
        ],
        self::CLASS_MAGAZINE => ['magazine', 'mag'],
        self::CLASS_HOLSTER => ['holster'],
        self::CLASS_BIPOD => ['bipod', 'tripod'],
        self::CLASS_HANDGUARD => ['handguard', 'hand guard', 'forend', 'fore-end'],
        self::CLASS_CLEANING => ['cleaning', 'bore snake', 'cleaning kit', 'gun oil', 'lubricant'],
        self::CLASS_FIREARM => [
            'rifle',
            'shotgun',
            'pistol',
            'striker',
            'ar',
            'revolver',
            'firearm',
            'handgun',
            'carbine',
            'pcc'
        ],
    ];

    /**
     * Keywords for categories
     */
    private array $category_keywords = [
        self::CLASS_AMMO => ['ammunition', 'ammo'],
        self::CLASS_MAGAZINE => ['magazine', 'magazines'],
        self::CLASS_HOLSTER => ['holster', 'holsters'],
        self::CLASS_CLEANING => ['cleaning', 'maintenance'],
        self::CLASS_FIREARM => ['guns & firearms', 'firearms', 'handguns', 'rifles', 'shotguns'],
        self::CLASS_PARTS => ['gun parts', 'parts', 'accessories'],
        self::CLASS_SUPPRESSOR => ['silencer', 'suppressor', 'nfa'],
    ];

    /**
     * ATF type keywords
     */
    private array $atf_keywords = [
        self::CLASS_FIREARM => ['rifle', 'pistol', 'shotgun', 'firearm', 'weapon'],
    ];

    /**
     * Model patterns for extraction from product names
     */
    private array $model_patterns = [
        // Glock models
        '/(?:glock|g)\s*(\d{2,}(?:\s*x)?)/i' => 'glock $1',
        '/\bg(\d{2,})\b/i' => 'glock $1',

        // Sig Sauer models
        '/(p365|p320|p226|p229|p238|p938|p210|p322|p227|p250|m17|m18)/i' => '$1',

        // 1911/2011
        '/\b(1911|2011)\b/i' => '$1',

        // Springfield
        '/(hellcat|xd-s|xdm|saint|waypoint)/i' => '$1',

        // S&W
        '/(m&p|shield|sd9|sd40|bodyguard)/i' => '$1',
        '/shield\s*(9|40|plus|ez)?/i' => 'shield $1',

        // CZ
        '/(cz\s*75|cz\s*p-?10|shadow\s*2)/i' => '$1',

        // Beretta
        '/(92fs|92x|px4|apx|m9|m9a1|m9a3)/i' => '$1',

        // HK
        '/(vp9|vp40|p30|usp|hk45|sp5|mp5)/i' => '$1',

        // Walther
        '/(ppq|pdp|p99|ppk|pps)/i' => '$1',

        // AR platform
        '/\b(ar-?15|ar-?10|m4|m16)\b/i' => '$1',

        // AK platform
        '/\b(ak-?47|ak-?74|akm|ak-?103)\b/i' => '$1',

        // Ruger
        '/(lcp|lc9|security-?9|ruger\s*57|sr22|sr9)/i' => '$1',

        // Taurus
        '/(g2c|g3c|g3|tx22|856|raging)/i' => '$1',

        // Canik
        '/(tp9|mete|rival)/i' => 'canik $1',
    ];

    /**
     * Caliber patterns for extraction from product names
     */
    private array $caliber_patterns = [
        '/\b9\s*mm\b/i' => '9mm',
        '/\.380(\s*acp)?/i' => '.380',
        '/\.45\s*acp/i' => '.45acp',
        '/\.40\s*s&w/i' => '.40sw',
        '/\.223(\s*rem)?/i' => '.223',
        '/5\.56(\s*nato)?/i' => '.223',
        '/\.308(\s*win)?/i' => '.308',
        '/7\.62\s*x\s*51/i' => '.308',
        '/7\.62\s*nato/i' => '.308',
        '/\.300\s*black(out)?/i' => '.300blk',
        '/\.300\s*blk/i' => '.300blk',
        '/12\s*ga(uge)?/i' => '12ga',
        '/20\s*ga(uge)?/i' => '20ga',
        '/\.22\s*lr/i' => '.22lr',
        '/10\s*mm/i' => '10mm',
        '/6\.5\s*creed(moor)?/i' => '6.5cm',
        '/\.350\s*legend/i' => '.350',
        '/7\.62\s*x\s*39/i' => '7.62x39',
    ];

    /**
     * Classify a product based on its data
     *
     * @param array $product_data Product data array with attributes, categories, name
     * @return string Product class constant
     */
    public function classify(array $product_data): string
    {
        $product_type = strtolower($product_data['attributes']['product-type'] ?? '');
        $atf_type = strtolower($product_data['attributes']['atf-type'] ?? '');
        $categories = strtolower(implode(' ', $product_data['categories'] ?? []));
        $name = strtolower($product_data['name'] ?? '');

        // Order matters - more specific first

        // Suppressors
        if ($this->matches_keywords($product_type, $this->type_keywords[self::CLASS_SUPPRESSOR])) {
            return self::CLASS_SUPPRESSOR;
        }
        if ($this->matches_keywords($categories, $this->category_keywords[self::CLASS_SUPPRESSOR] ?? [])) {
            return self::CLASS_SUPPRESSOR;
        }

        // Mounts and adapters
        if ($this->matches_keywords($product_type, $this->type_keywords[self::CLASS_MOUNT])) {
            return self::CLASS_MOUNT;
        }

        // Optics
        if ($this->matches_keywords($product_type, $this->type_keywords[self::CLASS_OPTIC])) {
            return self::CLASS_OPTIC;
        }

        // Magazines
        if ($this->matches_keywords($product_type, $this->type_keywords[self::CLASS_MAGAZINE])) {
            return self::CLASS_MAGAZINE;
        }
        if ($this->matches_keywords($categories, $this->category_keywords[self::CLASS_MAGAZINE] ?? [])) {
            return self::CLASS_MAGAZINE;
        }

        // Ammunition
        if ($this->matches_keywords($categories, $this->category_keywords[self::CLASS_AMMO])) {
            return self::CLASS_AMMO;
        }
        if (str_contains($product_type, 'ammo')) {
            return self::CLASS_AMMO;
        }

        // Holsters
        if ($this->matches_keywords($product_type, $this->type_keywords[self::CLASS_HOLSTER])) {
            return self::CLASS_HOLSTER;
        }
        if ($this->matches_keywords($categories, $this->category_keywords[self::CLASS_HOLSTER] ?? [])) {
            return self::CLASS_HOLSTER;
        }

        // Bipods/Tripods
        if ($this->matches_keywords($product_type, $this->type_keywords[self::CLASS_BIPOD])) {
            return self::CLASS_BIPOD;
        }

        // Handguards
        if ($this->matches_keywords($product_type, $this->type_keywords[self::CLASS_HANDGUARD])) {
            return self::CLASS_HANDGUARD;
        }

        // Cleaning supplies
        if ($this->matches_keywords($categories, $this->category_keywords[self::CLASS_CLEANING] ?? [])) {
            return self::CLASS_CLEANING;
        }
        if ($this->matches_keywords($product_type, $this->type_keywords[self::CLASS_CLEANING])) {
            return self::CLASS_CLEANING;
        }

        // Firearms - check multiple sources
        if ($this->matches_keywords($product_type, $this->type_keywords[self::CLASS_FIREARM])) {
            return self::CLASS_FIREARM;
        }
        if ($this->matches_keywords($atf_type, $this->atf_keywords[self::CLASS_FIREARM])) {
            return self::CLASS_FIREARM;
        }
        if ($this->matches_keywords($categories, $this->category_keywords[self::CLASS_FIREARM] ?? [])) {
            return self::CLASS_FIREARM;
        }

        // Parts
        if ($this->matches_keywords($categories, $this->category_keywords[self::CLASS_PARTS] ?? [])) {
            return self::CLASS_PARTS;
        }

        return self::CLASS_OTHER;
    }

    /**
     * Extract model from product name
     *
     * @param string $name Product name
     * @return string|null Extracted model or null
     */
    public function extract_model_from_name(string $name): ?string
    {
        $name_lower = strtolower($name);

        foreach ($this->model_patterns as $pattern => $replacement) {
            if (preg_match($pattern, $name_lower, $matches)) {
                // Handle replacement with captured groups
                $result = preg_replace($pattern, $replacement, $matches[0]);
                return trim(strtolower($result));
            }
        }

        return null;
    }

    /**
     * Extract caliber from product name
     *
     * @param string $name Product name
     * @return string|null Extracted caliber or null
     */
    public function extract_caliber_from_name(string $name): ?string
    {
        foreach ($this->caliber_patterns as $pattern => $caliber) {
            if (preg_match($pattern, $name)) {
                return $caliber;
            }
        }

        return null;
    }

    /**
     * Extract compatible models from product name (for holsters, magazines with multiple fits)
     *
     * @param string $name Product name
     * @return array Array of model names
     */
    public function extract_multiple_models(string $name): array
    {
        $models = [];
        $name_lower = strtolower($name);

        // Glock models: G17 G19 G26 etc
        if (preg_match_all('/\bg?(\d{2,})\b/i', $name_lower, $matches)) {
            // Only if "glock" is mentioned somewhere
            if (str_contains($name_lower, 'glock')) {
                foreach ($matches[1] as $num) {
                    if ($num >= 17 && $num <= 50) { // Valid Glock model range
                        $models[] = 'glock ' . $num;
                    }
                }
            }
        }

        // Sig models
        if (preg_match_all('/(p365|p320|p226|p229|p238|p938)/i', $name_lower, $matches)) {
            $models = array_merge($models, array_map('strtolower', $matches[1]));
        }

        // 1911 variants
        if (str_contains($name_lower, '1911')) {
            $models[] = '1911';
        }

        return array_unique($models);
    }

    /**
     * Check if a string contains any of the keywords
     *
     * @param string $haystack String to search in
     * @param array  $keywords Keywords to look for
     * @return bool True if any keyword found
     */
    private function matches_keywords(string $haystack, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (str_contains($haystack, $keyword)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if product is a long gun (rifle, shotgun, etc.)
     *
     * @param array $product_data Product data
     * @return bool True if long gun
     */
    public function is_long_gun(array $product_data): bool
    {
        $product_type = strtolower($product_data['attributes']['product-type'] ?? '');
        $atf_type = strtolower($product_data['attributes']['atf-type'] ?? '');

        $long_gun_keywords = ['rifle', 'shotgun', 'ar', 'carbine', 'bolt action'];

        return $this->matches_keywords($product_type, $long_gun_keywords) ||
            $this->matches_keywords($atf_type, ['rifle', 'shotgun']);
    }

    /**
     * Check if product is AR platform
     *
     * @param array $product_data Product data
     * @return bool True if AR platform
     */
    public function is_ar_platform(array $product_data): bool
    {
        $product_type = strtolower($product_data['attributes']['product-type'] ?? '');
        $model = strtolower($product_data['attributes']['model'] ?? '');
        $name = strtolower($product_data['name'] ?? '');

        $ar_keywords = ['ar-15', 'ar15', 'ar-10', 'ar10', 'm4', 'm16'];

        return $this->matches_keywords($product_type, $ar_keywords) ||
            $this->matches_keywords($model, $ar_keywords) ||
            $this->matches_keywords($name, $ar_keywords);
    }

    /**
     * Get all product class constants
     *
     * @return array Array of class constants
     */
    public function get_all_classes(): array
    {
        return [
            self::CLASS_FIREARM,
            self::CLASS_MAGAZINE,
            self::CLASS_OPTIC,
            self::CLASS_MOUNT,
            self::CLASS_AMMO,
            self::CLASS_SUPPRESSOR,
            self::CLASS_HOLSTER,
            self::CLASS_HANDGUARD,
            self::CLASS_PARTS,
            self::CLASS_CLEANING,
            self::CLASS_BIPOD,
            self::CLASS_OTHER,
        ];
    }
}
