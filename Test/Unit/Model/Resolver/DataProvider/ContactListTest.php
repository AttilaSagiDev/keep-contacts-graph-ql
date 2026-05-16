<?php
/**
 * Copyright (c) 2026 Attila Sagi
 * @license http://www.opensource.org/licenses/mit-license.html  MIT License
 */

declare(strict_types=1);

namespace Space\KeepContactsGraphQl\Test\Unit\Model\Resolver\DataProvider;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Space\KeepContactsGraphQl\Model\Resolver\DataProvider\ContactList;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteria;
use Space\KeepContacts\Api\ContactRepositoryInterface;
use Space\KeepContacts\Api\Data\ContactSearchResultsInterface;
use Space\KeepContacts\Api\Data\ContactInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Exception\NoSuchEntityException;

class ContactListTest extends TestCase
{
    /**
     * @var ContactList
     */
    private ContactList $dataProvider;

    /**
     * @var SearchCriteriaBuilder|MockObject
     */
    private SearchCriteriaBuilder|MockObject $searchCriteriaBuilderMock;

    /**
     * @var ContactRepositoryInterface|MockObject
     */
    private ContactRepositoryInterface|MockObject $contactRepositoryMock;

    protected function setUp(): void
    {
        $this->searchCriteriaBuilderMock = $this->getMockBuilder(SearchCriteriaBuilder::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->contactRepositoryMock = $this->getMockForAbstractClass(ContactRepositoryInterface::class);

        $this->dataProvider = new ContactList(
            $this->searchCriteriaBuilderMock,
            $this->contactRepositoryMock
        );
    }

    public function testGetContactListThrowsExceptionWhenEmpty()
    {
        $customerMock = $this->getMockForAbstractClass(CustomerInterface::class);
        $customerMock->method('getEmail')->willReturn('test@example.com');

        $this->searchCriteriaBuilderMock->method('addFilter')->willReturnSelf();
        $this->searchCriteriaBuilderMock->method('setPageSize')->willReturnSelf();
        $this->searchCriteriaBuilderMock->method('setCurrentPage')->willReturnSelf();

        $searchCriteriaMock = $this->createMock(SearchCriteria::class);
        $this->searchCriteriaBuilderMock->method('create')->willReturn($searchCriteriaMock);

        $searchResultsMock = $this->getMockForAbstractClass(ContactSearchResultsInterface::class);
        $searchResultsMock->method('getTotalCount')->willReturn(0);

        $this->contactRepositoryMock->method('getList')->willReturn($searchResultsMock);

        $this->expectException(NoSuchEntityException::class);
        $this->expectExceptionMessage('The contact list is empty.');

        $this->dataProvider->getContactList($customerMock, 10, 1, 1);
    }

    public function testGetContactListSuccess()
    {
        $pageSize = 10;
        $currentPage = 1;
        $storeId = 1;
        $totalCount = 1;

        $customerMock = $this->getMockForAbstractClass(CustomerInterface::class);
        $customerMock->method('getEmail')->willReturn('customer@space.com');

        $this->searchCriteriaBuilderMock->method('addFilter')->willReturnSelf();
        $this->searchCriteriaBuilderMock->method('setPageSize')->with($pageSize)->willReturnSelf();
        $this->searchCriteriaBuilderMock->method('setCurrentPage')->with($currentPage)->willReturnSelf();
        $this->searchCriteriaBuilderMock->method('create')->willReturn($this->createMock(SearchCriteria::class));

        $contactMock = $this->getMockForAbstractClass(ContactInterface::class);
        $contactMock->method('getId')->willReturn(123);
        $contactMock->method('getName')->willReturn('John Doe');
        $contactMock->method('getEmail')->willReturn('customer@space.com');
        $contactMock->method('getTelephone')->willReturn('123456');
        $contactMock->method('getComment')->willReturn('Hello');
        $contactMock->method('getAnswer')->willReturn(null); // Testing null handling
        $contactMock->method('getCreationTime')->willReturn('2024-01-01');
        $contactMock->method('getUpdateTime')->willReturn('2024-01-02');
        $contactMock->method('isAnswered')->willReturn(false);

        $searchResultsMock = $this->getMockForAbstractClass(ContactSearchResultsInterface::class);
        $searchResultsMock->method('getTotalCount')->willReturn($totalCount);
        $searchResultsMock->method('getItems')->willReturn([$contactMock]);

        $this->contactRepositoryMock->method('getList')->willReturn($searchResultsMock);

        $result = $this->dataProvider->getContactList($customerMock, $pageSize, $currentPage, $storeId);

        $this->assertArrayHasKey('items', $result);
        $this->assertCount(1, $result['items']);
        $this->assertEquals(123, $result['items'][0][ContactInterface::CONTACT_ID]);
        $this->assertEquals('', $result['items'][0][ContactInterface::ANSWER]); // verify null check
        $this->assertEquals(1, $result['page_info']['total_pages']);
        $this->assertEquals($totalCount, $result['total_count']);
    }
}
