<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\EmailFields;
use Ankit\WCSSC\Domain\CartException;
use PHPUnit\Framework\TestCase;

/**
 * Extra fields of the Email form (wcssc_email_fields, API revision 5).
 */
class EmailFieldsTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['wcssc_test_filters'] = array();
	}

	protected function tearDown(): void {
		$GLOBALS['wcssc_test_filters'] = array();
	}

	private function register( array $fields ): void {
		add_filter(
			'wcssc_email_fields',
			static function ( $existing ) use ( $fields ) {
				return array_merge( $existing, $fields );
			}
		);
	}

	public function test_no_fields_by_default(): void {
		$fields = new EmailFields();

		$this->assertSame( array(), $fields->definitions() );
		$this->assertSame( array(), $fields->to_client_config() );
		$this->assertSame( array(), $fields->clean( array( 'anything' => 'x' ) ) );
	}

	public function test_invalid_and_reserved_ids_are_ignored(): void {
		$this->register(
			array(
				'message' => array( 'label' => 'Message' ),
				'Bad Id'  => array( 'label' => 'Bad' ),
				'to'      => array( 'label' => 'To' ),
				'subject' => array( 'label' => 'Subject' ),
				'broken'  => 'not an array',
			)
		);

		$this->assertSame( array( 'message' ), array_keys( ( new EmailFields() )->definitions() ) );
	}

	public function test_definitions_are_normalised_for_the_client(): void {
		$this->register(
			array(
				'message' => array(
					'label'      => 'Message',
					'type'       => 'textarea',
					'max_length' => 99999,
					'help'       => 'Optional',
					'validate'   => '__return_false',
				),
				'name'    => array(
					'label'    => 'Name',
					'type'     => 'select',
					'required' => 1,
				),
			)
		);

		$this->assertSame(
			array(
				array(
					'id'          => 'message',
					'label'       => 'Message',
					'type'        => 'textarea',
					'required'    => false,
					'maxLength'   => EmailFields::MAX_LENGTH,
					'placeholder' => '',
					'help'        => 'Optional',
				),
				array(
					'id'          => 'name',
					'label'       => 'Name',
					'type'        => 'text',
					'required'    => true,
					'maxLength'   => 200,
					'placeholder' => '',
					'help'        => '',
				),
			),
			( new EmailFields() )->to_client_config()
		);
	}

	public function test_values_are_cleaned_and_unknown_keys_dropped(): void {
		$this->register(
			array(
				'message' => array(
					'label' => 'Message',
					'type'  => 'textarea',
				),
				'name'    => array( 'label' => 'Name' ),
			)
		);

		$values = ( new EmailFields() )->clean(
			array(
				'message' => " <b>Hello</b>\nthere ",
				'name'    => array( 'not', 'scalar' ),
				'extra'   => 'dropped',
			)
		);

		$this->assertSame(
			array(
				'message' => "Hello\nthere",
				'name'    => '',
			),
			$values
		);
	}

	public function test_custom_sanitize_runs_after_the_type_cleaning(): void {
		$this->register(
			array(
				'name' => array(
					'label'    => 'Name',
					'sanitize' => 'strtoupper',
				),
			)
		);

		$this->assertSame( array( 'name' => 'ANN' ), ( new EmailFields() )->clean( array( 'name' => ' ann ' ) ) );
	}

	public function test_required_fields_need_a_value(): void {
		$this->register(
			array(
				'name' => array(
					'label'    => 'Your name',
					'required' => true,
				),
			)
		);

		$this->expectException( CartException::class );
		$this->expectExceptionMessage( 'Your name is required.' );

		( new EmailFields() )->clean( array( 'name' => '   ' ) );
	}

	public function test_values_over_the_limit_are_rejected(): void {
		$this->register(
			array(
				'message' => array(
					'label'      => 'Message',
					'max_length' => 5,
				),
			)
		);

		try {
			( new EmailFields() )->clean( array( 'message' => 'ééééééé' ) );
			$this->fail( 'Expected an exception.' );
		} catch ( CartException $e ) {
			$this->assertSame( 'wcssc_email_field_too_long', $e->error_code() );
			$this->assertSame( 400, $e->status() );
		}

		$this->assertSame( array( 'message' => 'ééééé' ), ( new EmailFields() )->clean( array( 'message' => 'ééééé' ) ) );
	}

	public function test_validate_callbacks_can_reject_values(): void {
		$this->register(
			array(
				'message' => array(
					'label'    => 'Message',
					'validate' => static function ( $value, $values ) {
						return false === strpos( $value, 'http' ) ? true : 'Links are not allowed.';
					},
				),
				'code'    => array(
					'label'    => 'Code',
					'validate' => static function () {
						return new \WP_Error( 'bad', 'Bad code.' );
					},
				),
				'other'   => array(
					'label'    => 'Other',
					'validate' => '__return_false',
				),
			)
		);

		$fields = new EmailFields();

		// Empty optional values are not validated.
		$this->assertSame(
			array(
				'message' => 'Hi',
				'code'    => '',
				'other'   => '',
			),
			$fields->clean( array( 'message' => 'Hi' ) )
		);

		foreach ( array(
			array( array( 'message' => 'see http://x.test' ), 'Links are not allowed.' ),
			array( array( 'code' => 'x' ), 'Bad code.' ),
			array( array( 'other' => 'x' ), 'Other is not valid.' ),
		) as $case ) {
			try {
				$fields->clean( $case[0] );
				$this->fail( 'Expected an exception.' );
			} catch ( CartException $e ) {
				$this->assertSame( 'wcssc_email_field_invalid', $e->error_code() );
				$this->assertSame( $case[1], $e->getMessage() );
			}
		}
	}
}
