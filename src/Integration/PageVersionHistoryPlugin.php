<?php

namespace MediaWiki\Extension\PageVersions\Integration;

use MediaWiki\Extension\EnhancedStandardUIs\IHistoryPlugin;
use MediaWiki\Extension\PageVersions\PageVersionStore;
use MediaWiki\Extension\PageVersions\Util\VersionFormatter;

class PageVersionHistoryPlugin implements IHistoryPlugin {

	/**
	 * @param PageVersionStore $store
	 * @param VersionFormatter $versionFormatter
	 */
	public function __construct(
		private readonly PageVersionStore $store,
		private readonly VersionFormatter $versionFormatter
	) {
	}

	/**
	 * @inheritDoc
	 */
	public function getRLModules( $historyAction ): array {
		return [
			'ext.pageVersions.history'
		];
	}

	/**
	 * @inheritDoc
	 */
	public function ammendRow( $historyAction, &$entry, &$attribs, &$classes ) {
		$version = $this->store->getVersionForRevisionId( $entry['id'] );
		$entry['pv_version'] = $version ? $this->versionFormatter->format( $version->getVersion() ) : '';
		$entry['pv_comment'] = $version ? $version->getComment() : '';
	}
}
