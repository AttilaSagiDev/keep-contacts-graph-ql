<?php
/**
 * Copyright (c) 2026 Attila Sagi
 * @license http://www.opensource.org/licenses/mit-license.html  MIT License
 */

declare(strict_types=1);

namespace Space\KeepContactsGraphQl\Test\Unit\Plugin\ContactGraphQl\Model\Resolver;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Space\KeepContactsGraphQl\Plugin\ContactGraphQl\Model\Resolver\ContactUsPlugin;
use Space\KeepContacts\Model\ContactFactory;
use Space\KeepContacts\Model\Contact;
use Space\KeepContacts\Api\ContactRepositoryInterface;
use Space\KeepContacts\Api\Data\ConfigInterface;
use Psr\Log\LoggerInterface;
use Magento\ContactGraphQl\Model\Resolver\ContactUs;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GraphQl\Model\Query\ContextInterface as QueryContextInterface;
use Magento\GraphQl\Model\Query\ContextExtensionInterface;
use Magento\Store\Api\Data\StoreInterface;

class ContactUsPluginTest extends TestCase
{
    /**
     * @var ContactUsPlugin
     */
    private ContactUsPlugin $plugin;

    /**
     * @var ContactFactory|MockObject
     */
    private ContactFactory|MockObject $contactFactoryMock;

    /**
     * @var ContactRepositoryInterface|MockObject
     */
    private ContactRepositoryInterface|MockObject $contactRepositoryMock;

    /**
     * @var ConfigInterface|MockObject
     */
    private ConfigInterface|MockObject $configMock;

    /**
     * @var LoggerInterface|MockObject
     */
    private LoggerInterface|MockObject $loggerMock;

    protected function setUp(): void
    {
        $this->contactFactoryMock = $this->getMockBuilder(ContactFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();

        $this->contactRepositoryMock = $this->getMockForAbstractClass(ContactRepositoryInterface::class);
        $this->configMock = $this->getMockForAbstractClass(ConfigInterface::class);
        $this->loggerMock = $this->getMockForAbstractClass(LoggerInterface::class);

        $this->plugin = new ContactUsPlugin(
            $this->contactFactoryMock,
            $this->contactRepositoryMock,
            $this->configMock,
            $this->loggerMock
        );
    }

    public function testAfterResolveDoesNothingWhenDisabled(): void
    {
        $this->configMock->method('isEnabled')->willReturn(false);
        $this->contactFactoryMock->expects($this->never())->method('create');

        $result = ['status' => true];
        $output = $this->plugin->afterResolve(
            $this->createMock(ContactUs::class),
            $result,
            $this->createMock(Field::class),
            $this->getMockForAbstractClass(\Magento\Framework\GraphQl\Query\Resolver\ContextInterface::class),
            $this->createMock(ResolveInfo::class)
        );

        $this->assertEquals($result, $output);
    }

    public function testAfterResolveSavesContactSuccessfully(): void
    {
        $this->configMock->method('isEnabled')->willReturn(true);
        $result = ['status' => true];
        $args = [
            'input' => [
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'telephone' => '123456',
                'comment' => 'Hello World'
            ]
        ];

        $contextMock = $this->getMockBuilder(QueryContextInterface::class)
            ->onlyMethods(['getExtensionAttributes'])
            ->getMockForAbstractClass();

        $extensionAttributesMock = $this->getMockBuilder(\Magento\GraphQl\Model\Query\ContextExtensionInterface::class)
            ->addMethods(['getIsCustomer', 'getStore'])
            ->getMockForAbstractClass();

        $storeMock = $this->getMockForAbstractClass(StoreInterface::class);
        $storeMock->method('getId')->willReturn(1);
        $extensionAttributesMock->method('getStore')->willReturn($storeMock);
        $contextMock->method('getExtensionAttributes')->willReturn($extensionAttributesMock);

        $contactMock = $this->getMockBuilder(Contact::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['setName', 'setEmail', 'setTelephone', 'setComment', 'setStoreId'])
            ->getMock();

        $contactMock->method('setName')->willReturnSelf();
        $contactMock->method('setEmail')->willReturnSelf();
        $contactMock->method('setTelephone')->willReturnSelf();
        $contactMock->method('setComment')->willReturnSelf();
        $contactMock->method('setStoreId')->willReturnSelf();

        $this->contactFactoryMock->method('create')->willReturn($contactMock);
        $this->contactRepositoryMock->expects($this->once())->method('save')->with($contactMock);

        $this->plugin->afterResolve(
            $this->createMock(ContactUs::class),
            $result,
            $this->createMock(Field::class),
            $contextMock,
            $this->createMock(ResolveInfo::class),
            null,
            $args
        );
    }

    public function testAfterResolveLogsCriticalException(): void
    {
        $this->configMock->method('isEnabled')->willReturn(true);
        $result = ['status' => true];
        $args = ['input' => ['name' => 'fail']];

        $this->contactFactoryMock->method('create')->willThrowException(new \Exception('Error'));
        $this->loggerMock->expects($this->once())->method('critical');

        $this->plugin->afterResolve(
            $this->createMock(ContactUs::class),
            $result,
            $this->createMock(Field::class),
            $this->getMockForAbstractClass(\Magento\Framework\GraphQl\Query\Resolver\ContextInterface::class),
            $this->createMock(ResolveInfo::class),
            null,
            $args
        );
    }
}
