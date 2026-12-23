<?php
/**
 * Card prompt: a tinted box next to the feature it is about.
 *
 * @package Ankit\WCSSC
 *
 * @var array<string, mixed> $wcssc_prompt Prepared prompt (see Admin\Prompts\PromptView).
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wcssc-prompt wcssc-prompt--card" <?php require __DIR__ . '/parts/attributes.php'; ?>>
	<?php require __DIR__ . '/parts/media.php'; ?>
	<?php require __DIR__ . '/parts/body.php'; ?>
	<?php require __DIR__ . '/parts/close.php'; ?>
</div>
