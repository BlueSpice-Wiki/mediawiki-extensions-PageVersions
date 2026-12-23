<?php

namespace MediaWiki\Extension\PageVersions\Integration\WikiAutomations;

use MediaWiki\Extension\PageVersions\Hook\PageVersionCreatedHook;
use MediaWiki\Extension\PageVersions\PageVersion;
use MediaWiki\Extension\WikiAutomations\AutomationRunner;

class TriggerAutomations implements PageVersionCreatedHook {

	/**
	 * @param AutomationRunner|null $automationRunner Null if WikiAutomations is not installed
	 */
	public function __construct(
		private ?AutomationRunner $automationRunner = null
	) {
	}

	/**
	 * @inheritDoc
	 */
	public function onPageVersionCreated( PageVersion $version, string $versionType ): void {
		if ( !$this->automationRunner ) {
			return;
		}
		$this->automationRunner->scheduleTrigger( 'page_version_created', [
			$version->getRevision()->getPage()
		], null, [
			'version_type' => $versionType,
			'author' => $version->getAuthor()->getUser()->getName(),
			'revision' => $version->getRevision()->getId(),
			'comment' => $version->getRevision()->getComment()
		] );
	}
}
