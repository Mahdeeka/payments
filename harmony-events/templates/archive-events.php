<?php
/**
 * Events Archive Template
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

// Build query
$paged = get_query_var('paged') ? get_query_var('paged') : 1;
$today = date('Y-m-d');

$args = array(
    'post_type' => 'harmony_event',
    'post_status' => 'publish',
    'posts_per_page' => 12,
    'paged' => $paged,
    'meta_key' => '_event_date',
    'orderby' => 'meta_value',
    'order' => 'ASC',
    'meta_query' => array(
        array(
            'key' => '_event_date',
            'value' => $today,
            'compare' => '>=',
            'type' => 'DATE',
        ),
    ),
);

$events = new WP_Query($args);

// Past events count for tab
$past_args = array(
    'post_type' => 'harmony_event',
    'post_status' => 'publish',
    'meta_query' => array(
        array(
            'key' => '_event_date',
            'value' => $today,
            'compare' => '<',
            'type' => 'DATE',
        ),
    ),
);
$past_events = new WP_Query($past_args);
$past_count = $past_events->found_posts;
?>

<div class="harmony-events-archive">
    <div class="harmony-archive-container">
        
        <header class="harmony-archive-header">
            <h1 class="harmony-archive-title">📅 <?php _e('الفعاليات', 'harmony-events'); ?></h1>
            <p class="harmony-archive-desc"><?php _e('اكتشف فعالياتنا القادمة وسجّل الآن', 'harmony-events'); ?></p>
        </header>
        
        <!-- Tabs -->
        <div class="harmony-archive-tabs">
            <a href="<?php echo get_post_type_archive_link('harmony_event'); ?>" class="harmony-tab active">
                <?php _e('الفعاليات القادمة', 'harmony-events'); ?>
                <span class="harmony-tab-count"><?php echo $events->found_posts; ?></span>
            </a>
            <?php if ($past_count > 0): ?>
                <a href="<?php echo add_query_arg('show', 'past', get_post_type_archive_link('harmony_event')); ?>" class="harmony-tab">
                    <?php _e('الفعاليات السابقة', 'harmony-events'); ?>
                    <span class="harmony-tab-count"><?php echo $past_count; ?></span>
                </a>
            <?php endif; ?>
        </div>
        
        <!-- Events Grid -->
        <?php include HARMONY_EVENTS_PLUGIN_DIR . 'templates/events-list.php'; ?>
        
        <!-- Pagination -->
        <?php if ($events->max_num_pages > 1): ?>
            <div class="harmony-pagination">
                <?php
                echo paginate_links(array(
                    'total' => $events->max_num_pages,
                    'current' => $paged,
                    'prev_text' => '→',
                    'next_text' => '←',
                ));
                ?>
            </div>
        <?php endif; ?>
        
    </div>
</div>

<style>
    .harmony-events-archive {
        font-family: 'Tajawal', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        direction: rtl;
        background: #f8f9fa;
        min-height: 60vh;
    }
    
    .harmony-archive-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 40px 20px;
    }
    
    .harmony-archive-header {
        text-align: center;
        margin-bottom: 40px;
    }
    
    .harmony-archive-title {
        font-size: 42px;
        font-weight: bold;
        color: #1a1a1a;
        margin: 0 0 15px;
    }
    
    .harmony-archive-desc {
        font-size: 18px;
        color: #6c757d;
        margin: 0;
    }
    
    .harmony-archive-tabs {
        display: flex;
        justify-content: center;
        gap: 15px;
        margin-bottom: 30px;
    }
    
    .harmony-tab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 25px;
        background: #fff;
        border: 2px solid #dee2e6;
        border-radius: 25px;
        color: #495057;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s;
    }
    
    .harmony-tab:hover {
        border-color: #016D47;
        color: #016D47;
    }
    
    .harmony-tab.active {
        background: #016D47;
        border-color: #016D47;
        color: #fff;
    }
    
    .harmony-tab-count {
        background: rgba(0,0,0,0.1);
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 13px;
    }
    
    .harmony-tab.active .harmony-tab-count {
        background: rgba(255,255,255,0.2);
    }
    
    .harmony-pagination {
        display: flex;
        justify-content: center;
        gap: 5px;
        margin-top: 40px;
    }
    
    .harmony-pagination a,
    .harmony-pagination span {
        padding: 10px 15px;
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        color: #495057;
        text-decoration: none;
        transition: all 0.3s;
    }
    
    .harmony-pagination a:hover {
        border-color: #016D47;
        color: #016D47;
    }
    
    .harmony-pagination .current {
        background: #016D47;
        border-color: #016D47;
        color: #fff;
    }
    
    @media (max-width: 768px) {
        .harmony-archive-container {
            padding: 20px 15px;
        }
        
        .harmony-archive-title {
            font-size: 32px;
        }
        
        .harmony-archive-tabs {
            flex-direction: column;
            align-items: center;
        }
    }
</style>

<?php
wp_reset_postdata();
get_footer();
