<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\ProductManagement\Communication\Table;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\LocaleTransfer;
use Generated\Shared\Transfer\LocalizedAttributesTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use Orm\Zed\ProductBundle\Persistence\SpyProductBundle;
use Orm\Zed\Stock\Persistence\Map\SpyStockProductTableMap;
use Orm\Zed\Stock\Persistence\SpyStock;
use Orm\Zed\Stock\Persistence\SpyStockProduct;
use Orm\Zed\Stock\Persistence\SpyStockQuery;
use Spryker\DecimalObject\Decimal;
use Spryker\Zed\Product\Persistence\ProductQueryContainer;
use Spryker\Zed\ProductManagement\Communication\Table\BundledProductTable;
use Spryker\Zed\ProductManagement\Dependency\Facade\ProductManagementToAvailabilityInterface;
use Spryker\Zed\ProductManagement\Dependency\Facade\ProductManagementToMoneyInterface;
use Spryker\Zed\ProductManagement\Dependency\Facade\ProductManagementToPriceInterface;
use Spryker\Zed\ProductManagement\Dependency\Facade\ProductManagementToPriceProductInterface;
use Spryker\Zed\ProductManagement\Dependency\Facade\ProductManagementToStoreFacadeInterface;
use Spryker\Zed\ProductManagement\Dependency\Service\ProductManagementToUtilEncodingBridge;
use SprykerTest\Zed\ProductManagement\ProductManagementCommunicationTester;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Loader\ChainLoader;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group ProductManagement
 * @group Communication
 * @group Table
 * @group BundledProductTableTest
 * Add your own group annotations below this line
 */
class BundledProductTableTest extends Unit
{
    protected const string LOCALE_NAME_DE = 'de_DE';

    protected const string SERVICE_TWIG = 'twig';

    protected const string SERVICE_REQUEST_STACK = 'request_stack';

    protected const string SERVICE_UTIL_NUMBER = 'SERVICE_UTIL_NUMBER';

    protected const string SERVICE_LOCALE = 'locale';

    protected const string SORT_DIRECTION_DESC = 'desc';

    protected const string SORT_DIRECTION_ASC = 'asc';

    protected const string PARAMETER_ORDER = 'order';

    protected const string PARAMETER_LENGTH = 'length';

    protected const string PARAMETER_START = 'start';

    protected const int HEADER_INDEX_SKU = 3;

    protected const int HEADER_INDEX_STOCK_QUANTITY = 4;

    protected const int HEADER_INDEX_IS_NEVER_OUT_OF_STOCK = 6;

    protected const string CHECKED_ATTRIBUTE = 'checked="checked"';

    protected const string COL_SELECT = 'select';

    protected const string COL_ID_PRODUCT_CONCRETE = 'id_product_concrete';

    protected const string STOCK_NAME_FIRST = 'BundledProductTableTest-stock-1';

    protected const string STOCK_NAME_SECOND = 'BundledProductTableTest-stock-2';

    protected ProductManagementCommunicationTester $tester;

    protected LocaleTransfer $localeTransfer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->localeTransfer = $this->tester->haveLocale([LocaleTransfer::LOCALE_NAME => static::LOCALE_NAME_DE]);

        $requestStack = new RequestStack();
        $requestStack->push(Request::create('/'));
        $this->tester->getContainer()->set(static::SERVICE_REQUEST_STACK, $requestStack);
        $this->tester->getContainer()->set(static::SERVICE_TWIG, $this->createTwigMock());
        $this->tester->getContainer()->set(static::SERVICE_UTIL_NUMBER, $this->tester->getUtilService());
        $this->tester->getContainer()->set(static::SERVICE_LOCALE, $this->tester->getCurrentLocaleName());
    }

    public function testListsProductWithStockInMultipleWarehousesOnceWithSummedQuantity(): void
    {
        // Arrange
        $productConcreteTransfer = $this->haveProductWithName('Multi warehouse product');
        $this->haveStockForProduct($productConcreteTransfer, static::STOCK_NAME_FIRST, 5, false);
        $this->haveStockForProduct($productConcreteTransfer, static::STOCK_NAME_SECOND, 7, false);
        $bundledProductTable = $this->createTable();

        // Act
        $rows = $this->filterRowsByProduct($bundledProductTable->fetchRows(), $productConcreteTransfer);

        // Assert
        $this->assertCount(1, $rows);
        $this->assertSame('12', (string)$rows[0][BundledProductTable::SPY_STOCK_PRODUCT_ALIAS_QUANTITY]);
    }

    public function testCountsProductWithStockInMultipleWarehousesOnce(): void
    {
        // Arrange
        $bundledProductTable = $this->createTable();
        $bundledProductTable->fetchRows();
        $totalWithoutProduct = $bundledProductTable->getTotalRows();

        $productConcreteTransfer = $this->haveProductWithName('Counted once product');
        $this->haveStockForProduct($productConcreteTransfer, static::STOCK_NAME_FIRST, 1, false);
        $this->haveStockForProduct($productConcreteTransfer, static::STOCK_NAME_SECOND, 1, false);
        $bundledProductTable = $this->createTable();

        // Act
        $bundledProductTable->fetchRows();

        // Assert
        $this->assertSame($totalWithoutProduct + 1, $bundledProductTable->getTotalRows());
    }

    public function testDoesNotListProductWithoutStock(): void
    {
        // Arrange
        $productConcreteTransfer = $this->haveProductWithName('Product without stock');
        $bundledProductTable = $this->createTable();

        // Act
        $rows = $this->filterRowsByProduct($bundledProductTable->fetchRows(), $productConcreteTransfer);

        // Assert
        $this->assertSame([], $rows);
    }

    public function testDoesNotListProductThatIsAlreadyABundle(): void
    {
        // Arrange
        $bundleProductConcreteTransfer = $this->haveProductWithName('Bundle product');
        $bundledProductConcreteTransfer = $this->haveProductWithName('Bundled product');
        $this->haveStockForProduct($bundleProductConcreteTransfer, static::STOCK_NAME_FIRST, 1, false);
        $this->haveStockForProduct($bundledProductConcreteTransfer, static::STOCK_NAME_FIRST, 1, false);
        $this->haveBundle($bundleProductConcreteTransfer, $bundledProductConcreteTransfer);
        $bundledProductTable = $this->createTable();

        // Act
        $rows = $bundledProductTable->fetchRows();

        // Assert
        $this->assertSame([], $this->filterRowsByProduct($rows, $bundleProductConcreteTransfer));
        $this->assertCount(1, $this->filterRowsByProduct($rows, $bundledProductConcreteTransfer));
    }

    public function testChecksOnlyProductsAssignedToTheEditedBundle(): void
    {
        // Arrange
        $bundleProductConcreteTransfer = $this->haveProductWithName('Edited bundle');
        $assignedProductConcreteTransfer = $this->haveProductWithName('Assigned product');
        $freeProductConcreteTransfer = $this->haveProductWithName('Free product');
        $this->haveStockForProduct($assignedProductConcreteTransfer, static::STOCK_NAME_FIRST, 1, false);
        $this->haveStockForProduct($freeProductConcreteTransfer, static::STOCK_NAME_FIRST, 1, false);
        $this->haveBundle($bundleProductConcreteTransfer, $assignedProductConcreteTransfer);
        $bundledProductTable = $this->createTable($bundleProductConcreteTransfer->getIdProductConcreteOrFail());

        // Act
        $rows = $bundledProductTable->fetchRows();

        // Assert
        $assignedRows = $this->filterRowsByProduct($rows, $assignedProductConcreteTransfer);
        $freeRows = $this->filterRowsByProduct($rows, $freeProductConcreteTransfer);
        $this->assertStringContainsString(static::CHECKED_ATTRIBUTE, $assignedRows[0][static::COL_SELECT]);
        $this->assertStringNotContainsString(static::CHECKED_ATTRIBUTE, $freeRows[0][static::COL_SELECT]);
    }

    public function testListsEachProductOnceWhenBundleContainsItMoreThanOnce(): void
    {
        // Arrange
        $bundleProductConcreteTransfer = $this->haveProductWithName('Duplicated bundle');
        $assignedProductConcreteTransfer = $this->haveProductWithName('Duplicated assigned product');
        $this->haveStockForProduct($assignedProductConcreteTransfer, static::STOCK_NAME_FIRST, 1, false);
        $this->haveBundle($bundleProductConcreteTransfer, $assignedProductConcreteTransfer);
        $this->haveBundle($bundleProductConcreteTransfer, $assignedProductConcreteTransfer);
        $bundledProductTable = $this->createTable($bundleProductConcreteTransfer->getIdProductConcreteOrFail());

        // Act
        $rows = $bundledProductTable->fetchRows();

        // Assert
        $this->assertCount(1, $this->filterRowsByProduct($rows, $assignedProductConcreteTransfer));
    }

    public function testReportsProductAsNeverOutOfStockWhenAnyWarehouseIsFlagged(): void
    {
        // Arrange
        $flaggedProductConcreteTransfer = $this->haveProductWithName('Flagged product');
        $regularProductConcreteTransfer = $this->haveProductWithName('Regular product');
        $this->haveStockForProduct($flaggedProductConcreteTransfer, static::STOCK_NAME_FIRST, 1, false);
        $this->haveStockForProduct($flaggedProductConcreteTransfer, static::STOCK_NAME_SECOND, 1, true);
        $this->haveStockForProduct($regularProductConcreteTransfer, static::STOCK_NAME_FIRST, 1, false);
        $bundledProductTable = $this->createTable();

        // Act
        $rows = $bundledProductTable->fetchRows();

        // Assert
        $flaggedRows = $this->filterRowsByProduct($rows, $flaggedProductConcreteTransfer);
        $regularRows = $this->filterRowsByProduct($rows, $regularProductConcreteTransfer);
        $this->assertTrue((bool)$flaggedRows[0][SpyStockProductTableMap::COL_IS_NEVER_OUT_OF_STOCK]);
        $this->assertFalse((bool)$regularRows[0][SpyStockProductTableMap::COL_IS_NEVER_OUT_OF_STOCK]);
    }

    public function testSortsByStockQuantityDescending(): void
    {
        // Arrange
        $smallProductConcreteTransfer = $this->haveProductWithName('Small stock');
        $largeProductConcreteTransfer = $this->haveProductWithName('Large stock');
        $this->haveStockForProduct($smallProductConcreteTransfer, static::STOCK_NAME_FIRST, 1, false);
        $this->haveStockForProduct($largeProductConcreteTransfer, static::STOCK_NAME_FIRST, 1000000, false);
        $bundledProductTable = $this->createTable();
        $bundledProductTable->setRequestQuery($this->createOrderQuery(static::HEADER_INDEX_STOCK_QUANTITY, static::SORT_DIRECTION_DESC));

        // Act
        $rows = $this->filterRowsByProduct(
            $bundledProductTable->fetchRows(),
            $smallProductConcreteTransfer,
            $largeProductConcreteTransfer,
        );

        // Assert
        $this->assertSame(
            [$largeProductConcreteTransfer->getIdProductConcreteOrFail(), $smallProductConcreteTransfer->getIdProductConcreteOrFail()],
            array_map([$this, 'getIdProductFromRow'], $rows),
        );
    }

    public function testSortsByIsNeverOutOfStockDescending(): void
    {
        // Arrange
        $regularProductConcreteTransfer = $this->haveProductWithName('Sort regular');
        $flaggedProductConcreteTransfer = $this->haveProductWithName('Sort flagged');
        $this->haveStockForProduct($regularProductConcreteTransfer, static::STOCK_NAME_FIRST, 1, false);
        $this->haveStockForProduct($flaggedProductConcreteTransfer, static::STOCK_NAME_FIRST, 1, true);
        $bundledProductTable = $this->createTable();
        $bundledProductTable->setRequestQuery($this->createOrderQuery(static::HEADER_INDEX_IS_NEVER_OUT_OF_STOCK, static::SORT_DIRECTION_DESC));

        // Act
        $rows = $this->filterRowsByProduct(
            $bundledProductTable->fetchRows(),
            $regularProductConcreteTransfer,
            $flaggedProductConcreteTransfer,
        );

        // Assert
        $this->assertSame(
            [$flaggedProductConcreteTransfer->getIdProductConcreteOrFail(), $regularProductConcreteTransfer->getIdProductConcreteOrFail()],
            array_map([$this, 'getIdProductFromRow'], $rows),
        );
    }

    public function testSortsBySkuAscending(): void
    {
        // Arrange
        $firstProductConcreteTransfer = $this->haveProductWithName('Sku first', 'ProductManagementBundledTableSkuA');
        $secondProductConcreteTransfer = $this->haveProductWithName('Sku second', 'ProductManagementBundledTableSkuB');
        $this->haveStockForProduct($firstProductConcreteTransfer, static::STOCK_NAME_FIRST, 1, false);
        $this->haveStockForProduct($secondProductConcreteTransfer, static::STOCK_NAME_FIRST, 1, false);
        $bundledProductTable = $this->createTable();
        $bundledProductTable->setRequestQuery($this->createOrderQuery(static::HEADER_INDEX_SKU, static::SORT_DIRECTION_DESC));

        // Act
        $rows = $this->filterRowsByProduct(
            $bundledProductTable->fetchRows(),
            $firstProductConcreteTransfer,
            $secondProductConcreteTransfer,
        );

        // Assert
        $this->assertSame(
            [$secondProductConcreteTransfer->getIdProductConcreteOrFail(), $firstProductConcreteTransfer->getIdProductConcreteOrFail()],
            array_map([$this, 'getIdProductFromRow'], $rows),
        );
    }

    public function testPaginatesWithTotalOfAllMatchingProducts(): void
    {
        // Arrange
        $bundledProductTable = $this->createTable();
        $bundledProductTable->fetchRows();
        $totalWithoutProducts = $bundledProductTable->getTotalRows();

        foreach (['Page one', 'Page two', 'Page three'] as $name) {
            $this->haveStockForProduct($this->haveProductWithName($name), static::STOCK_NAME_FIRST, 1, false);
        }

        $bundledProductTable = $this->createTable();
        $bundledProductTable->setRequestQuery([static::PARAMETER_LENGTH => 2, static::PARAMETER_START => 0]);

        // Act
        $rows = $bundledProductTable->fetchRows();

        // Assert
        $this->assertCount(2, $rows);
        $this->assertSame($totalWithoutProducts + 3, $bundledProductTable->getTotalRows());
    }

    protected function haveProductWithName(string $name, ?string $sku = null): ProductConcreteTransfer
    {
        $productConcreteOverride = [
            ProductConcreteTransfer::LOCALIZED_ATTRIBUTES => [
                (new LocalizedAttributesTransfer())->setName($name)->setLocale($this->localeTransfer),
            ],
        ];

        if ($sku !== null) {
            $productConcreteOverride[ProductConcreteTransfer::SKU] = $sku;
        }

        return $this->tester->haveProduct($productConcreteOverride);
    }

    protected function haveStockForProduct(
        ProductConcreteTransfer $productConcreteTransfer,
        string $stockName,
        int $quantity,
        bool $isNeverOutOfStock
    ): void {
        $stockEntity = $this->findOrCreateStock($stockName);

        (new SpyStockProduct())
            ->setFkProduct($productConcreteTransfer->getIdProductConcreteOrFail())
            ->setFkStock($stockEntity->getIdStock())
            ->setQuantity((string)$quantity)
            ->setIsNeverOutOfStock($isNeverOutOfStock)
            ->save();
    }

    protected function findOrCreateStock(string $stockName): SpyStock
    {
        $stockEntity = SpyStockQuery::create()->filterByName($stockName)->findOne();

        if ($stockEntity !== null) {
            return $stockEntity;
        }

        $stockEntity = (new SpyStock())->setName($stockName)->setIsActive(true);
        $stockEntity->save();

        return $stockEntity;
    }

    protected function haveBundle(ProductConcreteTransfer $bundleProductConcreteTransfer, ProductConcreteTransfer $bundledProductConcreteTransfer): void
    {
        (new SpyProductBundle())
            ->setFkProduct($bundleProductConcreteTransfer->getIdProductConcreteOrFail())
            ->setFkBundledProduct($bundledProductConcreteTransfer->getIdProductConcreteOrFail())
            ->save();
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     *
     * @return array<int, array<string, mixed>>
     */
    protected function filterRowsByProduct(array $rows, ProductConcreteTransfer ...$productConcreteTransfers): array
    {
        $idProducts = array_map(
            static fn (ProductConcreteTransfer $productConcreteTransfer): int => $productConcreteTransfer->getIdProductConcreteOrFail(),
            $productConcreteTransfers,
        );

        return array_values(array_filter(
            $rows,
            fn (array $row): bool => in_array($this->getIdProductFromRow($row), $idProducts, true),
        ));
    }

    /**
     * @param array<string, mixed> $row
     */
    protected function getIdProductFromRow(array $row): int
    {
        return (int)preg_replace('/\D/', '', (string)$row[static::COL_ID_PRODUCT_CONCRETE]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function createOrderQuery(int $columnIndex, string $direction): array
    {
        return [
            static::PARAMETER_ORDER => [
                [BundledProductTable::SORT_BY_COLUMN => $columnIndex, BundledProductTable::SORT_BY_DIRECTION => $direction],
            ],
        ];
    }

    protected function createTable(?int $idProductConcrete = null): BundledProductTableMock
    {
        $availabilityFacadeMock = $this->createMock(ProductManagementToAvailabilityInterface::class);
        $availabilityFacadeMock->method('calculateAvailabilityForProductWithStore')->willReturn(new Decimal(0));
        $storeFacadeMock = $this->createMock(ProductManagementToStoreFacadeInterface::class);
        $storeFacadeMock->method('getCurrentStore')->willReturn(new StoreTransfer());

        return new BundledProductTableMock(
            new ProductQueryContainer(),
            new ProductManagementToUtilEncodingBridge($this->tester->getLocator()->utilEncoding()->service()),
            $this->createMock(ProductManagementToPriceProductInterface::class),
            $this->createMock(ProductManagementToMoneyInterface::class),
            $availabilityFacadeMock,
            $this->localeTransfer,
            $this->createMock(ProductManagementToPriceInterface::class),
            $storeFacadeMock,
            $idProductConcrete,
        );
    }

    protected function createTwigMock(): Environment
    {
        $twigMock = $this->getMockBuilder(Environment::class)->disableOriginalConstructor()->getMock();
        $twigMock->method('render')->willReturn('output');
        $twigMock->method('getLoader')->willReturn(new ChainLoader());

        return $twigMock;
    }
}
