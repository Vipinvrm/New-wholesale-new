<?php
namespace Vendor\WholesaleApproval\Ui\Component\Listing\Column;

use Magento\Ui\Component\Listing\Columns\Column;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;

class ApprovalStatusColumn extends Column
{
    const STATUS_PENDING     = 'pending';
    const STATUS_APPROVED    = 'approved';
    const STATUS_DISAPPROVED = 'disapproved';

    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    public function prepareDataSource(array $dataSource)
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        foreach ($dataSource['data']['items'] as &$item) {
            $status = $item['wholesale_approval_status'] ?? null;

            if (empty($status)) {
                $item[$this->getData('name')] = '<span style="color:#999;">—</span>';
                continue;
            }

            switch ($status) {
                case self::STATUS_PENDING:
                    $item[$this->getData('name')] =
                        '<span style="background:#f39c12;color:#fff;padding:3px 8px;border-radius:4px;font-size:11px;">⏳ Pending</span>';
                    break;
                case self::STATUS_APPROVED:
                    $item[$this->getData('name')] =
                        '<span style="background:#27ae60;color:#fff;padding:3px 8px;border-radius:4px;font-size:11px;">✓ Approved</span>';
                    break;
                case self::STATUS_DISAPPROVED:
                    $item[$this->getData('name')] =
                        '<span style="background:#e74c3c;color:#fff;padding:3px 8px;border-radius:4px;font-size:11px;">✗ Disapproved</span>';
                    break;
                default:
                    $item[$this->getData('name')] =
                        '<span style="color:#666;">' . htmlspecialchars($status) . '</span>';
            }
        }

        return $dataSource;
    }
}
