<?php
namespace Vendor\WholesaleApproval\Plugin;

use Magento\Customer\Model\ResourceModel\Grid\Collection;

class CustomerGridCollectionPlugin
{
    public function beforeLoad(Collection $collection, $printQuery = false, $logQuery = false)
    {
        if (!$collection->isLoaded()) {
            $collection->getSelect()->joinLeft(
                ['wholesale' => $collection->getResource()->getTable('customer_entity_varchar')],
                "wholesale.entity_id = main_table.entity_id 
                 AND wholesale.attribute_id = (
                     SELECT attribute_id FROM eav_attribute 
                     WHERE attribute_code = 'wholesale_approval_status' 
                     AND entity_type_id = (
                         SELECT entity_type_id FROM eav_entity_type WHERE entity_type_code = 'customer'
                     )
                 )",
                ['wholesale_approval_status' => 'wholesale.value']
            );
        }
        return [$printQuery, $logQuery];
    }
}
