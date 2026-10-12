<?php
/**
 * 诊断信息。
 *
 * 计划书 §61 的原则：**只报事实，不做夸张评分**。
 * 所以这里没有"87/100 分"这种哄人的东西，只有可核对的客观项，
 * 以及"这一项意味着什么"的一句话解释。
 *
 * 所有信息都在本地采集，**不会发送到任何远程服务**（计划书 §60）。
 *
 * @package AT8SA\Diagnostics
 */

namespace AT8SA\Diagnostics;

use AT8SA\Cache\AdvancedCache;
use AT8SA\Cache\Backend\BackendFactory;
use AT8SA\Compatibility\CachePluginDetector;
use AT8SA\Core\Settings;
use AT8SA\Optimization\BrowserCache;
use AT8SA\Optimization\Webp;

defined( 'ABSPATH' ) || exit;

/**
 * Class Diagnostics
 */
final class Diagnostics {

	/**
	 * 设置。
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * 后端工厂。
	 *
	 * @var BackendFactory
	 */
	private $factory;

	/**
	 * drop-in 管理器。
	 *
	 * @var AdvancedCache
	 */
	private $advanced_cache;

	/**
	 * 冲突检测器。
	 *
	 * @var CachePluginDetector
	 */
	private $detector;

	/**
	 * 浏览器缓存模块。
	 *
	 * @var BrowserCache
	 */
	private $browser_cache;

	/**
	 * WebP 模块。
	 *
	 * @var Webp
	 */
	private $webp;

	/**
	 * 构造。
	 *
	 * @param Settings            $settings       设置。
	 * @param BackendFactory      $factory        后端工厂。
	 * @param AdvancedCache       $advanced_cache drop-in 管理器。
	 * @param CachePluginDetector $detector       冲突检测器。
	 * @param BrowserCache        $browser_cache  浏览器缓存。
	 * @param Webp                $webp           WebP 模块。
	 */
	public function __construct(
		Settings $settings,
		BackendFactory $factory,
		AdvancedCache $advanced_cache,
		CachePluginDetector $detector,
		BrowserCache $browser_cache,
		Webp $webp
	) {
		$this->settings       = $settings;
		$this->factory        = $factory;
		$this->advanced_cache = $advanced_cache;
		$this->detector       = $detector;
		$this->browser_cache  = $browser_cache;
		$this->webp           = $webp;
	}

	/**
	 * 采集全部诊断项。
	 *
	 * @return array
	 */
	public function collect() {
		return array(
			'cache'        => $this->cache_section(),
			'object_cache' => $this->object_cache_section(),
			'php'          => $this->php_section(),
			'wordpress'    => $this->wordpress_section(),
			'server'       => $this->server_section(),
			'https'        => $this->https_section(),
			'database'     => $this->database_section(),
			'conflicts'    => $this->conflict_section(),
		);
	}

	/**
	 * 页面缓存状态。
	 *
	 * @return array
	 */
	private function cache_section() {
		$backend = $this->factory->make();
		$stats   = $backend ? $backend->stats() : array(
			'count' => 0,
			'bytes' => 0,
		);

		return array(
			'label' => __( 'Page cache', 'at8-site-accelerator' ),
			'items' => array(
				array(
					'label'  => __( 'Cache switches', 'at8-site-accelerator' ),
					'value'  => $this->settings->is_on( 'page_cache' ) ? __( 'Enabled', 'at8-site-accelerator' ) : __( 'Disabled', 'at8-site-accelerator' ),
					'status' => $this->settings->is_on( 'page_cache' ) ? 'good' : 'warn',
					'note'   => __( 'When off, every page is rendered by PHP in real time.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'Active backend', 'at8-site-accelerator' ),
					'value'  => $backend ? $backend->name() : __( 'None (not active)', 'at8-site-accelerator' ),
					'status' => $backend ? 'good' : 'warn',
					'note'   => __( 'In auto mode Redis is preferred when it is reachable, otherwise the disk backend is used.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'advanced-cache drop-in', 'at8-site-accelerator' ),
					'value'  => $this->advanced_cache->is_installed() ? __( 'Installed', 'at8-site-accelerator' ) : __( 'Not installed', 'at8-site-accelerator' ),
					'status' => $this->advanced_cache->is_installed() ? 'good' : 'warn',
					'note'   => __( 'Without it, cache hits still boot WordPress first and you lose roughly half the benefit of the hit path.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'WP_CACHE constant', 'at8-site-accelerator' ),
					'value'  => $this->advanced_cache->is_wp_cache_enabled() ? 'true' : __( 'Not defined / false', 'at8-site-accelerator' ),
					'status' => $this->advanced_cache->is_wp_cache_enabled() ? 'good' : 'warn',
					'note'   => __( 'The drop-in is only loaded when WP_CACHE is true in wp-config.php.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'Cached pages', 'at8-site-accelerator' ),
					'value'  => number_format_i18n( (int) $stats['count'] ),
					'status' => (int) $stats['count'] > 0 ? 'good' : 'info',
					'note'   => __( 'The disk backend counts index*.html files; the Redis backend counts the members of the index set.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'Cache size', 'at8-site-accelerator' ),
					'value'  => size_format( (int) $stats['bytes'], 2 ),
					'status' => 'info',
					'note'   => __( 'Only the disk backend can report an exact count.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'Invalidation strategy', 'at8-site-accelerator' ),
					'value'  => 'all' === $this->settings->get( 'purge_scope' ) ? __( 'Invalidate the whole site', 'at8-site-accelerator' ) : __( 'Related pages only', 'at8-site-accelerator' ),
					'status' => 'all' === $this->settings->get( 'purge_scope' ) ? 'warn' : 'good',
					'note'   => __( '"Related pages only" invalidates just the affected pages when content changes, which keeps the hit rate much higher.', 'at8-site-accelerator' ),
				),
			),
		);
	}

	/**
	 * 对象缓存状态。
	 *
	 * @return array
	 */
	private function object_cache_section() {
		$has_dropin = is_file( WP_CONTENT_DIR . '/object-cache.php' );

		return array(
			'label' => __( 'Object cache', 'at8-site-accelerator' ),
			'items' => array(
				array(
					'label'  => __( 'object-cache.php', 'at8-site-accelerator' ),
					'value'  => $has_dropin ? __( 'Already exists', 'at8-site-accelerator' ) : __( 'Does not exist', 'at8-site-accelerator' ),
					'status' => $has_dropin ? 'good' : 'info',
					'note'   => __( 'A persistent object cache (such as Redis Object Cache) can cut database queries significantly. This plugin neither provides nor takes it over.', 'at8-site-accelerator' ),
				),
			),
		);
	}

	/**
	 * PHP 环境。
	 *
	 * @return array
	 */
	private function php_section() {
		$memory = $this->bytes_from_ini( ini_get( 'memory_limit' ) );

		return array(
			'label' => __( 'PHP', 'at8-site-accelerator' ),
			'items' => array(
				array(
					'label'  => __( 'Version', 'at8-site-accelerator' ),
					'value'  => PHP_VERSION,
					'status' => version_compare( PHP_VERSION, '7.4', '>=' ) ? 'good' : 'warn',
					'note'   => __( 'This plugin requires PHP 7.4 or higher.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'Memory limit', 'at8-site-accelerator' ),
					'value'  => $memory > 0 ? size_format( $memory, 0 ) : (string) ini_get( 'memory_limit' ),
					'status' => ( $memory >= 134217728 || $memory <= 0 ) ? 'good' : 'warn',
					'note'   => __( 'Below 128M, large sites tend to run out of memory when clearing the cache or generating thumbnails.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'Max execution time', 'at8-site-accelerator' ),
					'value'  => (int) ini_get( 'max_execution_time' ) . 's',
					'status' => 'info',
					'note'   => __( 'Database cleanup runs in batches and is not affected by this setting.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'GD WebP support', 'at8-site-accelerator' ),
					'value'  => $this->webp->supported() ? __( 'Supported', 'at8-site-accelerator' ) : __( 'Not supported', 'at8-site-accelerator' ),
					'status' => $this->webp->supported() ? 'good' : 'info',
					'note'   => __( 'When it is not supported, WebP conversion is skipped silently and nothing else is affected.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'OPcache', 'at8-site-accelerator' ),
					'value'  => function_exists( 'opcache_get_status' ) ? __( 'Enabled', 'at8-site-accelerator' ) : __( 'Disabled', 'at8-site-accelerator' ),
					'status' => function_exists( 'opcache_get_status' ) ? 'good' : 'info',
					'note'   => __( 'OPcache brings the cost of the drop-in reading its config file down to almost zero.', 'at8-site-accelerator' ),
				),
			),
		);
	}

	/**
	 * WordPress 环境。
	 *
	 * @return array
	 */
	private function wordpress_section() {
		$theme = wp_get_theme();

		return array(
			'label' => __( 'WordPress', 'at8-site-accelerator' ),
			'items' => array(
				array(
					'label'  => __( 'Version', 'at8-site-accelerator' ),
					'value'  => get_bloginfo( 'version' ),
					'status' => version_compare( get_bloginfo( 'version' ), '5.8', '>=' ) ? 'good' : 'warn',
					'note'   => __( 'This plugin requires WordPress 5.8 or higher.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'Active theme', 'at8-site-accelerator' ),
					'value'  => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
					'status' => 'info',
					'note'   => __( 'Switching the theme clears the whole site cache automatically.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'Site address', 'at8-site-accelerator' ),
					'value'  => home_url(),
					'status' => 'info',
					'note'   => __( 'After the domain changes, the drop-in configuration has to be regenerated.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'Character set', 'at8-site-accelerator' ),
					'value'  => get_bloginfo( 'charset' ),
					'status' => 'info',
					'note'   => '',
				),
			),
		);
	}

	/**
	 * 服务器环境。
	 *
	 * @return array
	 */
	private function server_section() {
		$type = $this->browser_cache->server_type();

		$labels = array(
			'nginx'     => 'nginx',
			'apache'    => 'Apache',
			'litespeed' => 'LiteSpeed',
			'unknown'   => __( 'Unknown', 'at8-site-accelerator' ),
		);

		return array(
			'label' => __( 'Server', 'at8-site-accelerator' ),
			'items' => array(
				array(
					'label'  => __( 'Web server', 'at8-site-accelerator' ),
					'value'  => isset( $labels[ $type ] ) ? $labels[ $type ] : $labels['unknown'],
					'status' => 'info',
					'note'   => __( 'nginx users: copy the matching static asset cache rules snippet from this screen.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'Cache directory is writable', 'at8-site-accelerator' ),
					'value'  => wp_is_writable( WP_CONTENT_DIR . '/cache' ) || wp_mkdir_p( WP_CONTENT_DIR . '/cache' ) ? __( 'Yes', 'at8-site-accelerator' ) : __( 'No', 'at8-site-accelerator' ),
					'status' => wp_is_writable( WP_CONTENT_DIR ) ? 'good' : 'warn',
					'note'   => __( 'The disk backend needs wp-content/cache to be writable.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'Server software', 'at8-site-accelerator' ),
					'value'  => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '',
					'status' => 'info',
					'note'   => '',
				),
			),
		);
	}

	/**
	 * HTTPS 状态。
	 *
	 * @return array
	 */
	private function https_section() {
		$is_ssl = is_ssl();

		return array(
			'label' => __( 'HTTPS', 'at8-site-accelerator' ),
			'items' => array(
				array(
					'label'  => __( 'Current protocol', 'at8-site-accelerator' ),
					'value'  => $is_ssl ? 'HTTPS' : 'HTTP',
					'status' => $is_ssl ? 'good' : 'warn',
					'note'   => __( 'HTTPS is a prerequisite for browser caching, HTTP/2, Service Worker and similar features.', 'at8-site-accelerator' ),
				),
			),
		);
	}

	/**
	 * 数据库。
	 *
	 * @return array
	 */
	private function database_section() {
		global $wpdb;

		$size = 0;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( 'SHOW TABLE STATUS', ARRAY_A );

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$size += isset( $row['Data_length'] ) ? (int) $row['Data_length'] : 0;
				$size += isset( $row['Index_length'] ) ? (int) $row['Index_length'] : 0;
			}
		}

		return array(
			'label' => __( 'Database', 'at8-site-accelerator' ),
			'items' => array(
				array(
					'label'  => __( 'Version', 'at8-site-accelerator' ),
					'value'  => $wpdb->db_version(),
					'status' => 'info',
					'note'   => '',
				),
				array(
					'label'  => __( 'Total data size', 'at8-site-accelerator' ),
					'value'  => size_format( $size, 2 ),
					'status' => 'info',
					'note'   => __( 'Includes indexes. Use Database cleanup to preview how many revisions and expired entries can be reclaimed.', 'at8-site-accelerator' ),
				),
				array(
					'label'  => __( 'Tables', 'at8-site-accelerator' ),
					'value'  => (string) count( (array) $wpdb->tables( 'all', false ) ),
					'status' => 'info',
					'note'   => '',
				),
			),
		);
	}

	/**
	 * 冲突检测。
	 *
	 * @return array
	 */
	private function conflict_section() {
		$conflicts = $this->detector->scan();
		$items     = array();

		if ( empty( $conflicts ) ) {
			$items[] = array(
				'label'  => __( 'Conflict detection', 'at8-site-accelerator' ),
				'value'  => __( 'No known conflicts found', 'at8-site-accelerator' ),
				'status' => 'good',
				'note'   => __( 'Only known caching and optimization plugins are detected; coverage is not exhaustive.', 'at8-site-accelerator' ),
			);
		} else {
			foreach ( $conflicts as $conflict ) {
				$items[] = array(
					'label'  => isset( $conflict['name'] ) ? $conflict['name'] : '',
					'value'  => isset( $conflict['type'] ) ? $conflict['type'] : '',
					'status' => ( isset( $conflict['severity'] ) && 'high' === $conflict['severity'] ) ? 'warn' : 'info',
					'note'   => __( 'This plugin never deactivates other plugins; you decide which full page cache to keep.', 'at8-site-accelerator' ),
				);
			}
		}

		return array(
			'label' => __( 'Compatibility', 'at8-site-accelerator' ),
			'items' => $items,
		);
	}

	/**
	 * 把 php.ini 的简写值（128M / 1G / -1）转成字节。
	 *
	 * @param string $value 值。
	 * @return int
	 */
	private function bytes_from_ini( $value ) {
		$value = trim( (string) $value );

		if ( '' === $value || '-1' === $value ) {
			return 0;
		}

		$unit  = strtolower( substr( $value, -1 ) );
		$bytes = (int) $value;

		switch ( $unit ) {
			case 'g':
				$bytes *= 1024;
				// no break
			case 'm':
				$bytes *= 1024;
				// no break
			case 'k':
				$bytes *= 1024;
				break;
		}

		return $bytes;
	}
}
