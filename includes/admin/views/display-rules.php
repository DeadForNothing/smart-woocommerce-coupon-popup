<?php
/**
 * Admin View: Display Rules, Smart Frequency Scheduling & Shortcode Generator
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dp             = $settings['display'];
$gen            = $settings['general'];
$sc             = $dp['shortcode'];
$wc             = $dp['wc_pages'];
$auto_enabled   = ! empty( $gen['auto_popup_enabled'] );
$cooldown_hours = isset( $dp['cooldown_hours'] ) ? max( 1, (int) $dp['cooldown_hours'] ) : 24;
$tracker_stats  = SCP_Visitor_Tracker::get_tracking_summary();
$last_reset_ts  = (int) get_option( 'scp_display_reset_at', 0 );
?>
<div class="scp-panel-section">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-form-card">
		<input type="hidden" name="action" value="scp_save_settings" />
		<input type="hidden" name="scp_section" value="display" />
		<?php wp_nonce_field( 'scp_save_settings_nonce' ); ?>

		<div class="scp-card__head">
			<h2>زمان‌بندی هوشمند نمایش پاپ‌آپ، قوانین نمایش و کد کوتاه</h2>
			<p>کنترل دقیق فاصله زمانی نمایش مجدد برای هر بازدیدکننده (مهمان و کاربر واردشده) بر اساس ساعت واقعی.</p>
		</div>

		<div class="scp-shortcode-banner">
			<div>
				<strong>کد کوتاه برای استفاده در گوتنبرگ، المنتور و برگه‌ها:</strong>
				<p>با قرار دادن این کد کوتاه در هر برگه یا ابزارک، دکمه باز کردن پاپ‌آپ بدون تداخل با نمایش خودکار نمایش داده می‌شود.</p>
			</div>
			<div class="scp-inline-copy">
				<code id="scp-generated-shortcode" dir="ltr">[smart_coupon_popup]</code>
				<button type="button" class="scp-btn scp-btn--secondary" data-scp-copy-text="[smart_coupon_popup]">کپی کد کوتاه</button>
			</div>
		</div>

		<h3>۱. زمان‌بندی هوشمند و تناوب نمایش</h3>
		<div class="scp-fields-stack">
			<div class="scp-toggle-row">
				<div>
					<strong>نمایش خودکار پاپ‌آپ هنگام ورود به سایت</strong>
					<span>در صورت فعال بودن، پاپ‌آپ روی اولین برگه مجاز به بازدیدکننده (مهمان یا عضو) نمایش داده شده و تا پایان زمان انتظار دوباره باز نمی‌شود.</span>
					<div class="scp-checkbox-grid">
						<label class="scp-inline-check">
							<input type="radio" name="scp[auto_popup_enabled]" value="1" <?php checked( $auto_enabled, true ); ?> />
							فعال
						</label>
						<label class="scp-inline-check">
							<input type="radio" name="scp[auto_popup_enabled]" value="0" <?php checked( $auto_enabled, false ); ?> />
							غیرفعال
						</label>
					</div>
				</div>
			</div>
		</div>

		<div class="scp-form-grid">
			<div class="scp-field-group">
				<label for="scp-freq">الگوی تناوب نمایش خودکار</label>
				<select id="scp-freq" name="scp[frequency]">
					<option value="cooldown_hours" <?php selected( $dp['frequency'], 'cooldown_hours' ); ?>>زمان انتظار ساعتی هوشمند (توصیه‌شده)</option>
					<option value="once_per_session" <?php selected( $dp['frequency'], 'once_per_session' ); ?>>یک بار در هر نشست مرورگر (Session)</option>
					<option value="once_per_browser" <?php selected( $dp['frequency'], 'once_per_browser' ); ?>>فقط یک بار برای هر مرورگر</option>
					<option value="days" <?php selected( $dp['frequency'], 'days' ); ?>>نمایش مجدد پس از چند روز مشخص</option>
					<option value="always" <?php selected( $dp['frequency'], 'always' ); ?>>در هر بارگذاری صفحه</option>
				</select>
			</div>

			<div class="scp-field-group">
				<label for="scp-cooldown-hours">مدت زمان انتظار نمایش مجدد (به ساعت، از لحظه دیده شدن پاپ‌آپ)</label>
				<input id="scp-cooldown-hours" type="number" min="1" max="8760" name="scp[cooldown_hours]" value="<?php echo esc_attr( $cooldown_hours ); ?>" />
				<small class="scp-muted-text">مقادیر رایج: ۶، ۱۲، ۲۴، ۴۸، ۷۲ یا ۱۶۸ ساعت (هر عدد صحیح مثبت دلخواه).</small>
			</div>

			<div class="scp-field-group">
				<label for="scp-delay">تاخیر نمایش پس از ورود به صفحه (ثانیه)</label>
				<input id="scp-delay" type="number" min="0" max="120" name="scp[delay_seconds]" value="<?php echo esc_attr( (int) $dp['delay_seconds'] ); ?>" />
			</div>

			<div class="scp-field-group">
				<label for="scp-redisplay">تعداد روز تا نمایش مجدد (برای الگوی روزانه)</label>
				<input id="scp-redisplay" type="number" min="1" max="365" name="scp[redisplay_days]" value="<?php echo esc_attr( (int) $dp['redisplay_days'] ); ?>" />
			</div>

			<div class="scp-field-group">
				<label for="scp-target-mode">هدف‌گذاری برگه‌ها</label>
				<select id="scp-target-mode" name="scp[targeting_mode]">
					<option value="all" <?php selected( $dp['targeting_mode'], 'all' ); ?>>همه صفحات سایت</option>
					<option value="include" <?php selected( $dp['targeting_mode'], 'include' ); ?>>فقط در شناسه‌های مشخص‌شده</option>
					<option value="exclude" <?php selected( $dp['targeting_mode'], 'exclude' ); ?>>همه صفحات به جز شناسه‌های مشخص‌شده</option>
				</select>
			</div>

			<div class="scp-field-group">
				<label for="scp-target-ids">شناسه برگه‌ها یا نوشته‌ها (با کاما جدا کنید)</label>
				<input id="scp-target-ids" type="text" dir="ltr" name="scp[target_page_ids]" value="<?php echo esc_attr( implode( ', ', (array) $dp['target_page_ids'] ) ); ?>" placeholder="2, 15, 48" />
			</div>
		</div>

		<div class="scp-fields-stack">
			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[apply_cooldown_all_pages]" value="1" <?php checked( ! empty( $dp['apply_cooldown_all_pages'] ) ); ?> />
				<div>
					<strong>اعمال زمان انتظار به صورت سراسری در همه صفحات سایت</strong>
					<span>وقتی پاپ‌آپ در هر صفحه‌ای به بازدیدکننده نمایش داده شود، تا پایان ساعت انتظار در صفحات دیگر و هنگام تازه‌سازی نیز دوباره باز نمی‌شود.</span>
				</div>
			</label>

			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[shortcode_respect_cooldown]" value="1" <?php checked( ! empty( $dp['shortcode_respect_cooldown'] ) ); ?> />
				<div>
					<strong>اعمال زمان انتظار روی دکمه‌های دستی کد کوتاه ([smart_coupon_popup])</strong>
					<span>در صورت غیرفعال بودن، کلیک روی دکمه کد کوتاه همیشه پاپ‌آپ را باز می‌کند. در صورت فعال بودن، دکمه دستی نیز از محدودیت ساعتی پیروی می‌کند.</span>
				</div>
			</label>

			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[first_visit_only]" value="1" <?php checked( ! empty( $dp['first_visit_only'] ) ); ?> />
				<div>
					<strong>نمایش فقط در اولین بازدید کاربر</strong>
					<span>در بازدیدهای بعدی مرورگر به صورت خودکار باز نمی‌شود.</span>
				</div>
			</label>

			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[hide_if_claimed]" value="1" <?php checked( ! empty( $dp['hide_if_claimed'] ) ); ?> />
				<div>
					<strong>مخفی‌سازی همیشگی نمایش خودکار برای دریافت‌کنندگان موفق کد</strong>
					<span>صرف‌نظر از اتمام زمان انتظار ساعتی، پس از یک دریافت موفق، پاپ‌آپ خودکار دیگر نمایش داده نمی‌شود.</span>
				</div>
			</label>

			<div class="scp-checkbox-grid">
				<label class="scp-inline-check"><input type="checkbox" name="scp[enable_desktop]" value="1" <?php checked( ! empty( $dp['enable_desktop'] ) ); ?> /> نمایش در دسکتاپ</label>
				<label class="scp-inline-check"><input type="checkbox" name="scp[enable_mobile]" value="1" <?php checked( ! empty( $dp['enable_mobile'] ) ); ?> /> نمایش در موبایل</label>
			</div>

			<h4>صفحات ووکامرس</h4>
			<div class="scp-checkbox-grid">
				<label class="scp-inline-check"><input type="checkbox" name="scp[wc_pages][shop]" value="1" <?php checked( ! empty( $wc['shop'] ) ); ?> /> صفحه فروشگاه</label>
				<label class="scp-inline-check"><input type="checkbox" name="scp[wc_pages][product]" value="1" <?php checked( ! empty( $wc['product'] ) ); ?> /> صفحه محصول</label>
				<label class="scp-inline-check"><input type="checkbox" name="scp[wc_pages][cart]" value="1" <?php checked( ! empty( $wc['cart'] ) ); ?> /> سبد خرید</label>
				<label class="scp-inline-check"><input type="checkbox" name="scp[wc_pages][checkout]" value="1" <?php checked( ! empty( $wc['checkout'] ) ); ?> /> تسویه‌حساب</label>
				<label class="scp-inline-check"><input type="checkbox" name="scp[wc_pages][account]" value="1" <?php checked( ! empty( $wc['account'] ) ); ?> /> حساب کاربری</label>
			</div>
		</div>

		<hr class="scp-divider" />
		<h3>۲. تنظیمات دکمه کد کوتاه</h3>
		<div class="scp-form-grid">
			<div class="scp-field-group">
				<label for="scp-sc-text">متن دکمه</label>
				<input id="scp-sc-text" type="text" name="scp[shortcode][button_text]" value="<?php echo esc_attr( $sc['button_text'] ); ?>" />
			</div>
			<div class="scp-field-group">
				<label for="scp-sc-style">سبک دکمه</label>
				<select id="scp-sc-style" name="scp[shortcode][button_style]">
					<option value="solid" <?php selected( $sc['button_style'], 'solid' ); ?>>توپر (Solid)</option>
					<option value="outline" <?php selected( $sc['button_style'], 'outline' ); ?>>حاشیه‌دار (Outline)</option>
					<option value="soft" <?php selected( $sc['button_style'], 'soft' ); ?>>ملایم (Soft)</option>
				</select>
			</div>
			<div class="scp-field-group">
				<label for="scp-sc-size">اندازه دکمه</label>
				<select id="scp-sc-size" name="scp[shortcode][button_size]">
					<option value="sm" <?php selected( $sc['button_size'], 'sm' ); ?>>کوچک</option>
					<option value="md" <?php selected( $sc['button_size'], 'md' ); ?>>متوسط</option>
					<option value="lg" <?php selected( $sc['button_size'], 'lg' ); ?>>بزرگ</option>
				</select>
			</div>
			<div class="scp-field-group">
				<label for="scp-sc-align">ترازبندی</label>
				<select id="scp-sc-align" name="scp[shortcode][alignment]">
					<option value="right" <?php selected( $sc['alignment'], 'right' ); ?>>راست</option>
					<option value="center" <?php selected( $sc['alignment'], 'center' ); ?>>وسط</option>
					<option value="left" <?php selected( $sc['alignment'], 'left' ); ?>>چپ</option>
				</select>
			</div>
			<div class="scp-field-group">
				<label for="scp-sc-icon">آیکون دکمه</label>
				<select id="scp-sc-icon" name="scp[shortcode][icon]">
					<option value="gift" <?php selected( $sc['icon'], 'gift' ); ?>>جعبه هدیه</option>
					<option value="ticket" <?php selected( $sc['icon'], 'ticket' ); ?>>کوپن تخفیف</option>
					<option value="wheel" <?php selected( $sc['icon'], 'wheel' ); ?>>گردونه</option>
					<option value="percent" <?php selected( $sc['icon'], 'percent' ); ?>>درصد</option>
					<option value="none" <?php selected( $sc['icon'], 'none' ); ?>>بدون آیکون</option>
				</select>
			</div>
			<div class="scp-field-group">
				<label for="scp-sc-class">کلاس CSS دلخواه</label>
				<input id="scp-sc-class" type="text" dir="ltr" name="scp[shortcode][custom_class]" value="<?php echo esc_attr( $sc['custom_class'] ); ?>" placeholder="my-promo-btn" />
			</div>
			<div class="scp-field-group">
				<label for="scp-sc-bg">رنگ پس‌زمینه / کادر دکمه</label>
				<input id="scp-sc-bg" type="color" name="scp[shortcode][bg_color]" value="<?php echo esc_attr( $sc['bg_color'] ); ?>" />
			</div>
			<div class="scp-field-group">
				<label for="scp-sc-fg">رنگ متن دکمه</label>
				<input id="scp-sc-fg" type="color" name="scp[shortcode][text_color]" value="<?php echo esc_attr( $sc['text_color'] ); ?>" />
			</div>
		</div>

		<div class="scp-form-footer">
			<button type="submit" class="scp-btn scp-btn--primary">ذخیره قوانین نمایش و زمان‌بندی</button>
		</div>
	</form>

	<div class="scp-card">
		<div class="scp-card__head">
			<div>
				<h3>وضعیت ردیابی زمان انتظار بازدیدکنندگان</h3>
				<p>ردیابی بر پایه شناسه تصادفی امن و همگام‌سازی حساب کاربری (بدون آسیب به سوابق کوپن مشتریان).</p>
			</div>
		</div>

		<dl class="scp-summary-list">
			<div>
				<dt>تعداد کل بازدیدکنندگان ردیابی‌شده</dt>
				<dd><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( number_format_i18n( $tracker_stats['total_visitors'] ) ) ); ?></dd>
			</div>
			<div>
				<dt>بازدیدکنندگان در دوره انتظار فعلی (<?php echo esc_html( SCP_Claim_Manager::to_persian_digits( (string) $cooldown_hours ) ); ?> ساعته)</dt>
				<dd><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( number_format_i18n( $tracker_stats['in_cooldown'] ) ) ); ?></dd>
			</div>
			<div>
				<dt>مجموع دفعات باز شدن پاپ‌آپ ثبت‌شده</dt>
				<dd><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( number_format_i18n( $tracker_stats['total_displays'] ) ) ); ?></dd>
			</div>
			<div>
				<dt>آخرین بازنشانی دستی سوابق نمایش</dt>
				<dd><?php echo $last_reset_ts > 0 ? esc_html( SCP_Claim_Manager::format_persian_expiry( $last_reset_ts ) ) : 'تاکنون بازنشانی نشده است'; ?></dd>
			</div>
		</dl>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-form-footer" data-scp-confirm-visitors-reset="1">
			<input type="hidden" name="action" value="scp_reset_visitors" />
			<?php wp_nonce_field( 'scp_reset_visitors_nonce' ); ?>
			<button type="submit" class="scp-btn scp-btn--secondary">بازنشانی سوابق نمایش بازدیدکنندگان (نمایش مجدد برای همه)</button>
		</form>
	</div>
</div>
