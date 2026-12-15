<?php

/**
 * @license LGPLv3, http://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org), 2026
 */


namespace Aimeos\Controller\Jobs\Text\Markdown;


class StandardTest extends \PHPUnit\Framework\TestCase
{
	private $context;
	private $object;


	protected function setUp() : void
	{
		\Aimeos\MShop::cache( true );

		$this->context = \TestHelper::context();
		$aimeos = \TestHelper::getAimeos();

		$this->object = new \Aimeos\Controller\Jobs\Text\Markdown\Standard( $this->context, $aimeos );
	}


	protected function tearDown() : void
	{
		\Aimeos\MShop::cache( false );
		unset( $this->object, $this->context );
	}


	public function testGetName()
	{
		$this->assertEquals( 'Convert HTML texts to Markdown', $this->object->getName() );
	}


	public function testGetDescription()
	{
		$text = 'Converts the HTML content of Markdown text types once';
		$this->assertEquals( $text, $this->object->getDescription() );
	}


	public function testRun()
	{
		$manager = \Aimeos\MShop::create( $this->context, 'text' );

		$items = $manager->save( [
			$manager->create( ['text.type' => 'long', 'text.domain' => 'product', 'text.label' => 'jobs-markdown'] )
				->setContent( '<p>Up to <strong>30%</strong> discount</p>' ),
			$manager->create( ['text.type' => 'short', 'text.domain' => 'product', 'text.label' => 'jobs-markdown'] )
				->setContent( '**Bold** a < b, size <XL>' ),
			$manager->create( ['text.type' => 'meta-description', 'text.domain' => 'cms', 'text.label' => 'jobs-markdown'] )
				->setContent( '<p>Meta</p>' ),
			$manager->create( ['text.type' => 'name', 'text.domain' => 'product', 'text.label' => 'jobs-markdown'] )
				->setContent( '<p>Name</p>' ),
		] );

		try
		{
			$this->object->run();
			$this->object->run(); // converting again must not change Markdown

			$filter = $manager->filter()->add( 'text.label', '==', 'jobs-markdown' );
			$result = $manager->search( $filter )->col( 'text.content', 'text.type' );

			$this->assertEquals( 'Up to **30%** discount', $result['long'] );
			$this->assertEquals( '**Bold** a < b, size <XL>', $result['short'] );
			$this->assertEquals( '<p>Meta</p>', $result['meta-description'] );
			$this->assertEquals( '<p>Name</p>', $result['name'] );
		}
		finally
		{
			$manager->delete( $items );
		}
	}
}
