<?php /** @noinspection PhpDeprecationInspection the parent class requires the registry */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Block\Adminhtml\Offer;

use FeWeDev\Base\Arrays;
use Infrangible\CatalogProductOptionOffer\Model\Offer;
use Infrangible\Core\Helper\Product;
use Infrangible\Core\Helper\Registry as RegistryHelper;
use Magento\Backend\Block\Template\Context;
use Magento\Catalog\Model\Product\Option;
use Magento\Framework\Data\Form\Element\Fieldset;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;

/**
 * The form of an offer.
 */
class Form extends \Infrangible\BackendWidget\Block\Form
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param FormFactory $formFactory
     * @param Arrays $arrays
     * @param RegistryHelper $registryHelper
     * @param \Infrangible\BackendWidget\Helper\Form $formHelper
     * @param Product $productHelper
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        Arrays $arrays,
        RegistryHelper $registryHelper,
        \Infrangible\BackendWidget\Helper\Form $formHelper,
        protected Product $productHelper,
        array $data = []
    ) {
        parent::__construct($context, $registry, $formFactory, $arrays, $registryHelper, $formHelper, $data);
    }

    /**
     * Adds the settings of the offer and, for saved offers, the options of the product.
     *
     * @param \Magento\Framework\Data\Form $form
     *
     * @return void
     */
    protected function prepareFields(\Magento\Framework\Data\Form $form): void
    {
        $fieldSet = $form->addFieldset('general', ['legend' => __('General')]);

        $this->addTextField($fieldSet, 'name', (string)__('Name'), true);
        $this->addTextareaField($fieldSet, 'description', (string)__('Description'));
        $this->addProductNameField($fieldSet, 'product_id', (string)__('Product'), true);
        $this->addPriceField($fieldSet, 'price', (string)__('Price'), true);
        $this->addWebsiteSelectField($fieldSet, 'website_id');
        $this->addYesNoWithDefaultField($fieldSet, 'active', (string)__('Active'), 1);
        $this->addYesNoWithDefaultField($fieldSet, 'product_view', (string)__('Product View'), 1);
        $this->addYesNoWithDefaultField($fieldSet, 'cart', (string)__('Cart'), 1);

        $offer = $this->getObject();

        if ($offer instanceof Offer && $offer->getId()) {
            $this->addOptionFields($form->addFieldset('options', ['legend' => __('Options')]), $offer);
        }
    }

    /**
     * Adds a checkbox for each option and for each of its values.
     *
     * @param Fieldset $fieldSet
     * @param Offer $offer
     *
     * @return void
     */
    private function addOptionFields(Fieldset $fieldSet, Offer $offer): void
    {
        $selected = [];

        foreach ($offer->getOptions() as $offerOption) {
            $optionId = $offerOption->getData('option_id');
            $valueId = $offerOption->getData('option_value_id');

            $selected[] = sprintf('%d-%d', is_numeric($optionId) ? $optionId : 0, is_numeric($valueId) ? $valueId : 0);
        }

        $product = $this->productHelper->loadProduct((int)$offer->getText('product_id'));

        /** @var Option $option */
        foreach ($product->getOptions() ?? [] as $option) {
            $optionId = $option->getId();
            $optionId = is_numeric($optionId) ? (int)$optionId : 0;
            $values = $option->getValues() ?? [];

            $fieldSet->addField(
                sprintf('option_id_%d_title', $optionId),
                'label',
                ['value' => $option->getTitle()]
            );

            $this->formHelper->addSimpleCheckboxField(
                $fieldSet,
                sprintf('option_ids[%d]', $optionId),
                (string)($values ? __('Select any') : $option->getTitle()),
                1,
                in_array(sprintf('%d-0', $optionId), $selected, true)
            );

            foreach ($values as $value) {
                $valueId = (int)$value->getOptionTypeId();

                $this->formHelper->addSimpleCheckboxField(
                    $fieldSet,
                    sprintf('option_value_ids[%d][%d]', $optionId, $valueId),
                    $value->getTitle(),
                    1,
                    in_array(sprintf('%d-%d', $optionId, $valueId), $selected, true)
                );
            }
        }
    }
}
