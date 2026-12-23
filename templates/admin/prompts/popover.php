<?php
/**
 * Popover prompt: a button that opens a card (the browser's popover, no script needed).
 *
 * @package Ankit\WCSSC
 *
 * @var array<string, mixed> $wcssc_prompt Prepared prompt (see Admin\Prompts\PromptView).
 */

defined( 'ABSPATH' ) || exit;

$wcssc_panel = 'wcssc-prompt-' . $wcssc_prompt['id'];
?>
<div class="wcssc-prompt wcssc-prompt--popover" <?php require __DIR__ . '/parts/attributes.php'; ?>>
	<button type="button" class="wcssc-prompt__trigger" popovertarget="<?php echo esc_attr( $wcssc_panel ); ?>">
		<?php echo esc_html( '' !== $wcssc_prompt['trigger'] ? $wcssc_prompt['trigger'] : $wcssc_prompt['title'] ); ?>
		<?php if ( '' !== $wcssc_prompt['chip'] ) : ?>
			<span class="wcssc-prompt__chip"><?php echo esc_html( $wcssc_prompt['chip'] ); ?></span>
		<?php endif; ?>
	</button>
	<div id="<?php echo esc_attr( $wcssc_panel ); ?>" class="wcssc-prompt__panel" popover>
		<?php require __DIR__ . '/parts/media.php'; ?>
		<?php
		$wcssc_prompt['chip'] = '';
		require __DIR__ . '/parts/body.php';
		?>
		<button type="button" class="wcssc-prompt__close" popovertarget="<?php echo esc_attr( $wcssc_panel ); ?>" popovertargetaction="hide" aria-label="<?php esc_attr_e( 'Close', 'wcssc' ); ?>"><span aria-hidden="true">&times;</span></button>
	</div>
</div>
