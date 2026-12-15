<?php

/**
 * @license LGPLv3, http://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org), 2026
 * @package Controller
 * @subpackage Jobs
 */


namespace Aimeos\Controller\Jobs\Text\Markdown;


/**
 * Text Markdown migration job controller.
 *
 * @package Controller
 * @subpackage Jobs
 */
class Standard
	extends \Aimeos\Controller\Jobs\Base
	implements \Aimeos\Controller\Jobs\Iface
{
	/** controller/jobs/text/markdown/name
	 * Class name of the used text markdown job controller implementation
	 *
	 * Each default job controller can be replace by an alternative imlementation.
	 * To use this implementation, you have to set the last part of the class
	 * name as configuration value so the controller factory knows which class it
	 * has to instantiate.
	 *
	 * For example, if the name of the default class is
	 *
	 *  \Aimeos\Controller\Jobs\Text\Markdown\Standard
	 *
	 * and you want to replace it with your own version named
	 *
	 *  \Aimeos\Controller\Jobs\Text\Markdown\Mymarkdown
	 *
	 * then you have to set the this configuration option:
	 *
	 *  controller/text/markdown/name = Mymarkdown
	 *
	 * The value is the last part of your own class name and it's case sensitive,
	 * so take care that the configuration value is exactly named like the last
	 * part of the class name.
	 *
	 * The allowed characters of the class name are A-Z, a-z and 0-9. No other
	 * characters are possible! You should always start the last part of the class
	 * name with an upper case character and continue only with lower case characters
	 * or numbers. Avoid chamel case names like "Mymarkdown"!
	 *
	 * @param string Last part of the class name
	 * @since 2026.10
	 */

	/** controller/jobs/text/markdown/decorators/excludes
	 * Excludes decorators added by the "common" option from the text markdown controllers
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
	 *  controller/jobs/text/markdown/decorators/excludes = array( 'decorator1' )
	 *
	 * This would remove the decorator named "decorator1" from the list of
	 * common decorators ("\Aimeos\Controller\Jobs\Common\Decorator\*") added via
	 * "controller/jobs/common/decorators/default" to this job controller.
	 *
	 * @param array List of decorator names
	 * @since 2026.10
	 * @see controller/jobs/common/decorators/default
	 * @see controller/jobs/text/markdown/decorators/global
	 * @see controller/jobs/text/markdown/decorators/local
	 */

	/** controller/jobs/text/markdown/decorators/global
	 * Adds a list of globally available decorators only to the text markdown controllers
	 *
	 * Decorators extend the functionality of a class by adding new aspects
	 * (e.g. log what is currently done), executing the methods of the underlying
	 * class only in certain conditions (e.g. only for logged in users) or
	 * modify what is returned to the caller.
	 *
	 * This option allows you to wrap global decorators
	 * ("\Aimeos\Controller\Jobs\Common\Decorator\*") around the job controller.
	 *
	 *  controller/jobs/text/markdown/decorators/global = array( 'decorator1' )
	 *
	 * This would add the decorator named "decorator1" defined by
	 * "\Aimeos\Controller\Jobs\Common\Decorator\Decorator1" only to this job controller.
	 *
	 * @param array List of decorator names
	 * @since 2026.10
	 * @see controller/jobs/common/decorators/default
	 * @see controller/jobs/text/markdown/decorators/excludes
	 * @see controller/jobs/text/markdown/decorators/local
	 */

	/** controller/jobs/text/markdown/decorators/local
	 * Adds a list of local decorators only to the text markdown controllers
	 *
	 * Decorators extend the functionality of a class by adding new aspects
	 * (e.g. log what is currently done), executing the methods of the underlying
	 * class only in certain conditions (e.g. only for logged in users) or
	 * modify what is returned to the caller.
	 *
	 * This option allows you to wrap local decorators
	 * ("\Aimeos\Controller\Jobs\Text\Markdown\Decorator\*") around this job controller.
	 *
	 *  controller/jobs/text/markdown/decorators/local = array( 'decorator2' )
	 *
	 * This would add the decorator named "decorator2" defined by
	 * "\Aimeos\Controller\Jobs\Text\Markdown\Decorator\Decorator2" only to this job
	 * controller.
	 *
	 * @param array List of decorator names
	 * @since 2026.10
	 * @see controller/jobs/common/decorators/default
	 * @see controller/jobs/text/markdown/decorators/excludes
	 * @see controller/jobs/text/markdown/decorators/global
	 */


	/**
	 * Returns the localized name of the job.
	 *
	 * @return string Name of the job
	 */
	public function getName() : string
	{
		return $this->context()->translate( 'controller/jobs', 'Convert HTML texts to Markdown' );
	}


	/**
	 * Returns the localized description of the job.
	 *
	 * @return string Description of the job
	 */
	public function getDescription() : string
	{
		return $this->context()->translate( 'controller/jobs', 'Converts the HTML content of Markdown text types once' );
	}


	/**
	 * Executes the job.
	 *
	 * @throws \Aimeos\Controller\Jobs\Exception If an error occurs
	 */
	public function run()
	{
		$context = $this->context();
		$manager = \Aimeos\MShop::create( $context, 'text' );
		$types = array_values( (array) $context->config()->get( 'mshop/text/manager/markdown/types', [] ) );

		$filter = $manager->filter();
		$filter->add( $filter->and( [
			$filter->compare( '==', 'text.siteid', $context->locale()->getSiteId() ),
			$filter->compare( '==', 'text.type', $types ),
			$filter->compare( '=~', 'text.content', '<' ),
		] ) );
		$cursor = $manager->cursor( $filter );
		$changed = false;

		while( $items = $manager->iterate( $cursor ) )
		{
			foreach( $items as $item )
			{
				if( \Aimeos\MShop\Text\Markdown::hasHtml( $content = $item->getContent() ) ) {
					$item->setContent( \Aimeos\MShop\Text\Markdown::fromHtml( $content ) );
					$changed = true;
				}
			}

			try
			{
				$manager->begin();
				$manager->save( $items );
				$manager->commit();
			}
			catch( \Throwable $t )
			{
				$manager->rollback();
				throw $t;
			}
		}

		if( $changed ) {
			$context->cache()->clear();
		}
	}
}
