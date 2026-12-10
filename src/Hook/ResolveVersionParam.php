<?php

namespace MediaWiki\Extension\PageVersions\Hook;

use MediaWiki\Extension\PageVersions\PageVersionStore;
use MediaWiki\Extension\PageVersions\Util\VersionFormatter;
use MediaWiki\Hook\MediaWikiPerformActionHook;

class ResolveVersionParam implements MediaWikiPerformActionHook {

	/**
	 * @param PageVersionStore $store
	 * @param VersionFormatter $versionFormatter
	 */
	public function __construct(
		private PageVersionStore $store,
		private VersionFormatter $versionFormatter
	) {
	}

	/**
	 * @inheritDoc
	 */
	public function onMediaWikiPerformAction( $output, $article, $title, $user, $request, $mediaWiki ) {
		if ( !$this->store->isEnabled( $title ) ) {
			return;
		}
		$version = $request->getText( 'version', null );
		if ( !$version ) {
			return;
		}
		if ( !$title->exists() || !$title->canExist() ) {
			return;
		}
		$revision = $this->store->getRevisionForVersion( $this->versionFormatter->normalize( $version ), $title );
		if ( $revision && $revision->getPageId() === $title->getArticleId() ) {
			$request->setVal( 'oldid', $revision->getId() );
		}
	}
}
