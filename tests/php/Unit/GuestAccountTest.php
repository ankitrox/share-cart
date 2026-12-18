<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Infrastructure\GuestAccount;
use PHPUnit\Framework\TestCase;

class GuestAccountTest extends TestCase {

	public function test_trusts_a_marked_user_without_email(): void {
		$this->assertTrue( GuestAccount::looks_like_guest_account( 'wcssc_user_ab12cd34', '', true ) );
	}

	public function test_trusts_the_user_2x_created(): void {
		$this->assertTrue( GuestAccount::looks_like_guest_account( 'wcssc_user', '', false ) );
	}

	public function test_never_trusts_a_registered_account(): void {
		$this->assertFalse( GuestAccount::looks_like_guest_account( 'wcssc_user', 'attacker@example.com', false ) );
		$this->assertFalse( GuestAccount::looks_like_guest_account( 'wcssc_user', 'attacker@example.com', true ) );
	}

	public function test_never_trusts_another_login_without_marker(): void {
		$this->assertFalse( GuestAccount::looks_like_guest_account( 'shopper', '', false ) );
	}

	public function test_carts_created_while_a_user_was_the_guest_owner_stay_guest_carts(): void {
		$former = array( 7 => 1000 );

		$this->assertTrue( GuestAccount::was_guest_owner( $former, 7, 999 ) );
		$this->assertTrue( GuestAccount::was_guest_owner( $former, 7, 1000 ) );
	}

	public function test_carts_created_after_replacement_belong_to_the_user(): void {
		$this->assertFalse( GuestAccount::was_guest_owner( array( 7 => 1000 ), 7, 1001 ) );
	}

	public function test_other_users_and_unknown_dates_are_not_guest_carts(): void {
		$this->assertFalse( GuestAccount::was_guest_owner( array( 7 => 1000 ), 8, 10 ) );
		$this->assertFalse( GuestAccount::was_guest_owner( array( 7 => 1000 ), 7, null ) );
		$this->assertFalse( GuestAccount::was_guest_owner( array(), 7, 10 ) );
	}
}
