<?php

namespace MediaWiki\Extension\PageVersions\Integration;

use MediaWiki\Extension\PageVersions\PageVersionStore;
use MediaWiki\Extension\PageVersions\Util\VersionFormatter;
use MediaWiki\Linker\LinkRenderer;
use MWStake\MediaWiki\Component\CommonWebAPIs\Hook\MWStakeCommonWebAPIsQueryStoreResultHook;

class ReadConfirmationPageQueryStore implements MWStakeCommonWebAPIsQueryStoreResultHook {

	/**
	 * @param PageVersionStore $pageVersionStore
	 * @param LinkRenderer $linkRenderer
	 * @param VersionFormatter $versionFormatter
	 */
	public function __construct(
		private readonly PageVersionStore $pageVersionStore,
		private readonly LinkRenderer $linkRenderer,
		private readonly VersionFormatter $versionFormatter
	) {
	}

	/**
	 * @inheritDoc
	 */
	public function onMWStakeCommonWebAPIsQueryStoreResult( $store, &$result ) {
		if ( $store->getPath() !== '/page_read_confirmations/{page}' ) {
			return;
		}
		foreach ( $result->getRecords() as &$record ) {
			$version = $record->get( 'prc_rev' ) ?
				$this->pageVersionStore->getVersionForRevisionId( $record->get( 'prc_rev' ) ) : null;
			if ( !$version ) {
				continue;
			} else {
				$displayVersion = $this->versionFormatter->format( $version->getVersion() );
				$link = $this->linkRenderer->makeKnownLink(
					$version->getRevision()->getPage(),
					"$displayVersion - {$record->get( 'revision_text' )}",
					[], [ 'version' => $displayVersion ]
				);
				$record->set( 'revision_link', $link );
			}
		}
	}
}
