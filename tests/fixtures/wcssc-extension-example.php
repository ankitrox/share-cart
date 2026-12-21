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

		// Extra field of the Email form; its value reaches wcssc_share_email.
		add_filter(
			'wcssc_email_fields',
			static function ( array $fields ) {
				$fields['example_note'] = array(
					'label'      => 'Example note',
					'type'       => 'textarea',
					'max_length' => 100,
					'validate'   => static function ( $value ) {
						return false === stripos( $value, 'http' ) ? true : 'No links, please.';
					},
				);
				return $fields;
			}
		);
		add_filter(
			'wcssc_share_email',
			static function ( array $email, $cart, array $fields = array() ) {
				if ( ! empty( $fields['example_note'] ) ) {
					$email['body'] = $fields['example_note'] . "\n\n" . $email['body'];
				}
				return $email;
			},
			10,
			3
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

		// Carts with example.restricted = yes are restricted: closed unless granted.
		// Visitors with ?example_key=open are granted access.
		add_filter(
			'wcssc_prepare_cart',
			static function ( $cart ) {
				return 'yes' === $cart->attribute( 'example.restricted' ) ? $cart->with_attribute( \Ankit\WCSSC\Domain\SharedCart::ATTRIBUTE_RESTRICTED, true ) : $cart;
			}
		);
		add_filter(
			'wcssc_cart_access',
			static function ( $access, $cart ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- test fixture.
				$granted = isset( $_GET['example_key'] ) && 'open' === $_GET['example_key'];
				return $cart->is_restricted() && $granted && is_wp_error( $access ) && 'wcssc_cart_restricted' === $access->get_error_code() ? true : $access;
			},
			10,
			2
		);

		// Example links never expire, are never reused, and always replace the cart.
		add_filter(
			'wcssc_cart_expires',
			static function ( $expires, $cart ) {
				return 'yes' === $cart->attribute( 'example.keep' ) ? false : $expires;
			},
			10,
			2
		);
		add_filter(
			'wcssc_reuse_shared_cart',
			static function ( $reuse, $existing ) {
				return 'yes' === $existing->attribute( 'example.blocked' ) ? false : $reuse;
			},
			10,
			2
		);
		add_filter(
			'wcssc_load_cart_mode',
			static function ( $mode, $cart ) {
				return 'yes' === $cart->attribute( 'example.replace' ) ? 'replace' : $mode;
			},
			10,
			2
		);

		// Carts with example.named = yes show their own title and keep a description.
		add_filter(
			'wcssc_cart_display_title',
			static function ( $title, $cart ) {
				return 'yes' === $cart->attribute( 'example.named' ) && '' !== $cart->title() ? $cart->title() : $title;
			},
			10,
			2
		);
		add_filter( 'wcssc_cart_edit_show_description', '__return_true' );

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

		// Structured data: a custom property on every product, and an uptime monitor
		// that is not counted as a visitor.
		add_filter(
			'wcssc_structured_data_product',
			static function ( array $node ) {
				$node['additionalProperty'][] = array(
					'@type' => 'PropertyValue',
					'name'  => 'example',
					'value' => 'yes',
				);
				return $node;
			}
		);
		add_filter(
			'wcssc_bot_user_agents',
			static function ( $pattern ) {
				return $pattern . '|example-monitor';
			}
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

		// Front-end script that extends the share UI (API revision 3): an action
		// channel with its own dialog view, and a saved cart action.
		add_action(
			'wcssc_register_channels',
			static function ( $channels ) {
				$channels->add( new \Ankit\WCSSC\Channels\ActionChannel( 'example', 'Example', 'wcssc_example_channel', true ) );
			}
		);
		add_action(
			'init',
			static function () {
				wp_register_script( 'wcssc-example-ui', false, array( 'wp-hooks', 'wp-element' ), '1.0', array( 'in_footer' => true ) );
				wp_add_inline_script(
					'wcssc-example-ui',
					<<<'JS'
( function ( wp ) {
	var el = wp.element.createElement;
	var init = function ( api ) {
		api.registerChannel( 'example', {
			onSelect: function ( ctx ) { ctx.actions.setView( 'example' ); },
		} );
	};
	if ( window.wcssc && window.wcssc.registerChannel ) {
		init( window.wcssc );
	} else {
		wp.hooks.addAction( 'wcssc.ready', 'wcssc-example', init );
	}
	wp.hooks.addFilter( 'wcssc.dialog.views', 'wcssc-example', function ( views ) {
		views.example = {
			title: 'Example view',
			Component: function ( props ) { return el( 'p', { className: 'wcssc-example-view' }, props.cart.url ); },
		};
		return views;
	} );
	wp.hooks.addFilter( 'wcssc.savedCart.actions', 'wcssc-example', function ( actions, cart ) {
		return actions.concat( [ {
			id: 'example',
			render: function () { return el( 'span', { className: 'wcssc-example-action' }, cart.token ); },
		} ] );
	} );
} )( window.wp );
JS
				);
			},
			5
		);
		add_filter(
			'wcssc_frontend_extension_scripts',
			static function ( array $handles ) {
				$handles[] = 'wcssc-example-ui';
				return $handles;
			}
		);
	}
);
