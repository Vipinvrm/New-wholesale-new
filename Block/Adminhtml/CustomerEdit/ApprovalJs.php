<?php
namespace Vendor\WholesaleApproval\Block\Adminhtml\CustomerEdit;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Registry;
use Magento\Backend\Model\UrlInterface;

class ApprovalJs extends Template
{
    protected Registry $registry;
    protected UrlInterface $backendUrl;

    public function __construct(
        Context $context,
        Registry $registry,
        UrlInterface $backendUrl,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->registry   = $registry;
        $this->backendUrl = $backendUrl;
    }

    public function getCustomerId(): int
    {
        $customer = $this->registry->registry('current_customer');
        if ($customer && $customer->getId()) {
            return (int)$customer->getId();
        }
        $customerData = $this->registry->registry('current_customer_id');
        if ($customerData) {
            return (int)$customerData;
        }
        return (int)$this->getRequest()->getParam('id');
    }

    public function getAjaxUrl(): string
    {
        return $this->backendUrl->getUrl('wholesaleapproval/customer/updatestatus');
    }

    public function getWholesaleGroupId(): int { return 2; }
    public function getDefaultGroupId(): int   { return 1; }
}
