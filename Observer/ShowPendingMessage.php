<?php
namespace Vendor\WholesaleApproval\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\App\RequestInterface;

class ShowPendingMessage implements ObserverInterface
{
    const WHOLESALE_GROUP_ID = 2;

    protected ManagerInterface $messageManager;
    protected RequestInterface $request;

    public function __construct(
        ManagerInterface $messageManager,
        RequestInterface $request
    ) {
        $this->messageManager = $messageManager;
        $this->request        = $request;
    }

    public function execute(Observer $observer): void
    {
        $customer = $observer->getEvent()->getCustomer();
        $groupId  = (int)$this->request->getParam('customer_group_id')
                    ?: (int)$customer->getGroupId();

        if ($groupId !== self::WHOLESALE_GROUP_ID) {
            return;
        }

        $this->messageManager->getMessages(true); // Clear default success message
        $this->messageManager->addNoticeMessage(
            __('Thank you for registering as a Wholesale customer! Your account is currently under review. We will notify you once your account has been approved.')
        );
    }
}
