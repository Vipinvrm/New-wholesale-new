<?php
namespace Vendor\WholesaleApproval\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Vendor\WholesaleApproval\Model\Config\Source\ApprovalStatus;
use Psr\Log\LoggerInterface;

/**
 * Syncs Customer Group when admin saves wholesale_approval_status
 */
class AdminCustomerSaveAfter implements ObserverInterface
{
    const WHOLESALE_GROUP_ID = 2;
    const DEFAULT_GROUP_ID   = 1;

    protected CustomerRepositoryInterface $customerRepository;
    protected LoggerInterface $logger;

    public function __construct(
        CustomerRepositoryInterface $customerRepository,
        LoggerInterface $logger
    ) {
        $this->customerRepository = $customerRepository;
        $this->logger             = $logger;
    }

    public function execute(Observer $observer): void
    {
        try {
            $customer = $observer->getEvent()->getCustomer();
            if (!$customer || !$customer->getId()) {
                return;
            }

            $statusAttr  = $customer->getCustomAttribute('wholesale_approval_status');
            $statusValue = $statusAttr ? $statusAttr->getValue() : null;

            if (empty($statusValue)) {
                return;
            }

            $currentGroupId = (int)$customer->getGroupId();

            if ($statusValue === ApprovalStatus::APPROVED) {
                if ($currentGroupId !== self::WHOLESALE_GROUP_ID) {
                    $customer->setGroupId(self::WHOLESALE_GROUP_ID);
                    $this->customerRepository->save($customer);
                }
            } else {
                if ($currentGroupId === self::WHOLESALE_GROUP_ID) {
                    $customer->setGroupId(self::DEFAULT_GROUP_ID);
                    $this->customerRepository->save($customer);
                }
            }
        } catch (\Exception $e) {
            $this->logger->error('WholesaleApproval AdminSave Error: ' . $e->getMessage());
        }
    }
}
