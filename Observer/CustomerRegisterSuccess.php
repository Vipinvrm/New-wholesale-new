<?php
namespace Vendor\WholesaleApproval\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Registry;
use Vendor\WholesaleApproval\Model\Config\Source\ApprovalStatus;
use Psr\Log\LoggerInterface;

class CustomerRegisterSuccess implements ObserverInterface
{
    const WHOLESALE_GROUP_ID = 2;
    const DEFAULT_GROUP_ID   = 1;

    protected CustomerRepositoryInterface $customerRepository;
    protected GroupRepositoryInterface    $groupRepository;
    protected RequestInterface            $request;
    protected Registry                    $registry;
    protected LoggerInterface             $logger;

    public function __construct(
        CustomerRepositoryInterface $customerRepository,
        GroupRepositoryInterface    $groupRepository,
        RequestInterface            $request,
        Registry                    $registry,
        LoggerInterface             $logger
    ) {
        $this->customerRepository = $customerRepository;
        $this->groupRepository    = $groupRepository;
        $this->request            = $request;
        $this->registry           = $registry;
        $this->logger             = $logger;
    }

    public function execute(Observer $observer): void
    {
        try {
            $customer        = $observer->getEvent()->getCustomer();
            $selectedGroupId = (int) $this->request->getParam('customer_group_id');

            if ($selectedGroupId === 0) {
                $selectedGroupId = (int) $customer->getGroupId();
            }

            // ── Step 1: Intended group name resolve karo ──────────────────
            // Yeh name EMAIL mein dikhega — chahe actual group badle ya na badle
            $intendedGroupName = 'General';
            try {
                $intendedGroupName = (string) $this->groupRepository
                    ->getById($selectedGroupId)->getCode();
            } catch (\Exception $e) {
                $this->logger->warning('WholesaleApproval: group not found id=' . $selectedGroupId);
            }

            // ── Step 2: Registry mein ABHI save karo ──────────────────────
            // TransportBuilderPlugin (email module) yahan se padta hai
            // Yeh setGroupId() se PEHLE hona chahiye
            $this->setRegistry('customer_welcome_group_name', $intendedGroupName);
            $this->setRegistry('customer_welcome_group_id',   $selectedGroupId);

            // ── Step 3: Wholesale approval flow ───────────────────────────
            if ($selectedGroupId === self::WHOLESALE_GROUP_ID) {
                // Wholesale: pending status set karo, actual group = General (approval ke baad change hoga)
                $customer->setCustomAttribute('wholesale_approval_status', ApprovalStatus::PENDING);
                $customer->setGroupId(self::DEFAULT_GROUP_ID);
            }
            // Non-wholesale: kuch nahi badlo, group wahi rahega jo select kiya

            $this->customerRepository->save($customer);

        } catch (\Exception $e) {
            $this->logger->error('WholesaleApproval Observer Error: ' . $e->getMessage());
        }
    }

    private function setRegistry(string $key, $value): void
    {
        if ($this->registry->registry($key) !== null) {
            $this->registry->unregister($key);
        }
        $this->registry->register($key, $value);
    }
}
