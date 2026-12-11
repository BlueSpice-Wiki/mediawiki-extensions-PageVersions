<?php

namespace MediaWiki\Extension\PageVersions\Integration\MetaItemProvider;

use MediaWiki\Context\IContextSource;
use MediaWiki\Extension\PageVersions\PageVersion;
use MediaWiki\Extension\PageVersions\PageVersionStore;
use MediaWiki\Extension\PageVersions\Util\VersionFormatter;
use MediaWiki\Html\Html;
use MediaWiki\Message\Message;
use MediaWiki\Title\Title;
use MWStake\MediaWiki\Component\CommonUserInterface\Component\Literal;

class PageVersionsMetadataTool extends Literal {

	private const INITIAL_VISIBLE = 5;

	/** @var PageVersion|null */
	private ?PageVersion $version = null;
	private ?Title $title = null;

	public function __construct(
		private readonly PageVersionStore $store,
		private readonly VersionFormatter $versionFormatter
	) {
		parent::__construct( 'page-versions-tool', '' );
	}

	/**
	 * @param IContextSource $context
	 * @return bool
	 */
	public function shouldRender( $context ): bool {
		$title = $context->getTitle();
		if ( !$title || !$title->exists() || !$title->canExist() ) {
			return false;
		}
		if ( !$this->store->isEnabled( $title ) ) {
			return false;
		}
		$this->title = $title;
		$revId = $context->getOutput()->getRevisionId();
		if ( !$revId ) {
			return false;
		}
		$version = $this->store->getVersionForRevisionId( $revId );
		if ( $version ) {
			$this->version = $version;
			return true;
		}
		return false;
	}

	/**
	 * @return string
	 */
	public function getHtml(): string {
		if ( $this->version === null || $this->title === null ) {
			return '';
		}

		$currentVersion = $this->versionFormatter->format( $this->version->getVersion() );
		$label = Message::newFromKey(
			'pageversions-version-badge-label',
			$currentVersion
		)->text();

		$menuItems = '';
		$versions = $this->getVersions();
		$index = 0;
		foreach ( $versions as $version => $url ) {
			$itemClasses = 'dropdown-item';
			if ( (string)$version === $currentVersion ) {
				$itemClasses .= ' active';
			}
			$liClasses = ++$index > self::INITIAL_VISIBLE ? 'page-versions-extra-item' : '';
			$menuItems .= Html::rawElement(
				'li',
				[ 'class' => $liClasses ],
				Html::element(
					'a',
					[
						'class' => $itemClasses,
						'href' => $url
					],
					(string)$version
				)
			);
		}
		if ( count( $versions ) > self::INITIAL_VISIBLE ) {
			$menuItems .= Html::rawElement(
				'li',
				[ 'class' => 'page-versions-show-all-item' ],
				Html::element(
					'a',
					[
						'class' => 'dropdown-item page-versions-show-all',
						'role' => 'button',
						'href' => '',
					],
					Message::newFromKey( 'pageversions-version-show-all' )->text()
				)
			);
		}
		return Html::rawElement(
			'div',
			[ 'class' => 'dropdown page-versions-version-tool' ],
			Html::element(
				'a',
				[
					'class' => 'dropdown-toggle page-versions-version-label text-decoration-none',
					'href' => '',
					'role' => 'button',
					'data-bs-toggle' => 'dropdown',
					'data-bs-auto-close' => 'outside',
					'aria-expanded' => 'false'
				],
				$label
			) . Html::rawElement( 'div', [ 'class' => 'dropdown-menu dropdown-menu-end' ], Html::rawElement(
				'ul',
				[ 'class' => 'dropdown-menu-scrollbar' ],
				$menuItems
			) )
		);
	}

	/**
	 * @return array
	 */
	private function getVersions(): array {
		$versionList = [];
		$versions = $this->store->getPageVersions( $this->title->getArticleID() );
		foreach ( $versions as $version ) {
			$displayVersion = $this->versionFormatter->format( $version->getVersion() );
			$versionList[$displayVersion] = $this->title->getLocalURL( [ 'version' => $displayVersion ] );
		}
		natsort( $versionList );
		$versionList = array_reverse( $versionList, true );
		return $versionList;
	}
}
