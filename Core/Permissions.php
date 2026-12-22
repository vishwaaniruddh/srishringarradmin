<?php
namespace Core;

/**
 * WordPress-style Roles & Capabilities Registry for new_admin.
 */
class Permissions {
    public const ALL_CAPABILITIES = [
        'view_dashboard'    => 'View Dashboard',
        'view_analytics'    => 'View Analytics & Reports',
        'manage_products'   => 'Manage Products & Categories',
        'edit_products'     => 'Edit Products (Admin & Storefront)',
        'delete_products'   => 'Delete Products',
        'manage_orders'     => 'Manage Orders & Bookings',
        'manage_discounts'  => 'Manage Discounts & Coupons',
        'use_ai_tools'      => 'Use AI Content Studio & Tools',
        'manage_newsletter' => 'Manage Newsletters',
        'manage_settings'   => 'Manage System & Email Settings',
        'manage_users'      => 'Manage Admin Users & Roles',
    ];

    public const ROLES = [
        'administrator' => [
            'label'       => 'Administrator',
            'description' => 'Full access to all modules, settings, and user management.',
            'capabilities' => [
                'view_dashboard', 'view_analytics', 'manage_products', 'edit_products',
                'delete_products', 'manage_orders', 'manage_discounts', 'use_ai_tools',
                'manage_newsletter', 'manage_settings', 'manage_users',
            ],
        ],
        'shop_manager' => [
            'label'       => 'Shop Manager',
            'description' => 'Manage products, orders, discounts, analytics, and AI tools.',
            'capabilities' => [
                'view_dashboard', 'view_analytics', 'manage_products', 'edit_products',
                'delete_products', 'manage_orders', 'manage_discounts', 'use_ai_tools',
            ],
        ],
        'editor' => [
            'label'       => 'Editor',
            'description' => 'Edit products (including storefront Edit button), categories, and AI tools.',
            'capabilities' => [
                'view_dashboard', 'manage_products', 'edit_products', 'use_ai_tools',
            ],
        ],
        'viewer' => [
            'label'       => 'Viewer',
            'description' => 'Read-only access to dashboard and analytics.',
            'capabilities' => [
                'view_dashboard', 'view_analytics',
            ],
        ],
    ];

    public static function getRoleLabel(string $role): string {
        return self::ROLES[$role]['label'] ?? ucfirst(str_replace('_', ' ', $role));
    }

    public static function getRoleCapabilities(string $role): array {
        return self::ROLES[$role]['capabilities'] ?? self::ROLES['editor']['capabilities'];
    }

    /**
     * Resolve effective capabilities for a user row (custom JSON overrides role defaults).
     */
    public static function resolveUserCapabilities(string $role, ?string $customJson = null): array {
        if ($role === 'administrator') {
            return array_keys(self::ALL_CAPABILITIES);
        }
        if ($customJson !== null && trim($customJson) !== '') {
            $decoded = json_decode($customJson, true);
            if (is_array($decoded)) {
                return array_values(array_intersect($decoded, array_keys(self::ALL_CAPABILITIES)));
            }
        }
        return self::getRoleCapabilities($role);
    }

    /**
     * Map controller (+ optional action) to required capability.
     */
    public static function requiredCapabilityForRoute(string $controller, string $action = 'index'): ?string {
        $c = strtolower($controller);
        $a = strtolower($action);

        if ($c === 'auth') return null;
        if ($c === 'dashboard' || $c === '') return 'view_dashboard';
        if ($c === 'user') return 'manage_users';
        if (in_array($c, ['setting', 'settings', 'email', 'chatbot', 'system'], true)) return 'manage_settings';
        if (in_array($c, ['orders', 'leads', 'lead', 'voice_ai', 'voiceai'], true)) return 'manage_orders';
        if (in_array($c, ['discount', 'coupon'], true)) return 'manage_discounts';
        if ($c === 'commerce') {
            return in_array($a, ['payment', 'storefront'], true) ? 'manage_settings' : 'manage_discounts';
        }
        if (in_array($c, ['newsletter', 'reviews'], true)) return 'manage_newsletter';
        if (in_array($c, ['analytics', 'report', 'google'], true)) return 'view_analytics';
        if (in_array($c, ['aianalytics', 'aimodels', 'aiplayground', 'allinonewriter', 'video_generator', 'videogenerator', 'seoagent', 'seo_agent', 'search_engine', 'searchengine', 'blogs', 'blog'], true)) return 'use_ai_tools';
        if (in_array($c, ['product', 'category', 'categoryimage', 'sync', 'wooproduct', 'photodownloader', 'imageoptimizer', 'optimizer', 'collections', 'pdf_maker', 'pdfmaker'], true)) {
            if ($c === 'product' && in_array($a, ['delete', 'bulkdelete'], true)) {
                return 'delete_products';
            }
            if ($c === 'product' && in_array($a, ['edit', 'edit2', 'edit3', 'update', 'update2', 'update3', 'saveproductfield'], true)) {
                return 'edit_products';
            }
            return 'manage_products';
        }
        return 'view_dashboard';
    }
}
