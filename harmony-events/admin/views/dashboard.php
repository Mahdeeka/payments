<?php
/**
 * Admin Dashboard View
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap harmony-admin-wrap">
    <h1 class="wp-heading-inline">
        <span class="dashicons dashicons-calendar-alt" style="font-size: 30px; margin-left: 10px;"></span>
        <?php _e('Harmony Events - لوحة التحكم', 'harmony-events'); ?>
    </h1>
    
    <div class="harmony-dashboard-grid">
        <!-- Stats Cards -->
        <div class="harmony-stats-row">
            <div class="harmony-stat-card">
                <div class="stat-icon" style="background: #016D47;">📅</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $total_events; ?></div>
                    <div class="stat-label"><?php _e('الفعاليات', 'harmony-events'); ?></div>
                </div>
            </div>
            
            <div class="harmony-stat-card">
                <div class="stat-icon" style="background: #2196F3;">🎫</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($total_registrations); ?></div>
                    <div class="stat-label"><?php _e('إجمالي التسجيلات', 'harmony-events'); ?></div>
                </div>
            </div>
            
            <div class="harmony-stat-card">
                <div class="stat-icon" style="background: #4CAF50;">💰</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($total_revenue, 0); ?> ₪</div>
                    <div class="stat-label"><?php _e('إجمالي الإيرادات', 'harmony-events'); ?></div>
                </div>
            </div>
            
            <div class="harmony-stat-card highlight">
                <div class="stat-icon" style="background: #FF9800;">📊</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($today_registrations); ?></div>
                    <div class="stat-label"><?php _e('تسجيلات اليوم', 'harmony-events'); ?></div>
                    <div class="stat-sub"><?php echo number_format($today_revenue, 0); ?> ₪</div>
                </div>
            </div>
            
            <div class="harmony-stat-card">
                <div class="stat-icon" style="background: #9C27B0;">⏳</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $waiting_count; ?></div>
                    <div class="stat-label"><?php _e('قائمة الانتظار', 'harmony-events'); ?></div>
                </div>
            </div>
        </div>
        
        <!-- Main Content Grid -->
        <div class="harmony-main-grid">
            <!-- Chart Section -->
            <div class="harmony-card chart-card">
                <div class="card-header">
                    <h3>📈 <?php _e('التسجيلات والإيرادات (آخر 30 يوم)', 'harmony-events'); ?></h3>
                </div>
                <div class="card-body">
                    <canvas id="revenueChart" height="300"></canvas>
                </div>
            </div>
            
            <!-- Notifications -->
            <div class="harmony-card notifications-card">
                <div class="card-header">
                    <h3>🔔 <?php _e('الإشعارات', 'harmony-events'); ?></h3>
                    <?php if (!empty($notifications)): ?>
                        <button type="button" class="button button-small" id="mark-all-read">
                            <?php _e('تحديد الكل كمقروء', 'harmony-events'); ?>
                        </button>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (empty($notifications)): ?>
                        <p class="empty-state"><?php _e('لا توجد إشعارات', 'harmony-events'); ?></p>
                    <?php else: ?>
                        <ul class="notifications-list">
                            <?php foreach ($notifications as $notification): ?>
                                <li class="<?php echo $notification->is_read ? '' : 'unread'; ?>">
                                    <div class="notification-icon">
                                        <?php 
                                        $icons = array(
                                            'new_registration' => '🎫',
                                            'event_full' => '🔴',
                                            'waiting_list' => '⏳',
                                            'invite_sent' => '📧',
                                            'registration_cancelled' => '❌',
                                        );
                                        echo $icons[$notification->type] ?? '📌';
                                        ?>
                                    </div>
                                    <div class="notification-content">
                                        <strong><?php echo esc_html($notification->title); ?></strong>
                                        <p><?php echo esc_html($notification->message); ?></p>
                                        <small><?php echo harmony_events_time_ago($notification->created_at); ?></small>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Bottom Grid -->
        <div class="harmony-bottom-grid">
            <!-- Recent Registrations -->
            <div class="harmony-card">
                <div class="card-header">
                    <h3>🎫 <?php _e('آخر التسجيلات', 'harmony-events'); ?></h3>
                    <a href="<?php echo admin_url('admin.php?page=harmony-events-registrations'); ?>" class="button button-small">
                        <?php _e('عرض الكل', 'harmony-events'); ?>
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_registrations)): ?>
                        <p class="empty-state"><?php _e('لا توجد تسجيلات', 'harmony-events'); ?></p>
                    <?php else: ?>
                        <table class="wp-list-table widefat striped">
                            <thead>
                                <tr>
                                    <th><?php _e('الاسم', 'harmony-events'); ?></th>
                                    <th><?php _e('الفعالية', 'harmony-events'); ?></th>
                                    <th><?php _e('المبلغ', 'harmony-events'); ?></th>
                                    <th><?php _e('الحالة', 'harmony-events'); ?></th>
                                    <th><?php _e('التاريخ', 'harmony-events'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_registrations as $reg): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo esc_html($reg->full_name); ?></strong>
                                            <?php if (!$reg->is_from_interested): ?>
                                                <span class="new-badge" title="<?php _e('غير مسجل في Interested', 'harmony-events'); ?>">🆕</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo esc_html($reg->event_title); ?></td>
                                        <td><?php echo number_format($reg->total_amount, 2); ?> ₪</td>
                                        <td><?php echo harmony_events_get_status_badge($reg->payment_status); ?></td>
                                        <td><?php echo harmony_events_time_ago($reg->created_at); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Upcoming Events -->
            <div class="harmony-card">
                <div class="card-header">
                    <h3>📅 <?php _e('الفعاليات القادمة', 'harmony-events'); ?></h3>
                    <a href="<?php echo admin_url('edit.php?post_type=harmony_event'); ?>" class="button button-small">
                        <?php _e('عرض الكل', 'harmony-events'); ?>
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($upcoming_events)): ?>
                        <p class="empty-state"><?php _e('لا توجد فعاليات قادمة', 'harmony-events'); ?></p>
                    <?php else: ?>
                        <ul class="events-list">
                            <?php foreach ($upcoming_events as $event): 
                                $event_data = Harmony_Events_Post_Types::get_event_data($event->ID);
                                $status = harmony_events_get_event_status($event_data);
                            ?>
                                <li>
                                    <div class="event-thumb">
                                        <?php if (has_post_thumbnail($event->ID)): ?>
                                            <?php echo get_the_post_thumbnail($event->ID, 'thumbnail'); ?>
                                        <?php else: ?>
                                            <div class="no-thumb">📅</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="event-details">
                                        <strong>
                                            <a href="<?php echo get_edit_post_link($event->ID); ?>">
                                                <?php echo esc_html($event->post_title); ?>
                                            </a>
                                        </strong>
                                        <span class="event-date">
                                            📅 <?php echo harmony_events_format_date($event_data['date'], 'short'); ?>
                                            <?php if ($event_data['time']): ?>
                                                - <?php echo harmony_events_format_time($event_data['time']); ?>
                                            <?php endif; ?>
                                        </span>
                                        <span class="event-stats">
                                            🎫 <?php echo $event_data['registered_count']; ?><?php echo $event_data['capacity'] ? '/' . $event_data['capacity'] : ''; ?>
                                            <span class="status-dot" style="background: <?php echo $status['color']; ?>;"></span>
                                        </span>
                                    </div>
                                    <div class="event-actions">
                                        <a href="<?php echo admin_url('admin.php?page=harmony-events-registrations&event_id=' . $event->ID); ?>" 
                                           class="button button-small" title="<?php _e('التسجيلات', 'harmony-events'); ?>">
                                            📋
                                        </a>
                                        <a href="<?php echo admin_url('admin.php?page=harmony-events-checkin&event_id=' . $event->ID); ?>" 
                                           class="button button-small" title="<?php _e('تسجيل الحضور', 'harmony-events'); ?>">
                                            ✅
                                        </a>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Chart data
    var chartData = <?php echo wp_json_encode($chart_data); ?>;
    
    if (chartData.length > 0 && typeof Chart !== 'undefined') {
        var ctx = document.getElementById('revenueChart').getContext('2d');
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartData.map(function(item) { return item.date; }),
                datasets: [{
                    label: '<?php _e('التسجيلات', 'harmony-events'); ?>',
                    data: chartData.map(function(item) { return item.count; }),
                    borderColor: '#2196F3',
                    backgroundColor: 'rgba(33, 150, 243, 0.1)',
                    yAxisID: 'y',
                    fill: true,
                }, {
                    label: '<?php _e('الإيرادات (₪)', 'harmony-events'); ?>',
                    data: chartData.map(function(item) { return item.revenue; }),
                    borderColor: '#4CAF50',
                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                    yAxisID: 'y1',
                    fill: true,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        type: 'linear',
                        position: 'left',
                        title: { display: true, text: '<?php _e('التسجيلات', 'harmony-events'); ?>' }
                    },
                    y1: {
                        type: 'linear',
                        position: 'right',
                        title: { display: true, text: '<?php _e('الإيرادات (₪)', 'harmony-events'); ?>' },
                        grid: { drawOnChartArea: false }
                    }
                }
            }
        });
    }
    
    // Mark all notifications as read
    $('#mark-all-read').on('click', function() {
        $.post(ajaxurl, {
            action: 'harmony_events_admin_mark_notifications_read',
            nonce: harmonyEventsAdmin.nonce
        }, function() {
            $('.notifications-list li').removeClass('unread');
        });
    });
});
</script>
