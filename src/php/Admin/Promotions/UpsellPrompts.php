<?php
/**
 * Prompts about the paid add-on.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin\Promotions;

use Ankit\WCSSC\Admin\Capability;
use Ankit\WCSSC\Admin\Prompts\PromptContextFactory;
use Ankit\WCSSC\Admin\Prompts\PromptView;
use Ankit\WCSSC\Application\Prompts\CampaignUrl;
use Ankit\WCSSC\Application\Prompts\PromotionsGate;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\AdminScreens;
use Ankit\WCSSC\Domain\EventType;
use Ankit\WCSSC\Domain\Prompts\Conditions\AnyOf;
use Ankit\WCSSC\Domain\Prompts\Conditions\InstalledForDays;
use Ankit\WCSSC\Domain\Prompts\Conditions\MinEventCount;
use Ankit\WCSSC\Domain\Prompts\Conditions\OnScreens;
use Ankit\WCSSC\Domain\Prompts\DismissPolicy;
use Ankit\WCSSC\Domain\Prompts\Prompt;

defined( 'ABSPATH' ) || exit;

/**
 * Everything the free plugin says about Pro: the Plugins screen links, the Pro
 * tab shown until Pro is installed, a milestone notice, and teasers next to the
 * features Pro extends. All of it is promotional, so it shows only to store
 * managers and goes away when wcssc_show_promotions returns false (Pro does that).
 * Links go to the plugin's website with UTM tags; nothing is loaded from it.
 */
final class UpsellPrompts implements Hookable {

	/**
	 * Screens of the milestone notice.
	 */
	const NOTICE_SCREENS = array( 'plugins', AdminScreens::PAGE, 'edit-wcssc-cart' );

	/**
	 * Links.
	 *
	 * @var CampaignUrl
	 */
	private $urls;

	/**
	 * Gate.
	 *
	 * @var PromotionsGate
	 */
	private $gate;

	/**
	 * Context of the current screen.
	 *
	 * @var PromptContextFactory
	 */
	private $context;

	/**
	 * View.
	 *
	 * @var PromptView
	 */
	private $view;

	/**
	 * Constructor.
	 *
	 * @param CampaignUrl          $urls    Links.
	 * @param PromotionsGate       $gate    Gate.
	 * @param PromptContextFactory $context Context of the current screen.
	 * @param PromptView           $view    View.
	 */
	public function __construct( CampaignUrl $urls, PromotionsGate $gate, PromptContextFactory $context, PromptView $view ) {
		$this->urls    = $urls;
		$this->gate    = $gate;
		$this->context = $context;
		$this->view    = $view;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_filter( 'wcssc_prompts', array( $this, 'add_prompts' ), 5 );
		add_filter( 'wcssc_admin_tabs', array( $this, 'add_tab' ), 5 );
		add_filter( 'plugin_action_links_' . plugin_basename( WCSSC_BASE_FILE ), array( $this, 'action_links' ), 20 );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
	}

	/**
	 * Whether promotions show to the current user.
	 */
	private function enabled(): bool {
		return $this->gate->promotions_enabled() && Capability::current_user_can();
	}

	/**
	 * Link to a page of the plugin's website.
	 *
	 * @param string $path    Path.
	 * @param string $medium  Where the link is.
	 * @param string $content Which link.
	 */
	private function url( string $path, string $medium, string $content = '' ): string {
		return $this->urls->url( $path, $medium, $content );
	}

	/**
	 * URL of a bundled image.
	 *
	 * @param string $name File name in assets/images/promotions/.
	 */
	private static function image( string $name ): string {
		return WCSSC_URL . 'assets/images/promotions/' . $name;
	}

	/**
	 * Path of a template in templates/admin/promotions/.
	 *
	 * @param string $name Template name.
	 */
	private static function template( string $name ): string {
		return WCSSC_PATH . 'templates/admin/promotions/' . $name . '.php';
	}

	/**
	 * "Get Pro" on the Plugins screen.
	 *
	 * @param mixed $links Links.
	 * @return mixed
	 */
	public function action_links( $links ) {
		if ( ! is_array( $links ) || ! $this->enabled() ) {
			return $links;
		}

		$link = sprintf(
			'<a href="%1$s" target="_blank" rel="noopener" style="color:#4616ad;font-weight:700">%2$s<span class="screen-reader-text"> %3$s</span></a>',
			esc_url( $this->url( '/pricing.html', 'plugins-action' ) ),
			esc_html__( 'Get Pro', 'wcssc' ),
			esc_html__( '(opens in a new tab)', 'wcssc' )
		);

		// Right after "Settings".
		array_splice( $links, 1, 0, array( 'wcssc-get-pro' => $link ) );

		return $links;
	}

	/**
	 * "Pro features" in the plugin's row on the Plugins screen.
	 *
	 * @param mixed  $meta Row meta.
	 * @param string $file Plugin file.
	 * @return mixed
	 */
	public function row_meta( $meta, $file ) {
		if ( ! is_array( $meta ) || plugin_basename( WCSSC_BASE_FILE ) !== $file || ! $this->enabled() ) {
			return $meta;
		}

		$meta[] = sprintf(
			'<a href="%1$s" target="_blank" rel="noopener">%2$s<span class="screen-reader-text"> %3$s</span></a>',
			esc_url( $this->url( '/', 'plugins-meta' ) ),
			esc_html__( 'Pro features', 'wcssc' ),
			esc_html__( '(opens in a new tab)', 'wcssc' )
		);

		return $meta;
	}

	/**
	 * The Pro tab, before Settings. Pro adds its own tab with the same id, which
	 * replaces this one; with promotions off there is no tab at all.
	 *
	 * @param mixed $tabs Tabs keyed by id.
	 * @return mixed
	 */
	public function add_tab( $tabs ) {
		if ( ! is_array( $tabs ) || isset( $tabs['pro'] ) || ! $this->gate->promotions_enabled() ) {
			return $tabs;
		}

		$tab = array(
			'label'          => __( 'Pro', 'wcssc' ),
			'render'         => array( $this, 'render_tab' ),
			// A red "new" dot for each store manager until they open the tab.
			'new_until_seen' => 'pro-tab',
		);

		$result = array();
		foreach ( $tabs as $id => $existing ) {
			if ( 'settings' === $id ) {
				$result['pro'] = $tab;
			}
			$result[ $id ] = $existing;
		}

		if ( ! isset( $result['pro'] ) ) {
			$result['pro'] = $tab;
		}

		return $result;
	}

	/**
	 * Renders the Pro tab.
	 */
	public function render_tab(): void {
		$wcssc_banner = $this->view->render(
			new Prompt(
				'pro-tab',
				'pro-tab',
				'banner',
				array(
					'eyebrow' => __( 'Save and Share Cart Pro', 'wcssc' ),
					'title'   => __( 'Turn shared carts into orders', 'wcssc' ),
					'text'    => __( 'Build carts for your customers, send them as branded emails, print them as QR codes and keep their coupons. Four modules you switch on one by one.', 'wcssc' ),
					'note'    => __( '7-day money-back guarantee. Your carts and settings stay as they are.', 'wcssc' ),
					'image'   => self::image( 'pro-hero.svg' ),
					'actions' => array(
						array(
							'label' => __( 'Start the 3-day trial', 'wcssc' ),
							'url'   => $this->url( '/pricing.html', 'pro-tab', 'trial' ),
							'style' => 'teal',
						),
						array(
							'label' => __( 'See plans and prices', 'wcssc' ),
							'url'   => $this->url( '/pricing.html', 'pro-tab', 'plans' ),
							'style' => 'link',
						),
					),
				),
				array(),
				null,
				10,
				true
			)
		);

		$wcssc_features = array(
			array(
				'icon'  => 'cart-builder',
				'title' => __( 'Cart Builder', 'wcssc' ),
				'text'  => __( 'Build a cart in the admin for a customer: products, quantities, coupons, your own link, who can open it and whether they can change it.', 'wcssc' ),
				'link'  => __( 'How Cart Builder works', 'wcssc' ),
				'url'   => $this->url( '/features/cart-builder/', 'pro-tab', 'cart-builder' ),
			),
			array(
				'icon'  => 'email',
				'title' => __( 'Email Templates', 'wcssc' ),
				'text'  => __( 'Shared carts arrive as designed emails with your logo and colours, product photos and prices, and an Add all to cart button.', 'wcssc' ),
				'link'  => __( 'See the four templates', 'wcssc' ),
				'url'   => $this->url( '/features/email-templates/', 'pro-tab', 'email-templates' ),
			),
			array(
				'icon'  => 'qr-code',
				'title' => __( 'Cart QR Code', 'wcssc' ),
				'text'  => __( 'A QR code for any cart link, in the share dialog, My Account and the admin. Download it as PNG or SVG for flyers and counters.', 'wcssc' ),
				'link'  => __( 'How QR codes work', 'wcssc' ),
				'url'   => $this->url( '/features/cart-qr-code/', 'pro-tab', 'cart-qr-code' ),
			),
			array(
				'icon'  => 'coupon',
				'title' => __( 'Coupon Support', 'wcssc' ),
				'text'  => __( 'Coupons on a shared or saved cart come back when it is loaded, so the discount you promised is already applied.', 'wcssc' ),
				'link'  => __( 'How coupons carry over', 'wcssc' ),
				'url'   => $this->url( '/features/coupon-support/', 'pro-tab', 'coupon-support' ),
			),
		);

		$wcssc_facts = array(
			array( __( 'One plan, every feature', 'wcssc' ), __( 'For 1, 5 or unlimited sites. Local development sites don’t count.', 'wcssc' ) ),
			array( __( 'Try it for 3 days', 'wcssc' ), __( 'Cancel before the trial ends and you pay nothing.', 'wcssc' ) ),
			array( __( 'Installs next to this plugin', 'wcssc' ), __( 'Upload the Pro zip and this tab becomes its module switches.', 'wcssc' ) ),
		);

		$wcssc_account_url = 'https://customers.freemius.com/store/24239';

		include self::template( 'pro-tab' );
	}

	/**
	 * Adds the prompts. Runs on the wcssc_prompts filter (priority 5, so add-ons
	 * can change them after).
	 *
	 * @param mixed $prompts Prompts by id.
	 * @return mixed
	 */
	public function add_prompts( $prompts ) {
		if ( ! is_array( $prompts ) ) {
			return $prompts;
		}

		foreach ( $this->prompts() as $prompt ) {
			$prompts[ $prompt->id() ] = $prompt;
		}

		return $prompts;
	}

	/**
	 * The prompts.
	 *
	 * @return Prompt[]
	 */
	public function prompts(): array {
		$context = $this->context;
		$count   = static function ( string $type, int $days ) use ( $context ): string {
			return number_format_i18n( $context->current()->event_count( $type, $days ) );
		};
		$screens = new OnScreens( self::NOTICE_SCREENS );

		$notice_actions = function ( string $id ): array {
			return array(
				array(
					'label' => __( 'See what Pro adds', 'wcssc' ),
					'url'   => $this->url( '/pricing.html', $id ),
					'style' => 'primary',
				),
				array(
					'label'  => __( 'Remind me in 30 days', 'wcssc' ),
					'action' => 'snooze',
					'days'   => 30,
					'style'  => 'secondary',
				),
				array(
					'label'  => __( 'Don’t show again', 'wcssc' ),
					'action' => 'forever',
					'style'  => 'muted',
				),
			);
		};

		$notice_text = __( 'Save and Share Cart Pro helps those links sell: designed share emails, QR codes, coupons that carry over and carts you build for customers. Try every feature free for 3 days.', 'wcssc' );

		return array(
			// Milestone notices, best moment first. One shows at a time.
			new Prompt(
				'milestone-first-order',
				'notice',
				'notice',
				array(
					'title'   => __( 'Shared carts are bringing you orders', 'wcssc' ),
					'text'    => $notice_text,
					'image'   => self::image( 'mark.svg' ),
					'confirm' => true,
					'actions' => $notice_actions( 'milestone-first-order' ),
				),
				array( $screens, new MinEventCount( EventType::ORDER, 1, 365 ) ),
				DismissPolicy::for_days( 30 ),
				30,
				true
			),
			new Prompt(
				'milestone-50-shares',
				'notice',
				'notice',
				array(
					'title'   => static function () use ( $count ): string {
						/* translators: %s: number of shared carts. */
						return sprintf( __( 'Your shoppers have shared %s carts', 'wcssc' ), $count( EventType::SHARE, 365 ) );
					},
					'text'    => $notice_text,
					'image'   => self::image( 'mark.svg' ),
					'confirm' => true,
					'actions' => $notice_actions( 'milestone-50-shares' ),
				),
				array( $screens, new MinEventCount( EventType::SHARE, 50, 365 ) ),
				DismissPolicy::for_days( 30 ),
				20,
				true
			),
			new Prompt(
				'milestone-30-days',
				'notice',
				'notice',
				array(
					'title'   => __( 'A month of shared carts', 'wcssc' ),
					'text'    => $notice_text,
					'image'   => self::image( 'mark.svg' ),
					'confirm' => true,
					'actions' => $notice_actions( 'milestone-30-days' ),
				),
				array( $screens, new InstalledForDays( 30 ), new MinEventCount( EventType::SHARE, 10, 365 ) ),
				DismissPolicy::for_days( 30 ),
				10,
				true
			),

			// Overview: results of the last 30 days.
			new Prompt(
				'overview-results',
				'overview',
				'card',
				array(
					'title'       => static function () use ( $context, $count ): string {
						if ( $context->current()->event_count( EventType::ORDER, 30 ) >= 5 ) {
							/* translators: %s: number of orders. */
							return sprintf( __( 'Shared carts brought you %s orders in the last 30 days', 'wcssc' ), $count( EventType::ORDER, 30 ) );
						}

						/* translators: %s: number of shared carts. */
						return sprintf( __( 'Shoppers shared %s carts in the last 30 days', 'wcssc' ), $count( EventType::SHARE, 30 ) );
					},
					'text'        => __( 'Get more of them sent, opened and bought: designed share emails, QR codes for print, and carts you build for a customer yourself.', 'wcssc' ),
					'confirm'     => true,
					'close_label' => __( 'Hide for 60 days', 'wcssc' ),
					'actions'     => array(
						array(
							'label' => __( 'See what Pro adds', 'wcssc' ),
							'url'   => $this->url( '/pricing.html', 'overview-results' ),
							'style' => 'primary',
						),
					),
				),
				array(
					new AnyOf(
						new MinEventCount( EventType::ORDER, 5, 30 ),
						new MinEventCount( EventType::SHARE, 25, 30 )
					),
				),
				DismissPolicy::for_days( 60, 3 ),
				10,
				true
			),

			// Next to the features Pro extends.
			new Prompt(
				'email-templates',
				'email-settings',
				'card',
				array(
					'chip'        => __( 'PRO', 'wcssc' ),
					'title'       => __( 'Send this as a designed email', 'wcssc' ),
					'text'        => __( 'Your logo and colours, product photos and prices, an Add all to cart button and the sender’s own message. This text stays as the plain-text version.', 'wcssc' ),
					'image'       => self::image( 'email.svg' ),
					'image_alt'   => __( 'Preview of a designed cart email', 'wcssc' ),
					'confirm'     => true,
					'close_label' => __( 'Hide for 90 days', 'wcssc' ),
					'actions'     => array(
						array(
							'label' => __( 'Get Email Templates', 'wcssc' ),
							'url'   => $this->url( '/pricing.html', 'email-templates' ),
							'style' => 'primary',
						),
						array(
							'label' => __( 'See the 4 templates', 'wcssc' ),
							'url'   => $this->url( '/features/email-templates/', 'email-templates', 'learn-more' ),
						),
					),
				),
				array(),
				DismissPolicy::for_days( 90 ),
				10,
				true
			),
			new Prompt(
				'qr-code',
				'share-channels',
				'line',
				array(
					'chip'    => __( 'PRO', 'wcssc' ),
					'title'   => __( 'QR code', 'wcssc' ),
					'text'    => __( 'Shoppers scan a cart on another device, and you can print it for your counter.', 'wcssc' ),
					'actions' => array(
						array(
							'label' => __( 'Learn more', 'wcssc' ),
							'url'   => $this->url( '/features/cart-qr-code/', 'qr-code' ),
						),
					),
				),
				array(),
				null,
				10,
				true
			),
			new Prompt(
				'cart-builder',
				'carts-list',
				'popover',
				array(
					'trigger' => __( 'Create a cart for a customer', 'wcssc' ),
					'chip'    => __( 'PRO', 'wcssc' ),
					'after'   => '.wrap .page-title-action, .wrap .wp-heading-inline',
					'image'   => self::image( 'cart-builder.svg' ),
					'title'   => __( 'Build a cart for a customer, send one link', 'wcssc' ),
					'text'    => __( 'Pick products and quantities, add a coupon, choose the link and who can open it. Your customer gets a cart that’s ready to check out.', 'wcssc' ),
					'actions' => array(
						array(
							'label' => __( 'Get Cart Builder', 'wcssc' ),
							'url'   => $this->url( '/pricing.html', 'cart-builder' ),
							'style' => 'primary',
						),
						array(
							'label' => __( 'How it works', 'wcssc' ),
							'url'   => $this->url( '/features/cart-builder/', 'cart-builder', 'learn-more' ),
						),
					),
				),
				array(),
				null,
				10,
				true
			),
		);
	}
}
