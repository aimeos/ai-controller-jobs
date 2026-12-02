<?php

/**
 * @license LGPLv3, http://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org), 2019-2026
 * @package Controller
 * @subpackage Jobs
 */


namespace Aimeos\Controller\Jobs\Catalog\Import\Xml;


/**
 * Job controller for XML catalog imports
 *
 * @package Controller
 * @subpackage Jobs
 */
class Standard
	extends \Aimeos\Controller\Jobs\Base
	implements \Aimeos\Controller\Jobs\Iface
{
	/** controller/jobs/catalog/import/xml/name
	 * Class name of the used catalog suggestions scheduler controller implementation
	 *
	 * Each default job controller can be replace by an alternative imlementation.
	 * To use this implementation, you have to set the last part of the class
	 * name as configuration value so the controller factory knows which class it
	 * has to instantiate.
	 *
	 * For example, if the name of the default class is
	 *
	 *  \Aimeos\Controller\Jobs\Catalog\Import\Xml\Standard
	 *
	 * and you want to replace it with your own version named
	 *
	 *  \Aimeos\Controller\Jobs\Catalog\Import\Xml\Myxml
	 *
	 * then you have to set the this configuration option:
	 *
	 *  controller/jobs/catalog/import/xml/name = Myxml
	 *
	 * The value is the last part of your own class name and it's case sensitive,
	 * so take care that the configuration value is exactly named like the last
	 * part of the class name.
	 *
	 * The allowed characters of the class name are A-Z, a-z and 0-9. No other
	 * characters are possible! You should always start the last part of the class
	 * name with an upper case character and continue only with lower case characters
	 * or numbers. Avoid chamel case names like "MyXml"!
	 *
	 * @type string Last part of the class name
	 * @since 2019.04
	 */

	/** controller/jobs/catalog/import/xml/decorators/excludes
	 * Excludes decorators added by the "common" option from the catalog import CSV job controller
	 *
	 * Decorators extend the functionality of a class by adding new aspects
	 * (e.g. log what is currently done), executing the methods of the underlying
	 * class only in certain conditions (e.g. only for logged in users) or
	 * modify what is returned to the caller.
	 *
	 * This option allows you to remove a decorator added via
	 * "controller/jobs/common/decorators/default" before they are wrapped
	 * around the job controller.
	 *
	 *  controller/jobs/catalog/import/xml/decorators/excludes = array( 'decorator1' )
	 *
	 * This would remove the decorator named "decorator1" from the list of
	 * common decorators ("\Aimeos\Controller\Jobs\Common\Decorator\*") added via
	 * "controller/jobs/common/decorators/default" to the job controller.
	 *
	 * @type array List of decorator names
	 * @since 2019.04
	 * @see controller/jobs/common/decorators/default
	 * @see controller/jobs/catalog/import/xml/decorators/global
	 * @see controller/jobs/catalog/import/xml/decorators/local
	 */

	/** controller/jobs/catalog/import/xml/decorators/global
	 * Adds a list of globally available decorators only to the catalog import CSV job controller
	 *
	 * Decorators extend the functionality of a class by adding new aspects
	 * (e.g. log what is currently done), executing the methods of the underlying
	 * class only in certain conditions (e.g. only for logged in users) or
	 * modify what is returned to the caller.
	 *
	 * This option allows you to wrap global decorators
	 * ("\Aimeos\Controller\Jobs\Common\Decorator\*") around the job controller.
	 *
	 *  controller/jobs/catalog/import/xml/decorators/global = array( 'decorator1' )
	 *
	 * This would add the decorator named "decorator1" defined by
	 * "\Aimeos\Controller\Jobs\Common\Decorator\Decorator1" only to the job controller.
	 *
	 * @type array List of decorator names
	 * @since 2019.04
	 * @see controller/jobs/common/decorators/default
	 * @see controller/jobs/catalog/import/xml/decorators/excludes
	 * @see controller/jobs/catalog/import/xml/decorators/local
	 */

	/** controller/jobs/catalog/import/xml/decorators/local
	 * Adds a list of local decorators only to the catalog import CSV job controller
	 *
	 * Decorators extend the functionality of a class by adding new aspects
	 * (e.g. log what is currently done), executing the methods of the underlying
	 * class only in certain conditions (e.g. only for logged in users) or
	 * modify what is returned to the caller.
	 *
	 * This option allows you to wrap local decorators
	 * ("\Aimeos\Controller\Jobs\Catalog\Import\Xml\Decorator\*") around the job
	 * controller.
	 *
	 *  controller/jobs/catalog/import/xml/decorators/local = array( 'decorator2' )
	 *
	 * This would add the decorator named "decorator2" defined by
	 * "\Aimeos\Controller\Jobs\Catalog\Import\Xml\Decorator\Decorator2"
	 * only to the job controller.
	 *
	 * @type array List of decorator names
	 * @since 2019.04
	 * @see controller/jobs/common/decorators/default
	 * @see controller/jobs/catalog/import/xml/decorators/excludes
	 * @see controller/jobs/catalog/import/xml/decorators/global
	 */


	use \Aimeos\Controller\Jobs\Common\Types;
	use \Aimeos\Controller\Jobs\Common\Import\Xml\Traits;


	private ?array $listTypes = null;


	/**
	 * Returns the localized name of the job.
	 *
	 * @return string Name of the job
	 */
	public function getName() : string
	{
		return $this->context()->translate( 'controller/jobs', 'Catalog import XML' );
	}


	/**
	 * Returns the localized description of the job.
	 *
	 * @return string Description of the job
	 */
	public function getDescription() : string
	{
		return $this->context()->translate( 'controller/jobs', 'Imports new and updates existing categories from XML files' );
	}


	/**
	 * Executes the job.
	 *
	 * @throws \Aimeos\Controller\Jobs\Exception If an error occurs
	 */
	public function run()
	{
		$context = $this->context();
		$logger = $context->logger();

		try
		{
			$fs = $context->fs( 'fs-import' );
			$site = $context->locale()->getSiteItem()->getCode();
			$location = $this->location() . '/' . $site;

			if( $fs->isDir( $location ) === false ) {
				return;
			}

			$logger->info( sprintf( 'Started catalog import from "%1$s"', $location ), 'import/xml/catalog' );

			foreach( map( $fs->scan( $location ) )->sort() as $filename )
			{
				$path = $location . '/' . $filename;

				if( $filename[0] === '.' || $fs instanceof \Aimeos\Base\Filesystem\DirIface && $fs->isDir( $path ) ) {
					continue;
				}

				$this->import( $path );
			}

			$logger->info( sprintf( 'Finished catalog import from "%1$s"', $location ), 'import/xml/catalog' );
		}
		catch( \Exception $e )
		{
			$logger->error( 'Catalog import error: ' . $e->getMessage() . "\n" . $e->getTraceAsString(), 'import/xml/catalog' );
			$this->mail( 'Catalog XML import error', $e->getMessage() . "\n" . $e->getTraceAsString() );
			throw $e;
		}
	}


	/**
	 * Assigns the category to the referenced products
	 *
	 * Categories are assigned to products as product list items of the "catalog"
	 * domain because only those are used by the index and the frontend. Existing
	 * assignments to products which are not referenced any more are removed.
	 *
	 * @param string $catid Unique ID of the category
	 * @param \DomElement[]|null $nodes List of "productitem" nodes or NULL to keep the assignments
	 */
	protected function assign( string $catid, ?array $nodes ) : void
	{
		if( $nodes === null ) {
			return;
		}

		$context = $this->context();
		$manager = \Aimeos\MShop::create( $context, 'product' );
		$listManager = \Aimeos\MShop::create( $context, 'product/lists' );
		$items = [];

		foreach( $this->links( [$catid] ) as $listItem ) {
			$items[$listItem->getParentId() . '|' . $listItem->getType()] = $listItem;
		}

		$obsolete = $items;

		foreach( array_chunk( $nodes, 100 ) as $chunk )
		{
			$codes = $listItems = [];

			foreach( $chunk as $node ) {
				$codes[] = \Aimeos\Base\Str::decode( $node->attributes->getNamedItem( 'ref' )?->nodeValue );
			}

			$filter = $manager->filter()->add( ['product.code' => $codes] )->slice( 0, count( $codes ) );
			$ids = $manager->search( $filter )->col( 'product.id', 'product.code' );

			foreach( $chunk as $node )
			{
				$list = [];
				$code = \Aimeos\Base\Str::decode( $node->attributes->getNamedItem( 'ref' )?->nodeValue );

				if( ( $prodid = $ids->get( $code ) ) === null )
				{
					$msg = sprintf( 'Product with code "%1$s" not found for category with ID "%2$s"', $code, $catid );
					$context->logger()->warning( $msg, 'import/xml/catalog' );
					continue;
				}

				$type = $node->attributes->getNamedItem( 'lists.type' )?->nodeValue ?: 'default';
				$key = $prodid . '|' . $type;
				$listItem = $items[$key] ?? $listManager->create();
				unset( $obsolete[$key] );

				foreach( $node->attributes as $name => $attr ) {
					$list['product.' . $name] = \Aimeos\Base\Str::decode( $attr->nodeValue );
				}

				$list['product.lists.config'] = json_decode( $list['product.lists.config'] ?? '[]', true ) ?: [];
				$list['product.lists.type'] = $type;

				// products referenced twice update the same list item
				$items[$key] = $listItems[$key] = $listItem->fromArray( $list )->setParentId( $prodid )->setDomain( 'catalog' )->setRefId( $catid );
				$this->addType( 'product/lists/type', 'catalog', $type );
			}

			$listManager->save( array_values( $listItems ) );
		}

		$listManager->delete( array_values( $obsolete ) );
	}


	/**
	 * Returns the directory for storing imported files
	 *
	 * @return string Directory for storing imported files
	 */
	protected function backup() : string
	{
		/** controller/jobs/catalog/import/xml/backup
		 * Name of the backup for sucessfully imported files
		 *
		 * After a XML file was imported successfully, you can move it to another
		 * location, so it won't be imported again and isn't overwritten by the
		 * next file that is stored at the same location in the file system.
		 *
		 * You should use an absolute path to be sure but can be relative path
		 * if you absolutely know from where the job will be executed from. The
		 * name of the new backup location can contain placeholders understood
		 * by the PHP DateTime::format() method (with percent signs prefix) to
		 * create dynamic paths, e.g. "backup/%Y-%m-%d" which would create
		 * "backup/2000-01-01". For more information about the date() placeholders,
		 * please have a look  into the PHP documentation of the
		 * {@link https://www.php.net/manual/en/datetime.format.php format() method}.
		 *
		 * **Note:** If no backup name is configured, the file will be removed!
		 *
		 * @type integer Name of the backup file, optionally with date/time placeholders
		 * @since 2019.04
		 * @see controller/jobs/catalog/import/xml/domains
		 * @see controller/jobs/catalog/import/xml/location
		 * @see controller/jobs/catalog/import/xml/max-query
		 */
		$backup = $this->context()->config()->get( 'controller/jobs/catalog/import/xml/backup' );
		return \Aimeos\Base\Str::strtime( (string) $backup );
	}


	/**
	 * Returns the list of domain names that should be retrieved along with the catalog items
	 *
	 * @return array List of domain names
	 */
	protected function domains() : array
	{
		/** controller/jobs/catalog/import/xml/domains
		 * List of item domain names that should be retrieved along with the catalog items
		 *
		 * For efficient processing, the items associated to the products can be
		 * fetched to, minimizing the number of database queries required. To be
		 * most effective, the list of item domain names should be used in the
		 * mapping configuration too, so the retrieved items will be used during
		 * the import.
		 *
		 * @type array Associative list of MShop item domain names
		 * @since 2019.04
		 * @see controller/jobs/catalog/import/xml/backup
		 * @see controller/jobs/catalog/import/xml/location
		 * @see controller/jobs/catalog/import/xml/max-query
		 */
		return (array) $this->context()->config()->get( 'controller/jobs/catalog/import/xml/domains', ['media', 'text'] );
	}


	/**
	 * Imports the XML file given by its path
	 *
	 * @param string $path Relative path to the XML file in the file system
	 */
	protected function import( string $path ) : void
	{
		$xml = new \XMLReader();
		$context = $this->context();
		$logger = $context->logger();

		$fs = $context->fs( 'fs-import' );
		$tmpfile = $fs->readf( $path );

		if( $xml->open( $tmpfile, null, LIBXML_COMPACT | LIBXML_PARSEHUGE ) === false ) {
			throw new \Aimeos\Controller\Jobs\Exception( sprintf( 'No XML file "%1$s" found', $tmpfile ) );
		}

		$logger->info( sprintf( 'Started catalog import from file "%1$s"', $path ), 'import/xml/catalog' );

		// @phpstan-ignore argument.type
		$this->importTree( $xml, $this->domains() );
		$this->saveTypes();

		foreach( $this->getProcessors() as $proc ) {
			$proc->finish();
		}

		unlink( $tmpfile );

		if( !empty( $backup = $this->backup() ) ) {
			$fs->move( $path, $backup );
		} else {
			$fs->rm( $path );
		}

		$logger->info( sprintf( 'Finished catalog import from file "%1$s"', $path ), 'import/xml/catalog' );
	}


	/**
	 * Imports a single category node
	 *
	 * @param \DomElement $node DOM node of "catalogitem" element
	 * @param string[] $domains List of domain names whose referenced items will be updated in the catalog items
	 * @param string|null $parentid ID of the parent catalog node
	 * @type array &$map Will contain the associative list of code/ID pairs of the child categories
	 * @return string Catalog ID of the imported category
	 */
	protected function importNode( \DomElement $node, array $domains, ?string $parentid, array &$map ) : string
	{
		$manager = \Aimeos\MShop::create( $this->context(), 'catalog' );
		$item = null;
		$products = $this->products( $node );

		if( ( $attr = $node->attributes->getNamedItem( 'ref' ) ) !== null )
		{
			try {
				$item = $manager->find( $attr->nodeValue, $domains );
			} catch( \Aimeos\MShop\Exception $e ) {} // not found, create new
		}

		if( $item )
		{
			$manager->move( $item->getId(), $item->getParentId(), $parentid );

			// @phpstan-ignore argument.type
			$item = $this->process( $item, $node );
			$currentid = (string) $manager->save( $item )->getId();
			unset( $item );

			$tree = $manager->getTree( $currentid, [], \Aimeos\MW\Tree\Manager\Base::LEVEL_LIST );

			foreach( $tree->getChildren() as $child ) {
				$map[$child->getCode()] = $child->getId();
			}
		}
		else
		{
			// @phpstan-ignore argument.type
			$item = $this->process( $manager->create(), $node );
			$currentid = (string) $manager->insert( $item, $parentid )->getId();
		}

		$this->assign( $currentid, $products );
		return $currentid;
	}


	/**
	 * Imports the catalog document
	 *
	 * @param \XMLReader $xml Catalog document to import
	 * @param string[] $domains List of domain names whose referenced items will be updated in the catalog items
	 * @param string|null $parentid ID of the parent catalog node
	 * @param array $map Associative list of catalog code as keys and category ID as values
	 */
	protected function importTree( \XMLReader $xml, array $domains, ?string $parentid = null, array $map = [] ) : void
	{
		$total = 0;
		$failed = false;
		$childMap = [];
		$currentid = $parentid;
		$manager = \Aimeos\MShop::create( $this->context(), 'catalog' );

		while( $xml->read() === true )
		{
			if( $xml->nodeType === \XMLReader::ELEMENT && $xml->name === 'catalogitem' )
			{
				// expand into a document because nodes without one are read-only
				if( ( $node = $xml->expand( new \DOMDocument() ) ) === false )
				{
					$msg = sprintf( 'Expanding "%1$s" node failed', 'catalogitem' );
					throw new \Aimeos\Controller\Jobs\Exception( $msg );
				}

				if( ( $ref = $node->attributes->getNamedItem( 'ref' )?->nodeValue ) !== null ) {
					unset( $map[$ref] );
				}

				try
				{
					$manager->begin();
					// @phpstan-ignore argument.type
					$currentid = $this->importNode( $node, $domains, $parentid, $childMap );
					$manager->commit();

					$failed = false;
					$total++;
				}
				catch( \Throwable $t )
				{
					$manager->rollback();

					$msg = sprintf( 'Unable to import category with code "%1$s": %2$s', $ref, $t->getMessage() );
					$this->context()->logger()->error( $msg, 'import/xml/catalog' );

					$childMap = [];
					$failed = true;
				}
			}
			elseif( $xml->nodeType === \XMLReader::ELEMENT && $xml->name === 'catalog' )
			{
				if( $failed ) // skip sub-categories of the category that couldn't be imported
				{
					$depth = $xml->depth;
					while( $xml->read() && !( $xml->nodeType === \XMLReader::END_ELEMENT && $xml->name === 'catalog' && $xml->depth === $depth ) );
					continue;
				}

				$this->importTree( $xml, $domains, $currentid, $childMap );
				$childMap = [];
			}
			elseif( $xml->nodeType === \XMLReader::END_ELEMENT && $xml->name === 'catalog' )
			{
				$this->remove( $map );
				break;
			}
		}
	}


	/**
	 * Returns the product list items which assign the products to the given categories
	 *
	 * @param array $catIds List of category IDs
	 * @return \Aimeos\Map List of product list items implementing \Aimeos\MShop\Common\Item\Lists\Iface
	 */
	protected function links( array $catIds ) : \Aimeos\Map
	{
		$context = $this->context();
		$manager = \Aimeos\MShop::create( $context, 'product/lists' );
		$keys = [];

		if( !isset( $this->listTypes ) )
		{
			$typeManager = \Aimeos\MShop::create( $context, 'product/lists/type' );
			$filter = $typeManager->filter()->add( ['product.lists.type.domain' => 'catalog'] )->slice( 0, 10000 );
			$this->listTypes = $typeManager->search( $filter )->getCode()->all();
		}

		// types used in the import aren't stored before the end
		$types = array_unique( array_merge( $this->listTypes, $this->typeMap['product/lists/type']['catalog'] ?? [] ) );

		// the list key is indexed while the reference ID isn't
		foreach( $catIds as $catId )
		{
			foreach( $types as $type ) {
				$keys[] = 'catalog|' . $type . '|' . $catId;
			}
		}

		$filter = $manager->filter()->add( ['product.lists.key' => $keys] )->slice( 0, 0x7fffffff );
		return $manager->search( $filter );
	}


	/**
	 * Returns the path to the directory with the XML file
	 *
	 * @return string Path to the directory with the XML file
	 */
	protected function location() : string
	{
		/** controller/jobs/catalog/import/xml/location
		 * Directory where the CSV files are stored which should be imported
		 *
		 * It's the relative path inside the "fs-import" virtual file system
		 * configuration. The default location of the "fs-import" file system is:
		 *
		 * * Laravel: ./storage/import/
		 * * TYPO3: /uploads/tx_aimeos/.secure/import/
		 *
		 * @type string Relative path to the XML files
		 * @since 2019.04
		 * @see controller/jobs/catalog/import/xml/backup
		 * @see controller/jobs/catalog/import/xml/domains
		 * @see controller/jobs/catalog/import/xml/max-query
		 */
		return (string) $this->context()->config()->get( 'controller/jobs/catalog/import/xml/location', 'catalog' );
	}


	/**
	 * Updates the catalog item and its referenced items using the given DOM node
	 *
	 * @param \Aimeos\MShop\Catalog\Item\Iface $item Catalog item object to update
	 * @param \DomElement $node DOM node used for updateding the catalog item
	 * @return \Aimeos\MShop\Catalog\Item\Iface $item Updated catalog item object
	 */
	protected function process( \Aimeos\MShop\Catalog\Item\Iface $item, \DomElement $node ) : \Aimeos\MShop\Catalog\Item\Iface
	{
		try
		{
			$list = [];

			foreach( $node->attributes as $attr ) {
				$list[$attr->nodeName] = $attr->nodeValue;
			}

			foreach( $node->childNodes as $tag )
			{
				if( $tag->nodeName === 'lists' ) {
					$item = $this->getProcessor( $tag->nodeName )->process( $item, $tag );
				} elseif( $tag->nodeName[0] !== '#' ) {
					$list[$tag->nodeName] = $tag->nodeValue;
				}
			}

			$list['catalog.config'] = isset( $list['catalog.config'] ) ? json_decode( $list['catalog.config'], true ) : [];
			$item->fromArray( $list, true );
		}
		catch( \Exception $e )
		{
			$msg = 'Catalog import error: ' . $e->getMessage() . "\n" . $e->getTraceAsString();
			$this->context()->logger()->error( $msg, 'import/xml/catalog' );
		}

		return $item; // @phpstan-ignore return.type
	}


	/**
	 * Deletes the categories including their sub-categories and the product assignments
	 *
	 * @param array $ids List of category IDs
	 */
	protected function remove( array $ids ) : void
	{
		if( empty( $ids ) ) {
			return;
		}

		$catIds = [];
		$manager = \Aimeos\MShop::create( $this->context(), 'catalog' );

		foreach( $ids as $id ) {
			$catIds = array_merge( $catIds, $manager->getTree( (string) $id, [] )->toList()->keys()->all() );
		}

		$manager->delete( $ids );

		foreach( array_chunk( $catIds, 100 ) as $chunk ) {
			\Aimeos\MShop::create( $this->context(), 'product/lists' )->delete( $this->links( $chunk ) );
		}
	}


	/**
	 * Removes the referenced products from the category node and returns them
	 *
	 * @param \DomElement $node DOM node of "catalogitem" element
	 * @return \DomElement[]|null List of "productitem" nodes or NULL if the products aren't part of the node
	 */
	protected function products( \DomElement $node ) : ?array
	{
		$list = null;

		foreach( $node->childNodes as $tag )
		{
			if( $tag->nodeName !== 'lists' ) {
				continue;
			}

			foreach( iterator_to_array( $tag->childNodes ) as $domain )
			{
				if( $domain->nodeName !== 'product' ) {
					continue;
				}

				$list ??= [];

				foreach( $domain->childNodes as $child )
				{
					if( $child->nodeName === 'productitem' && $child->attributes->getNamedItem( 'ref' ) ) {
						$list[] = $child;
					}
				}

				$tag->removeChild( $domain );
			}
		}

		return $list;
	}
}
