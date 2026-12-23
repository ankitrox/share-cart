<?php
/**
 * Notice prompt: a WordPress admin notice.
 *
 * @package Ankit\WCSSC
 *
 * @var array<string, mixed> $wcssc_prompt Prepared prompt (see Admin\Prompts\PromptView).
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="notice wcssc-prompt wcssc-prompt--notice" <?php require __DIR__ . '/parts/attributes.php'; ?>>
	<?php require __DIR__ . '/parts/media.php'; ?>
	<?php require __DIR__ . '/parts/body.php'; ?>
	<?php require __DIR__ . '/parts/close.php'; ?>
</div>
