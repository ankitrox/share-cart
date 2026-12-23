<?php
/**
 * Renders prompts.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin\Prompts;

use Ankit\WCSSC\Application\Prompts\PromptActions;
use Ankit\WCSSC\Domain\Prompts\Prompt;
use Ankit\WCSSC\Frontend\Assets;

defined( 'ABSPATH' ) || exit;

/**
 * Turns a prompt's data into the variables of its template in
 * templates/admin/prompts/<view>.php, renders it, and loads the prompt styles and
 * script. Data keys (all optional): eyebrow, title, text (a little HTML), note,
 * chip, image, image_alt, trigger (popover button), close_label, confirm, after
 * (CSS selectors to move the prompt after), and actions: a list of label, url,
 * style (primary, teal, link, secondary, muted) and, for buttons that close the
 * prompt, action (close, snooze, forever) and days. A text value may be a Closure
 * returning the text, run only when the prompt is shown.
 */
final class PromptView {

	const STYLES = array( 'primary', 'teal', 'link', 'secondary', 'muted' );

	/**
	 * HTML allowed in text.
	 */
	const TEXT_HTML = array(
		'a'      => array( 'href' => true ),
		'strong' => array(),
		'em'     => array(),
		'code'   => array(),
		'br'     => array(),
	);

	/**
	 * Builds the no-JS URL of a prompt button: ( id, action, days ) => string.
	 *
	 * @var callable
	 */
	private $dismiss_url;

	/**
	 * Constructor.
	 *
	 * @param callable|null $dismiss_url ( string $id, string $action, int $days ) => string; DismissLink::url by default.
	 */
	public function __construct( ?callable $dismiss_url = null ) {
		$this->dismiss_url = $dismiss_url ?? array( DismissLink::class, 'url' );
	}

	/**
	 * HTML of a prompt.
	 *
	 * @param Prompt $prompt Prompt.
	 */
	public function render( Prompt $prompt ): string {
		$template = WCSSC_PATH . 'templates/admin/prompts/' . $prompt->view() . '.php';

		if ( ! file_exists( $template ) ) {
			return '';
		}

		wp_enqueue_style( Assets::PROMPTS );
		wp_enqueue_script( Assets::PROMPTS );

		$wcssc_prompt = $this->prepare( $prompt );

		ob_start();
		include $template;

		return (string) ob_get_clean();
	}

	/**
	 * Template variables.
	 *
	 * @param Prompt $prompt Prompt.
	 * @return array<string, mixed>
	 */
	public function prepare( Prompt $prompt ): array {
		$data = $prompt->data();
		$id   = $prompt->id();

		$text = static function ( string $key ) use ( $data ): string {
			$value = $data[ $key ] ?? '';

			// Text that depends on the store (e.g. a count) is computed when shown.
			if ( $value instanceof \Closure ) {
				$value = $value();
			}

			return is_scalar( $value ) ? (string) $value : '';
		};

		$actions = array();
		foreach ( is_array( $data['actions'] ?? null ) ? $data['actions'] : array() as $action ) {
			$prepared = is_array( $action ) ? $this->prepare_action( $id, $action ) : null;

			if ( null !== $prepared ) {
				$actions[] = $prepared;
			}
		}

		$close = null;
		if ( $prompt->is_dismissible() ) {
			$close = array(
				'url'   => (string) call_user_func( $this->dismiss_url, $id, PromptActions::CLOSE, 0 ),
				'label' => '' !== $text( 'close_label' ) ? $text( 'close_label' ) : __( 'Dismiss', 'wcssc' ),
			);
		}

		return array(
			'id'        => $id,
			'view'      => $prompt->view(),
			'eyebrow'   => $text( 'eyebrow' ),
			'title'     => $text( 'title' ),
			'text'      => wp_kses( $text( 'text' ), self::TEXT_HTML ),
			'note'      => $text( 'note' ),
			'chip'      => $text( 'chip' ),
			'image'     => $text( 'image' ),
			'image_alt' => $text( 'image_alt' ),
			'trigger'   => $text( 'trigger' ),
			'after'     => $text( 'after' ),
			'confirm'   => ! empty( $data['confirm'] ),
			'close'     => $close,
			'actions'   => $actions,
		);
	}

	/**
	 * One action, or null if it has no label or nowhere to go.
	 *
	 * @param string               $id     Prompt id.
	 * @param array<string, mixed> $action Action data.
	 * @return array{label: string, url: string, style: string, external: bool, attributes: array<string, string>}|null
	 */
	private function prepare_action( string $id, array $action ): ?array {
		$label = isset( $action['label'] ) && is_scalar( $action['label'] ) ? (string) $action['label'] : '';
		$style = isset( $action['style'] ) && in_array( $action['style'], self::STYLES, true ) ? (string) $action['style'] : 'link';
		$type  = isset( $action['action'] ) && is_string( $action['action'] ) ? $action['action'] : '';
		$days  = isset( $action['days'] ) ? (int) $action['days'] : 0;

		if ( '' === $label ) {
			return null;
		}

		// A button that closes, snoozes or hides the prompt.
		if ( in_array( $type, array( PromptActions::CLOSE, PromptActions::SNOOZE, PromptActions::FOREVER ), true ) ) {
			if ( PromptActions::SNOOZE === $type && ( $days < 1 || $days > PromptActions::MAX_SNOOZE_DAYS ) ) {
				return null;
			}

			$attributes = array( 'data-wcssc-prompt-action' => $type );
			if ( PromptActions::SNOOZE === $type ) {
				$attributes['data-wcssc-prompt-days'] = (string) $days;
			}

			return array(
				'label'      => $label,
				'url'        => (string) call_user_func( $this->dismiss_url, $id, $type, $days ),
				'style'      => $style,
				'external'   => false,
				'attributes' => $attributes,
			);
		}

		$url = isset( $action['url'] ) && is_string( $action['url'] ) ? $action['url'] : '';

		if ( '' === $url ) {
			return null;
		}

		$host = wp_parse_url( $url, PHP_URL_HOST );

		return array(
			'label'      => $label,
			'url'        => $url,
			'style'      => $style,
			'external'   => is_string( $host ) && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host,
			'attributes' => array(),
		);
	}
}
