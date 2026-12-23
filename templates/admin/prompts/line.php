<?php
/**
 * Line prompt: one sentence among settings.
 *
 * @package Ankit\WCSSC
 *
 * @var array<string, mixed> $wcssc_prompt Prepared prompt (see Admin\Prompts\PromptView).
 */

defined( 'ABSPATH' ) || exit;
?>
<p class="wcssc-prompt wcssc-prompt--line" <?php require __DIR__ . '/parts/attributes.php'; ?>>
	<?php if ( '' !== $wcssc_prompt['chip'] ) : ?>
		<span class="wcssc-prompt__chip"><?php echo esc_html( $wcssc_prompt['chip'] ); ?></span>
	<?php endif; ?>
	<?php if ( '' !== $wcssc_prompt['title'] ) : ?>
		<strong class="wcssc-prompt__title"><?php echo esc_html( $wcssc_prompt['title'] ); ?></strong>
	<?php endif; ?>
	<span class="wcssc-prompt__text"><?php echo wp_kses( $wcssc_prompt['text'], \Ankit\WCSSC\Admin\Prompts\PromptView::TEXT_HTML ); ?></span>
	<?php foreach ( $wcssc_prompt['actions'] as $wcssc_action ) : ?>
		<a
			href="<?php echo esc_url( $wcssc_action['url'] ); ?>"
			class="wcssc-prompt__link"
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
</p>
