<?php
/**
 * The page a shared cart link opens.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Frontend;

use Ankit\WCSSC\Application\LinkPreviewText;
use Ankit\WCSSC\Application\ShareCartService;
use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\Attribution;
use Ankit\WCSSC\Domain\SharedCart;
use Ankit\WCSSC\Infrastructure\PostType;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Replaces the post content with the cart table, keeps shared carts out of search
 * engines and adds link-preview tags.
 */
final class SharedCartPage implements Hookable {

	/**
	 * Repository.
	 *
	 * @var CartRepository
	 */
	private $carts;

	/**
	 * Share service.
	 *
	 * @var ShareCartService
	 */
	private $share;

	/**
	 * Settings.
	 *
	 * @var SettingsRepository
	 */
	private $settings;

	/**
	 * Link preview title and description.
	 *
	 * @var LinkPreviewText
	 */
	private $preview;

	/**
	 * Cart of the current request.
	 *
	 * @var SharedCart|null|false False until looked up.
	 */
	private $current = false;

	/**
	 * Re-entrancy guard for the_content.
	 *
	 * @var bool
	 */
	private $rendering = false;

	/**
	 * Constructor.
	 *
	 * @param CartRepository     $carts    Repository.
	 * @param ShareCartService   $share    Share service.
	 * @param SettingsRepository $settings Settings.
	 * @param LinkPreviewText    $preview  Link preview title and description.
	 */
	public function __construct( CartRepository $carts, ShareCartService $share, SettingsRepository $settings, LinkPreviewText $preview ) {
		$this->carts    = $carts;
		$this->share    = $share;
		$this->settings = $settings;
		$this->preview  = $preview;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_filter( 'the_content', array( $this, 'content' ), 99 );
		add_filter( 'the_title', array( $this, 'title' ), 10, 2 );
		add_filter( 'wp_robots', array( $this, 'robots' ) );
		add_action( 'wp_head', array( $this, 'open_graph' ), 5 );
		add_filter( 'document_title_parts', array( $this, 'document_title' ) );
		add_action( 'template_redirect', array( $this, 'track_view' ), 20 );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_filter( 'render_block', array( $this, 'hide_post_meta_blocks' ), 10, 2 );
	}

	/**
	 * The cart shown on this request, if any.
	 */
	public function current(): ?SharedCart {
		if ( false === $this->current ) {
			$this->current = is_singular( PostType::NAME ) ? $this->carts->find( (int) get_queried_object_id() ) : null;
		}

		return $this->current;
	}

	/**
	 * Renders the cart in place of the post content.
	 *
	 * @param string $content Post content.
	 */
	public function content( $content ) {
		$cart = $this->current();

		if ( $this->rendering || ! $cart || (int) get_the_ID() !== $cart->id() ) {
			return $content;
		}

		$this->rendering = true;
		$access          = $this->share->check_access( $cart, 'view' );
		$html            = true === $access ? $this->render( $cart, (string) $content ) : $this->denied( $cart, $access );
		$this->rendering = false;

		return $html;
	}

	/**
	 * Content shown when an extension blocks access to a cart.
	 *
	 * @param SharedCart $cart  Cart.
	 * @param \WP_Error  $error Reason.
	 */
	private function denied( SharedCart $cart, \WP_Error $error ): string {
		$html = '<div class="woocommerce wcssc-shared-cart wcssc-shared-cart--denied"><p class="woocommerce-info">' . esc_html( $error->get_error_message() ) . '</p></div>';

		/**
		 * Filters what visitors see when access to a cart is blocked, e.g. a password form.
		 *
		 * @since 3.0.0
		 *
		 * @param string     $html  HTML.
		 * @param \WP_Error  $error Reason, from the wcssc_cart_access filter.
		 * @param SharedCart $cart  Cart.
		 */
		return (string) apply_filters( 'wcssc_cart_access_denied_content', $html, $error, $cart );
	}

	/**
	 * Channel and UTM tags of the current request.
	 */
	public function request_attribution(): Attribution {
		return Attribution::from_query( wp_unslash( $_GET ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tracking parameters, sanitized by Attribution.
	}

	/**
	 * Renders the template. Themes can override it with single-saved-cart.php or
	 * woocommerce/single-saved-cart.php.
	 *
	 * @param SharedCart $shared_cart Cart.
	 * @param string     $content     Description.
	 */
	public function render( SharedCart $shared_cart, string $content ): string {
		$template = locate_template( array( 'woocommerce/single-saved-cart.php', 'single-saved-cart.php' ) );

		if ( ! $template ) {
			$template = WCSSC_PATH . 'templates/single-saved-cart.php';
		}

		/**
		 * Filters the shared cart template path.
		 *
		 * @since 3.0.0
		 */
		$template = apply_filters( 'wcssc_shared_cart_template', $template, $shared_cart );

		// Variables available to the template. $cart and $load_url keep their 2.x meaning.
		$cart        = $this->legacy_items( $shared_cart );
		$load_url    = $this->share->load_url( $shared_cart, $this->request_attribution() );
		$unavailable = count( $shared_cart->items() ) - count( $cart );

		/**
		 * Filters extra variables for the shared cart template, available as $template_vars.
		 *
		 * @since 3.0.0
		 *
		 * @param array<string, mixed> $template_vars Extra variables.
		 * @param SharedCart           $shared_cart   Cart.
		 */
		$template_vars = (array) apply_filters( 'wcssc_shared_cart_template_vars', array(), $shared_cart );

		ob_start();

		/**
		 * Fires before the shared cart template, also with theme overrides.
		 *
		 * @since 3.0.0
		 *
		 * @param SharedCart $shared_cart Cart.
		 */
		do_action( 'wcssc_before_shared_cart', $shared_cart );

		include $template;

		/**
		 * Fires after the shared cart template, also with theme overrides.
		 *
		 * @since 3.0.0
		 *
		 * @param SharedCart $shared_cart Cart.
		 */
		do_action( 'wcssc_after_shared_cart', $shared_cart );

		return (string) ob_get_clean();
	}

	/**
	 * Items in the 2.x template format: WooCommerce cart items with a live product in 'data'.
	 * Lines whose product no longer exists are left out.
	 *
	 * @param SharedCart $shared_cart Cart.
	 * @return array<string, array<string, mixed>>
	 */
	private function legacy_items( SharedCart $shared_cart ): array {
		$items = array();

		foreach ( $shared_cart->items() as $index => $item ) {
			$product = wc_get_product( $item->purchasable_id() );

			if ( ! $product || ! $product->exists() ) {
				continue;
			}

			$items[ 'wcssc_' . $index ] = array_merge(
				$item->cart_item_data(),
				array(
					'key'          => 'wcssc_' . $index,
					'product_id'   => $item->product_id(),
					'variation_id' => $item->variation_id(),
					'variation'    => $item->variation(),
					'quantity'     => $item->quantity(),
					'data'         => $product,
				)
			);
		}

		return $items;
	}

	/**
	 * 2.x titled shared carts "Shared cart - <hash>"; show the configured title
	 * instead, or what wcssc_cart_display_title returns.
	 *
	 * @param string $title Title.
	 * @param int    $id    Post id.
	 */
	public function title( $title, $id = 0 ) {
		if ( is_admin() || ! $id || PostType::NAME !== get_post_type( $id ) ) {
			return $title;
		}

		if ( SharedCart::STATUS_SHARED !== get_post_status( $id ) && ! has_filter( 'wcssc_cart_display_title' ) ) {
			return $title;
		}

		$current = $this->current();
		$cart    = $current && $current->id() === (int) $id ? $current : $this->carts->find( (int) $id );

		if ( ! $cart ) {
			return $title;
		}

		return esc_html( $this->share->display_title( $cart ) );
	}

	/**
	 * Shared carts are private by nature: keep them out of search engines.
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public function robots( $robots ) {
		if ( is_singular( PostType::NAME ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}

		return $robots;
	}

	/**
	 * Open Graph tags so links look good in chats and social posts.
	 */
	public function open_graph(): void {
		$cart = $this->current();

		if ( ! $cart || ! $this->settings->open_graph_enabled() || true !== $this->share->check_access( $cart, 'view' ) ) {
			return;
		}

		$image = $this->open_graph_image( $cart );

		$site        = (string) get_bloginfo( 'name' );
		$names       = $this->product_names( $cart );
		$title       = $this->preview->title( $cart, $names, $site );
		$description = $this->preview->description( $cart, $names, $site );

		if ( '' !== $description ) {
			printf( "<meta name=\"description\" content=\"%s\" />\n", esc_attr( $description ) );
		}

		printf( "<meta property=\"og:type\" content=\"website\" />\n<meta property=\"og:site_name\" content=\"%s\" />\n<meta property=\"og:title\" content=\"%s\" />\n<meta property=\"og:description\" content=\"%s\" />\n<meta property=\"og:url\" content=\"%s\" />\n", esc_attr( $site ), esc_attr( $title ), esc_attr( $description ), esc_url( $this->share->url( $cart ) ) );

		if ( ! empty( $image['url'] ) ) {
			printf( "<meta property=\"og:image\" content=\"%s\" />\n", esc_url( (string) $image['url'] ) );

			if ( ! empty( $image['width'] ) && ! empty( $image['height'] ) ) {
				printf( "<meta property=\"og:image:width\" content=\"%d\" />\n<meta property=\"og:image:height\" content=\"%d\" />\n", (int) $image['width'], (int) $image['height'] );
			}

			// Images without alt text are described by the preview title.
			printf( "<meta property=\"og:image:alt\" content=\"%s\" />\n", esc_attr( ! empty( $image['alt'] ) ? (string) $image['alt'] : $title ) );

			echo "<meta name=\"twitter:card\" content=\"summary_large_image\" />\n";
		}
	}

	/**
	 * Page title of cart pages: the link preview title, followed by the site name.
	 *
	 * @param array<string, string> $parts Title parts.
	 * @return array<string, string>
	 */
	public function document_title( $parts ) {
		$cart = $this->current();

		if ( ! $cart || ! is_array( $parts ) || true !== $this->share->check_access( $cart, 'view' ) ) {
			return $parts;
		}

		$parts['title'] = $this->preview->title( $cart, $this->product_names( $cart ), (string) get_bloginfo( 'name' ) );

		return $parts;
	}

	/**
	 * Names of the cart's products that still exist, in cart order, once each.
	 *
	 * @param SharedCart $cart Cart.
	 * @return string[]
	 */
	private function product_names( SharedCart $cart ): array {
		$names = array();

		foreach ( $cart->items() as $item ) {
			$product = wc_get_product( $item->purchasable_id() );

			if ( $product && $product->exists() ) {
				$names[ $product->get_id() ] = wp_strip_all_tags( $product->get_name() );
			}
		}

		return array_values( $names );
	}

	/**
	 * Preview image: the default image from Share Cart > Advanced, else the first
	 * product image of the cart.
	 *
	 * @param SharedCart $cart Cart.
	 * @return array{url?: string, width?: int, height?: int, alt?: string}
	 */
	private function open_graph_image( SharedCart $cart ): array {
		$image = $this->settings->open_graph_image_id() ? $this->attachment_image( $this->settings->open_graph_image_id(), 'full' ) : array();

		if ( empty( $image ) ) {
			foreach ( $cart->items() as $item ) {
				$product = wc_get_product( $item->purchasable_id() );
				if ( $product && $product->get_image_id() ) {
					$image = $this->attachment_image( (int) $product->get_image_id(), 'large' );
					break;
				}
			}
		}

		/**
		 * Filters the Open Graph image of a cart page. Return an empty array for no image.
		 *
		 * @since 3.1.0
		 *
		 * @param array{url?: string, width?: int, height?: int, alt?: string} $image Image.
		 * @param SharedCart                                                  $cart  Cart.
		 */
		return (array) apply_filters( 'wcssc_open_graph_image', $image, $cart );
	}

	/**
	 * URL, size and alt text of an attachment image.
	 *
	 * @param int    $attachment_id Attachment id.
	 * @param string $size          Image size.
	 * @return array{url?: string, width?: int, height?: int, alt?: string}
	 */
	private function attachment_image( int $attachment_id, string $size ): array {
		$src = wp_get_attachment_image_src( $attachment_id, $size );

		if ( ! $src ) {
			return array();
		}

		return array(
			'url'    => (string) $src[0],
			'width'  => (int) $src[1],
			'height' => (int) $src[2],
			'alt'    => trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ),
		);
	}

	/**
	 * Counts views (not bots, not the load redirect).
	 */
	public function track_view(): void {
		$cart = $this->current();

		if ( ! $cart || isset( $_GET['wcssc_load'] ) || isset( $_GET['load_cart'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		if ( '' === $agent || preg_match( '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram/i', $agent ) ) {
			return;
		}

		if ( true !== $this->share->check_access( $cart, 'view' ) ) {
			return;
		}

		$this->carts->increment_stat( (int) $cart->id(), 'views' );

		/**
		 * Fires when a person (not a bot) opens a cart link.
		 *
		 * @since 3.0.0
		 *
		 * @param SharedCart  $cart        Cart.
		 * @param Attribution $attribution Channel and UTM tags of the link.
		 */
		do_action( 'wcssc_cart_viewed', $cart, $this->request_attribution() );
	}

	/**
	 * Block themes print the author, date, comments and post navigation in the single
	 * template. On cart pages that would reveal who shared the cart, so those
	 * blocks are hidden, together with the words that join them ("— by", "Written
	 * by … in") and a template part left empty by that.
	 *
	 * @param string $content Block HTML.
	 * @param array  $block   Parsed block.
	 */
	public function hide_post_meta_blocks( $content, $block ) {
		if ( ! is_singular( PostType::NAME ) || empty( $block['blockName'] ) ) {
			return $content;
		}

		/**
		 * Filters the blocks hidden on shared cart pages.
		 *
		 * @since 3.0.0
		 *
		 * @param string[] $blocks Block names.
		 */
		$hidden = apply_filters(
			'wcssc_shared_cart_hidden_blocks',
			array(
				'core/post-author',
				'core/post-author-name',
				'core/post-author-biography',
				'core/post-date',
				'core/post-terms',
				'core/comments',
				'core/post-comments-form',
				'core/post-navigation-link',
				'core/avatar',
			)
		);

		if ( PostMetaBlocks::is_meta_only( $block, $hidden ) ) {
			return '';
		}

		// E.g. Twenty Twenty-Four's "post-meta" part, once its line is hidden.
		if ( 'core/template-part' === $block['blockName'] && self::is_blank( (string) $content ) ) {
			return '';
		}

		return $content;
	}

	/**
	 * Whether rendered HTML shows nothing: no text and no media.
	 *
	 * @param string $html HTML.
	 */
	private static function is_blank( string $html ): bool {
		return '' === trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) )
			&& ! preg_match( '/<(img|svg|video|iframe|picture|canvas|input|button)\b/i', $html );
	}

	/**
	 * Body class for styling.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public function body_class( $classes ) {
		if ( is_singular( PostType::NAME ) ) {
			$classes[] = 'woocommerce';
			$classes[] = 'wcssc-shared-cart-page';
		}

		return $classes;
	}
}
