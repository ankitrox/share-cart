<?php
/**
 * Plugin Name: WCSSC extension example (test fixture)
 * Description: Exercises the extension points of Save and Share Cart. Never shipped: copy it to wp-content/mu-plugins/ for manual or e2e tests, then remove it.
 *
 * @package Ankit\WCSSC
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wcssc_loaded',
	static function () {
		// Add-ons check the extension API version before they hook in.
		if ( ! defined( 'Ankit\WCSSC\Plugin::API_VERSION' ) || 1 !== \Ankit\WCSSC\Plugin::API_VERSION ) {
			return;
		}

		// Admin tab rendered inside WooCommerce > Share Cart.
		add_filter(
			'wcssc_admin_tabs',
			static function ( array $tabs ) {
				$tabs['example'] = array(
					'label'  => 'Example',
					'render' => static function () {
						echo '<p class="wcssc-example-tab">Example tab content.</p>';
					},
				);
				return $tabs;
			}
		);

		// Settings section with one field.
		add_filter(
			'wcssc_settings_sections',
			static function ( array $sections ) {
				$sections['example'] = 'Example';
				return $sections;
			}
		);
		add_filter(
			'wcssc_settings_fields_example',
			static function () {
				return array(
					array(
						'name' => 'Example',
						'type' => 'title',
						'id'   => 'wcssc_example_title',
					),
					array(
						'name'    => 'Example option',
						'type'    => 'text',
						'id'      => 'wcssc_example_option',
						'default' => '',
					),
					array(
						'type' => 'sectionend',
						'id'   => 'wcssc_example_title',
					),
				);
			}
		);

		// Every new cart gets an attribute.
		add_filter(
			'wcssc_prepare_cart',
			static function ( $cart, $context ) {
				return $cart->with_attribute( 'example.context', $context );
			},
			10,
			2
		);

		// Carts with example.blocked = yes cannot be viewed or loaded.
		add_filter(
			'wcssc_cart_access',
			static function ( $access, $cart ) {
				return 'yes' === $cart->attribute( 'example.blocked' ) ? new WP_Error( 'example_blocked', 'This example link is blocked.' ) : $access;
			},
			10,
			2
		);
		add_filter(
			'wcssc_cart_access_denied_content',
			static function ( $html ) {
				return $html . '<p class="wcssc-example-denied">Custom denied content.</p>';
			}
		);

		// Template and REST additions.
		add_action(
			'wcssc_after_shared_cart_items',
			static function () {
				echo '<p class="wcssc-example-note">Example extension note.</p>';
			}
		);
		add_filter(
			'wcssc_rest_cart_response',
			static function ( array $payload, $cart ) {
				$payload['example_context'] = $cart->attribute( 'example.context' );
				return $payload;
			},
			10,
			2
		);

		// A custom event type, recorded on every shared cart view.
		add_filter(
			'wcssc_event_types',
			static function ( array $types ) {
				$types[] = 'example_ping';
				return $types;
			}
		);
		add_action(
			'wcssc_cart_viewed',
			static function ( $cart ) {
				wcssc()->get( \Ankit\WCSSC\Application\Analytics\EventRecorder::class )->record(
					\Ankit\WCSSC\Domain\Event::create( 'example_ping', (int) $cart->id() )
				);
			}
		);
	}
);
