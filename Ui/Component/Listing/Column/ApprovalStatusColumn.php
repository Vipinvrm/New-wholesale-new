<?php
declare(strict_types=1);

namespace Vendor\WholesaleApproval\Ui\Component\Listing\Column;

use Magento\Ui\Component\Listing\Columns\Column;
use Vendor\WholesaleApproval\Model\Config\Source\ApprovalStatus;

class ApprovalStatusColumn extends Column
{
    const WHOLESALE_GROUP_ID = 2;

    public function prepareDataSource(array $dataSource): array
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        foreach ($dataSource['data']['items'] as &$item) {
            $groupId = (int)($item['group_id'] ?? 0);
            $status  = trim((string)($item['wholesale_approval_status'] ?? ''));

            // Non-wholesale aur koi status nahi → dash
            if ($groupId !== self::WHOLESALE_GROUP_ID && $status === '') {
                $item[$this->getData('name')] = '<span style="color:#bbb;">—</span>';
                continue;
            }

            // Default pending agar status nahi set
            if ($status === '' || $status === 'N/A') {
                $status = ApprovalStatus::PENDING;
            }

            $map = [
                ApprovalStatus::APPROVED    => ['#27ae60', '✓ Approved'],
                ApprovalStatus::PENDING     => ['#f39c12', '⏳ Pending'],
                ApprovalStatus::DISAPPROVED => ['#e74c3c', '✗ Disapproved'],
            ];

            [$bg, $label] = $map[$status] ?? $map[ApprovalStatus::PENDING];

            $item[$this->getData('name')] = sprintf(
                '<span style="background:%s;color:#fff;padding:3px 10px;'
                . 'border-radius:4px;font-size:11px;font-weight:bold;'
                . 'white-space:nowrap;display:inline-block;">%s</span>',
                $bg, $label
            );
        }

        return $dataSource;
    }
}
