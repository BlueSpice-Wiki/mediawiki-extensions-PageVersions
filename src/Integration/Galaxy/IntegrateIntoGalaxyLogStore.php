<?php

namespace MediaWiki\Extension\PageVersions\Integration\Galaxy;

use BlueSpice\GalaxyDistributionConnector\Hook\GalaxyLogStoreOnRevisionLinkHook;
use MediaWiki\Extension\PageVersions\PageVersionStore;
use MediaWiki\Extension\PageVersions\Util\VersionFormatter;
use MediaWiki\Linker\LinkRenderer;
use MediaWiki\Revision\RevisionRecord;

class IntegrateIntoGalaxyLogStore implements GalaxyLogStoreOnRevisionLinkHook {

	/**
	 * @param PageVersionStore $versionStore
	 * @param LinkRenderer $linkRenderer
	 * @param VersionFormatter $versionFormatter
	 */
	public function __construct(
		private readonly PageVersionStore $versionStore,
		private readonly LinkRenderer $linkRenderer,
		private readonly VersionFormatter $versionFormatter
	) {
	}

	/**
	 * @inheritDoc
	 */
	public function onGalaxyLogStoreOnRevisionLink(
		string &$revisionLink, RevisionRecord $record, string $linkText
	): void {
		$version = $this->versionStore->getVersionForRevisionId( $record->getId() );
		if ( !$version ) {
			return;
		}

		$displayVersion = $this->versionFormatter->format( $version->getVersion() );
		$revisionLink = $this->linkRenderer->makeKnownLink(
			$record->getPage(),
			"$displayVersion - $linkText",
			[],
			[ 'version' => $displayVersion ]
		);
	}
}
