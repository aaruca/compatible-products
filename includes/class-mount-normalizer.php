<?php
/**
 * Mount Normalizer - Normalizes mount types for matching
 *
 * @package Compatible_Products
 */

defined('ABSPATH') || exit;

class Compat_Products_Mount_Normalizer
{

    /**
     * Mapping of canonical mount types to their variations
     */
    private array $mount_mappings = [
        // Rail types
        'picatinny' => [
            'picatinny',
            'picatinny rail',
            'pic rail',
            'mil-std-1913',
            '1913 rail',
            'mil-std 1913',
            'stanag rail',
            'nato rail'
        ],
        'weaver' => ['weaver', 'weaver rail', 'weaver style', 'weaver mount'],
        'mlok' => ['m-lok', 'mlok', 'm lok', 'm-lok rail', 'mlok rail'],
        'keymod' => ['keymod', 'key-mod', 'key mod'],
        'dovetail' => ['dovetail', 'dove tail', 'dovetail mount', '11mm dovetail', '3/8 dovetail'],

        // Red dot footprints
        'rmr' => ['rmr', 'rmr footprint', 'trijicon rmr', 'rmr pattern', 'rmr cut'],
        'aimpoint' => [
            'aimpoint',
            'aimpoint micro',
            't1',
            't2',
            'aimpoint t1',
            'aimpoint t2',
            'micro t-1',
            'micro t-2'
        ],
        'acro' => ['acro', 'aimpoint acro', 'acro p-1', 'acro p-2'],
        'deltapoint' => ['deltapoint', 'delta point', 'leupold deltapoint', 'dpp', 'deltapoint pro'],
        'holosun' => ['holosun', 'holosun footprint', 'holosun 507', 'holosun 509'],
        'doctor' => ['doctor', 'docter sight', 'doctor footprint', 'noblex'],
        'sro' => ['sro', 'trijicon sro', 'sro footprint'],
        'eps' => ['eps', 'holosun eps', 'eps carry'],

        // Scope ring sizes
        '1inch' => ['1 inch', '1"', '25.4mm', '1-inch', '1 inch rings'],
        '30mm' => ['30mm', '30 mm', '30mm rings', '30mm tube'],
        '34mm' => ['34mm', '34 mm', '34mm rings', '34mm tube'],
        '35mm' => ['35mm', '35 mm', '35mm rings'],

        // Mounting systems
        'qd' => ['qd', 'quick detach', 'quick-detach', 'qd mount'],
        'cantilever' => ['cantilever', 'cantilever mount', 'forward mount'],
        'scout' => ['scout mount', 'scout', 'scout rail'],

        // Universal/Other
        'universal' => ['universal', 'universal mount', 'multi-mount', 'universal rail'],
    ];

    /**
     * Mount compatibility groups (mounts that work together)
     */
    private array $compatibility_groups = [
        // Picatinny and Weaver are mostly compatible
        'rail' => ['picatinny', 'weaver'],
        // Red dot footprints that share compatibility
        'rmr_compatible' => ['rmr', 'holosun', 'sro'],
        'doctor_compatible' => ['doctor', 'deltapoint', 'eps'],
    ];

    /**
     * Reverse lookup cache
     */
    private array $reverse_map = [];

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->build_reverse_map();
    }

    /**
     * Build reverse lookup map
     */
    private function build_reverse_map(): void
    {
        foreach ($this->mount_mappings as $canonical => $variations) {
            foreach ($variations as $variation) {
                $this->reverse_map[strtolower($variation)] = $canonical;
            }
        }
    }

    /**
     * Normalize a mount type to its canonical form
     *
     * @param string $mount_type Raw mount type string
     * @return string Normalized mount type or original if not found
     */
    public function normalize(string $mount_type): string
    {
        if (empty($mount_type)) {
            return '';
        }

        $mount_lower = strtolower(trim($mount_type));

        // Direct lookup
        if (isset($this->reverse_map[$mount_lower])) {
            return $this->reverse_map[$mount_lower];
        }

        // Try partial matching
        foreach ($this->reverse_map as $variation => $canonical) {
            if (str_contains($mount_lower, $variation)) {
                return $canonical;
            }
        }

        return $mount_lower;
    }

    /**
     * Check if two mount types are compatible
     *
     * @param string $mount1 First mount type
     * @param string $mount2 Second mount type
     * @return bool True if compatible
     */
    public function are_compatible(string $mount1, string $mount2): bool
    {
        $norm1 = $this->normalize($mount1);
        $norm2 = $this->normalize($mount2);

        if (empty($norm1) || empty($norm2)) {
            return false;
        }

        // Direct match
        if ($norm1 === $norm2) {
            return true;
        }

        // Universal matches anything
        if ($norm1 === 'universal' || $norm2 === 'universal') {
            return true;
        }

        // Check compatibility groups
        foreach ($this->compatibility_groups as $group) {
            if (in_array($norm1, $group, true) && in_array($norm2, $group, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if a mount is a rail type (Picatinny/Weaver/M-LOK etc)
     *
     * @param string $mount_type Mount type
     * @return bool True if it's a rail type
     */
    public function is_rail_type(string $mount_type): bool
    {
        $norm = $this->normalize($mount_type);
        $rail_types = ['picatinny', 'weaver', 'mlok', 'keymod', 'dovetail'];
        return in_array($norm, $rail_types, true);
    }

    /**
     * Check if a mount is a red dot footprint
     *
     * @param string $mount_type Mount type
     * @return bool True if it's a red dot footprint
     */
    public function is_optic_footprint(string $mount_type): bool
    {
        $norm = $this->normalize($mount_type);
        $footprints = ['rmr', 'aimpoint', 'acro', 'deltapoint', 'holosun', 'doctor', 'sro', 'eps'];
        return in_array($norm, $footprints, true);
    }

    /**
     * Check if a mount is a scope ring size
     *
     * @param string $mount_type Mount type
     * @return bool True if it's a ring size
     */
    public function is_ring_size(string $mount_type): bool
    {
        $norm = $this->normalize($mount_type);
        $sizes = ['1inch', '30mm', '34mm', '35mm'];
        return in_array($norm, $sizes, true);
    }

    /**
     * Get all variations of a canonical mount type
     *
     * @param string $canonical Canonical mount key
     * @return array Array of variations
     */
    public function get_variations(string $canonical): array
    {
        return $this->mount_mappings[$canonical] ?? [$canonical];
    }

    /**
     * Get all canonical mount type keys
     *
     * @return array Array of canonical keys
     */
    public function get_all_canonical(): array
    {
        return array_keys($this->mount_mappings);
    }
}
