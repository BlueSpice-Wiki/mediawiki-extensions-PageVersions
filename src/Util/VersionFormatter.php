<?php

namespace MediaWiki\Extension\PageVersions\Util;

use MediaWiki\Config\Config;

class VersionFormatter {

	/** @var int[] */
	private const LEVEL_DEPTH = [
		VersionBumper::VERSION_MAJOR => 1,
		VersionBumper::VERSION_MINOR => 2,
		VersionBumper::VERSION_PATCH => 3
	];

	/**
	 * @param Config $config
	 */
	public function __construct(
		private readonly Config $config
	) {
	}

	/**
	 * @return int
	 */
	public function getDepth(): int {
		$depth = 0;
		foreach ( $this->config->get( 'PageVersionsLevels' ) ?? [] as $level ) {
			$depth = max( $depth, self::LEVEL_DEPTH[$level] ?? 0 );
		}
		return $depth ?: 3;
	}

	/**
	 * @param string $version
	 * @return string
	 */
	public function format( string $version ): string {
		if ( trim( $version ) === '' ) {
			return '';
		}
		$parts = explode( '.', $this->normalize( $version ) );
		$depth = $this->getDepth();
		// Non-zero parts beyond the depth are kept, so legacy versions stay unique
		while ( count( $parts ) > $depth && end( $parts ) === '0' ) {
			array_pop( $parts );
		}
		return implode( '.', $parts );
	}

	/**
	 * @param string $version
	 * @return string
	 */
	public function normalize( string $version ): string {
		$parts = array_slice( explode( '.', trim( $version ) ), 0, 3 );
		$parts = array_pad( array_map( 'intval', $parts ), 3, 0 );
		return implode( '.', $parts );
	}
}
