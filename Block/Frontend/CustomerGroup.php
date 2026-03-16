<?php
namespace Vendor\WholesaleApproval\Block\Frontend;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;

class CustomerGroup extends Template
{
    const HIDDEN_GROUP_IDS = [0]; // 0 = NOT LOGGED IN

    protected GroupRepositoryInterface $groupRepository;
    protected SearchCriteriaBuilder $searchCriteriaBuilder;

    public function __construct(
        Context $context,
        GroupRepositoryInterface $groupRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->groupRepository       = $groupRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
    }

    public function getCustomerGroups(): array
    {
        $searchCriteria = $this->searchCriteriaBuilder->create();
        $groups         = $this->groupRepository->getList($searchCriteria)->getItems();
        $result         = [];

        foreach ($groups as $group) {
            if (in_array((int)$group->getId(), self::HIDDEN_GROUP_IDS)) {
                continue;
            }
            $result[] = [
                'id'    => $group->getId(),
                'label' => $group->getCode(),
            ];
        }

        return $result;
    }
}
