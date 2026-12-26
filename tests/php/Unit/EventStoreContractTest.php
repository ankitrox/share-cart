<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Contracts\EventStore;
use PHPUnit\Framework\TestCase;

class EventStoreContractTest extends TestCase {

	public function test_utm_fields_can_be_grouped_by(): void {
		foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign' ) as $field ) {
			$this->assertContains( $field, EventStore::GROUP_FIELDS );
		}
	}

	public function test_raw_only_fields_are_group_fields(): void {
		$this->assertSame( array(), array_diff( EventStore::RAW_ONLY_FIELDS, EventStore::GROUP_FIELDS ) );
	}

	public function test_existing_group_fields_are_kept(): void {
		foreach ( array( 'day', 'event_type', 'cart_id', 'channel', 'currency' ) as $field ) {
			$this->assertContains( $field, EventStore::GROUP_FIELDS );
		}
	}
}
