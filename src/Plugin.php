<?php
/**
 * Service container and bootstrap.
 *
 * @package Hoverbuy
 */

namespace Hoverbuy;

use Hoverbuy\Admin\Preview;
use Hoverbuy\Admin\ProductMetaBox;
use Hoverbuy\Admin\SettingsPage;
use Hoverbuy\Frontend\Assets;
use Hoverbuy\Frontend\Conditions;
use Hoverbuy\Frontend\Display;
use Hoverbuy\Frontend\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the services once and wires their hooks.
 */
final class Plugin {

	/**
	 * Instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Conditions.
	 *
	 * @var Conditions
	 */
	public $conditions;

	/**
	 * Renderer.
	 *
	 * @var Renderer
	 */
	public $renderer;

	/**
	 * Display.
	 *
	 * @var Display
	 */
	public $display;

	/**
	 * Assets.
	 *
	 * @var Assets
	 */
	public $assets;

	/**
	 * Preview.
	 *
	 * @var Preview
	 */
	public $preview;

	/**
	 * Product meta box.
	 *
	 * @var ProductMetaBox
	 */
	public $meta_box;

	/**
	 * Settings screen (admin requests only).
	 *
	 * @var SettingsPage|null
	 */
	public $settings_page = null;

	/**
	 * The container.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Build and hook.
	 */
	private function __construct() {
		$this->conditions = new Conditions();
		$this->renderer   = new Renderer();
		$this->display    = new Display( $this->conditions, $this->renderer );
		$this->assets     = new Assets( $this->display, $this->renderer );
		$this->preview    = new Preview();
		$this->meta_box   = new ProductMetaBox();

		$this->display->register();
		$this->assets->register();
		$this->preview->register();
		$this->meta_box->register();
		if ( is_admin() ) {
			$this->settings_page = new SettingsPage();
			$this->settings_page->register();
		}
	}
}
