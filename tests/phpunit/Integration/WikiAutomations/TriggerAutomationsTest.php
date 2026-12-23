<?php

namespace MediaWiki\Extension\PageVersions\Tests\Integration\WikiAutomations;

use DateTime;
use MediaWiki\Extension\PageVersions\Integration\WikiAutomations\TriggerAutomations;
use MediaWiki\Extension\PageVersions\PageVersion;
use MediaWiki\Permissions\Authority;
use MediaWiki\Revision\RevisionRecord;
use MediaWiki\User\UserIdentity;
use PHPUnit\Framework\TestCase;
use Wikimedia\ObjectFactory\ObjectFactory;
use Wikimedia\Services\ServiceContainer;

/**
 * @covers \MediaWiki\Extension\PageVersions\Integration\WikiAutomations\TriggerAutomations
 */
class TriggerAutomationsTest extends TestCase {

	/**
	 * The registered handler must be usable if WikiAutomations is not installed
	 */
	public function testOnPageVersionCreatedWithoutWikiAutomations(): void {
		$registration = json_decode(
			file_get_contents( __DIR__ . '/../../../../extension.json' ), true
		);
		$objectFactory = new ObjectFactory( new ServiceContainer() );
		$handler = $objectFactory->createObject( $registration['HookHandlers']['triggerAutomations'] );
		$this->assertInstanceOf( TriggerAutomations::class, $handler );

		$revision = $this->createMock( RevisionRecord::class );
		$revision->expects( $this->never() )->method( 'getPage' );

		$handler->onPageVersionCreated( $this->newPageVersion( $revision ), 'minor' );
	}

	/**
	 * @param RevisionRecord $revision
	 * @return PageVersion
	 */
	private function newPageVersion( RevisionRecord $revision ): PageVersion {
		$user = $this->createConfiguredMock( UserIdentity::class, [ 'getName' => 'Alice' ] );
		$author = $this->createConfiguredMock( Authority::class, [ 'getUser' => $user ] );

		return new PageVersion( $revision, '1.1.0', true, $author, new DateTime(), 'Comment', 'testwiki' );
	}
}
