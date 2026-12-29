<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Controller\Adminhtml\Offer;

use Infrangible\CatalogProductOptionOffer\Traits\Offer;

/**
 * Shows the list of the offers.
 */
class Index extends \Infrangible\BackendWidget\Controller\Backend\Object\Index
{
    use Offer;
}
