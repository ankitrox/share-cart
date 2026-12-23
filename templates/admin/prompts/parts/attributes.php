<?php
/**
 * Attributes of a prompt's root element.
 *
 * @package Ankit\WCSSC
 *
 * @var array<string, mixed> $wcssc_prompt Prepared prompt (see Admin\Prompts\PromptView).
 */

defined( 'ABSPATH' ) || exit;
?>
data-wcssc-prompt="<?php echo esc_attr( $wcssc_prompt['id'] ); ?>"
<?php if ( $wcssc_prompt['confirm'] ) : ?>
	data-wcssc-prompt-confirm="1"
<?php endif; ?>
<?php if ( '' !== $wcssc_prompt['after'] ) : ?>
	data-wcssc-prompt-after="<?php echo esc_attr( $wcssc_prompt['after'] ); ?>"
<?php endif; ?>
