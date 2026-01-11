<?php
/**
 * Public Facing Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Public {
    
    /**
     * Initialize
     */
    public static function init() {
        // Template overrides
        add_filter('single_template', array(__CLASS__, 'single_template'));
        add_filter('archive_template', array(__CLASS__, 'archive_template'));
        
        // Add event data to head
        add_action('wp_head', array(__CLASS__, 'add_meta_tags'));
    }
    
    /**
     * Single event template
     */
    public static function single_template($template) {
        global $post;
        
        if ($post->post_type === 'harmony_event') {
            // Check for theme override
            $theme_template = locate_template(array('single-harmony_event.php'));
            
            if ($theme_template) {
                return $theme_template;
            }
            
            // Use plugin template
            $plugin_template = HARMONY_EVENTS_PLUGIN_DIR . 'templates/single-event-page.php';
            
            if (file_exists($plugin_template)) {
                return $plugin_template;
            }
        }
        
        return $template;
    }
    
    /**
     * Archive template
     */
    public static function archive_template($template) {
        if (is_post_type_archive('harmony_event')) {
            // Check for theme override
            $theme_template = locate_template(array('archive-harmony_event.php'));
            
            if ($theme_template) {
                return $theme_template;
            }
            
            // Use plugin template
            $plugin_template = HARMONY_EVENTS_PLUGIN_DIR . 'templates/archive-events.php';
            
            if (file_exists($plugin_template)) {
                return $plugin_template;
            }
        }
        
        return $template;
    }
    
    /**
     * Add meta tags for SEO
     */
    public static function add_meta_tags() {
        global $post;
        
        if (!is_singular('harmony_event')) {
            return;
        }
        
        $event_data = Harmony_Events_Post_Types::get_event_data($post->ID);
        
        if (!$event_data) {
            return;
        }
        
        // Open Graph tags
        echo '<meta property="og:type" content="event" />' . "\n";
        echo '<meta property="og:title" content="' . esc_attr($event_data['title']) . '" />' . "\n";
        
        if ($event_data['excerpt']) {
            echo '<meta property="og:description" content="' . esc_attr($event_data['excerpt']) . '" />' . "\n";
        }
        
        if ($event_data['image']) {
            echo '<meta property="og:image" content="' . esc_url($event_data['image']) . '" />' . "\n";
        }
        
        echo '<meta property="og:url" content="' . esc_url($event_data['permalink']) . '" />' . "\n";
        
        // Event specific
        if ($event_data['date']) {
            echo '<meta property="event:start_time" content="' . esc_attr($event_data['date'] . 'T' . ($event_data['time'] ?: '00:00')) . '" />' . "\n";
        }
        
        if ($event_data['location']) {
            echo '<meta property="event:location" content="' . esc_attr($event_data['location']) . '" />' . "\n";
        }
        
        // JSON-LD Schema
        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $event_data['title'],
            'url' => $event_data['permalink'],
        );
        
        if ($event_data['date']) {
            $schema['startDate'] = $event_data['date'] . 'T' . ($event_data['time'] ?: '00:00');
        }
        
        if ($event_data['end_date']) {
            $schema['endDate'] = $event_data['end_date'] . 'T' . ($event_data['end_time'] ?: '23:59');
        }
        
        if ($event_data['location']) {
            $schema['location'] = array(
                '@type' => 'Place',
                'name' => $event_data['location'],
            );
            
            if ($event_data['location_url']) {
                $schema['location']['url'] = $event_data['location_url'];
            }
        }
        
        if ($event_data['image']) {
            $schema['image'] = $event_data['image'];
        }
        
        if ($event_data['content']) {
            $schema['description'] = wp_strip_all_tags($event_data['content']);
        }
        
        if ($event_data['price'] > 0) {
            $schema['offers'] = array(
                '@type' => 'Offer',
                'price' => $event_data['price'],
                'priceCurrency' => 'ILS',
                'availability' => $event_data['is_full'] ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
            );
        }
        
        $schema['organizer'] = array(
            '@type' => 'Organization',
            'name' => 'Harmony Community',
            'url' => 'https://harmony-network.org',
        );
        
        echo '<script type="application/ld+json">' . wp_json_encode($schema) . '</script>' . "\n";
    }
}
