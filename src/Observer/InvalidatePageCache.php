<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Observer;

use Infrangible\Core\Helper\Cache;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Marks the page cache as outdated after an offer was saved or deleted.
 */
class InvalidatePageCache implements ObserverInterface
{
    /**
     * @param Cache $cacheHelper
     */
    public function __construct(protected Cache $cacheHelper)
    {
    }

    /**
     * Marks the page cache as outdated.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $this->cacheHelper->invalidateFullPageCache();
    }
}
