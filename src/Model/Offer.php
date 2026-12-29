<?php /** @noinspection PhpDeprecationInspection the parent class requires the registry */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Model;

use Exception;
use Infrangible\CatalogProductOptionOffer\Model\Offer\Option;
use Infrangible\CatalogProductOptionOffer\Model\Offer\OptionFactory;
use Infrangible\CatalogProductOptionOffer\Model\ResourceModel\Offer\Option\Collection;
use Infrangible\CatalogProductOptionOffer\Model\ResourceModel\Offer\Option\CollectionFactory;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

/**
 * An offer: options of a product for one price.
 */
class Offer extends AbstractModel
{
    /** @var string */
    protected $_eventPrefix = 'catalog_product_option_offer';

    /** @var Option[]|null */
    private ?array $options = null;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param OptionFactory $offerOptionFactory
     * @param ResourceModel\Offer\Option $offerOptionResource
     * @param CollectionFactory $offerOptionCollectionFactory
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     * @phpstan-param AbstractDb<DataObject>|null $resourceCollection
     * @phpstan-param array<string, mixed> $data
     *
     * @throws LocalizedException
     */
    public function __construct(
        Context $context,
        Registry $registry,
        protected OptionFactory $offerOptionFactory,
        protected ResourceModel\Offer\Option $offerOptionResource,
        protected CollectionFactory $offerOptionCollectionFactory,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    /**
     * Initializes the resource model.
     *
     * @return void
     * @throws LocalizedException
     */
    protected function _construct(): void
    {
        $this->_init(ResourceModel\Offer::class);
    }

    /**
     * Returns the price of the offer.
     *
     * @return float
     */
    public function getPrice(): float
    {
        $price = $this->getData('price');

        return is_numeric($price) ? (float)$price : 0.0;
    }

    /**
     * Returns a text of the offer, for example its name.
     *
     * @param string $fieldName
     *
     * @return string
     */
    public function getText(string $fieldName): string
    {
        $value = $this->getData($fieldName);

        return is_scalar($value) ? (string)$value : '';
    }

    /**
     * Sets the times of the creation and of the last change.
     *
     * @return AbstractModel
     */
    public function beforeSave(): AbstractModel
    {
        if ($this->isObjectNew()) {
            $this->setData('created_at', gmdate('Y-m-d H:i:s'));
        }

        $this->setData('updated_at', gmdate('Y-m-d H:i:s'));

        return parent::beforeSave();
    }

    /**
     * Saves the options, if they were set with "option_ids" and "option_value_ids".
     *
     * @return AbstractModel
     * @throws Exception
     */
    public function afterSave(): AbstractModel
    {
        parent::afterSave();

        $optionIds = $this->getData('option_ids');
        $optionValueIds = $this->getData('option_value_ids');

        if (is_array($optionIds) || is_array($optionValueIds)) {
            $newOptions = [];

            foreach (is_array($optionIds) ? $optionIds : [] as $optionId) {
                $newOptions[ $this->getOptionKey($optionId, null) ] = [$optionId, null];
            }

            foreach (is_array($optionValueIds) ? $optionValueIds : [] as $optionId => $valueIds) {
                foreach (is_array($valueIds) ? $valueIds : [] as $valueId) {
                    $newOptions[ $this->getOptionKey($optionId, $valueId) ] = [$optionId, $valueId];
                }
            }

            $this->saveOptions($newOptions);
        }

        return $this;
    }

    /**
     * Deletes the options that are no longer part of the offer and adds the new ones.
     *
     * @param array $newOptions
     * @phpstan-param array<string, array{mixed, mixed}> $newOptions
     *
     * @return void
     * @throws Exception
     */
    private function saveOptions(array $newOptions): void
    {
        foreach ($this->getOptions() as $offerOption) {
            $key = $this->getOptionKey($offerOption->getData('option_id'), $offerOption->getData('option_value_id'));

            if (array_key_exists($key, $newOptions)) {
                unset($newOptions[ $key ]);
            } else {
                $this->offerOptionResource->delete($offerOption);
            }
        }

        foreach ($newOptions as [$optionId, $valueId]) {
            $offerOption = $this->offerOptionFactory->create();

            $offerOption->setData('offer_id', $this->getId());
            $offerOption->setData('option_id', $optionId);
            $offerOption->setData('option_value_id', $valueId);

            $this->offerOptionResource->save($offerOption);
        }

        $this->options = null;
    }

    /**
     * Returns a key that is the same for the same option and value.
     *
     * @param mixed $optionId
     * @param mixed $valueId
     *
     * @return string
     */
    private function getOptionKey(mixed $optionId, mixed $valueId): string
    {
        return sprintf('%d-%d', is_numeric($optionId) ? $optionId : 0, is_numeric($valueId) ? $valueId : 0);
    }

    /**
     * Returns the options that the offer includes, one for each value.
     *
     * @return Option[]
     */
    public function getOptions(): array
    {
        if ($this->options === null) {
            $this->options = [];

            foreach ($this->getOptionsCollection()->getItems() as $offerOption) {
                if ($offerOption instanceof Option) {
                    $this->options[] = $offerOption;
                }
            }
        }

        return $this->options;
    }

    /**
     * Returns the collection with the options of the offer.
     *
     * @return Collection
     */
    private function getOptionsCollection(): Collection
    {
        $offerId = $this->getId();

        $collection = $this->offerOptionCollectionFactory->create();
        $collection->addOfferFilter(is_numeric($offerId) ? (int)$offerId : 0);

        return $collection;
    }
}
