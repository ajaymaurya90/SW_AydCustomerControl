<?php

namespace AydCustomerControl\Service;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\IdSearchResult;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\CustomField\CustomFieldTypes;

class CustomFieldsInstaller
{
    /**
     * @var EntityRepository
     */
    private EntityRepository $customFieldRepository;
    private EntityRepository $customFieldSetRepository;
    private EntityRepository $customFieldSetRelationRepository;

    private string $customerCustomFieldSetName = 'ayd_customer_account_status_set';
    public static string $customerCustomFieldName = 'ayd_customer_account_status';

    public function __construct(
        EntityRepository $customFieldRepository,
        EntityRepository $customFieldSetRepository,
        EntityRepository $customFieldSetRelationRepository
    )
    {
        $this->customFieldRepository = $customFieldRepository;
        $this->customFieldSetRepository = $customFieldSetRepository;
        $this->customFieldSetRelationRepository = $customFieldSetRelationRepository;
    }

    public function createCustomerCustomFields(Context $context)
    {
        $customFieldPosition = 0;
        $customerFieldSet = [
            'id' => $this->getFieldSetId($context, $this->customerCustomFieldSetName),
            'name' => $this->customerCustomFieldSetName,
            'config' => [
                'label' => [
                    'de-DE' => 'Ayd Account Approval',
                    'en-GB' => 'Ayd Kontofreigabe'
                ]
            ],
            'customFields' => [
                [
                    'name' => self::$customerCustomFieldName,
                    'id' => $this->getFieldId($context, self::$customerCustomFieldName),
                    'type' => CustomFieldTypes::SELECT,
                    'config' => [
                        'label' => [
                            'de-DE' => 'Registration Status',
                            'en-GB' => 'Registrierungsstatus'
                        ],
                        'componentName' => 'sw-single-select',
                        'customFieldType' => 'select',
                        'options' => [
                            ['value' => 'pending',  'label' => ['en-GB' => 'Pending',  'de-DE' => 'Ausstehend']],
                            ['value' => 'approved', 'label' => ['en-GB' => 'Approved', 'de-DE' => 'Genehmigt']],
                            ['value' => 'rejected', 'label' => ['en-GB' => 'Rejected', 'de-DE' => 'Abgelehnt']],
                        ],
                        'helpText' => [
                            'en-GB' => 'You may change the customer account status from here',
                            'en-DE' => 'Hier können Sie den Status Ihres Kundenkontos ändern.'
                        ],

                        'customFieldPosition' => ++$customFieldPosition
                    ],
                ]
            ],
            'relations' => [
                [
                    'id' => $this->getRelationId($context, 'customer', $this->getFieldSetId($context, $this->customerCustomFieldSetName)),
                    'entityName' => 'customer'
                ]
            ]
        ];

        $customFieldSet = $this->customFieldsExist($context, $this->customerCustomFieldSetName);
        if($customFieldSet) {
            $this->customFieldSetRepository->update([
                $customerFieldSet
            ], $context);
        } else {
            $this->customFieldSetRepository->create([
                $customerFieldSet
            ], $context);
        }
    }

    public function deleteCustomerCustomFields(Context $context)
    {
        $fieldSetId = $this->customFieldsExist($context, $this->customerCustomFieldSetName);
        if($fieldSetId) {
            $this->customFieldSetRepository->delete(
                [
                    array_values($fieldSetId->getData())[0]
                ], $context
            );
        }
    }

    /**
     * @param Context $context
     * @param $setName
     * @return null|IdSearchResult
     *
     * Checks if CustomFields with the given Set name already exist and returns their IDs, if found
     */
    private function customFieldsExist(Context $context, $setName): ?IdSearchResult {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsAnyFilter('name', [$setName]));

        $ids = $this->customFieldSetRepository->searchIds($criteria, $context);

        return $ids->getTotal() > 0 ? $ids : null;
    }

    /**
     * @param Context $context
     * @param $fieldSetName
     * @return string
     *
     * Gets an ID for a CustomFieldSet
     *
     * Returns ID from database or a new one
     */
    private function getFieldSetId(Context $context, $fieldSetName): string {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsAnyFilter('name', [$fieldSetName]));
        $ids = $this->customFieldSetRepository->searchIds($criteria, $context);

        return $ids->getTotal() > 0 ? array_values($ids->getData())[0]['id'] : Uuid::randomHex();
    }

    /**
     * @param Context $context
     * @param $fieldName
     * @return string
     *
     * Gets an ID for a CustomField
     *
     * Returns ID from the database or a new one
     */
    private function getFieldId(Context $context, $fieldName): string {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsAnyFilter('name', [$fieldName]));
        $ids = $this->customFieldRepository->searchIds($criteria, $context);

        return $ids->getTotal() > 0 ? array_values($ids->getData())[0]['id'] : Uuid::randomHex();
    }

    /**
     * @param Context $context
     * @param $relationName
     * @param $setId
     * @return string
     *
     * Gets an ID for a CustomFieldRelation
     *
     * Returns Id from the database or a new one
     */
    private function getRelationId(Context $context, $relationName, $setId): string {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsAnyFilter('customFieldSetId', [$setId]))->addFilter(new EqualsAnyFilter('entityName', [$relationName]));
        $ids = $this->customFieldSetRelationRepository->searchIds($criteria, $context);

        return $ids->getTotal() > 0 ? array_values($ids->getData())[0]['id'] : Uuid::randomHex();
    }

}