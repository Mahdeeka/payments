<?php
/**
 * Events List Template
 * 
 * @var WP_Query $events Events query object
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="harmony-events-grid">
    <?php if ($events->have_posts()): ?>
        <?php while ($events->have_posts()): $events->the_post(); 
            $event_data = Harmony_Events_Post_Types::get_event_data(get_the_ID());
            
            // Format date
            $event_date_formatted = '';
            if ($event_data['date']) {
                $timestamp = strtotime($event_data['date']);
                $event_date_formatted = date_i18n('j F Y', $timestamp);
            }
            
            // Status
            $status_class = '';
            $status_text = '';
            if ($event_data['has_passed']) {
                $status_class = 'status-ended';
                $status_text = __('انتهت', 'harmony-events');
            } elseif ($event_data['is_full']) {
                $status_class = 'status-full';
                $status_text = __('اكتمل العدد', 'harmony-events');
            }
        ?>
            <article class="harmony-event-card <?php echo $status_class; ?>">
                <a href="<?php the_permalink(); ?>" class="harmony-event-card-link">
                    <div class="harmony-event-card-image">
                        <?php if (has_post_thumbnail()): ?>
                            <?php the_post_thumbnail('medium_large'); ?>
                        <?php else: ?>
                            <div class="harmony-event-card-placeholder">
                                <span>📅</span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($status_text): ?>
                            <div class="harmony-event-card-badge <?php echo $status_class; ?>">
                                <?php echo $status_text; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="harmony-event-card-content">
                        <h3 class="harmony-event-card-title"><?php the_title(); ?></h3>
                        
                        <div class="harmony-event-card-meta">
                            <?php if ($event_date_formatted): ?>
                                <span class="harmony-event-card-date">
                                    <span class="meta-icon">📅</span>
                                    <?php echo $event_date_formatted; ?>
                                </span>
                            <?php endif; ?>
                            
                            <?php if ($event_data['time']): ?>
                                <span class="harmony-event-card-time">
                                    <span class="meta-icon">🕐</span>
                                    <?php echo date('g:i A', strtotime($event_data['time'])); ?>
                                </span>
                            <?php endif; ?>
                            
                            <?php if ($event_data['location']): ?>
                                <span class="harmony-event-card-location">
                                    <span class="meta-icon">📍</span>
                                    <?php echo esc_html($event_data['location']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (has_excerpt()): ?>
                            <p class="harmony-event-card-excerpt"><?php echo wp_trim_words(get_the_excerpt(), 15); ?></p>
                        <?php endif; ?>
                        
                        <div class="harmony-event-card-footer">
                            <span class="harmony-event-card-price">
                                <?php if ($event_data['price'] > 0): ?>
                                    <?php echo number_format($event_data['price'], 0); ?> ₪
                                <?php else: ?>
                                    <?php _e('مجاناً', 'harmony-events'); ?>
                                <?php endif; ?>
                            </span>
                            
                            <?php if (!$event_data['has_passed'] && !$event_data['is_full']): ?>
                                <span class="harmony-event-card-cta">
                                    <?php _e('سجّل الآن', 'harmony-events'); ?> ←
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            </article>
        <?php endwhile; ?>
        <?php wp_reset_postdata(); ?>
    <?php else: ?>
        <div class="harmony-no-events">
            <span class="harmony-no-events-icon">📅</span>
            <p><?php _e('لا توجد فعاليات حالياً', 'harmony-events'); ?></p>
        </div>
    <?php endif; ?>
</div>
