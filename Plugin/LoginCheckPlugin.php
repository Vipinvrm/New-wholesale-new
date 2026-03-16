<?php
namespace Vendor\WholesaleApproval\Plugin;

use Magento\Customer\Model\AccountManagement;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\InvalidEmailOrPasswordException;
use Vendor\WholesaleApproval\Model\Config\Source\ApprovalStatus;

class LoginCheckPlugin
{
    protected CustomerRepositoryInterface $customerRepository;

    public function __construct(CustomerRepositoryInterface $customerRepository)
    {
        $this->customerRepository = $customerRepository;
    }

    /**
     * Block login if wholesale approval is pending or disapproved
     */
    public function afterAuthenticate(AccountManagement $subject, $customer)
    {
        $statusAttr  = $customer->getCustomAttribute('wholesale_approval_status');
        $statusValue = $statusAttr ? $statusAttr->getValue() : null;

        // Normal customer (no wholesale attribute) — allow
        if ($statusValue === null || $statusValue === '') {
            return $customer;
        }

        if ($statusValue === ApprovalStatus::APPROVED) {
            return $customer; // Approved wholesale — allow
        }

        if ($statusValue === ApprovalStatus::DISAPPROVED) {
            throw new InvalidEmailOrPasswordException(
                __('Your wholesale account has been disapproved. Please contact us for assistance.')
            );
        }

        // Pending
        throw new InvalidEmailOrPasswordException(
            __('Your wholesale account is under review. You will be notified once approved.')
        );
    }
}
