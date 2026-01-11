<?php
/**
 * Plugin Name: Harmony Events
 * Plugin URI: https://harmony-network.org
 * Description: Complete event management system with registration, payments (Tranzila), QR codes, waiting list, coupons, and more.
 * Version: 1.0.0
 * Author: Harmony Community
 * Author URI: https://harmony-network.org
 * Text Domain: harmony-events
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * License: GPL v2 or later
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin Constants
define('HARMONY_EVENTS_VERSION', '1.0.0');
define('HARMONY_EVENTS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('HARMONY_EVENTS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('HARMONY_EVENTS_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Tranzila Configuration
define('HARMONY_EVENTS_TERMINAL', 'fxpharmonytok');
define('HARMONY_EVENTS_TERMINAL_PASS', 'JK0p1E94'); // Change this in production

/**
 * Main Plugin Class
 */
final class Harmony_Events {
    
    /**
     * Single instance
     */
    private static $instance = null;
    
    /**
     * Get single instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    /**
     * Load required files
     */
    private function load_dependencies() {
        // Core includes
        require_once HARMONY_EVENTS_PLUGIN_DIR . 'includes/class-database.php';
        require_once HARMONY_EVENTS_PLUGIN_DIR . 'includes/class-post-types.php';
        require_once HARMONY_EVENTS_PLUGIN_DIR . 'includes/class-registration.php';
        require_once HARMONY_EVENTS_PLUGIN_DIR . 'includes/class-payment.php';
        require_once HARMONY_EVENTS_PLUGIN_DIR . 'includes/class-coupons.php';
        require_once HARMONY_EVENTS_PLUGIN_DIR . 'includes/class-waiting-list.php';
        require_once HARMONY_EVENTS_PLUGIN_DIR . 'includes/class-emails.php';
        require_once HARMONY_EVENTS_PLUGIN_DIR . 'includes/class-qrcode.php';
        require_once HARMONY_EVENTS_PLUGIN_DIR . 'includes/class-shortcodes.php';
        require_once HARMONY_EVENTS_PLUGIN_DIR . 'includes/class-ajax.php';
        require_once HARMONY_EVENTS_PLUGIN_DIR . 'includes/helpers.php';
        
        // Admin includes
        if (is_admin()) {
            require_once HARMONY_EVENTS_PLUGIN_DIR . 'admin/class-admin.php';
            require_once HARMONY_EVENTS_PLUGIN_DIR . 'admin/class-admin-events.php';
            require_once HARMONY_EVENTS_PLUGIN_DIR . 'admin/class-admin-registrations.php';
            require_once HARMONY_EVENTS_PLUGIN_DIR . 'admin/class-admin-coupons.php';
            require_once HARMONY_EVENTS_PLUGIN_DIR . 'admin/class-admin-waiting-list.php';
            require_once HARMONY_EVENTS_PLUGIN_DIR . 'admin/class-admin-checkin.php';
            require_once HARMONY_EVENTS_PLUGIN_DIR . 'admin/class-admin-settings.php';
            require_once HARMONY_EVENTS_PLUGIN_DIR . 'admin/class-admin-statistics.php';
            require_once HARMONY_EVENTS_PLUGIN_DIR . 'admin/class-admin-export.php';
        }
        
        // Public includes
        require_once HARMONY_EVENTS_PLUGIN_DIR . 'public/class-public.php';
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Activation/Deactivation
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Init
        add_action('init', array($this, 'init'));
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        
        // Enqueue scripts
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_assets'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create database tables
        Harmony_Events_Database::create_tables();
        
        // Register post types
        Harmony_Events_Post_Types::register();
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Set default options
        $this->set_default_options();
        
        // Create plugin pages
        $this->create_pages();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Initialize components
        Harmony_Events_Post_Types::register();
        Harmony_Events_Shortcodes::init();
        Harmony_Events_Ajax::init();
        
        if (is_admin()) {
            Harmony_Events_Admin::init();
        }
        
        Harmony_Events_Public::init();
    }
    
    /**
     * Load text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'harmony-events',
            false,
            dirname(HARMONY_EVENTS_PLUGIN_BASENAME) . '/languages'
        );
    }
    
    /**
     * Enqueue public assets
     */
    public function enqueue_public_assets() {
        wp_enqueue_style(
            'harmony-events-public',
            HARMONY_EVENTS_PLUGIN_URL . 'assets/css/public.css',
            array(),
            HARMONY_EVENTS_VERSION
        );
        
        wp_enqueue_script(
            'harmony-events-public',
            HARMONY_EVENTS_PLUGIN_URL . 'assets/js/public.js',
            array('jquery'),
            HARMONY_EVENTS_VERSION,
            true
        );
        
        wp_localize_script('harmony-events-public', 'harmonyEvents', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('harmony_events_nonce'),
            'strings' => array(
                'loading' => __('جاري التحميل...', 'harmony-events'),
                'error' => __('حدث خطأ، حاول مرة أخرى', 'harmony-events'),
                'phone_required' => __('الرجاء إدخال رقم الهاتف', 'harmony-events'),
                'invalid_phone' => __('رقم الهاتف غير صالح', 'harmony-events'),
                'fill_all_fields' => __('الرجاء ملء جميع الحقول', 'harmony-events'),
                'processing' => __('جاري المعالجة...', 'harmony-events'),
                'booking' => __('جاري الحجز...', 'harmony-events'),
            )
        ));
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        // Only load on our plugin pages
        if (strpos($hook, 'harmony-events') === false && get_post_type() !== 'harmony_event') {
            return;
        }
        
        wp_enqueue_style(
            'harmony-events-admin',
            HARMONY_EVENTS_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            HARMONY_EVENTS_VERSION
        );
        
        wp_enqueue_script(
            'harmony-events-admin',
            HARMONY_EVENTS_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'jquery-ui-datepicker', 'jquery-ui-sortable'),
            HARMONY_EVENTS_VERSION,
            true
        );
        
        // Chart.js for statistics
        wp_enqueue_script(
            'chartjs',
            'https://cdn.jsdelivr.net/npm/chart.js',
            array(),
            '4.4.0',
            true
        );
        
        wp_localize_script('harmony-events-admin', 'harmonyEventsAdmin', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('harmony_events_admin_nonce'),
        ));
    }
    
    /**
     * Set default options
     */
    private function set_default_options() {
        $defaults = array(
            'terminal_name' => HARMONY_EVENTS_TERMINAL,
            'currency' => 'ILS',
            'success_redirect' => 'same_page', // same_page or custom_url
            'success_url' => '',
            'reminder_enabled' => false,
            'reminder_hours' => 24,
            'email_from_name' => 'Harmony Community',
            'email_from_address' => 'noreply@harmony-network.org',
        );
        
        foreach ($defaults as $key => $value) {
            if (get_option('harmony_events_' . $key) === false) {
                update_option('harmony_events_' . $key, $value);
            }
        }
    }
    
    /**
     * Create necessary pages
     */
    private function create_pages() {
        // Events archive page
        $archive_page = get_page_by_path('events');
        if (!$archive_page) {
            wp_insert_post(array(
                'post_title' => 'الفعاليات',
                'post_name' => 'events',
                'post_content' => '[harmony_events]',
                'post_status' => 'publish',
                'post_type' => 'page',
            ));
        }
    }
}

/**
 * Initialize plugin
 */
function harmony_events() {
    return Harmony_Events::get_instance();
}

// Start the plugin
harmony_events();
