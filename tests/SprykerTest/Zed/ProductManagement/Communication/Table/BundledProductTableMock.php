<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\ProductManagement\Communication\Table;

use Spryker\Zed\ProductManagement\Communication\Table\BundledProductTable;
use Symfony\Component\HttpFoundation\Request;

class BundledProductTableMock extends BundledProductTable
{
    /**
     * @var array<string, mixed>
     */
    protected array $requestQuery = ['length' => 100000];

    /**
     * @param array<string, mixed> $requestQuery
     */
    public function setRequestQuery(array $requestQuery): void
    {
        $this->requestQuery = array_merge($this->requestQuery, $requestQuery);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchRows(): array
    {
        return $this->init()->prepareData($this->config);
    }

    public function getTotalRows(): int
    {
        return $this->total;
    }

    protected function getRequest(): Request
    {
        return new Request($this->requestQuery);
    }
}
