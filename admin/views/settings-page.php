<?php
/**
 * Admin Settings Page Template
 *
 * @package Compatible_Products
 */

defined('ABSPATH') || exit;
?>
<div class="wrap compat-products-settings">
    <h1>
        <?php echo esc_html(get_admin_page_title()); ?>
    </h1>

    <div class="compat-products-header">
        <div class="compat-products-logo">
            <h2>
                <?php esc_html_e('Compatible Products for WooCommerce', 'compatible-products'); ?>
            </h2>
            <span class="version">v
                <?php echo esc_html(COMPAT_PRODUCTS_VERSION); ?>
            </span>
        </div>
        <p class="description">
            <?php esc_html_e('Configure how compatible products are matched and displayed. This plugin suggests compatible accessories based on product attributes like caliber, model, and mount type.', 'compatible-products'); ?>
        </p>
    </div>

    <div class="compat-products-content">
        <div class="compat-products-main">
            <form method="post" action="options.php">
                <?php
                settings_fields('compat_products_settings');
                do_settings_sections('compatible-products-settings');
                submit_button();
                ?>
            </form>
        </div>

        <div class="compat-products-sidebar">
            <div class="compat-products-box">
                <h3>
                    <?php esc_html_e('Usage with Bricks Builder', 'compatible-products'); ?>
                </h3>
                <ol>
                    <li>
                        <?php esc_html_e('Add a Container element', 'compatible-products'); ?>
                    </li>
                    <li>
                        <?php esc_html_e('Enable Query Loop', 'compatible-products'); ?>
                    </li>
                    <li>
                        <?php esc_html_e('Select "Compatible Products" as Query Type', 'compatible-products'); ?>
                    </li>
                    <li>
                        <?php esc_html_e('Configure source and limit', 'compatible-products'); ?>
                    </li>
                    <li>
                        <?php esc_html_e('Add product elements inside', 'compatible-products'); ?>
                    </li>
                </ol>
            </div>

            <div class="compat-products-box">
                <h3>
                    <?php esc_html_e('Shortcode Usage', 'compatible-products'); ?>
                </h3>
                <code>[compatible_products]</code>
                <p class="description">
                    <?php esc_html_e('Displays on current product page.', 'compatible-products'); ?>
                </p>

                <h4>
                    <?php esc_html_e('Parameters', 'compatible-products'); ?>
                </h4>
                <ul>
                    <li><code>id</code> -
                        <?php esc_html_e('Product ID (default: current)', 'compatible-products'); ?>
                    </li>
                    <li><code>limit</code> -
                        <?php esc_html_e('Number of products (default: 3)', 'compatible-products'); ?>
                    </li>
                    <li><code>columns</code> -
                        <?php esc_html_e('Grid columns (default: 3)', 'compatible-products'); ?>
                    </li>
                    <li><code>instock</code> -
                        <?php esc_html_e('Only in stock (yes/no)', 'compatible-products'); ?>
                    </li>
                    <li><code>types</code> -
                        <?php esc_html_e('Filter types (comma-separated)', 'compatible-products'); ?>
                    </li>
                </ul>

                <h4>
                    <?php esc_html_e('Example', 'compatible-products'); ?>
                </h4>
                <code>[compatible_products limit="4" columns="4" types="ammo,magazine"]</code>
            </div>

            <div class="compat-products-box">
                <h3>
                    <?php esc_html_e('Available Types', 'compatible-products'); ?>
                </h3>
                <ul class="compat-products-types-list">
                    <li><code>firearm</code></li>
                    <li><code>magazine</code></li>
                    <li><code>ammo</code></li>
                    <li><code>optic</code></li>
                    <li><code>mount</code></li>
                    <li><code>suppressor</code></li>
                    <li><code>holster</code></li>
                    <li><code>parts</code></li>
                    <li><code>cleaning</code></li>
                    <li><code>bipod</code></li>
                </ul>
            </div>
        </div>
    </div>
</div>