<?php

namespace MediaWiki\Extension\PageVersions\Tests\Util;

use MediaWiki\Config\Config;
use MediaWiki\Extension\PageVersions\Util\VersionFormatter;
use PHPUnit\Framework\TestCase;

class VersionFormatterTest extends TestCase {

	public static function provideFormatCases(): array {
		$all = [ 'major', 'minor', 'patch' ];
		$majorMinor = [ 'major', 'minor' ];
		$major = [ 'major' ];
		return [
			'three levels keep three digits' => [ $all, '1.0.0', '1.0.0' ],
			'three levels, patch version' => [ $all, '1.2.3', '1.2.3' ],
			'two levels drop zero patch' => [ $majorMinor, '0.1.0', '0.1' ],
			'two levels, major version' => [ $majorMinor, '1.0.0', '1.0' ],
			'two levels keep legacy patch' => [ $majorMinor, '1.2.3', '1.2.3' ],
			'one level' => [ $major, '2.0.0', '2' ],
			'one level keep legacy minor' => [ $major, '2.1.0', '2.1' ],
			'level order irrelevant' => [ [ 'minor', 'major' ], '1.0.0', '1.0' ],
			'empty config falls back to three' => [ [], '1.0.0', '1.0.0' ],
			'empty version' => [ $majorMinor, '', '' ],
			'short input is padded first' => [ $all, '1.2', '1.2.0' ],
		];
	}

	/**
	 * @dataProvider provideFormatCases
	 * @covers \MediaWiki\Extension\PageVersions\Util\VersionFormatter::format
	 */
	public function testFormat( array $levels, string $version, string $expected ): void {
		$this->assertSame( $expected, $this->newFormatter( $levels )->format( $version ) );
	}

	public static function provideNormalizeCases(): array {
		return [
			[ '1', '1.0.0' ],
			[ '1.2', '1.2.0' ],
			[ '1.2.3', '1.2.3' ],
			[ ' 1.2 ', '1.2.0' ],
			[ '1.2.3.4', '1.2.3' ],
		];
	}

	/**
	 * @dataProvider provideNormalizeCases
	 * @covers \MediaWiki\Extension\PageVersions\Util\VersionFormatter::normalize
	 */
	public function testNormalize( string $version, string $expected ): void {
		$this->assertSame( $expected, $this->newFormatter( [ 'major', 'minor' ] )->normalize( $version ) );
	}

	private function newFormatter( array $levels ): VersionFormatter {
		$config = $this->createMock( Config::class );
		$config->method( 'get' )
			->with( 'PageVersionsLevels' )
			->willReturn( $levels );

		return new VersionFormatter( $config );
	}
}
