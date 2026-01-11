<?php
/**
 * Admin Registrations View
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap harmony-admin-wrap">
    <h1 class="wp-heading-inline">
        🎫 <?php _e('التسجيلات', 'harmony-events'); ?>
        <?php if ($current_event): ?>
            - <?php echo esc_html($current_event->post_title); ?>
        <?php endif; ?>
    </h1>
    
    <?php if ($event_id): ?>
        <a href="<?php echo wp_nonce_url(admin_url('admin.php?harmony_export=registrations&event_id=' . $event_id), 'harmony_export'); ?>" class="page-title-action">
            📥 <?php _e('تصدير CSV', 'harmony-events'); ?>
        </a>
    <?php endif; ?>
    
    <hr class="wp-header-end">
    
    <!-- Filters -->
    <div class="harmony-filters">
        <form method="get" action="">
            <input type="hidden" name="page" value="harmony-events-registrations">
            
            <select name="event_id">
                <option value=""><?php _e('جميع الفعاليات', 'harmony-events'); ?></option>
                <?php foreach ($events as $event): ?>
                    <option value="<?php echo $event->ID; ?>" <?php selected($event_id, $event->ID); ?>>
                        <?php echo esc_html($event->post_title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <select name="status">
                <option value=""><?php _e('جميع الحالات', 'harmony-events'); ?></option>
                <option value="pending" <?php selected($status, 'pending'); ?>><?php _e('قيد الانتظار', 'harmony-events'); ?></option>
                <option value="completed" <?php selected($status, 'completed'); ?>><?php _e('مكتمل', 'harmony-events'); ?></option>
                <option value="failed" <?php selected($status, 'failed'); ?>><?php _e('فاشل', 'harmony-events'); ?></option>
                <option value="refunded" <?php selected($status, 'refunded'); ?>><?php _e('مسترد', 'harmony-events'); ?></option>
                <option value="cancelled" <?php selected($status, 'cancelled'); ?>><?php _e('ملغي', 'harmony-events'); ?></option>
            </select>
            
            <select name="gender">
                <option value=""><?php _e('جميع الأجناس', 'harmony-events'); ?></option>
                <option value="male" <?php selected($gender, 'male'); ?>><?php _e('ذكر', 'harmony-events'); ?></option>
                <option value="female" <?php selected($gender, 'female'); ?>><?php _e('أنثى', 'harmony-events'); ?></option>
            </select>
            
            <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php _e('بحث...', 'harmony-events'); ?>">
            
            <button type="submit" class="button"><?php _e('فلترة', 'harmony-events'); ?></button>
            
            <?php if ($event_id || $status || $gender || $search): ?>
                <a href="<?php echo admin_url('admin.php?page=harmony-events-registrations'); ?>" class="button">
                    <?php _e('إعادة تعيين', 'harmony-events'); ?>
                </a>
            <?php endif; ?>
        </form>
    </div>
    
    <!-- Stats Summary -->
    <?php if ($event_id): 
        $gender_stats = Harmony_Events_Database::get_event_gender_stats($event_id);
    ?>
    <div class="harmony-inline-stats">
        <span>📊 <?php _e('الإجمالي:', 'harmony-events'); ?> <strong><?php echo $total_items; ?></strong></span>
        <span style="color: #2196F3;">👨 <?php _e('ذكور:', 'harmony-events'); ?> <strong><?php echo $gender_stats['male']; ?></strong></span>
        <span style="color: #E91E63;">👩 <?php _e('إناث:', 'harmony-events'); ?> <strong><?php echo $gender_stats['female']; ?></strong></span>
    </div>
    <?php endif; ?>
    
    <!-- Registrations Table -->
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th style="width: 30px;"><input type="checkbox" id="select-all"></th>
                <th><?php _e('الاسم', 'harmony-events'); ?></th>
                <th><?php _e('الفعالية', 'harmony-events'); ?></th>
                <th><?php _e('البريد / الهاتف', 'harmony-events'); ?></th>
                <th><?php _e('الجنس', 'harmony-events'); ?></th>
                <th><?php _e('المبلغ', 'harmony-events'); ?></th>
                <th><?php _e('الحالة', 'harmony-events'); ?></th>
                <th><?php _e('التاريخ', 'harmony-events'); ?></th>
                <th><?php _e('إجراءات', 'harmony-events'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($registrations)): ?>
                <tr>
                    <td colspan="9" class="empty-state"><?php _e('لا توجد تسجيلات', 'harmony-events'); ?></td>
                </tr>
            <?php else: ?>
                <?php foreach ($registrations as $reg): ?>
                    <tr data-id="<?php echo $reg->id; ?>">
                        <td><input type="checkbox" name="registration_ids[]" value="<?php echo $reg->id; ?>"></td>
                        <td>
                            <strong><?php echo esc_html($reg->full_name); ?></strong>
                            <?php if (!$reg->is_from_interested): ?>
                                <span class="new-badge" title="<?php _e('غير مسجل في Interested', 'harmony-events'); ?>">🆕</span>
                            <?php endif; ?>
                            <?php if ($reg->checked_in_at): ?>
                                <span class="checkin-badge" title="<?php _e('تم الحضور', 'harmony-events'); ?>">✅</span>
                            <?php endif; ?>
                            <br>
                            <small style="color: #666;">
                                <?php _e('معاملة:', 'harmony-events'); ?> <?php echo esc_html($reg->transaction_id ?: '—'); ?>
                            </small>
                        </td>
                        <td>
                            <a href="<?php echo get_edit_post_link($reg->event_id); ?>">
                                <?php echo esc_html($reg->event_title); ?>
                            </a>
                        </td>
                        <td>
                            <a href="mailto:<?php echo esc_attr($reg->email); ?>"><?php echo esc_html($reg->email); ?></a><br>
                            <a href="tel:<?php echo esc_attr($reg->phone); ?>"><?php echo esc_html($reg->phone); ?></a>
                        </td>
                        <td>
                            <?php if ($reg->gender === 'male'): ?>
                                <span style="color: #2196F3;">👨 <?php _e('ذكر', 'harmony-events'); ?></span>
                            <?php else: ?>
                                <span style="color: #E91E63;">👩 <?php _e('أنثى', 'harmony-events'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo number_format($reg->total_amount, 2); ?> ₪</strong>
                            <?php if ($reg->discount_amount > 0): ?>
                                <br><small style="color: #28a745;">-<?php echo number_format($reg->discount_amount, 2); ?> ₪</small>
                            <?php endif; ?>
                            <?php if ($reg->quantity > 1): ?>
                                <br><small>(<?php echo $reg->quantity; ?> <?php _e('تذاكر', 'harmony-events'); ?>)</small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo harmony_events_get_status_badge($reg->payment_status); ?></td>
                        <td>
                            <?php echo harmony_events_time_ago($reg->created_at); ?>
                            <br><small><?php echo date('d/m/Y H:i', strtotime($reg->created_at)); ?></small>
                        </td>
                        <td>
                            <div class="row-actions-dropdown">
                                <button type="button" class="button button-small actions-toggle">⋮</button>
                                <ul class="actions-menu">
                                    <li>
                                        <a href="#" class="view-details" data-id="<?php echo $reg->id; ?>">
                                            👁️ <?php _e('التفاصيل', 'harmony-events'); ?>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="#" class="send-email" data-email="<?php echo esc_attr($reg->email); ?>" data-name="<?php echo esc_attr($reg->full_name); ?>">
                                            📧 <?php _e('إرسال إيميل', 'harmony-events'); ?>
                                        </a>
                                    </li>
                                    <?php if ($reg->payment_status === 'completed' && !$reg->checked_in_at): ?>
                                        <li>
                                            <a href="#" class="check-in" data-id="<?php echo $reg->id; ?>">
                                                ✅ <?php _e('تسجيل حضور', 'harmony-events'); ?>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    <?php if ($reg->payment_status === 'completed'): ?>
                                        <li>
                                            <a href="#" class="cancel-registration" data-id="<?php echo $reg->id; ?>">
                                                ❌ <?php _e('إلغاء', 'harmony-events'); ?>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="#" class="refund-registration" data-id="<?php echo $reg->id; ?>">
                                                💸 <?php _e('إلغاء + استرداد', 'harmony-events'); ?>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <div class="tablenav bottom">
            <div class="tablenav-pages">
                <span class="displaying-num"><?php echo $total_items; ?> <?php _e('عنصر', 'harmony-events'); ?></span>
                <span class="pagination-links">
                    <?php
                    $base_url = admin_url('admin.php?page=harmony-events-registrations');
                    if ($event_id) $base_url = add_query_arg('event_id', $event_id, $base_url);
                    if ($status) $base_url = add_query_arg('status', $status, $base_url);
                    if ($gender) $base_url = add_query_arg('gender', $gender, $base_url);
                    if ($search) $base_url = add_query_arg('s', $search, $base_url);
                    
                    echo paginate_links(array(
                        'base' => $base_url . '%_%',
                        'format' => '&paged=%#%',
                        'current' => $paged,
                        'total' => $total_pages,
                        'prev_text' => '&laquo;',
                        'next_text' => '&raquo;',
                    ));
                    ?>
                </span>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Email Modal -->
<div id="email-modal" class="harmony-modal" style="display: none;">
    <div class="modal-content">
        <span class="modal-close">&times;</span>
        <h2><?php _e('إرسال إيميل', 'harmony-events'); ?></h2>
        <form id="email-form">
            <p>
                <label><?php _e('إلى:', 'harmony-events'); ?></label>
                <input type="email" name="to" id="email-to" readonly>
            </p>
            <p>
                <label><?php _e('الموضوع:', 'harmony-events'); ?></label>
                <input type="text" name="subject" id="email-subject" required>
            </p>
            <p>
                <label><?php _e('الرسالة:', 'harmony-events'); ?></label>
                <textarea name="message" id="email-message" rows="8" required></textarea>
            </p>
            <p>
                <button type="submit" class="button button-primary"><?php _e('إرسال', 'harmony-events'); ?></button>
            </p>
        </form>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Toggle actions dropdown
    $(document).on('click', '.actions-toggle', function(e) {
        e.stopPropagation();
        $(this).siblings('.actions-menu').toggle();
    });
    
    $(document).on('click', function() {
        $('.actions-menu').hide();
    });
    
    // Select all
    $('#select-all').on('change', function() {
        $('input[name="registration_ids[]"]').prop('checked', this.checked);
    });
    
    // Send email
    $(document).on('click', '.send-email', function(e) {
        e.preventDefault();
        var email = $(this).data('email');
        var name = $(this).data('name');
        $('#email-to').val(email);
        $('#email-subject').val('مرحباً ' + name);
        $('#email-modal').show();
    });
    
    $('.modal-close').on('click', function() {
        $(this).closest('.harmony-modal').hide();
    });
    
    $('#email-form').on('submit', function(e) {
        e.preventDefault();
        var $btn = $(this).find('button[type="submit"]');
        $btn.prop('disabled', true).text('<?php _e('جاري الإرسال...', 'harmony-events'); ?>');
        
        $.post(ajaxurl, {
            action: 'harmony_events_admin_send_email',
            nonce: harmonyEventsAdmin.nonce,
            to: $('#email-to').val(),
            subject: $('#email-subject').val(),
            message: $('#email-message').val()
        }, function(response) {
            if (response.success) {
                alert('<?php _e('تم إرسال الإيميل بنجاح', 'harmony-events'); ?>');
                $('#email-modal').hide();
            } else {
                alert(response.data.message);
            }
            $btn.prop('disabled', false).text('<?php _e('إرسال', 'harmony-events'); ?>');
        });
    });
    
    // Check in
    $(document).on('click', '.check-in', function(e) {
        e.preventDefault();
        if (!confirm('<?php _e('تأكيد تسجيل الحضور؟', 'harmony-events'); ?>')) return;
        
        var id = $(this).data('id');
        $.post(ajaxurl, {
            action: 'harmony_events_admin_check_in',
            nonce: harmonyEventsAdmin.nonce,
            registration_id: id
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.data.message);
            }
        });
    });
    
    // Cancel
    $(document).on('click', '.cancel-registration', function(e) {
        e.preventDefault();
        if (!confirm('<?php _e('هل أنت متأكد من الإلغاء؟', 'harmony-events'); ?>')) return;
        
        var id = $(this).data('id');
        $.post(ajaxurl, {
            action: 'harmony_events_admin_cancel_registration',
            nonce: harmonyEventsAdmin.nonce,
            registration_id: id
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.data.message);
            }
        });
    });
    
    // Refund
    $(document).on('click', '.refund-registration', function(e) {
        e.preventDefault();
        if (!confirm('<?php _e('هل أنت متأكد من الإلغاء والاسترداد؟ سيتم إرجاع المبلغ للعميل.', 'harmony-events'); ?>')) return;
        
        var id = $(this).data('id');
        $.post(ajaxurl, {
            action: 'harmony_events_admin_refund_registration',
            nonce: harmonyEventsAdmin.nonce,
            registration_id: id
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.data.message);
            }
        });
    });
});
</script>
