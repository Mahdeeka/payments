<?php
/**
 * Single Event Page Template
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

while (have_posts()): the_post();
    $event_data = Harmony_Events_Post_Types::get_event_data(get_the_ID());
?>

<div class="harmony-event-page">
    <div class="harmony-event-container">
        
        <header class="harmony-event-page-header">
            <h1 class="harmony-event-page-title"><?php the_title(); ?></h1>
        </header>
        
        <?php 
        // Include the single event template
        include HARMONY_EVENTS_PLUGIN_DIR . 'templates/single-event.php'; 
        ?>
        
    </div>
</div>

<style>
    .harmony-event-page {
        font-family: 'Tajawal', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        direction: rtl;
    }
    
    .harmony-event-container {
        max-width: 900px;
        margin: 0 auto;
        padding: 40px 20px;
    }
    
    .harmony-event-page-header {
        margin-bottom: 30px;
    }
    
    .harmony-event-page-title {
        font-size: 36px;
        font-weight: bold;
        color: #1a1a1a;
        margin: 0;
        line-height: 1.3;
    }
    
    @media (max-width: 768px) {
        .harmony-event-container {
            padding: 20px 15px;
        }
        
        .harmony-event-page-title {
            font-size: 28px;
        }
    }
</style>

<?php
endwhile;

get_footer();
