<?php
/**
 * WooCommerce > Share Cart > Pro, shown until Pro is installed.
 *
 * @package Ankit\WCSSC
 *
 * @var string                              $wcssc_banner      Banner HTML (escaped).
 * @var array<int, array<string, string>>   $wcssc_features    Features: icon, title, text, link, url.
 * @var array<int, array{0:string,1:string}> $wcssc_facts       Title and text.
 * @var string                              $wcssc_account_url Customer account URL.
 */

defined( 'ABSPATH' ) || exit;

$wcssc_icons = array(
	'cart-builder' => '<path d="M3 4h2l2.4 11h11l2-8H6.2"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/><path d="M14 3v6M11 6h6"/>',
	'email'        => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
	'qr-code'      => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3M21 14v7h-7"/>',
	'coupon'       => '<path d="M3 9a2 2 0 0 0 0 6v3h18v-3a2 2 0 0 1 0-6V6H3z"/><path d="M10 9l4 6"/>',
);
$wcssc_svg   = array(
	'svg'    => array(
		'width'           => true,
		'height'          => true,
		'viewbox'         => true,
		'fill'            => true,
		'stroke'          => true,
		'stroke-width'    => true,
		'stroke-linecap'  => true,
		'stroke-linejoin' => true,
		'aria-hidden'     => true,
		'focusable'       => true,
	),
	'path'   => array( 'd' => true ),
	'rect'   => array(
		'x'      => true,
		'y'      => true,
		'width'  => true,
		'height' => true,
		'rx'     => true,
	),
	'circle' => array(
		'cx' => true,
		'cy' => true,
		'r'  => true,
	),
);
?>
<div class="wcssc-pro-tab">
	<?php echo $wcssc_banner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the prompt template. ?>

	<div class="wcssc-pro-tab__features">
		<?php foreach ( $wcssc_features as $wcssc_feature ) : ?>
			<div class="wcssc-pro-tab__feature">
				<span class="wcssc-pro-tab__icon">
					<?php
					echo wp_kses(
						'<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $wcssc_icons[ $wcssc_feature['icon'] ] . '</svg>',
						$wcssc_svg
					);
					?>
				</span>
				<div>
					<h2><?php echo esc_html( $wcssc_feature['title'] ); ?></h2>
					<p><?php echo esc_html( $wcssc_feature['text'] ); ?></p>
					<a href="<?php echo esc_url( $wcssc_feature['url'] ); ?>" target="_blank" rel="noopener">
						<?php echo esc_html( $wcssc_feature['link'] ); ?> <span aria-hidden="true">&rarr;</span>
						<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'wcssc' ); ?></span>
					</a>
				</div>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="wcssc-pro-tab__facts">
		<?php foreach ( $wcssc_facts as $wcssc_fact ) : ?>
			<div class="wcssc-pro-tab__fact">
				<strong><?php echo esc_html( $wcssc_fact[0] ); ?></strong>
				<span><?php echo esc_html( $wcssc_fact[1] ); ?></span>
			</div>
		<?php endforeach; ?>
	</div>

	<p class="wcssc-pro-tab__account">
		<?php esc_html_e( 'Already bought Pro?', 'wcssc' ); ?>
		<a href="<?php echo esc_url( $wcssc_account_url ); ?>" target="_blank" rel="noopener">
			<?php esc_html_e( 'Download it from your account', 'wcssc' ); ?>
			<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'wcssc' ); ?></span>
		</a>
		<?php esc_html_e( 'and upload it under Plugins › Add Plugin.', 'wcssc' ); ?>
	</p>
</div>
