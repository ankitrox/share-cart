<?php
/**
 * Text of a prompt: eyebrow, chip, title, text, actions and note.
 *
 * @package Ankit\WCSSC
 *
 * @var array<string, mixed> $wcssc_prompt Prepared prompt (see Admin\Prompts\PromptView).
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wcssc-prompt__body">
	<?php if ( '' !== $wcssc_prompt['eyebrow'] ) : ?>
		<p class="wcssc-prompt__eyebrow"><?php echo esc_html( $wcssc_prompt['eyebrow'] ); ?></p>
	<?php endif; ?>
	<?php if ( '' !== $wcssc_prompt['title'] ) : ?>
		<p class="wcssc-prompt__title">
			<?php if ( '' !== $wcssc_prompt['chip'] ) : ?>
				<span class="wcssc-prompt__chip"><?php echo esc_html( $wcssc_prompt['chip'] ); ?></span>
			<?php endif; ?>
			<?php echo esc_html( $wcssc_prompt['title'] ); ?>
		</p>
	<?php endif; ?>
	<?php if ( '' !== $wcssc_prompt['text'] ) : ?>
		<p class="wcssc-prompt__text"><?php echo wp_kses( $wcssc_prompt['text'], \Ankit\WCSSC\Admin\Prompts\PromptView::TEXT_HTML ); ?></p>
	<?php endif; ?>
	<?php require __DIR__ . '/actions.php'; ?>
	<?php if ( '' !== $wcssc_prompt['note'] ) : ?>
		<p class="wcssc-prompt__note"><?php echo esc_html( $wcssc_prompt['note'] ); ?></p>
	<?php endif; ?>
</div>
