<?php
/**
 * 设置页模板。
 *
 * 可用变量：`$data`（见 SettingsPage::render()）。
 *
 * 模板内的两条硬规则：
 * - 所有输出必须转义（esc_html / esc_attr / esc_url / wp_kses_post）；
 * - 所有开关一律用同一个渲染函数，保证 name 与设置键严格一致，杜绝拼写漂移。
 *
 * @package AT8SA
 */

defined( 'ABSPATH' ) || exit;

if ( ! isset( $data ) || ! is_array( $data ) ) {
	return;
}

$at8sa_settings     = $data['settings'];
$at8sa_backend_name = $data['backend_name'];
$at8sa_stats        = $data['backend_stats'];
$at8sa_dropin       = $data['advanced_cache'];
$at8sa_browser      = $data['browser_cache'];
$at8sa_logger       = $data['logger'];

/**
 * 渲染一行开关。
 *
 * 注意 hidden 字段：checkbox 未勾选时浏览器**不会提交该键**，
 * 而 Settings::sanitize() 对"缺键"的处理是"保留原值"（为了让 REST / 导入这类
 * 局部更新不会误关功能）。所以这里必须补一个 value="0" 的 hidden——
 * 未勾选时提交 0，勾选时后面的 checkbox 覆盖它。少了这一行，用户根本关不掉任何开关。
 *
 * @param string $key   设置键。
 * @param string $label 标题。
 * @param string $hint  说明。
 * @return void
 */
$at8sa_toggle = function ( $key, $label, $hint = '' ) use ( $at8sa_settings ) {
	$checked = ! empty( $at8sa_settings[ $key ] );
	?>
	<div class="at8sa-row">
		<label class="at8sa-toggle">
			<input type="hidden" name="at8sa_settings[<?php echo esc_attr( $key ); ?>]" value="0" />
			<input type="checkbox"
				name="at8sa_settings[<?php echo esc_attr( $key ); ?>]"
				value="1"
				<?php checked( true, $checked ); ?> />
			<span class="at8sa-toggle-text">
				<?php echo esc_html( $label ); ?>
				<?php if ( '' !== $hint ) : ?>
					<span class="at8sa-toggle-hint"><?php echo esc_html( $hint ); ?></span>
				<?php endif; ?>
			</span>
		</label>
	</div>
	<?php
};

/**
 * 渲染数字输入。
 *
 * @param string $key   设置键。
 * @param string $label 标签。
 * @param int    $min   最小值。
 * @param int    $max   最大值。
 * @param int    $step  步长。
 * @return void
 */
$at8sa_number = function ( $key, $label, $min, $max, $step = 1 ) use ( $at8sa_settings ) {
	?>
	<label class="at8sa-field">
		<span><?php echo esc_html( $label ); ?></span>
		<input type="number"
			name="at8sa_settings[<?php echo esc_attr( $key ); ?>]"
			value="<?php echo esc_attr( (string) (int) $at8sa_settings[ $key ] ); ?>"
			min="<?php echo esc_attr( (string) $min ); ?>"
			max="<?php echo esc_attr( (string) $max ); ?>"
			step="<?php echo esc_attr( (string) $step ); ?>" />
	</label>
	<?php
};

/**
 * 渲染多行文本。
 *
 * @param string $key   设置键。
 * @param string $label 标签。
 * @param string $hint  说明。
 * @return void
 */
$at8sa_textarea = function ( $key, $label, $hint = '' ) use ( $at8sa_settings ) {
	?>
	<div class="at8sa-row">
		<label class="at8sa-field at8sa-field--wide">
			<span><?php echo esc_html( $label ); ?></span>
			<textarea name="at8sa_settings[<?php echo esc_attr( $key ); ?>]" rows="4" spellcheck="false"><?php echo esc_textarea( (string) $at8sa_settings[ $key ] ); ?></textarea>
		</label>
		<?php if ( '' !== $hint ) : ?>
			<p class="at8sa-sub"><?php echo esc_html( $hint ); ?></p>
		<?php endif; ?>
	</div>
	<?php
};

/**
 * 渲染下拉。
 *
 * @param string $key     设置键。
 * @param string $label   标签。
 * @param array  $choices 选项 value => label。
 * @return void
 */
$at8sa_select = function ( $key, $label, array $choices, $description = '' ) use ( $at8sa_settings ) {
	$current = (string) $at8sa_settings[ $key ];
	?>
	<label class="at8sa-field">
		<span><?php echo esc_html( $label ); ?></span>
		<select name="at8sa_settings[<?php echo esc_attr( $key ); ?>]">
			<?php foreach ( $choices as $value => $text ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $value, $current ); ?>>
					<?php echo esc_html( $text ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php if ( '' !== (string) $description ) : ?>
			<small class="at8sa-field-note"><?php echo esc_html( $description ); ?></small>
		<?php endif; ?>
	</label>
	<?php
};

/**
 * 渲染诊断分组。
 *
 * @param array $group 分组数据。
 * @return void
 */
$at8sa_diag_group = function ( array $group ) {
	$pill_labels = array(
		'good'   => __( 'OK', 'at8-site-accelerator' ),
		'warn'   => __( 'Note', 'at8-site-accelerator' ),
		'info'   => __( 'Info', 'at8-site-accelerator' ),
		'danger' => __( 'Risk', 'at8-site-accelerator' ),
	);
	?>
	<div class="at8sa-diag-group">
		<h3><?php echo esc_html( $group['label'] ); ?></h3>
		<table class="at8sa-diag-table">
			<tbody>
			<?php foreach ( $group['items'] as $item ) : ?>
				<tr>
					<th scope="row">
						<?php echo esc_html( $item['label'] ); ?>
						<?php if ( ! empty( $item['status'] ) && isset( $pill_labels[ $item['status'] ] ) ) : ?>
							<span class="at8sa-pill at8sa-pill--<?php echo esc_attr( $item['status'] ); ?>">
								<?php echo esc_html( $pill_labels[ $item['status'] ] ); ?>
							</span>
						<?php endif; ?>
					</th>
					<td class="at8sa-diag-value">
						<?php echo esc_html( (string) $item['value'] ); ?>
						<?php if ( ! empty( $item['note'] ) ) : ?>
							<div class="at8sa-sub"><?php echo esc_html( $item['note'] ); ?></div>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
};

$at8sa_cache_on = ! empty( $at8sa_settings['page_cache'] );
?>
<div class="wrap at8sa-wrap">
	<h1>
		<?php esc_html_e( 'AT8 Site Accelerator', 'at8-site-accelerator' ); ?>
		<span class="at8sa-version">v<?php echo esc_html( AT8SA_VERSION ); ?></span>
	</h1>
	<p class="at8sa-lead">
		<?php esc_html_e( 'Full page cache + precise invalidation + browser caching + HTML minification + image lazy loading + WebP conversion + database cleanup. All data stays on your own server.', 'at8-site-accelerator' ); ?>
	</p>

	<?php if ( ! empty( $_GET['at8sa_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="at8sa-status at8sa-status--good"><?php esc_html_e( 'Settings reset to defaults and the cache was cleared.', 'at8-site-accelerator' ); ?></div>
	<?php endif; ?>

	<?php if ( ! empty( $data['migrated'] ) ) : ?>
		<div class="at8sa-status at8sa-status--info">
			<?php esc_html_e( 'Legacy 2.x settings were detected and migrated automatically. Your switches and values are unchanged; the old option is kept in the database in case you want to roll back.', 'at8-site-accelerator' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( ! $at8sa_cache_on ) : ?>
		<div class="at8sa-status at8sa-status--warn">
			<?php esc_html_e( 'Page caching is currently off, so every page is rendered by PHP in real time.', 'at8-site-accelerator' ); ?>
		</div>
	<?php elseif ( ! $at8sa_dropin->is_installed() ) : ?>
		<div class="at8sa-status at8sa-status--warn">
			<?php esc_html_e( 'The advanced cache drop-in is not installed, so cache hits still boot WordPress first. Install it from the Tools tab — the hit path gets noticeably faster.', 'at8-site-accelerator' ); ?>
		</div>
	<?php elseif ( ! $at8sa_dropin->is_wp_cache_enabled() ) : ?>
		<div class="at8sa-status at8sa-status--warn">
			<?php esc_html_e( 'The drop-in is in place, but WP_CACHE is not enabled in wp-config.php, so the drop-in will not be loaded. You can enable it with one click on the Tools tab.', 'at8-site-accelerator' ); ?>
		</div>
	<?php else : ?>
		<div class="at8sa-status at8sa-status--good">
			<?php
			printf(
				/* translators: 1: backend name, 2: cached page count */
				esc_html__( 'The advanced cache is active. Backend: %1$s, %2$s pages cached.', 'at8-site-accelerator' ),
				esc_html( $at8sa_backend_name ),
				esc_html( number_format_i18n( (int) $at8sa_stats['count'] ) )
			);
			?>
		</div>
	<?php endif; ?>

	<?php if ( '' !== (string) $data['conflict_notice'] ) : ?>
		<div class="at8sa-status at8sa-status--warn"><?php echo esc_html( $data['conflict_notice'] ); ?></div>
	<?php endif; ?>

	<?php if ( $at8sa_browser->has_risky_combination() ) : ?>
		<div class="at8sa-status at8sa-status--warn">
			<?php esc_html_e( 'Risky combination: "Remove the ?ver= version from static assets" together with "Long-lived static asset caching". After a theme or plugin update, visitors may keep using old CSS/JS. Consider turning one of them off.', 'at8-site-accelerator' ); ?>
		</div>
	<?php endif; ?>

	<nav class="at8sa-tabs" role="tablist">
		<?php foreach ( $data['tabs'] as $at8sa_tab_key => $at8sa_tab_label ) : ?>
			<button type="button"
				class="at8sa-tab"
				role="tab"
				data-tab="<?php echo esc_attr( $at8sa_tab_key ); ?>"
				aria-selected="false"><?php echo esc_html( $at8sa_tab_label ); ?></button>
		<?php endforeach; ?>
	</nav>

	<form method="post" action="options.php">
		<?php settings_fields( \AT8SA\Core\Settings::GROUP ); ?>

		<!-- ============ 概览 ============ -->
		<section class="at8sa-panel" data-panel="overview" role="tabpanel" hidden>
			<div class="at8sa-stats">
				<div class="at8sa-stat">
					<p class="at8sa-stat-label"><?php esc_html_e( 'Cache backend', 'at8-site-accelerator' ); ?></p>
					<p class="at8sa-stat-value"><?php echo esc_html( $at8sa_backend_name ); ?></p>
				</div>
				<div class="at8sa-stat">
					<p class="at8sa-stat-label"><?php esc_html_e( 'Cached pages', 'at8-site-accelerator' ); ?></p>
					<p class="at8sa-stat-value"><?php echo esc_html( number_format_i18n( (int) $at8sa_stats['count'] ) ); ?></p>
				</div>
				<div class="at8sa-stat">
					<p class="at8sa-stat-label"><?php esc_html_e( 'Cache size', 'at8-site-accelerator' ); ?></p>
					<p class="at8sa-stat-value"><?php echo esc_html( size_format( (int) $at8sa_stats['bytes'], 2 ) ); ?></p>
				</div>
				<div class="at8sa-stat">
					<p class="at8sa-stat-label"><?php esc_html_e( 'Redis', 'at8-site-accelerator' ); ?></p>
					<p class="at8sa-stat-value">
						<?php echo $data['redis_reachable'] ? esc_html__( 'Reachable', 'at8-site-accelerator' ) : esc_html__( 'Unreachable', 'at8-site-accelerator' ); ?>
					</p>
				</div>
			</div>

			<div class="at8sa-card">
				<div class="at8sa-card-head">
					<h2><?php esc_html_e( 'Quick actions', 'at8-site-accelerator' ); ?></h2>
				</div>
				<p class="at8sa-card-note"><?php esc_html_e( 'Clearing the whole site cache also bumps the cache version salt, so even if some old files survive deletion no visitor can be served them.', 'at8-site-accelerator' ); ?></p>
				<div class="at8sa-actions">
					<button type="button" class="button button-primary" id="at8sa-purge-all"><?php esc_html_e( 'Clear the whole site cache', 'at8-site-accelerator' ); ?></button>
					<span class="at8sa-inline-msg" id="at8sa-purge-all-msg"></span>
				</div>
			</div>

			<?php foreach ( $data['diagnostics'] as $at8sa_group ) : ?>
				<?php $at8sa_diag_group( $at8sa_group ); ?>
			<?php endforeach; ?>
		</section>

		<!-- ============ 页面缓存 ============ -->
		<section class="at8sa-panel" data-panel="cache" role="tabpanel" hidden>
			<div class="at8sa-card">
				<h2><?php esc_html_e( '1. Page cache', 'at8-site-accelerator' ); ?></h2>
				<p class="at8sa-card-note"><?php esc_html_e( 'Only GET requests from logged-out visitors are cached. The admin, AJAX, REST, previews, search, 404, cart and checkout are always bypassed. Logged-in users never enter the public cache — the cache key does not distinguish users, so sharing it would show one visitor somebody else\'s page.', 'at8-site-accelerator' ); ?></p>

				<?php $at8sa_toggle( 'page_cache', __( 'Enable page caching for visitors', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'advanced_cache', __( 'Enable the advanced-cache.php advanced cache', 'at8-site-accelerator' ), __( 'Serve cache hits before WordPress even starts, for the largest TTFB gain. Make sure the drop-in is installed and WP_CACHE is enabled under Tools.', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'cache_mobile', __( 'Separate cache for mobile', 'at8-site-accelerator' ), __( 'When enabled, desktop and mobile each get their own copy, so a responsive theme that outputs different markup for mobile cannot serve the wrong variant. Vary: User-Agent is sent alongside.', 'at8-site-accelerator' ) ); ?>

				<div class="at8sa-row">
					<?php $at8sa_number( 'cache_ttl', __( 'Cache lifetime (seconds)', 'at8-site-accelerator' ), 60, 2592000, 60 ); ?>
					<?php
					$at8sa_select(
						'cache_backend',
						__( 'Cache backend', 'at8-site-accelerator' ),
						array(
							'auto'  => __( 'Automatic (Redis preferred, falls back to disk)', 'at8-site-accelerator' ),
							'disk'  => __( 'Force disk', 'at8-site-accelerator' ),
							'redis' => __( 'Force Redis', 'at8-site-accelerator' ),
						)
					);
					?>
				</div>

				<?php $at8sa_textarea( 'exclude_urls', __( 'Excluded URL keywords (one per line; a match means no caching)', 'at8-site-accelerator' ), __( 'wp-admin, wp-login, wp-json, xmlrpc.php, preview, admin-ajax, feed, ?s= and more are already excluded. Only list what you need on top of that.', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_textarea( 'bypass_cookies', __( 'Cookies that bypass the cache (one per line)', 'at8-site-accelerator' ), __( 'A trailing * means prefix matching (wp-postpass_* matches wp-postpass_abc123); without * the cookie name has to match exactly. Built-in entries already include wp-postpass_*, comment_author_*, wp_woocommerce_session_*, woocommerce_cart_hash and woocommerce_items_in_cart. Logged-in users always bypass the public cache; that rule is fixed and is not controlled by this cookie list.', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_textarea( 'ignore_query', __( 'Ignored query parameters (one per line, * prefix supported)', 'at8-site-accelerator' ), __( 'Marketing parameters such as UTM, fbclid, gclid and msclkid are ignored automatically, so tracking links do not create a pile of duplicate cache entries. Enter * to ignore the entire query string (use with care).', 'at8-site-accelerator' ) ); ?>
			</div>
		</section>

		<!-- ============ 失效与预加载 ============ -->
		<section class="at8sa-panel" data-panel="purge" role="tabpanel" hidden>
			<div class="at8sa-card">
				<h2><?php esc_html_e( '2. Cache invalidation', 'at8-site-accelerator' ); ?></h2>
				<p class="at8sa-card-note"><?php esc_html_e( 'When content changes, the plugin works out the affected set of URLs (the post, the homepage, the post type archive, its categories and parent categories, the author archive and pagination) and only deletes the cache of those pages.', 'at8-site-accelerator' ); ?></p>

				<?php
				$at8sa_select(
					'purge_scope',
					__( 'Invalidation scope when content is saved', 'at8-site-accelerator' ),
					array(
						'related' => __( 'Related pages only (recommended, highest hit rate)', 'at8-site-accelerator' ),
						'all'     => __( 'Purge the whole site (same as 2.x)', 'at8-site-accelerator' ),
					)
				);
				?>
				<?php $at8sa_toggle( 'purge_home_on_save', __( 'Also invalidate the homepage when a post is saved', 'at8-site-accelerator' ) ); ?>

				<div class="at8sa-row">
					<p class="at8sa-sub"><?php esc_html_e( 'Structural changes — switching themes, activating or deactivating plugins, updates, menu edits, saving in Elementor — always invalidate the entire site regardless of the setting above, because they can affect any page.', 'at8-site-accelerator' ); ?></p>
				</div>
			</div>

			<div class="at8sa-card">
				<h2><?php esc_html_e( '3. Front-end link prefetching', 'at8-site-accelerator' ); ?></h2>
				<p class="at8sa-card-note"><?php esc_html_e( 'When a visitor hovers or touches a link, the target page is pulled into the browser cache ahead of time. It improves how fast the click feels; it does not create any cache on the server. Server-side bulk cache warm-up is a Pro feature.', 'at8-site-accelerator' ); ?></p>

				<?php $at8sa_toggle( 'preload_enable', __( 'Enable link prefetching', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'preload_viewport', __( 'Prefetch links when they enter the viewport', 'at8-site-accelerator' ), __( 'Avoids prefetching every link on the page at once. Prefetching stops automatically when the tab moves to the background.', 'at8-site-accelerator' ) ); ?>

				<div class="at8sa-row">
					<?php $at8sa_number( 'hover_delay', __( 'Hover delay (ms)', 'at8-site-accelerator' ), 0, 2000, 10 ); ?>
					<?php $at8sa_number( 'touch_delay', __( 'Touch delay (ms)', 'at8-site-accelerator' ), 0, 2000, 10 ); ?>
					<?php $at8sa_number( 'max_preloads', __( 'Maximum prefetches per page', 'at8-site-accelerator' ), 1, 200, 1 ); ?>
					<?php $at8sa_number( 'max_per_domain', __( 'Per-domain limit', 'at8-site-accelerator' ), 1, 100, 1 ); ?>
					<?php $at8sa_number( 'preload_cooldown', __( 'Cooldown per link (seconds)', 'at8-site-accelerator' ), 0, 86400, 30 ); ?>
				</div>

				<div class="at8sa-row">
					<span class="at8sa-field at8sa-field--wide">
						<span><?php esc_html_e( 'Prefetch strategies (multiple allowed)', 'at8-site-accelerator' ); ?></span>
					</span>
					<?php
					$at8sa_strategies = array(
						'prefetch'     => __( 'prefetch — prefetch the HTML (recommended)', 'at8-site-accelerator' ),
						'preconnect'   => __( 'preconnect — open the connection early', 'at8-site-accelerator' ),
						'dns-prefetch' => __( 'dns-prefetch — resolve DNS early', 'at8-site-accelerator' ),
						'prerender'    => __( 'prerender — prerender the page (high bandwidth and CPU cost, use with care)', 'at8-site-accelerator' ),
					);
					$at8sa_selected   = is_array( $at8sa_settings['preload_strategy'] ) ? $at8sa_settings['preload_strategy'] : array();
					?>
					<input type="hidden" name="at8sa_settings[preload_strategy][]" value="" />
					<?php
					foreach ( $at8sa_strategies as $at8sa_value => $at8sa_label ) :
						?>
						<label class="at8sa-toggle">
							<input type="checkbox"
								name="at8sa_settings[preload_strategy][]"
								value="<?php echo esc_attr( $at8sa_value ); ?>"
								<?php checked( true, in_array( $at8sa_value, $at8sa_selected, true ) ); ?> />
							<span class="at8sa-toggle-text"><?php echo esc_html( $at8sa_label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>

				<?php $at8sa_toggle( 'dns_prefetch', __( 'Output DNS prefetch and preconnect hints for this site', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'resource_preload', __( 'Preload the prefetch script itself', 'at8-site-accelerator' ), __( 'Prints <link rel="preload" as="script"> in <head> so the prefetch script is available earlier. It used to be called "HTTP/2 Server Push", but browsers removed that capability — what actually worked all along was resource preloading.', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_textarea( 'preconnect_hosts', __( 'Third-party preconnect domains (one per line)', 'at8-site-accelerator' ), __( 'For example fonts.googleapis.com. Only add domains you actually use; too many preconnect hints just waste connections.', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'preload_debug', __( 'Log prefetch debug output to the browser console', 'at8-site-accelerator' ) ); ?>
			</div>
		</section>

		<!-- ============ 优化 ============ -->
		<section class="at8sa-panel" data-panel="optimize" role="tabpanel" hidden>
			<div class="at8sa-card">
				<h2><?php esc_html_e( '4. Browser caching', 'at8-site-accelerator' ); ?></h2>
				<p class="at8sa-card-note"><?php esc_html_e( 'These cache headers apply only to static assets such as CSS, JS and images, which your web server returns directly; copy the snippet for your server from the Tools tab. HTML pages are not included: page freshness is handled by this plugin\'s own page cache, and the browser is never told to cache HTML for a long time.', 'at8-site-accelerator' ); ?></p>

				<?php $at8sa_toggle( 'browser_cache', __( 'Enable browser caching for static assets', 'at8-site-accelerator' ) ); ?>
				<div class="at8sa-row">
					<?php $at8sa_number( 'browser_cache_ttl', __( 'Static asset cache (seconds)', 'at8-site-accelerator' ), 3600, 31536000, 3600 ); ?>
				</div>
			</div>

			<div class="at8sa-card">
				<h2><?php esc_html_e( '5. HTML minification', 'at8-site-accelerator' ); ?></h2>
				<p class="at8sa-card-note"><?php esc_html_e( 'Deliberately conservative: only comments are removed and whitespace between tags is collapsed. The contents of pre / textarea / script / style / svg are preserved as-is. If the minified result drops below 40% of the original size, the minification is discarded, so a regex mishap can never break the page.', 'at8-site-accelerator' ); ?></p>

				<?php $at8sa_toggle( 'html_minify', __( 'Enable HTML minification', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'html_minify_inline', __( 'Also minify inline CSS / JS', 'at8-site-accelerator' ), __( 'Only collapses repeated whitespace inside inline <code>&lt;style&gt;</code>; inline JS is left alone (line breaks affect automatic semicolon insertion, so the risk is not worth it). If your theme already outputs compact inline CSS — usual for block themes — you will see no visible change.', 'at8-site-accelerator' ) ); ?>
			</div>

			<div class="at8sa-card">
				<h2><?php esc_html_e( '6. Image lazy loading', 'at8-site-accelerator' ); ?></h2>
				<p class="at8sa-card-note"><?php esc_html_e( 'Uses the browser\'s native loading="lazy" with no JavaScript at all. The first two images above the fold are explicitly marked eager and skipped, so LCP is not made worse.', 'at8-site-accelerator' ); ?></p>

				<?php $at8sa_toggle( 'lazyload', __( 'Enable image lazy loading', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'lazyload_iframes', __( 'Also lazy-load iframes', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'lazyload_skip_first', __( 'Skip the first 2 above-the-fold images', 'at8-site-accelerator' ), __( 'Keeping this on is strongly recommended. Adding lazy loading to the hero image is the most common self-inflicted optimization mistake.', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_textarea( 'lazyload_exclude', __( 'Excluded keywords (one per line; a match means the item is skipped)', 'at8-site-accelerator' ), __( 'Emoji, wpicons, Gravatar and Elementor placeholder images are already excluded.', 'at8-site-accelerator' ) ); ?>
			</div>

			<div class="at8sa-card">
				<h2><?php esc_html_e( '7. Image formats', 'at8-site-accelerator' ); ?></h2>
				<?php $at8sa_toggle( 'webp_convert', __( 'Generate WebP copies on upload', 'at8-site-accelerator' ), __( 'Requires rules delivered by the server configuration; the plugin provides an nginx snippet under Tools. Images that would end up larger after conversion are left alone. The WebP copy is removed when the attachment is deleted.', 'at8-site-accelerator' ) ); ?>
			</div>

			<div class="at8sa-card">
				<h2><?php esc_html_e( '8. Front-end asset cleanup', 'at8-site-accelerator' ); ?></h2>
				<?php $at8sa_toggle( 'disable_emoji', __( 'Disable the emoji script', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'disable_embeds', __( 'Disable wp-embed', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'remove_wp_generator', __( 'Remove the WordPress version number', 'at8-site-accelerator' ), __( 'Also removes the generator meta tag output by Elementor or your theme.', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'disable_jquery_migrate', __( 'Disable jQuery Migrate', 'at8-site-accelerator' ), __( 'Turn this off if an older plugin throws errors.', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'disable_dashicons', __( 'Disable Dashicons on the front end (visitors only)', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'remove_query_strings', __( 'Remove the ?ver= version from static assets', 'at8-site-accelerator' ), __( 'Good for CDNs and browser caching, but combined with long-lived static asset caching updates stop taking effect — the admin warns you about it.', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'disable_block_css', __( 'Disable Gutenberg block styles on the front end', 'at8-site-accelerator' ), __( 'Safe to turn off on classic themes; keep it if your pages are built with the block editor.', 'at8-site-accelerator' ) ); ?>
				<div class="at8sa-row">
					<?php
					$at8sa_select(
						'heartbeat',
						__( 'Heartbeat interval', 'at8-site-accelerator' ),
						array(
							'default' => __( 'Default (15 seconds)', 'at8-site-accelerator' ),
							'reduce'  => __( 'Reduce frequency (60 seconds)', 'at8-site-accelerator' ),
							'disable' => __( 'Disable on the front end (wp-admin is unaffected)', 'at8-site-accelerator' ),
						),
						__( '"Disable on the front end" only affects visitor pages; the admin (wp-admin) always keeps WordPress\' own heartbeat so autosave and live notifications keep working. Pick "reduce frequency" if you also want to slow it down in the admin.', 'at8-site-accelerator' )
					);
					?>
				</div>
			</div>

			<div class="at8sa-card">
				<h2><?php esc_html_e( '9. Admin cleanup', 'at8-site-accelerator' ); ?></h2>
				<?php $at8sa_toggle( 'remove_site_health', __( 'Remove "Site Health"', 'at8-site-accelerator' ), __( 'Only hides the Site Health card on the dashboard and the Tools → Site Health menu; nothing else is affected. Turn this off while troubleshooting your site.', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'remove_events_news', __( 'Remove "WordPress Events and News"', 'at8-site-accelerator' ), __( 'Only this card is removed; Site Health and the browser / PHP version notices stay.', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'disable_version_checks', __( 'Hide the browser / PHP version notices', 'at8-site-accelerator' ), __( 'Only these two version notice cards are hidden; the Site Health card and the Tools menu are unaffected.', 'at8-site-accelerator' ) ); ?>
				<?php $at8sa_toggle( 'disable_large_thumbs', __( 'Stop generating the medium_large / 1536 / 2048 sizes', 'at8-site-accelerator' ), __( 'Only affects newly uploaded images; existing thumbnails are not deleted.', 'at8-site-accelerator' ) ); ?>
			</div>
		</section>

		<!-- ============ 数据库 ============ -->
		<section class="at8sa-panel" data-panel="database" role="tabpanel" hidden>
			<div class="at8sa-card at8sa-danger-zone">
				<h2><?php esc_html_e( '10. Database cleanup', 'at8-site-accelerator' ); ?></h2>
				<p class="at8sa-card-note">
					<?php esc_html_e( 'These actions cannot be undone and are all off by default. Click "Preview counts" first to see how many rows would be deleted, then select and run. Your selection is saved when you run it — you do not need to click "Save settings" at the bottom first. Items in the trash and drafts cannot be restored from the WordPress admin once deleted.', 'at8-site-accelerator' ); ?>
				</p>

				<?php
				foreach ( $data['db_preview'] as $at8sa_db_key => $at8sa_db_item ) :
					$at8sa_label = sprintf(
						/* translators: 1: cleanup item name, 2: number of rows currently found */
						__( '%1$s (currently %2$s items)', 'at8-site-accelerator' ),
						$at8sa_db_item['label'],
						number_format_i18n( $at8sa_db_item['count'] )
					);
					$at8sa_hint = ! empty( $at8sa_db_item['danger'] )
						? __( '⚠ Deleted items cannot be restored from the admin.', 'at8-site-accelerator' )
						: '';
					$at8sa_toggle( $at8sa_db_key, $at8sa_label, $at8sa_hint );
				endforeach;
				?>

				<div class="at8sa-row">
					<?php
					$at8sa_select(
						'db_schedule',
						__( 'Automatic cleanup schedule', 'at8-site-accelerator' ),
						array(
							'off'    => __( 'Off', 'at8-site-accelerator' ),
							'daily'  => __( 'Once a day', 'at8-site-accelerator' ),
							'weekly' => __( 'Once a week', 'at8-site-accelerator' ),
						)
					);
					?>
					<span class="at8sa-sub"><?php esc_html_e( 'The scheduled task only runs the items you have selected. It processes at most 5000 rows per run, so large sites do not time out.', 'at8-site-accelerator' ); ?></span>
				</div>

				<div class="at8sa-actions">
					<button type="button" class="button" id="at8sa-db-preview"><?php esc_html_e( 'Preview counts', 'at8-site-accelerator' ); ?></button>
					<button type="button" class="button button-secondary" id="at8sa-db-run"><?php esc_html_e( 'Run cleanup', 'at8-site-accelerator' ); ?></button>
					<span class="at8sa-inline-msg" id="at8sa-db-msg"></span>
				</div>

				<div id="at8sa-db-preview-result"></div>
			</div>
		</section>

		<!-- ============ 兼容与诊断 ============ -->
		<section class="at8sa-panel" data-panel="compat" role="tabpanel" hidden>
			<div class="at8sa-card">
				<div class="at8sa-card-head">
					<h2><?php esc_html_e( 'Third-party cache / optimization plugin detection', 'at8-site-accelerator' ); ?></h2>
				</div>
				<p class="at8sa-card-note"><?php esc_html_e( 'This plugin never deactivates other plugins. Running several full page caches at once leads to stale content or broken styles — you decide which one to keep.', 'at8-site-accelerator' ); ?></p>

				<?php if ( empty( $data['conflicts'] ) ) : ?>
					<p class="at8sa-empty"><?php esc_html_e( 'No known conflicts found.', 'at8-site-accelerator' ); ?></p>
				<?php else : ?>
					<table class="at8sa-diag-table">
						<tbody>
						<?php foreach ( $data['conflicts'] as $at8sa_conflict ) : ?>
							<tr>
								<th scope="row"><?php echo esc_html( $at8sa_conflict['name'] ); ?></th>
								<td>
									<?php echo esc_html( $at8sa_conflict['type'] ); ?>
									<span class="at8sa-pill at8sa-pill--<?php echo 'high' === $at8sa_conflict['severity'] ? 'warn' : 'info'; ?>">
										<?php echo 'high' === $at8sa_conflict['severity'] ? esc_html__( 'High risk', 'at8-site-accelerator' ) : esc_html__( 'Low risk', 'at8-site-accelerator' ); ?>
									</span>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>

				<div class="at8sa-actions">
					<button type="button" class="button" id="at8sa-rescan-conflicts"><?php esc_html_e( 'Check again', 'at8-site-accelerator' ); ?></button>
					<span class="at8sa-inline-msg" id="at8sa-conflict-msg"></span>
				</div>
			</div>

			<?php foreach ( $data['diagnostics'] as $at8sa_group ) : ?>
				<?php $at8sa_diag_group( $at8sa_group ); ?>
			<?php endforeach; ?>

			<div class="at8sa-card">
				<h2><?php esc_html_e( 'Safe mode', 'at8-site-accelerator' ); ?></h2>
				<p class="at8sa-card-note"><?php esc_html_e( 'Stops all cache reading, writing and invalidation immediately while keeping your settings and cache files. Handy when you need to know whether a problem is caused by caching — faster and more reversible than deactivating the plugin.', 'at8-site-accelerator' ); ?></p>
				<?php $at8sa_toggle( 'safe_mode', __( 'Enable safe mode (pause caching)', 'at8-site-accelerator' ) ); ?>
			</div>
		</section>

		<!-- ============ 工具 ============ -->
		<section class="at8sa-panel" data-panel="tools" role="tabpanel" hidden>
			<div class="at8sa-card">
				<h2><?php esc_html_e( 'Advanced cache drop-in', 'at8-site-accelerator' ); ?></h2>
				<p class="at8sa-card-note"><?php esc_html_e( 'The drop-in moves cache hits ahead of WordPress startup. Enabling WP_CACHE modifies wp-config.php: the original content of the file is kept in the memory of the current request (no backup copy is created on disk), integrity is verified right after writing, and if writing or verification fails the plugin tries to restore the original content from memory. If that automatic restore fails as well, you are told to check the file manually.', 'at8-site-accelerator' ); ?></p>

				<table class="at8sa-diag-table">
					<tbody>
						<tr>
							<th scope="row"><?php esc_html_e( 'advanced-cache.php', 'at8-site-accelerator' ); ?></th>
							<td>
								<?php echo $at8sa_dropin->is_installed() ? esc_html__( 'Installed', 'at8-site-accelerator' ) : esc_html__( 'Not installed', 'at8-site-accelerator' ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'WP_CACHE constant', 'at8-site-accelerator' ); ?></th>
							<td>
								<?php echo $at8sa_dropin->is_wp_cache_enabled() ? 'true' : esc_html__( 'Not defined / false', 'at8-site-accelerator' ); ?>
							</td>
						</tr>
					</tbody>
				</table>

				<div class="at8sa-actions">
					<button type="button" class="button" id="at8sa-install-dropin"><?php esc_html_e( 'Install / update drop-in', 'at8-site-accelerator' ); ?></button>
					<button type="button" class="button" id="at8sa-enable-wp-cache"><?php esc_html_e( 'Enable WP_CACHE', 'at8-site-accelerator' ); ?></button>
					<button type="button" class="button" id="at8sa-disable-wp-cache"><?php esc_html_e( 'Disable WP_CACHE', 'at8-site-accelerator' ); ?></button>
					<button type="button" class="button" id="at8sa-remove-dropin"><?php esc_html_e( 'Remove drop-in', 'at8-site-accelerator' ); ?></button>
					<span class="at8sa-inline-msg" id="at8sa-dropin-msg"></span>
				</div>
			</div>

			<div class="at8sa-card">
				<h2><?php esc_html_e( 'Server rules for static assets', 'at8-site-accelerator' ); ?></h2>
				<p class="at8sa-card-note">
					<?php
					printf(
						/* translators: %s: detected server type */
						esc_html__( 'Detected server type: %s. This plugin never rewrites your server configuration; copy the snippet below and merge it yourself (if you already have similar rules, merge them — do not declare them twice).', 'at8-site-accelerator' ),
						esc_html( $at8sa_browser->server_type() )
					);
					?>
				</p>

				<h3><?php esc_html_e( 'nginx', 'at8-site-accelerator' ); ?></h3>
				<div class="at8sa-code">
					<pre id="at8sa-nginx-rules"><?php echo esc_html( $at8sa_browser->nginx_rules() ); ?></pre>
					<div class="at8sa-code-actions">
						<button type="button" class="button" data-at8sa-copy="#at8sa-nginx-rules"><?php esc_html_e( 'Copy nginx rules', 'at8-site-accelerator' ); ?></button>
					</div>
				</div>

				<h3 style="margin-top:18px;"><?php esc_html_e( 'Apache / LiteSpeed', 'at8-site-accelerator' ); ?></h3>
				<div class="at8sa-code">
					<pre id="at8sa-apache-rules"><?php echo esc_html( $at8sa_browser->apache_rules() ); ?></pre>
					<div class="at8sa-code-actions">
						<button type="button" class="button" data-at8sa-copy="#at8sa-apache-rules"><?php esc_html_e( 'Copy Apache rules', 'at8-site-accelerator' ); ?></button>
						<button type="button" class="button" id="at8sa-write-htaccess"><?php esc_html_e( 'Write to .htaccess (restores the original content on failure)', 'at8-site-accelerator' ); ?></button>
						<button type="button" class="button" id="at8sa-remove-htaccess"><?php esc_html_e( 'Remove the .htaccess rule block', 'at8-site-accelerator' ); ?></button>
					</div>
					<span class="at8sa-inline-msg" id="at8sa-htaccess-msg"></span>
				</div>
			</div>

			<div class="at8sa-card">
				<h2><?php esc_html_e( 'Log', 'at8-site-accelerator' ); ?></h2>
				<p class="at8sa-card-note"><?php esc_html_e( 'The log is written on your own server only, it is off by default and it is never sent anywhere. Strings that look like secret keys are masked automatically.', 'at8-site-accelerator' ); ?></p>

				<?php $at8sa_toggle( 'log_enabled', __( 'Enable logging', 'at8-site-accelerator' ) ); ?>
				<div class="at8sa-row">
					<?php
					$at8sa_select(
						'log_level',
						__( 'Log level', 'at8-site-accelerator' ),
						array(
							'error'   => __( 'Errors only', 'at8-site-accelerator' ),
							'warning' => __( 'Errors + warnings', 'at8-site-accelerator' ),
							'info'    => __( 'Errors + warnings + info', 'at8-site-accelerator' ),
							'debug'   => __( 'Everything (including debug)', 'at8-site-accelerator' ),
						)
					);
					?>
					<span class="at8sa-sub">
						<?php
						printf(
							/* translators: %s: log file path */
							esc_html__( 'Log file: %s (rotated automatically above 1 MB)', 'at8-site-accelerator' ),
							esc_html( $at8sa_logger->file() )
						);
						?>
					</span>
				</div>

				<?php if ( empty( $data['log_lines'] ) ) : ?>
					<p class="at8sa-empty"><?php esc_html_e( 'No log entries yet.', 'at8-site-accelerator' ); ?></p>
				<?php else : ?>
					<pre class="at8sa-log" id="at8sa-log-output"><?php echo esc_html( implode( "\n", $data['log_lines'] ) ); ?></pre>
				<?php endif; ?>

				<div class="at8sa-actions">
					<button type="button" class="button" id="at8sa-clear-log"><?php esc_html_e( 'Clear log', 'at8-site-accelerator' ); ?></button>
					<span class="at8sa-inline-msg" id="at8sa-log-msg"></span>
				</div>
			</div>

			<div class="at8sa-card">
				<h2><?php esc_html_e( 'Clear the cache of a single URL', 'at8-site-accelerator' ); ?></h2>
				<p class="at8sa-card-note"><?php esc_html_e( 'Only the cache directory of that URL is deleted (both the desktop and the mobile variant); other pages are untouched.', 'at8-site-accelerator' ); ?></p>
				<div class="at8sa-actions">
					<input type="text" class="regular-text" id="at8sa-purge-url-input" placeholder="<?php echo esc_attr( home_url( '/sample-page/' ) ); ?>" />
					<button type="button" class="button" id="at8sa-purge-url"><?php esc_html_e( 'Clear this URL', 'at8-site-accelerator' ); ?></button>
					<span class="at8sa-inline-msg" id="at8sa-purge-url-msg"></span>
				</div>
			</div>

			<div class="at8sa-card">
				<h2><?php esc_html_e( 'Import / export settings', 'at8-site-accelerator' ); ?></h2>
				<p class="at8sa-card-note"><?php esc_html_e( 'The exported JSON contains only this plugin\'s settings — no keys, accounts or site content. Importing runs exactly the same sanitizing flow as the settings form.', 'at8-site-accelerator' ); ?></p>

				<div class="at8sa-actions">
					<button type="button" class="button" id="at8sa-export"><?php esc_html_e( 'Export settings (download JSON)', 'at8-site-accelerator' ); ?></button>
					<span class="at8sa-inline-msg" id="at8sa-io-msg"></span>
				</div>

				<div class="at8sa-row">
					<label class="at8sa-field at8sa-field--wide">
						<span><?php esc_html_e( 'Paste the exported JSON, then click Import', 'at8-site-accelerator' ); ?></span>
						<textarea id="at8sa-import-input" rows="5" spellcheck="false"></textarea>
					</label>
				</div>

				<div class="at8sa-actions">
					<button type="button" class="button" id="at8sa-import"><?php esc_html_e( 'Import settings', 'at8-site-accelerator' ); ?></button>
				</div>

				<pre class="at8sa-log" id="at8sa-export-output" style="display:none;"></pre>
			</div>

			<div class="at8sa-card at8sa-danger-zone">
				<h2><?php esc_html_e( 'Uninstall behavior', 'at8-site-accelerator' ); ?></h2>
				<?php $at8sa_toggle( 'keep_data_on_uninstall', __( 'Keep the settings when the plugin is uninstalled', 'at8-site-accelerator' ), __( 'On by default. When it is off, uninstalling deletes all of this plugin\'s options and temporary data (the cache directory is cleaned either way).', 'at8-site-accelerator' ) ); ?>
			</div>
		</section>

		<!-- Pro 介绍面板 -->
		<section class="at8sa-panel" data-panel="pro" role="tabpanel" hidden>
			<div class="at8sa-card at8sa-card--pro">
				<h2><?php esc_html_e( 'AT8 Site Accelerator Pro', 'at8-site-accelerator' ); ?></h2>

				<p class="at8sa-card-note"><?php esc_html_e( 'The free version already includes a complete page cache, WebP, lazy loading, HTML minification, browser caching and database cleanup. No account, no connection to any external server.', 'at8-site-accelerator' ); ?></p>
				<p class="at8sa-card-note"><?php esc_html_e( 'If you also need the following, take a look at Pro:', 'at8-site-accelerator' ); ?></p>

				<ul class="at8sa-pro-list">
					<li><?php esc_html_e( 'Cache warm-up: queued, rate-limited generation of the whole site cache, with a progress indicator you can stop at any time', 'at8-site-accelerator' ); ?></li>
					<li><?php esc_html_e( 'Warm up automatically after publishing: warms up the new post or page right after it goes live', 'at8-site-accelerator' ); ?></li>
					<li><?php esc_html_e( 'License management: local development environments are licensed automatically', 'at8-site-accelerator' ); ?></li>
				</ul>

				<p class="at8sa-card-note">
					<?php esc_html_e( 'Pro is a separate plugin that has to be uploaded and installed manually alongside this one; the free version does not download or install it for you.', 'at8-site-accelerator' ); ?>
				</p>

				<div class="at8sa-actions">
					<a class="button button-primary" href="https://www.at8.fun/product/at8-site-accelerator-pro/" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Learn about Pro', 'at8-site-accelerator' ); ?>
					</a>
				</div>
			</div>
		</section>

		<div class="at8sa-save-bar">
			<?php submit_button( __( 'Save settings', 'at8-site-accelerator' ), 'primary', 'submit', false ); ?>
			<span class="at8sa-sub"><?php esc_html_e( 'Saving rewrites the drop-in runtime config and clears the whole site cache, so old and new settings are never mixed.', 'at8-site-accelerator' ); ?></span>
			<a class="button" style="margin-left:auto;" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=at8sa_reset_settings' ), 'at8sa_reset_settings' ) ); ?>">
				<?php esc_html_e( 'Reset to defaults', 'at8-site-accelerator' ); ?>
			</a>
		</div>
	</form>
</div>
