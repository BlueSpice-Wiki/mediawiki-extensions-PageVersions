<?php

namespace MediaWiki\Extension\PageVersions\Integration;

use MediaWiki\Extension\PageCheckout\Entity\CheckoutEntity;
use MediaWiki\Extension\PageCheckout\IPageCheckoutPlugin;
use MediaWiki\Extension\PageVersions\PageVersionManager;
use MediaWiki\Extension\PageVersions\PageVersionStore;
use MediaWiki\Extension\PageVersions\Util\PageVersionLogger;
use MediaWiki\Extension\PageVersions\Util\VersionBumper;
use MediaWiki\Extension\PageVersions\Util\VersionFormatter;
use MediaWiki\Message\Message;
use MediaWiki\Page\PageIdentity;
use MediaWiki\Revision\RevisionLookup;
use MediaWiki\User\UserIdentity;
use MWStake\MediaWiki\Component\FormEngine\IFormSpecification;
use MWStake\MediaWiki\Component\FormEngine\StandaloneFormSpecification;
use Throwable;

class PageCheckoutPlugin implements IPageCheckoutPlugin {

	/**
	 * @param PageVersionStore $store
	 * @param RevisionLookup $revisionLookup
	 * @param PageVersionManager $versionManager
	 * @param PageVersionLogger $logger
	 * @param VersionBumper $versionBumper
	 * @param VersionFormatter $versionFormatter
	 */
	public function __construct(
		private PageVersionStore $store,
		private RevisionLookup $revisionLookup,
		private PageVersionManager $versionManager,
		private PageVersionLogger $logger,
		private VersionBumper $versionBumper,
		private VersionFormatter $versionFormatter
	) {
	}

	/**
	 * @inheritDoc
	 */
	public function getCheckInLayout( PageIdentity $forPage, UserIdentity $forUser ): ?IFormSpecification {
		if ( !$this->store->isEnabled( $forPage ) ) {
			return null;
		}
		$latestRevision = $this->revisionLookup->getRevisionByTitle( $forPage );
		if ( $latestRevision && $this->store->getVersionForRevision( $latestRevision ) !== null ) {
			// Revision already has a version
			return null;
		}
		$currentLatest = $this->store->getCurrentPageVersion( $forPage->getId() ) ?? '';

		$items = [
			[
				'type' => 'label',
				'widget_label' => Message::newFromKey( 'pageversions-checkin-form-header' )->text(),
			]
		];

		if ( $currentLatest ) {
			$msg = Message::newFromKey(
				'page-versions-next-versions-current', $this->versionFormatter->format( $currentLatest )
			)->text();
			$items[] = [
				'type' => 'label',
				'widget_label' => $msg,
				'style' => 'display: block; font-size: 0.9em'
			];
		}
		$options = [
			[
				'data' => -1,
				'label' => Message::newFromKey( 'pageversions-ui-version-type-label-none' )->text()
			],
		];
		$available = $this->versionBumper->getAvailable();
		foreach ( $available as $bumpType ) {
			$index = $this->versionBumper->getBumpIndex( $bumpType );
			$newVersion = $this->versionBumper->bump( $currentLatest, $index );
			// pageversions-ui-version-type-label-patch
			// pageversions-ui-version-type-label-minor
			// pageversions-ui-version-type-label-major
			$options[] = [
				'data' => $bumpType,
				'label' => Message::newFromKey(
					'pageversions-ui-version-type-label-' . $bumpType, $this->versionFormatter->format( $newVersion )
				)->text()
			];
		}
		$items[] = [
			'type' => 'radio_multiselect',
			'name' => 'version_type',
			'label' => Message::newFromKey( 'page-versions-next-versions-type-label' )->text(),
			'labelAlign' => 'top',
			'options' => $options,
			'style' => 'margin-top: 10px;'
		];
		$items[] = [
			'type' => 'textarea',
			'name' => 'version_comment',
			'label' => Message::newFromKey( 'pageversions-versionhistory-grid-header-version-comment' )->text(),
			'labelAlign' => 'top',
		];

		$form = new StandaloneFormSpecification();
		$form->setItems( $items );
		return $form;
	}

	/**
	 * @inheritDoc
	 */
	public function onCheckout( CheckoutEntity $checkoutEntity ): void {
		// NOOP
	}

	/**
	 * @inheritDoc
	 */
	public function onCheckIn( CheckoutEntity $checkoutEntity, array $data ): void {
		$type = $data['version_type'] ?? null;
		$revision = $this->revisionLookup->getRevisionByTitle( $checkoutEntity->getTitle() );
		if ( !$revision ) {
			return;
		}
		try {
			$this->versionManager->createNewVersion(
				$revision, $checkoutEntity->getUser(), $type, $data['version_comment']
			);
		} catch ( Throwable $e ) {
			$this->logger->logError( 'Failed to create page version on check-in for page {page}: {error}', [
				'page' => $checkoutEntity->getTitle()->getPrefixedText(),
				'error' => $e->getMessage()
			] );
		}
	}
}
