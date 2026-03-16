<?php
namespace Vendor\WholesaleApproval\Ui\Component\Listing\Column;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Magento\Framework\UrlInterface;
use Vendor\WholesaleApproval\Model\Config\Source\ApprovalStatus;

class ApprovalActions extends Column
{
    const WHOLESALE_GROUP_ID = 2;

    protected UrlInterface $urlBuilder;

    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        UrlInterface $urlBuilder,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
        $this->urlBuilder = $urlBuilder;
    }

    public function prepareDataSource(array $dataSource): array
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        foreach ($dataSource['data']['items'] as &$item) {
            if ((int)($item['group_id'] ?? 0) !== self::WHOLESALE_GROUP_ID) {
                $item[$this->getData('name')] = [];
                continue;
            }

            $customerId    = $item['entity_id'];
            $currentStatus = $item['wholesale_approval_status'] ?? ApprovalStatus::PENDING;
            $actions       = [];

            if ($currentStatus !== ApprovalStatus::APPROVED) {
                $actions['approve'] = [
                    'href'    => $this->urlBuilder->getUrl('wholesaleapproval/customer/updatestatus', ['customer_id' => $customerId, 'status' => ApprovalStatus::APPROVED]),
                    'label'   => __('Approve'),
                    'confirm' => ['message' => __('Approve this wholesale customer?')],
                    '__disableTmpl' => true,
                ];
            }

            if ($currentStatus !== ApprovalStatus::PENDING) {
                $actions['pending'] = [
                    'href'    => $this->urlBuilder->getUrl('wholesaleapproval/customer/updatestatus', ['customer_id' => $customerId, 'status' => ApprovalStatus::PENDING]),
                    'label'   => __('Set Pending'),
                    'confirm' => ['message' => __('Set this customer as Pending?')],
                    '__disableTmpl' => true,
                ];
            }

            if ($currentStatus !== ApprovalStatus::DISAPPROVED) {
                $actions['disapprove'] = [
                    'href'    => $this->urlBuilder->getUrl('wholesaleapproval/customer/updatestatus', ['customer_id' => $customerId, 'status' => ApprovalStatus::DISAPPROVED]),
                    'label'   => __('Disapprove'),
                    'confirm' => ['message' => __('Disapprove this wholesale customer?')],
                    '__disableTmpl' => true,
                ];
            }

            $item[$this->getData('name')] = $actions;
        }

        return $dataSource;
    }
}
