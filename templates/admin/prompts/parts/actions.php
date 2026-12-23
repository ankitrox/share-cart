<?php
/**
 * Buttons and links of a prompt.
 *
 * @package Ankit\WCSSC
 *
 * @var array<string, mixed> $wcssc_prompt Prepared prompt (see Admin\Prompts\PromptView).
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $wcssc_prompt['actions'] ) ) {
	return;
}

$wcssc_classes = array(
	'primary'   => 'wcssc-prompt__button',
	'teal'      => 'wcssc-prompt__button wcssc-prompt__button--teal',
	'link'      => 'wcssc-prompt__link',
	'secondary' => 'wcssc-prompt__secondary',
	'muted'     => 'wcssc-prompt__secondary wcssc-prompt__secondary--muted',
);
?>
<div class="wcssc-prompt__actions">
	<?php foreach ( $wcssc_prompt['actions'] as $wcssc_action ) : ?>
		<a
			href="<?php echo esc_url( $wcssc_action['url'] ); ?>"
			class="<?php echo esc_attr( $wcssc_classes[ $wcssc_action['style'] ] ); ?>"
			<?php foreach ( $wcssc_action['attributes'] as $wcssc_name => $wcssc_value ) : ?>
				<?php echo esc_attr( $wcssc_name ); ?>="<?php echo esc_attr( $wcssc_value ); ?>"
			<?php endforeach; ?>
			<?php if ( $wcssc_action['external'] ) : ?>
				target="_blank" rel="noopener"
			<?php endif; ?>
		>
			<?php echo esc_html( $wcssc_action['label'] ); ?>
			<?php if ( $wcssc_action['external'] ) : ?>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'wcssc' ); ?></span>
			<?php endif; ?>
		</a>
	<?php endforeach; ?>
</div>
