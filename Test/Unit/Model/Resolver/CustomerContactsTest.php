<?php
/**
 * Copyright (c) 2026 Attila Sagi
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
use Magento\GraphQl\Model\Query\ContextInterface as QueryContext;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;

class CustomerContactsTest extends TestCase
{
    /**
     * @var CustomerContacts
     */
    private CustomerContacts $resolver;

    /**
     * @var ContactListDataProvider|MockObject
     */
    private ContactListDataProvider|MockObject $contactListDataProviderMock;

    /**
     * @var GetCustomer|MockObject
     */
    private GetCustomer|MockObject $getCustomerMock;

    /**
     * @var ConfigInterface|MockObject
     */
    private ConfigInterface|MockObject $configMock;

    /**
     * @var QueryContext|MockObject
     */
    private QueryContext|MockObject $contextMock;

    protected function setUp(): void
    {
        $this->contactListDataProviderMock = $this->createMock(ContactListDataProvider::class);
        $this->getCustomerMock = $this->createMock(GetCustomer::class);
        $this->configMock = $this->getMockForAbstractClass(ConfigInterface::class);

        $this->contextMock = $this->getMockBuilder(QueryContext::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getExtensionAttributes'])
            ->getMockForAbstractClass();

        $this->resolver = new CustomerContacts(
            $this->contactListDataProviderMock,
            $this->getCustomerMock,
            $this->configMock
        );
    }

    public function testResolveThrowsExceptionWhenDisabled(): void
    {
        $this->configMock->method('isEnabled')->willReturn(false);

        $this->expectException(GraphQlInputException::class);
        $this->expectExceptionMessage('Keep Contacts module is not enabled.');

        $this->resolver->resolve(
            $this->createMock(Field::class),
            $this->contextMock,
            $this->createMock(ResolveInfo::class)
        );
    }

    public function testResolveThrowsExceptionWhenNotAuthorized(): void
    {
        $this->configMock->method('isEnabled')->willReturn(true);

        $extensionAttributesMock = $this->getMockBuilder(\Magento\GraphQl\Model\Query\ContextExtensionInterface::class)
            ->addMethods(['getIsCustomer', 'getStore'])
            ->getMockForAbstractClass();

        $extensionAttributesMock->method('getIsCustomer')->willReturn(false);
        $this->contextMock->method('getExtensionAttributes')->willReturn($extensionAttributesMock);

        $this->expectException(\Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException::class);

        $this->resolver->resolve(
            $this->createMock(\Magento\Framework\GraphQl\Config\Element\Field::class),
            $this->contextMock,
            $this->createMock(\Magento\Framework\GraphQl\Schema\Type\ResolveInfo::class)
        );
    }

    public function testResolveSuccess(): void
    {
        $args = ['currentPage' => 1, 'pageSize' => 10];
        $storeId = 1;
        $expectedResult = ['items' => [], 'total_count' => 0];

        $this->configMock->method('isEnabled')->willReturn(true);

        $extensionAttributesMock = $this->getMockBuilder(\Magento\GraphQl\Model\Query\ContextExtensionInterface::class)
            ->addMethods(['getIsCustomer', 'getStore'])
            ->getMockForAbstractClass();

        $storeMock = $this->getMockForAbstractClass(StoreInterface::class);
        $storeMock->method('getId')->willReturn($storeId);

        $extensionAttributesMock->method('getIsCustomer')->willReturn(true);
        $extensionAttributesMock->method('getStore')->willReturn($storeMock);
        $this->contextMock->method('getExtensionAttributes')->willReturn($extensionAttributesMock);

        $customerMock = $this->getMockForAbstractClass(CustomerInterface::class);
        $this->getCustomerMock->method('execute')->willReturn($customerMock);

        $this->contactListDataProviderMock->expects($this->once())
            ->method('getContactList')
            ->with($customerMock, 10, 1, $storeId)
            ->willReturn($expectedResult);

        $result = $this->resolver->resolve(
            $this->createMock(Field::class),
            $this->contextMock,
            $this->createMock(ResolveInfo::class),
            null,
            $args
        );

        $this->assertEquals($expectedResult, $result);
    }
}
