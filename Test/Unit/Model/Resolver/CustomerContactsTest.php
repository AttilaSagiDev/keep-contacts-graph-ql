<?php
/**
 * Copyright (c) 2024 Attila Sagi
 * @license http://www.opensource.org/licenses/mit-license.html  MIT License
 */

declare(strict_types=1);

namespace Space\KeepContactsGraphQl\Test\Unit\Model\Resolver;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Space\KeepContactsGraphQl\Model\Resolver\CustomerContacts;
use Space\KeepContactsGraphQl\Model\Resolver\DataProvider\ContactList as ContactListDataProvider;
use Magento\CustomerGraphQl\Model\Customer\GetCustomer;
use Space\KeepContacts\Api\Data\ConfigInterface;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GraphQl\Model\Query\ContextInterface;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\GraphQl\Model\Query\ContextExtensionInterface;

class CustomerContactsTest extends TestCase
{
    /**
     * @var CustomerContacts
     */
    private CustomerContacts $resolver;

    /**
     * @var ContactListDataProvider|MockObject
     */
    private ContactListDataProvider|MockObject $dataProviderMock;

    /**
     * @var GetCustomer|MockObject
     */
    private GetCustomer|MockObject $getCustomerMock;

    /**
     * @var ConfigInterface|MockObject
     */
    private ConfigInterface|MockObject $configMock;

    /**
     * @var ContextInterface|MockObject
     */
    private ContextInterface|MockObject $contextMock;

    protected function setUp(): void
    {
        $this->dataProviderMock = $this->createMock(ContactListDataProvider::class);
        $this->getCustomerMock = $this->createMock(GetCustomer::class);
        $this->configMock = $this->createMock(ConfigInterface::class);

        $this->contextMock = $this->getMockBuilder(ContextInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();

        $this->resolver = new CustomerContacts(
            $this->dataProviderMock,
            $this->getCustomerMock,
            $this->configMock
        );
    }

    public function testResolveThrowsExceptionWhenDisabled()
    {
        $this->configMock->expects($this->once())->method('isEnabled')->willReturn(false);

        $this->expectException(GraphQlInputException::class);
        $this->expectExceptionMessage('Keep Contacts module is not enabled.');

        $this->resolver->resolve(
            $this->createMock(Field::class),
            $this->contextMock,
            $this->createMock(ResolveInfo::class)
        );
    }

    public function testResolveThrowsExceptionWhenNotAuthorized()
    {
        $this->configMock->method('isEnabled')->willReturn(true);

        $extensionAttributesMock = $this->getMockBuilder(ContextExtensionInterface::class)
            ->addMethods(['getIsCustomer', 'getStore'])
            ->getMockForAbstractClass();

        $extensionAttributesMock->method('getIsCustomer')->willReturn(false);
        $this->contextMock->method('getExtensionAttributes')->willReturn($extensionAttributesMock);

        $this->expectException(GraphQlAuthorizationException::class);
        $this->expectExceptionMessage("The current customer isn't authorized.");

        $this->resolver->resolve(
            $this->createMock(Field::class),
            $this->contextMock,
            $this->createMock(ResolveInfo::class)
        );
    }

    public function testResolveThrowsExceptionOnInvalidPageSize()
    {
        $this->configMock->method('isEnabled')->willReturn(true);

        $extensionAttributesMock = $this->getMockBuilder(ContextExtensionInterface::class)
            ->addMethods(['getIsCustomer', 'getStore'])
            ->getMockForAbstractClass();

        $extensionAttributesMock->method('getIsCustomer')->willReturn(true);
        $extensionAttributesMock->method('getStore')->willReturn($this->createMock(StoreInterface::class));

        $this->contextMock->method('getExtensionAttributes')->willReturn($extensionAttributesMock);

        $this->expectException(GraphQlInputException::class);
        $this->expectExceptionMessage('pageSize value must be greater than 0.');

        $this->resolver->resolve(
            $this->createMock(Field::class),
            $this->contextMock,
            $this->createMock(ResolveInfo::class),
            null,
            ['currentPage' => 1, 'pageSize' => 0]
        );
    }

    public function testResolveSuccess()
    {
        $args = ['currentPage' => 1, 'pageSize' => 10];
        $storeId = 5;
        $expectedOutput = ['items' => [['name' => 'John Doe']], 'total_count' => 1];

        $this->configMock->method('isEnabled')->willReturn(true);

        $extensionAttributesMock = $this->getMockBuilder(ContextExtensionInterface::class)
            ->addMethods(['getIsCustomer', 'getStore'])
            ->getMockForAbstractClass();

        $storeMock = $this->getMockForAbstractClass(StoreInterface::class);
        $storeMock->method('getId')->willReturn($storeId);

        $extensionAttributesMock->method('getIsCustomer')->willReturn(true);
        $extensionAttributesMock->method('getStore')->willReturn($storeMock);
        $this->contextMock->method('getExtensionAttributes')->willReturn($extensionAttributesMock);

        $customerMock = $this->getMockForAbstractClass(CustomerInterface::class);
        $this->getCustomerMock->expects($this->once())
            ->method('execute')
            ->with($this->contextMock)
            ->willReturn($customerMock);

        $this->dataProviderMock->expects($this->once())
            ->method('getContactList')
            ->with($customerMock, 10, 1, $storeId)
            ->willReturn($expectedOutput);

        $result = $this->resolver->resolve(
            $this->createMock(Field::class),
            $this->contextMock,
            $this->createMock(ResolveInfo::class),
            null,
            $args
        );

        $this->assertEquals($expectedOutput, $result);
    }
}
