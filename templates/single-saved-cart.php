<?php
/**
 * Shared / saved cart page content.
 *
 * Override it by copying this file to yourtheme/woocommerce/single-saved-cart.php
 * (or yourtheme/single-saved-cart.php, as in 2.x).
 *
 * Available variables:
 *
 * @var string                     $content     Cart description (saved carts).
 * @var array                      $cart        Lines in WooCommerce cart item format; 'data' is the live WC_Product.
 * @var string                     $load_url    URL that loads this cart into the visitor's cart.
 * @var int                        $unavailable Number of lines whose product no longer exists.
 * @var string                     $summary     One sentence about the cart, e.g. "3 items from Store, estimated total $120.00." (since 3.1.1).
 * @var \Ankit\WCSSC\Domain\SharedCart $shared_cart The cart.
 * @var array                      $template_vars Extra variables from the wcssc_shared_cart_template_vars filter.
 *
 * @package Ankit\WCSSC
 * @version 3.1.1
 */

defined( 'ABSPATH' ) || exit;

$wcssc_total = 0.0;
?>
<div class="woocommerce wcssc-shared-cart">

	<?php if ( '' !== trim( wp_strip_all_tags( $content ) ) ) : ?>
		<div class="wcssc-shared-cart__description">
			<?php echo wp_kses_post( wpautop( $content ) ); ?>
		</div>
	<?php endif; ?>

	<?php if ( empty( $cart ) ) : ?>
		<p class="woocommerce-info"><?php esc_html_e( 'The products in this cart are no longer available.', 'wcssc' ); ?></p>
	<?php else : ?>

		<table class="shop_table shop_table_responsive cart wcssc-shared-cart__table" cellspacing="0">
			<?php if ( ! empty( $summary ) ) : ?>
				<caption class="screen-reader-text wcssc-shared-cart__summary"><?php echo esc_html( $summary ); ?></caption>
			<?php endif; ?>
			<thead>
				<tr>
					<th class="product-thumbnail"><span class="screen-reader-text"><?php esc_html_e( 'Image', 'wcssc' ); ?></span></th>
					<th class="product-name"><?php esc_html_e( 'Product', 'wcssc' ); ?></th>
					<th class="product-price"><?php esc_html_e( 'Price', 'wcssc' ); ?></th>
					<th class="product-quantity"><?php esc_html_e( 'Quantity', 'wcssc' ); ?></th>
					<th class="product-subtotal"><?php esc_html_e( 'Subtotal', 'wcssc' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php
			foreach ( $cart as $cart_item_key => $cart_item ) :
				/** Product. @var WC_Product $_product */
				$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );

				if ( ! $_product || ! apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
					continue;
				}

				$wcssc_qty       = $_product->is_sold_individually() ? 1 : (int) $cart_item['quantity'];
				$wcssc_price     = (float) wc_get_price_to_display( $_product );
				$wcssc_total    += $wcssc_price * $wcssc_qty;
				$wcssc_permalink = $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '';
				$wcssc_available = $_product->is_purchasable() && $_product->is_in_stock();
				?>
				<tr class="wcssc-shared-cart__item<?php echo $wcssc_available ? '' : ' is-unavailable'; ?>">
					<td class="product-thumbnail">
						<?php
						$wcssc_thumb = $_product->get_image( 'woocommerce_thumbnail' );
						echo $wcssc_permalink ? '<a href="' . esc_url( $wcssc_permalink ) . '">' . wp_kses_post( $wcssc_thumb ) . '</a>' : wp_kses_post( $wcssc_thumb );
						?>
					</td>
					<td class="product-name" data-title="<?php esc_attr_e( 'Product', 'wcssc' ); ?>">
						<?php
						echo $wcssc_permalink ? '<a href="' . esc_url( $wcssc_permalink ) . '">' . esc_html( $_product->get_name() ) . '</a>' : esc_html( $_product->get_name() );
						echo wc_get_formatted_cart_item_data( $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						if ( ! $wcssc_available ) {
							echo '<p class="wcssc-shared-cart__unavailable">' . esc_html__( 'Currently unavailable', 'wcssc' ) . '</p>';
						}
						?>
					</td>
					<td class="product-price" data-title="<?php esc_attr_e( 'Price', 'wcssc' ); ?>">
						<?php echo wp_kses_post( wc_price( $wcssc_price ) ); ?>
					</td>
					<td class="product-quantity" data-title="<?php esc_attr_e( 'Quantity', 'wcssc' ); ?>">
						<?php echo esc_html( (string) $wcssc_qty ); ?>
					</td>
					<td class="product-subtotal" data-title="<?php esc_attr_e( 'Subtotal', 'wcssc' ); ?>">
						<?php echo wp_kses_post( wc_price( $wcssc_price * $wcssc_qty ) ); ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
			<tfoot>
				<tr class="wcssc-shared-cart__total">
					<th colspan="4"><?php esc_html_e( 'Estimated total', 'wcssc' ); ?></th>
					<td data-title="<?php esc_attr_e( 'Estimated total', 'wcssc' ); ?>"><?php echo wp_kses_post( wc_price( $wcssc_total ) ); ?></td>
				</tr>
			</tfoot>
		</table>

		<?php if ( $unavailable > 0 ) : ?>
			<p class="woocommerce-info">
				<?php
				/* translators: %d: number of products. */
				echo esc_html( sprintf( _n( '%d product in this cart no longer exists.', '%d products in this cart no longer exist.', $unavailable, 'wcssc' ), $unavailable ) );
				?>
			</p>
		<?php endif; ?>

		<?php
		/**
		 * Fires below the product table of a shared cart.
		 *
		 * @since 3.0.0
		 *
		 * @param \Ankit\WCSSC\Domain\SharedCart $shared_cart Cart.
		 */
		do_action( 'wcssc_after_shared_cart_items', $shared_cart );
		?>

		<p class="wcssc-shared-cart__note"><?php esc_html_e( 'Prices and availability are current and may differ from when the cart was shared.', 'wcssc' ); ?></p>

		<div class="wcssc-shared-cart__actions">
			<a class="button alt wp-element-button wcssc-load-cart" href="<?php echo esc_url( $load_url ); ?>" rel="nofollow">
				<?php esc_html_e( 'Add these products to my cart', 'wcssc' ); ?>
			</a>
		</div>

	<?php endif; ?>
</div>
