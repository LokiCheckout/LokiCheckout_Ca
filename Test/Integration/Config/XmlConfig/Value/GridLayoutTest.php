<?php
declare(strict_types=1);

namespace LokiCheckout\Ca\Test\Integration\Config\XmlConfig\Value;

use LokiCheckout\Core\Config\XmlConfig;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class GridLayoutTest extends TestCase
{
    public function testGetGridLayout(): void
    {
        /** @var XmlConfig $xmlConfig */
        $xmlConfig = Bootstrap::getObjectManager()->get(XmlConfig::class);
        $gridLayout = $xmlConfig->getGridLayout('default_grid');

        $grid = $gridLayout->getGridByCountryId('CA');
        $this->assertEquals('canada', $grid->getName());
    }
}
