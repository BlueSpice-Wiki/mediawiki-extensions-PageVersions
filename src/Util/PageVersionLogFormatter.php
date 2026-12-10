<?php

namespace MediaWiki\Extension\PageVersions\Util;

use MediaWiki\Logging\LogEntry;
use MediaWiki\Logging\LogFormatter;

class PageVersionLogFormatter extends LogFormatter {

	/**
	 * @param LogEntry $entry
	 * @param VersionFormatter $versionFormatter
	 */
	public function __construct(
		LogEntry $entry,
		private readonly VersionFormatter $versionFormatter
	) {
		parent::__construct( $entry );
	}

	/**
	 * @inheritDoc
	 */
	protected function getMessageParameters() {
		$params = parent::getMessageParameters();
		if ( isset( $params[4] ) && is_string( $params[4] ) ) {
			$params[4] = $this->versionFormatter->format( $params[4] );
		}
		$this->parsedParameters = $params;
		return $params;
	}
}
