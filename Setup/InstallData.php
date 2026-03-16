<?php
namespace Vendor\WholesaleApproval\Setup;

use Magento\Customer\Model\Customer;
use Magento\Customer\Setup\CustomerSetupFactory;
use Magento\Framework\Setup\InstallDataInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Eav\Model\Entity\Attribute\SetFactory as AttributeSetFactory;

class InstallData implements InstallDataInterface
{
    protected CustomerSetupFactory $customerSetupFactory;
    protected AttributeSetFactory $attributeSetFactory;

    public function __construct(
        CustomerSetupFactory $customerSetupFactory,
        AttributeSetFactory $attributeSetFactory
    ) {
        $this->customerSetupFactory = $customerSetupFactory;
        $this->attributeSetFactory  = $attributeSetFactory;
    }

    public function install(ModuleDataSetupInterface $setup, ModuleContextInterface $context): void
    {
        $setup->startSetup();

        $customerSetup = $this->customerSetupFactory->create(['setup' => $setup]);

        $customerSetup->addAttribute(Customer::ENTITY, 'wholesale_approval_status', [
            'type'         => 'varchar',
            'label'        => 'Wholesale Approval Status',
            'input'        => 'select',
            'source'       => \Vendor\WholesaleApproval\Model\Config\Source\ApprovalStatus::class,
            'required'     => false,
            'default'      => '',
            'visible'      => true,
            'user_defined' => true,
            'position'     => 999,
            'system'       => false,
        ]);

        $attribute = $customerSetup->getEavConfig()
            ->getAttribute(Customer::ENTITY, 'wholesale_approval_status');

        $attribute->setData('used_in_forms', ['adminhtml_customer', 'adminhtml_checkout']);
        $attribute->save();

        $setup->endSetup();
    }
}
