<?php
/**
 * Picture of a prompt.
 *
 * @package Ankit\WCSSC
 *
 * @var array<string, mixed> $wcssc_prompt Prepared prompt (see Admin\Prompts\PromptView).
 */

defined( 'ABSPATH' ) || exit;

if ( '' === $wcssc_prompt['image'] ) {
	return;
}
?>
<div class="wcssc-prompt__media">
	<img src="<?php echo esc_url( $wcssc_prompt['image'] ); ?>" alt="<?php echo esc_attr( $wcssc_prompt['image_alt'] ); ?>" loading="lazy" decoding="async">
</div>
