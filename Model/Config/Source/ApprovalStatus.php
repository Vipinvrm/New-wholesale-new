<?php
namespace Vendor\WholesaleApproval\Model\Config\Source;

use Magento\Eav\Model\Entity\Attribute\Source\AbstractSource;

class ApprovalStatus extends AbstractSource
{
    const PENDING     = 'pending';
    const APPROVED    = 'approved';
    const DISAPPROVED = 'disapproved';

    public function getAllOptions(): array
    {
        return [
            ['value' => self::PENDING,     'label' => __('Pending')],
            ['value' => self::APPROVED,    'label' => __('Approved')],
            ['value' => self::DISAPPROVED, 'label' => __('Disapproved')],
        ];
    }
}
