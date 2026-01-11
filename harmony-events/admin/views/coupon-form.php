<?php
/**
 * Admin Coupon Form View
 */

if (!defined('ABSPATH')) {
    exit;
}

$is_edit = !empty($coupon);
$page_title = $is_edit ? __('تعديل كوبون', 'harmony-events') : __('إضافة كوبون جديد', 'harmony-events');
?>

<div class="wrap harmony-admin-wrap">
    <h1 class="wp-heading-inline">🎁 <?php echo $page_title; ?></h1>
    <a href="<?php echo admin_url('admin.php?page=harmony-events-coupons'); ?>" class="page-title-action">
        <?php _e('العودة للقائمة', 'harmony-events'); ?>
    </a>
    <hr class="wp-header-end">
    
    <?php settings_errors('harmony_coupons'); ?>
    
    <form method="post" class="harmony-form" style="max-width: 800px;">
        <?php wp_nonce_field('harmony_coupon_nonce'); ?>
        <input type="hidden" name="harmony_coupon_action" value="<?php echo $is_edit ? 'update' : 'create'; ?>">
        <?php if ($is_edit): ?>
            <input type="hidden" name="coupon_id" value="<?php echo $coupon->id; ?>">
        <?php endif; ?>
        
        <div class="harmony-card">
            <div class="card-header">
                <h3><?php _e('معلومات الكوبون', 'harmony-events'); ?></h3>
            </div>
            <div class="card-body">
                <table class="form-table">
                    <tr>
                        <th><label for="code"><?php _e('كود الكوبون', 'harmony-events'); ?> *</label></th>
                        <td>
                            <input type="text" id="code" name="code" value="<?php echo $is_edit ? esc_attr($coupon->code) : ''; ?>" 
                                   class="regular-text" required style="text-transform: uppercase; font-family: monospace; font-size: 16px;">
                            <button type="button" class="button" id="generate-code"><?php _e('توليد كود', 'harmony-events'); ?></button>
                            <p class="description"><?php _e('الكود الذي سيدخله المستخدم', 'harmony-events'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="description"><?php _e('الوصف', 'harmony-events'); ?></label></th>
                        <td>
                            <input type="text" id="description" name="description" value="<?php echo $is_edit ? esc_attr($coupon->description) : ''; ?>" class="large-text">
                            <p class="description"><?php _e('وصف داخلي للكوبون (لا يظهر للمستخدم)', 'harmony-events'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        
        <div class="harmony-card">
            <div class="card-header">
                <h3><?php _e('نوع وقيمة الخصم', 'harmony-events'); ?></h3>
            </div>
            <div class="card-body">
                <table class="form-table">
                    <tr>
                        <th><label><?php _e('نوع الخصم', 'harmony-events'); ?> *</label></th>
                        <td>
                            <label>
                                <input type="radio" name="discount_type" value="percentage" <?php checked($is_edit && $coupon->discount_type === 'percentage' || !$is_edit); ?>>
                                <?php _e('نسبة مئوية (%)', 'harmony-events'); ?>
                            </label>
                            &nbsp;&nbsp;&nbsp;
                            <label>
                                <input type="radio" name="discount_type" value="fixed" <?php checked($is_edit && $coupon->discount_type === 'fixed'); ?>>
                                <?php _e('مبلغ ثابت (₪)', 'harmony-events'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="discount_value"><?php _e('قيمة الخصم', 'harmony-events'); ?> *</label></th>
                        <td>
                            <input type="number" id="discount_value" name="discount_value" 
                                   value="<?php echo $is_edit ? esc_attr($coupon->discount_value) : ''; ?>" 
                                   min="0" step="0.01" required class="small-text">
                            <span id="discount-unit">%</span>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="max_discount"><?php _e('الحد الأقصى للخصم', 'harmony-events'); ?></label></th>
                        <td>
                            <input type="number" id="max_discount" name="max_discount" 
                                   value="<?php echo $is_edit ? esc_attr($coupon->max_discount) : ''; ?>" 
                                   min="0" step="0.01" class="small-text"> ₪
                            <p class="description"><?php _e('للخصم النسبي - الحد الأقصى للخصم بالشيكل (اتركه فارغاً للا محدود)', 'harmony-events'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="min_amount"><?php _e('الحد الأدنى للطلب', 'harmony-events'); ?></label></th>
                        <td>
                            <input type="number" id="min_amount" name="min_amount" 
                                   value="<?php echo $is_edit ? esc_attr($coupon->min_amount) : ''; ?>" 
                                   min="0" step="0.01" class="small-text"> ₪
                            <p class="description"><?php _e('الحد الأدنى لمبلغ الطلب لاستخدام الكوبون (اتركه فارغاً للا محدود)', 'harmony-events'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        
        <div class="harmony-card">
            <div class="card-header">
                <h3><?php _e('القيود', 'harmony-events'); ?></h3>
            </div>
            <div class="card-body">
                <table class="form-table">
                    <tr>
                        <th><label for="event_id"><?php _e('الفعالية', 'harmony-events'); ?></label></th>
                        <td>
                            <select id="event_id" name="event_id">
                                <option value=""><?php _e('كل الفعاليات', 'harmony-events'); ?></option>
                                <?php foreach ($events as $event): ?>
                                    <option value="<?php echo $event->ID; ?>" <?php selected($is_edit && $coupon->event_id == $event->ID); ?>>
                                        <?php echo esc_html($event->post_title); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description"><?php _e('اختر فعالية محددة أو اتركه لكل الفعاليات', 'harmony-events'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="usage_limit"><?php _e('عدد مرات الاستخدام', 'harmony-events'); ?></label></th>
                        <td>
                            <input type="number" id="usage_limit" name="usage_limit" 
                                   value="<?php echo $is_edit ? esc_attr($coupon->usage_limit) : ''; ?>" 
                                   min="0" class="small-text">
                            <p class="description"><?php _e('اتركه فارغاً لاستخدام غير محدود', 'harmony-events'); ?></p>
                            <?php if ($is_edit): ?>
                                <p><strong><?php _e('تم الاستخدام:', 'harmony-events'); ?></strong> <?php echo $coupon->usage_count; ?> <?php _e('مرة', 'harmony-events'); ?></p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="start_date"><?php _e('تاريخ البداية', 'harmony-events'); ?></label></th>
                        <td>
                            <input type="datetime-local" id="start_date" name="start_date" 
                                   value="<?php echo $is_edit && $coupon->start_date ? date('Y-m-d\TH:i', strtotime($coupon->start_date)) : ''; ?>">
                        </td>
                    </tr>
                    <tr>
                        <th><label for="end_date"><?php _e('تاريخ الانتهاء', 'harmony-events'); ?></label></th>
                        <td>
                            <input type="datetime-local" id="end_date" name="end_date" 
                                   value="<?php echo $is_edit && $coupon->end_date ? date('Y-m-d\TH:i', strtotime($coupon->end_date)) : ''; ?>">
                        </td>
                    </tr>
                    <tr>
                        <th><label for="status"><?php _e('الحالة', 'harmony-events'); ?></label></th>
                        <td>
                            <select id="status" name="status">
                                <option value="active" <?php selected(!$is_edit || $coupon->status === 'active'); ?>><?php _e('مفعّل', 'harmony-events'); ?></option>
                                <option value="inactive" <?php selected($is_edit && $coupon->status === 'inactive'); ?>><?php _e('معطّل', 'harmony-events'); ?></option>
                            </select>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        
        <p class="submit">
            <button type="submit" class="button button-primary button-large">
                <?php echo $is_edit ? __('تحديث الكوبون', 'harmony-events') : __('إنشاء الكوبون', 'harmony-events'); ?>
            </button>
            
            <?php if ($is_edit): ?>
                <button type="submit" name="harmony_coupon_action" value="delete" class="button button-link-delete" 
                        onclick="return confirm('<?php _e('هل أنت متأكد من حذف هذا الكوبون؟', 'harmony-events'); ?>')">
                    <?php _e('حذف الكوبون', 'harmony-events'); ?>
                </button>
            <?php endif; ?>
        </p>
    </form>
</div>

<script>
jQuery(document).ready(function($) {
    // Update discount unit
    $('input[name="discount_type"]').on('change', function() {
        $('#discount-unit').text(this.value === 'percentage' ? '%' : '₪');
    });
    
    // Generate random code
    $('#generate-code').on('click', function() {
        var chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        var code = '';
        for (var i = 0; i < 8; i++) {
            code += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        $('#code').val(code);
    });
});
</script>
