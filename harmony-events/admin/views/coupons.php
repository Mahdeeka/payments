<?php
/**
 * Admin Coupons List View
 */

if (!defined('ABSPATH')) {
    exit;
}

$message = isset($_GET['message']) ? sanitize_text_field($_GET['message']) : '';
?>

<div class="wrap harmony-admin-wrap">
    <h1 class="wp-heading-inline">
        🎁 <?php _e('الكوبونات', 'harmony-events'); ?>
    </h1>
    <a href="<?php echo admin_url('admin.php?page=harmony-events-coupons&action=add'); ?>" class="page-title-action">
        <?php _e('إضافة كوبون', 'harmony-events'); ?>
    </a>
    <hr class="wp-header-end">
    
    <?php if ($message === 'saved'): ?>
        <div class="notice notice-success is-dismissible"><p><?php _e('تم حفظ الكوبون', 'harmony-events'); ?></p></div>
    <?php elseif ($message === 'deleted'): ?>
        <div class="notice notice-success is-dismissible"><p><?php _e('تم حذف الكوبون', 'harmony-events'); ?></p></div>
    <?php endif; ?>
    
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th><?php _e('الكود', 'harmony-events'); ?></th>
                <th><?php _e('الوصف', 'harmony-events'); ?></th>
                <th><?php _e('الخصم', 'harmony-events'); ?></th>
                <th><?php _e('الفعالية', 'harmony-events'); ?></th>
                <th><?php _e('الاستخدام', 'harmony-events'); ?></th>
                <th><?php _e('الصلاحية', 'harmony-events'); ?></th>
                <th><?php _e('الحالة', 'harmony-events'); ?></th>
                <th><?php _e('إجراءات', 'harmony-events'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($coupons)): ?>
                <tr>
                    <td colspan="8" class="empty-state"><?php _e('لا توجد كوبونات', 'harmony-events'); ?></td>
                </tr>
            <?php else: ?>
                <?php foreach ($coupons as $coupon): ?>
                    <tr>
                        <td>
                            <strong style="font-family: monospace; font-size: 14px; background: #f0f0f0; padding: 3px 8px; border-radius: 4px;">
                                <?php echo esc_html($coupon->code); ?>
                            </strong>
                        </td>
                        <td><?php echo esc_html($coupon->description ?: '—'); ?></td>
                        <td>
                            <strong style="color: #28a745;">
                                <?php if ($coupon->discount_type === 'percentage'): ?>
                                    <?php echo $coupon->discount_value; ?>%
                                <?php else: ?>
                                    <?php echo number_format($coupon->discount_value, 2); ?> ₪
                                <?php endif; ?>
                            </strong>
                            <?php if ($coupon->max_discount): ?>
                                <br><small><?php _e('حد أقصى:', 'harmony-events'); ?> <?php echo number_format($coupon->max_discount, 2); ?> ₪</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php 
                            if ($coupon->event_id) {
                                $event = get_post($coupon->event_id);
                                echo $event ? esc_html($event->post_title) : '—';
                            } else {
                                echo '<span style="color: #666;">' . __('كل الفعاليات', 'harmony-events') . '</span>';
                            }
                            ?>
                        </td>
                        <td>
                            <?php echo $coupon->usage_count; ?>
                            <?php if ($coupon->usage_limit): ?>
                                / <?php echo $coupon->usage_limit; ?>
                            <?php else: ?>
                                <span style="color: #666;">/ ∞</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($coupon->start_date || $coupon->end_date): ?>
                                <?php if ($coupon->start_date): ?>
                                    <small><?php _e('من:', 'harmony-events'); ?> <?php echo date('d/m/Y', strtotime($coupon->start_date)); ?></small><br>
                                <?php endif; ?>
                                <?php if ($coupon->end_date): ?>
                                    <small><?php _e('إلى:', 'harmony-events'); ?> <?php echo date('d/m/Y', strtotime($coupon->end_date)); ?></small>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="color: #666;">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $status_labels = array(
                                'active' => array('مفعّل', '#28a745'),
                                'inactive' => array('معطّل', '#6c757d'),
                                'expired' => array('منتهي', '#dc3545'),
                            );
                            $s = $status_labels[$coupon->status] ?? array($coupon->status, '#6c757d');
                            ?>
                            <span style="background: <?php echo $s[1]; ?>; color: #fff; padding: 3px 8px; border-radius: 10px; font-size: 11px;">
                                <?php echo $s[0]; ?>
                            </span>
                        </td>
                        <td>
                            <a href="<?php echo admin_url('admin.php?page=harmony-events-coupons&action=edit&coupon_id=' . $coupon->id); ?>" class="button button-small">
                                ✏️ <?php _e('تعديل', 'harmony-events'); ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
