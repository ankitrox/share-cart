/**
 * Activity totals are counted in store days (Settings > General time zone).
 *
 * Needs WCSSC_E2E_WP_CLI to set the time zone and seed an event; the Overview
 * check also needs a store manager (WCSSC_E2E_ADMIN_USER / _PASS). The time zone
 * and the seeded event are restored and removed afterwards.
 */
const { test, expect } = require( '../fixtures' );
const { env, loginAdmin, wp, wpEval } = require( '../utils' );

const CHANNEL = 'e2e_tz';

/**
 * Totals of the seeded channel by store day, from StatsService.
 *
 * @param {string} from First day (PHP date expression).
 * @param {string} to   Last day.
 * @return {Object<string, number>} Day => events.
 */
function seededByDay( from, to ) {
	return wpEval( `
		$s = wcssc()->get( Ankit\\WCSSC\\Application\\Analytics\\StatsService::class );
		$z = $s->timezone();
		$out = array();
		foreach ( $s->totals( new DateTimeImmutable( ${ from }, $z ), new DateTimeImmutable( ${ to }, $z ), array( 'day', 'channel' ) ) as $row ) {
			if ( '${ CHANNEL }' === $row['channel'] ) { $out[ $row['day'] ] = (int) $row['events']; }
		}
		echo wp_json_encode( (object) $out );
	` );
}

test.describe( 'Activity totals in store days', () => {
	test.skip( ! env.wpCli, 'WCSSC_E2E_WP_CLI is not set' );

	let saved;

	test.beforeAll( () => {
		saved = {
			zone: wp( 'option get timezone_string' ),
			offset: wp( 'option get gmt_offset' ),
		};
		wpEval( "update_option( 'timezone_string', 'Asia/Kolkata' ); echo 1;" );
		// One view at 00:30 store time today.
		wpEval( `
			global $wpdb;
			$wpdb->insert( Ankit\\WCSSC\\Infrastructure\\Database\\Schema::events_table(), array(
				'event_type' => 'view', 'channel' => '${ CHANNEL }', 'cart_id' => 0,
				'created_at' => get_gmt_from_date( wp_date( 'Y-m-d' ) . ' 00:30:00' ),
			) );
			echo 1;
		` );
	} );

	test.afterAll( () => {
		wpEval( `
			global $wpdb;
			$wpdb->delete( Ankit\\WCSSC\\Infrastructure\\Database\\Schema::events_table(), array( 'channel' => '${ CHANNEL }' ) );
			$wpdb->delete( Ankit\\WCSSC\\Infrastructure\\Database\\Schema::daily_table(), array( 'channel' => '${ CHANNEL }' ) );
			echo 1;
		` );
		// update_option(), unlike `wp option update`, does not fail on an unchanged value.
		wpEval( `
			update_option( 'gmt_offset', ${ JSON.stringify( saved.offset ) } );
			update_option( 'timezone_string', ${ JSON.stringify( saved.zone ) } );
			echo 1;
		` );
	} );

	test( 'an event just after local midnight counts as today', () => {
		const days = seededByDay( "'yesterday'", "'today'" );
		const today = wpEval( "echo wp_json_encode( wp_date( 'Y-m-d' ) );" );

		expect( days ).toEqual( { [ today ]: 1 } );
	} );

	test( 'a time zone change queues a recount that matches the raw events', () => {
		wpEval(
			"update_option( 'timezone_string', 'America/Los_Angeles' ); echo 1;"
		);

		expect( wp( 'option get wcssc_stats_timezone' ) ).toBe(
			'America/Los_Angeles'
		);
		expect(
			Number(
				wp(
					'action-scheduler action list --hook=wcssc_rollup_stats --status=pending --format=count'
				)
			)
		).toBeGreaterThan( 0 );

		wp( 'action-scheduler run --hooks=wcssc_rollup_stats' );

		const check = wpEval( `
			global $wpdb;
			$s    = wcssc()->get( Ankit\\WCSSC\\Application\\Analytics\\StatsService::class );
			$days = $s->store_days();
			list( $from, $to ) = $s->range( 30 );
			$totals = array();
			foreach ( $s->totals( $from, $to, array( 'day' ) ) as $row ) { $totals[ $row['day'] ] = (int) $row['events']; }
			$raw = array();
			for ( $d = $from->format( 'Y-m-d' ); $d <= $to->format( 'Y-m-d' ); $d = $days->add_days( $d, 1 ) ) {
				list( $a, $b ) = $days->bounds( $d );
				$n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Ankit\\WCSSC\\Infrastructure\\Database\\Schema::events_table() . ' WHERE created_at >= %s AND created_at < %s', $a->format( 'Y-m-d H:i:s' ), $b->format( 'Y-m-d H:i:s' ) ) );
				if ( $n ) { $raw[ $d ] = $n; }
			}
			ksort( $totals );
			echo wp_json_encode( array( 'totals' => (object) $totals, 'raw' => (object) $raw ) );
		` );

		expect( check.totals ).toEqual( check.raw );
	} );

	test( 'the Overview shows the dates and the store time zone', async ( {
		page,
	} ) => {
		test.skip( ! env.adminUser, 'WCSSC_E2E_ADMIN_USER is not set' );

		await loginAdmin( page );
		await page.goto( '/wp-admin/admin.php?page=wcssc' );
		await expect( page.locator( '.wcssc-overview__period' ) ).toContainText(
			/store time \((Asia\/Kolkata|America\/Los_Angeles)\)/
		);
	} );
} );
