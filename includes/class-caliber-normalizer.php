<?php
/**
 * Caliber Normalizer - Normalizes caliber/gauge values for matching
 *
 * @package Compatible_Products
 */

defined('ABSPATH') || exit;

class Compat_Products_Caliber_Normalizer
{

    /**
     * Mapping of canonical caliber keys to their variations
     */
    private array $caliber_mappings = [
        // Pistol calibers
        '9mm' => ['9mm', '9mm luger', '9x19', '9mm parabellum', '9 mm', '9mm nato', '9x19mm', '9 x 19'],
        '.380' => ['.380', '.380 acp', '.380 auto', '380 acp', '380 auto', '380'],
        '.45acp' => ['.45 acp', '.45 auto', '.45', '45 acp', '45 auto', '.45acp', '45acp'],
        '.45colt' => ['.45 colt', '45 colt', '.45 long colt', '45 long colt', '45lc'],
        '.40sw' => ['.40 s&w', '.40 sw', '.40', '40 s&w', '.40 cal', '40sw', '.40s&w'],
        '.38spl' => ['.38 special', '.38 spl', '.38', '38 special', '38spl', '38 spl'],
        '.38super' => ['.38 super', '.38 super auto', '38 super'],
        '.357mag' => ['.357 magnum', '.357 mag', '.357', '357 magnum', '357mag', '357 mag'],
        '.357sig' => ['.357 sig', '357 sig', '.357sig'],
        '10mm' => ['10mm', '10mm auto', '10 mm'],
        '.22lr' => ['.22 lr', '.22 long rifle', '22lr', '.22', '22 long rifle', '22 lr'],
        '.22wmr' => ['.22 wmr', '.22 magnum', '.22 mag', '22 wmr', '.22 win mag', '22wmr', '22 magnum'],
        '.25acp' => ['.25 acp', '.25 auto', '25 acp', '25 auto', '.25'],
        '.32acp' => ['.32 acp', '.32 auto', '32 acp', '32 auto', '.32'],
        '.44mag' => ['.44 magnum', '.44 mag', '44 magnum', '44 mag', '.44'],
        '.44spl' => ['.44 special', '.44 spl', '44 special', '44 spl'],
        '.50ae' => ['.50 ae', '50 ae', '.50 action express', '50 action express'],
        '5.7x28' => ['5.7x28', '5.7x28mm', '5.7 x 28', 'fn 5.7'],

        // Rifle calibers
        '.223' => [
            '.223',
            '5.56',
            '.223 rem',
            '5.56 nato',
            '.223 rem/5.56 nato',
            '.223 wylde',
            '223 remington',
            '5.56x45',
            '5.56 x 45',
            '.223/5.56',
            '223',
            '556'
        ],
        '.308' => [
            '.308',
            '7.62 nato',
            '.308 win',
            '7.62x51',
            '.308 / 7.62 nato',
            '308 winchester',
            '7.62 x 51',
            '308',
            '7.62x51mm'
        ],
        '.300blk' => [
            '.300 blackout',
            '.300 blk',
            '300 blackout',
            '.300 aac',
            '300 blk',
            '.300 aac blackout',
            '300aac',
            '300blk'
        ],
        '6.5cm' => ['6.5 creedmoor', '6.5mm creedmoor', '6.5 cm', '6.5cm', '6.5 creed'],
        '6.5prc' => ['6.5 prc', '6.5prc', '6.5 precision rifle cartridge'],
        '.243' => ['.243', '.243 win', '243 winchester', '243', '243win'],
        '.270' => ['.270', '.270 win', '270 winchester', '270', '270win'],
        '.30-06' => ['.30-06', '30-06', '.30-06 sprg', '30-06 springfield', '.30-06 springfield', '3006'],
        '.300wm' => ['.300 win mag', '.300 winchester magnum', '.300 wm', '300 win mag', '300wm'],
        '.300wsm' => ['.300 wsm', '300 wsm', '.300 winchester short magnum'],
        '7.62x39' => ['7.62x39', '7.62 x 39', '7.62x39mm', '7.62 x 39mm'],
        '7.62x54r' => ['7.62x54r', '7.62x54', '7.62 x 54r', '7.62x54 r'],
        '.350' => ['.350 legend', '350 legend', '.350leg'],
        '.450' => ['.450 bushmaster', '450 bushmaster', '.450bush'],
        '6.8spc' => ['6.8 spc', '6.8 spc ii', '6.8x43', '6.8spc', '6.8 spc2'],
        '.277fury' => ['277 fury', '.277 fury', '6.8x51', '277 sig fury', '.277 sig fury'],
        '.224val' => ['.224 valkyrie', '224 valkyrie', '.224 valk', '224 valk'],
        '.204' => ['.204 ruger', '204 ruger', '.204'],
        '.17hmr' => ['.17 hmr', '17 hmr', '.17 hornady magnum'],
        '.22-250' => ['.22-250', '22-250', '.22-250 rem', '22-250 remington'],
        '.25-06' => ['.25-06', '25-06', '.25-06 rem'],
        '.264wm' => ['.264 win mag', '264 win mag', '.264 winchester magnum'],
        '.280' => ['.280 rem', '280 rem', '.280 remington', '.280 ackley'],
        '7mm-08' => ['7mm-08', '7mm-08 rem', '7mm-08 remington'],
        '7mmrm' => ['7mm rem mag', '7mm remington magnum', '7mm mag', '.7mm rem mag'],
        '.338lm' => ['.338 lapua', '.338 lapua magnum', '338 lapua', '.338 lm', '338lm'],
        '.338wm' => ['.338 win mag', '338 win mag', '.338 winchester magnum'],
        '.375hh' => ['.375 h&h', '375 h&h', '.375 h&h magnum', '.375 holland & holland'],
        '.458socom' => ['.458 socom', '458 socom'],
        '.50bmg' => ['.50 bmg', '50 bmg', '.50 cal', '50 cal bmg', '.50 browning'],

        // Shotgun gauges
        '12ga' => ['12 gauge', '12ga', '12 ga', '12-gauge', '12g'],
        '20ga' => ['20 gauge', '20ga', '20 ga', '20-gauge', '20g'],
        '28ga' => ['28 gauge', '28ga', '28 ga', '28-gauge', '28g'],
        '.410' => ['.410', '.410 bore', '410 bore', '.410 ga', '410', '.410 gauge'],
        '16ga' => ['16 gauge', '16ga', '16 ga', '16-gauge', '16g'],
        '10ga' => ['10 gauge', '10ga', '10 ga', '10-gauge', '10g'],

        // Special/Multi
        'multi' => ['multi-caliber', 'multi-fit', 'multi caliber', 'universal', 'multi'],
    ];

    /**
     * Cleaning kit caliber compatibility
     * A cleaning kit for one caliber can work with these related calibers
     */
    private array $cleaning_compatibility = [
        '.22 cal' => ['.22lr', '.223', '.22wmr', '5.56'],
        '.30 cal' => ['.308', '.30-06', '.300wm', '7.62x39', '7.62x51', '7.62x54r', '.300blk'],
        '.45 cal' => ['.45acp', '.450'],
        '9mm' => ['9mm', '.380', '.38spl'],
        '12ga' => ['12ga'],
        '20ga' => ['20ga'],
    ];

    /**
     * Reverse lookup cache
     */
    private array $reverse_map = [];

    /**
     * Constructor - builds reverse lookup map
     */
    public function __construct()
    {
        $this->build_reverse_map();
    }

    /**
     * Build reverse lookup map for faster normalization
     */
    private function build_reverse_map(): void
    {
        foreach ($this->caliber_mappings as $canonical => $variations) {
            foreach ($variations as $variation) {
                $this->reverse_map[strtolower($variation)] = $canonical;
            }
        }
    }

    /**
     * Normalize a caliber string to its canonical form
     *
     * @param string $caliber Raw caliber string
     * @return string Normalized caliber key or original if not found
     */
    public function normalize(string $caliber): string
    {
        if (empty($caliber)) {
            return '';
        }

        $caliber_lower = strtolower(trim($caliber));

        // Direct lookup
        if (isset($this->reverse_map[$caliber_lower])) {
            return $this->reverse_map[$caliber_lower];
        }

        // Try partial matching for complex strings
        foreach ($this->reverse_map as $variation => $canonical) {
            if (str_contains($caliber_lower, $variation) || str_contains($variation, $caliber_lower)) {
                return $canonical;
            }
        }

        // Return cleaned version of original
        return $caliber_lower;
    }

    /**
     * Check if two calibers are compatible
     *
     * @param string $caliber1 First caliber
     * @param string $caliber2 Second caliber
     * @return bool True if compatible
     */
    public function are_compatible(string $caliber1, string $caliber2): bool
    {
        $norm1 = $this->normalize($caliber1);
        $norm2 = $this->normalize($caliber2);

        if (empty($norm1) || empty($norm2)) {
            return false;
        }

        // Direct match
        if ($norm1 === $norm2) {
            return true;
        }

        // Multi-caliber matches anything
        if ($norm1 === 'multi' || $norm2 === 'multi') {
            return true;
        }

        return false;
    }

    /**
     * Check if a cleaning kit caliber is compatible with a firearm caliber
     *
     * @param string $cleaning_caliber Cleaning kit caliber (e.g., ".22 cal")
     * @param string $firearm_caliber Firearm caliber (e.g., ".223")
     * @return bool True if compatible
     */
    public function is_cleaning_compatible(string $cleaning_caliber, string $firearm_caliber): bool
    {
        $cleaning_lower = strtolower(trim($cleaning_caliber));
        $firearm_norm = $this->normalize($firearm_caliber);

        foreach ($this->cleaning_compatibility as $kit_caliber => $compatible_calibers) {
            if (str_contains($cleaning_lower, strtolower($kit_caliber))) {
                return in_array($firearm_norm, $compatible_calibers, true);
            }
        }

        // Fallback to direct match
        return $this->are_compatible($cleaning_caliber, $firearm_caliber);
    }

    /**
     * Get all variations of a canonical caliber
     *
     * @param string $canonical Canonical caliber key
     * @return array Array of variations
     */
    public function get_variations(string $canonical): array
    {
        return $this->caliber_mappings[$canonical] ?? [$canonical];
    }

    /**
     * Get all canonical caliber keys
     *
     * @return array Array of canonical keys
     */
    public function get_all_canonical(): array
    {
        return array_keys($this->caliber_mappings);
    }
}
