<?php
/**
 * Overview tab.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin;

use Ankit\WCSSC\Application\Analytics\StatsService;
use Ankit\WCSSC\Domain\EventType;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Totals of the last 30 days, the carts that brought in the most orders and the
 * latest activity. Plain server-rendered markup with WordPress admin styles.
 */
final class OverviewPage {

	const DAYS = 30;

	/**
	 * Stats.
	 *
	 * @var StatsService
	 */
	private $stats;

	/**
	 * Formatter.
	 *
	 * @var ActivityFormatter
	 */
	private $format;

	/**
	 * Settings.
	 *
	 * @var SettingsRepository
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param StatsService       $stats    Stats.
	 * @param ActivityFormatter  $format   Formatter.
	 * @param SettingsRepository $settings Settings.
	 */
	public function __construct( StatsService $stats, ActivityFormatter $format, SettingsRepository $settings ) {
		$this->stats    = $stats;
		$this->format   = $format;
		$this->settings = $settings;
	}

	/**
	 * Prints the tab.
	 */
	public function render(): void {
		$data   = $this->stats->overview( self::DAYS );
		$recent = $this->stats->recent( 10 );

		if ( ! $this->settings->record_events() ) {
			printf(
				'<div class="notice notice-info inline"><p>%s <a href="%s">%s</a></p></div>',
				esc_html__( 'Activity recording is turned off, so these numbers are not updated.', 'wcssc' ),
				esc_url( AdminHooks::settings_url( 'advanced' ) ),
				esc_html__( 'Turn it on', 'wcssc' )
			);
		}

		$zone   = $this->stats->timezone();
		$format = (string) get_option( 'date_format' );
		$noon   = static function ( string $day ) use ( $zone ): int {
			// Noon of the store day, so the date never shifts across a DST change.
			return ( new \DateTimeImmutable( $day . ' 12:00:00', $zone ) )->getTimestamp();
		};

		printf(
			'<p class="wcssc-overview__period">%s</p>',
			esc_html(
				sprintf(
					/* translators: 1: "Last 30 days", 2: first date, 3: last date, 4: time zone name such as Asia/Kolkata. */
					__( '%1$s · %2$s – %3$s · store time (%4$s)', 'wcssc' ),
					/* translators: %d: number of days. */
					sprintf( _n( 'Last %d day', 'Last %d days', self::DAYS, 'wcssc' ), self::DAYS ),
					wp_date( $format, $noon( $data['from'] ), $zone ),
					wp_date( $format, $noon( $data['to'] ), $zone ),
					wp_timezone_string()
				)
			)
		);

		$cards = array(
			array( __( 'Links shared', 'wcssc' ), number_format_i18n( $data['counts'][ EventType::SHARE ] ) ),
			array( __( 'Links opened', 'wcssc' ), number_format_i18n( $data['counts'][ EventType::VIEW ] ) ),
			array( __( 'Added to a cart', 'wcssc' ), number_format_i18n( $data['counts'][ EventType::LOAD ] ) ),
			array( __( 'Orders', 'wcssc' ), number_format_i18n( $data['counts'][ EventType::ORDER ] ) ),
			array( __( 'Revenue', 'wcssc' ), $this->format->money( $data['revenue'] ) ),
		);

		echo '<div class="wcssc-overview__cards">';
		foreach ( $cards as $card ) {
			printf(
				'<div class="wcssc-overview__card"><span class="wcssc-overview__label">%s</span><span class="wcssc-overview__value">%s</span></div>',
				esc_html( $card[0] ),
				wp_kses_post( $card[1] )
			);
		}
		echo '</div>';
		echo '<p class="description">' . esc_html__( 'Revenue counts paid orders placed after a shared cart was added to a cart, minus refunds.', 'wcssc' ) . '</p>';

		/** This action is documented in src/php/Admin/Prompts/SlotPlacement.php. */
		do_action( 'wcssc_admin_slot', 'overview' );

		echo '<div class="wcssc-overview__columns">';

		echo '<section class="wcssc-overview__section"><h2>' . esc_html__( 'Top carts', 'wcssc' ) . '</h2>';
		if ( $data['top_carts'] ) {
			echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Cart', 'wcssc' ) . '</th><th scope="col">' . esc_html__( 'Orders', 'wcssc' ) . '</th><th scope="col">' . esc_html__( 'Revenue', 'wcssc' ) . '</th></tr></thead><tbody>';
			foreach ( $data['top_carts'] as $row ) {
				printf(
					'<tr><td>%s</td><td>%s</td><td>%s</td></tr>',
					wp_kses_post( $this->format->cart_link( (int) $row['cart_id'] ) ),
					esc_html( number_format_i18n( (int) $row['orders'] ) ),
					wp_kses_post( $this->format->money( $row['revenue'] ) )
				);
			}
			echo '</tbody></table>';
		} else {
			echo '<p>' . esc_html__( 'No orders from shared carts yet.', 'wcssc' ) . '</p>';
		}
		echo '</section>';

		echo '<section class="wcssc-overview__section"><h2>' . esc_html__( 'Recent activity', 'wcssc' ) . '</h2>';
		if ( $recent ) {
			echo wp_kses_post( $this->format->events_table( $recent ) );
		} else {
			echo '<p>' . esc_html__( 'No activity yet. Shares, visits and orders from shared carts will show up here.', 'wcssc' ) . '</p>';
		}
		echo '</section>';

		echo '</div>';
	}
}
