<?php

namespace MediaWiki\Extension\PageVersions\Integration\MetaItemProvider;

use BlueSpice\Discovery\IMetaItemProvider;
use MediaWiki\Extension\PageVersions\PageVersionStore;
use MediaWiki\Extension\PageVersions\Util\VersionFormatter;
use MWStake\MediaWiki\Component\CommonUserInterface\IComponent;

class PageVersionMetadata implements IMetaItemProvider {

	/**
	 * @param PageVersionStore $versionStore
	 * @param VersionFormatter $versionFormatter
	 */
	public function __construct(
		private readonly PageVersionStore $versionStore,
		private readonly VersionFormatter $versionFormatter
	) {
	}

	/**
	 * @inheritDoc
	 */
	public function getName(): string {
		return 'page-versions';
	}

	/**
	 * @inheritDoc
	 */
	public function getComponent(): IComponent {
		return new PageVersionsMetadataTool( $this->versionStore, $this->versionFormatter );
	}
}
