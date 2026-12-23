<?php
/**
 * Close button of a prompt.
 *
 * @package Ankit\WCSSC
 *
 * @var array<string, mixed> $wcssc_prompt Prepared prompt (see Admin\Prompts\PromptView).
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $wcssc_prompt['close'] ) ) {
	return;
}
?>
<a
	href="<?php echo esc_url( $wcssc_prompt['close']['url'] ); ?>"
	class="wcssc-prompt__close"
	data-wcssc-prompt-action="close"
	aria-label="<?php echo esc_attr( $wcssc_prompt['close']['label'] ); ?>"
	title="<?php echo esc_attr( $wcssc_prompt['close']['label'] ); ?>"
><span aria-hidden="true">&times;</span></a>
