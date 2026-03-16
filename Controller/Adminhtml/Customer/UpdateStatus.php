<?php
declare(strict_types=1);

namespace Vendor\WholesaleApproval\Controller\Adminhtml\Customer;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Indexer\IndexerRegistry;
use Vendor\WholesaleApproval\Model\Config\Source\ApprovalStatus;
use Psr\Log\LoggerInterface;

class UpdateStatus extends Action
{
    const ADMIN_RESOURCE     = 'Magento_Customer::manage';
    const WHOLESALE_GROUP_ID = 2;
    const DEFAULT_GROUP_ID   = 1;

    protected JsonFactory                 $resultJsonFactory;
    protected CustomerRepositoryInterface $customerRepository;
    protected IndexerRegistry             $indexerRegistry;
    protected LoggerInterface             $logger;

    public function __construct(
        Context                     $context,
        JsonFactory                 $resultJsonFactory,
        CustomerRepositoryInterface $customerRepository,
        IndexerRegistry             $indexerRegistry,
        LoggerInterface             $logger
    ) {
        parent::__construct($context);
        $this->resultJsonFactory  = $resultJsonFactory;
        $this->customerRepository = $customerRepository;
        $this->indexerRegistry    = $indexerRegistry;
        $this->logger             = $logger;
    }

    public function execute()
    {
        $result     = $this->resultJsonFactory->create();
        $customerId = (int)$this->getRequest()->getParam('customer_id');
        $status     = (string)$this->getRequest()->getParam('status');

        $allowed = [ApprovalStatus::PENDING, ApprovalStatus::APPROVED, ApprovalStatus::DISAPPROVED];

        if (!$customerId || !in_array($status, $allowed, true)) {
            return $result->setData(['success' => false, 'message' => 'Invalid request.']);
        }

        try {
            $customer = $this->customerRepository->getById($customerId);

            $customer->setCustomAttribute('wholesale_approval_status', $status);

            if ($status === ApprovalStatus::APPROVED) {
                $customer->setGroupId(self::WHOLESALE_GROUP_ID);
            } else {
                $customer->setGroupId(self::DEFAULT_GROUP_ID);
            }

            $this->customerRepository->save($customer);

            // Grid turant update ho — reindex single row
            try {
                $this->indexerRegistry->get('customer_grid')->reindexRow($customerId);
            } catch (\Exception $e) {
                $this->logger->warning('WholesaleApproval reindex: ' . $e->getMessage());
            }

            $labels      = [
                ApprovalStatus::PENDING     => 'Pending',
                ApprovalStatus::APPROVED    => 'Approved',
                ApprovalStatus::DISAPPROVED => 'Disapproved',
            ];
            $groupLabels = [
                ApprovalStatus::PENDING     => 'General',
                ApprovalStatus::APPROVED    => 'Wholesale',
                ApprovalStatus::DISAPPROVED => 'General',
            ];

            return $result->setData([
                'success'     => true,
                'status'      => $status,
                'label'       => $labels[$status],
                'group_label' => $groupLabels[$status],
                'message'     => __('Status: %1 | Group: %2', $labels[$status], $groupLabels[$status]),
            ]);

        } catch (\Exception $e) {
            $this->logger->error('WholesaleApproval Admin Error: ' . $e->getMessage());
            return $result->setData(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
