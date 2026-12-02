<?php

/**
 * @license LGPLv3, http://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org), 2015-2026
 */


namespace Aimeos\Controller\Jobs\Catalog\Import\Xml;


class StandardTest extends \PHPUnit\Framework\TestCase
{
	private $object;
	private $context;
	private $aimeos;


	public static function setUpBeforeClass() : void
	{
		$context = \TestHelper::context();

		$fs = $context->fs( 'fs-import' );
		$fs->has( 'catalog/unittest' ) ?: $fs->mkdir( 'catalog/unittest' );
		$fs->writef( 'catalog/unittest/catalog_1.xml', __DIR__ . '/_testfiles/catalog_1.xml' );
		$fs->writef( 'catalog/unittest/catalog_2.xml', __DIR__ . '/_testfiles/catalog_2.xml' );

		$fs = $context->fs( 'fs-media' );
		$fs->has( 'path/to' ) ?: $fs->mkdir( 'path/to' );
		$fs->write( 'path/to/file2.jpg', 'test' );
		$fs->write( 'path/to/file.jpg', 'test' );

		$fs = $context->fs( 'fs-mimeicon' );
		$fs->write( 'unknown.png', 'icon' );
	}


	protected function setUp() : void
	{
		\Aimeos\MShop::cache( true );

		$this->context = \TestHelper::context();
		$this->aimeos = \TestHelper::getAimeos();

		$this->object = new \Aimeos\Controller\Jobs\Catalog\Import\Xml\Standard( $this->context, $this->aimeos );
	}


	protected function tearDown() : void
	{
		\Aimeos\MShop::cache( false );
		unset( $this->object, $this->context, $this->aimeos );
	}


	public function testGetName()
	{
		$this->assertEquals( 'Catalog import XML', $this->object->getName() );
	}


	public function testGetDescription()
	{
		$text = 'Imports new and updates existing categories from XML files';
		$this->assertEquals( $text, $this->object->getDescription() );
	}


	public function testRun()
	{
		$listManager = \Aimeos\MShop::create( $this->context, 'product/lists' );
		$filter = $listManager->filter()->add( ['product.lists.domain' => 'catalog'] )->slice( 0, 0x7fffffff );
		$listIds = $listManager->search( $filter )->keys();

		$this->object->run();

		$manager = \Aimeos\MShop::create( $this->context, 'catalog' );
		$tree = $manager->getTree( $manager->find( 'unittest-xml' )->getId(), ['media', 'product', 'text'] );
		$listItems = $listManager->search( $filter )->except( $listIds );
		$categories = $tree->toList();

		$manager->delete( $tree->getId() );
		$listManager->delete( $listItems );

		$productManager = \Aimeos\MShop::create( $this->context, 'product' );
		$filter = $productManager->filter()->add( ['product.id' => $listItems->getParentId()->unique()->all()] );
		$products = $productManager->search( $filter );
		$assigned = [];

		foreach( $listItems as $listItem ) {
			$assigned[$categories[$listItem->getRefId()]?->getCode()][] = $products[$listItem->getParentId()]->getCode();
		}

		ksort( $assigned );
		$assigned = array_map( fn( $codes ) => map( $codes )->sort()->values()->all(), $assigned );

		$this->assertEquals( 'Test catalog', $tree->getLabel() );
		$this->assertEquals( ['css' => 'new'], $tree->getConfig() );
		$this->assertEquals( 2, count( $tree->getChildren() ) );
		$this->assertEquals( 1, count( $tree->getRefItems( 'text', null, null, false ) ) );
		$this->assertEquals( 'Test sub-category 3', $tree->getChild( 0 )->getLabel() );
		$this->assertEquals( 0, count( $tree->getChild( 0 )->getRefItems( 'product' ) ) );
		$this->assertEquals( [
			'unittest-xml' => ['CNC'],
			'unittest-xml-2-2' => ['CNC'],
			'unittest-xml-2-3' => ['CNC', 'CNE'],
		], $assigned );
		$this->assertEquals( 'Test sub-category 3-1', $tree->getChild( 0 )->getChild( 0 )->getLabel() );
	}


	public function testLinks()
	{
		$catId = \Aimeos\MShop::create( $this->context, 'catalog' )->find( 'internet' )->getId();

		$method = new \ReflectionMethod( $this->object, 'links' );
		$result = $method->invokeArgs( $this->object, [[$catId]] );

		$this->assertGreaterThan( 0, count( $result ) );
	}


	public function testRunDuplicate()
	{
		$this->context->fs( 'fs-import' )->writef( 'catalog/unittest/catalog_duplicate.xml', __DIR__ . '/_testfiles/catalog_duplicate.xml' );

		$this->object->run();

		$manager = \Aimeos\MShop::create( $this->context, 'catalog' );
		$tree = $manager->getTree( $manager->find( 'unittest-xml-dup' )->getId() );
		$manager->delete( $tree->getId() );

		$this->assertEquals( 1, count( $tree->getChildren() ) );
		$this->assertEquals( 'unittest-xml-dup-1', $tree->getChild( 0 )->getCode() );
		$this->assertEquals( 'Kaffee', $manager->find( 'cafe' )->getLabel() );

		$this->expectException( \Aimeos\MShop\Exception::class );
		$manager->find( 'unittest-xml-dup-skipped' );
	}
}
