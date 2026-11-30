<?php
declare(strict_types=1);

namespace LokiCheckout\Ca\Test\Integration\Config\XmlConfig\Value\GridLayout;

use LokiCheckout\Core\Config\XmlConfig;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GridTest extends TestCase
{
    #[Cache('config', false)]
    #[DataProvider('getTestGridBlockArguments')]
    public function testGridBlock(string $gridName, string $blockAlias, int $colSpan, int $mdColspan): void
    {
        /** @var XmlConfig $xmlConfig */
        $xmlConfig = Bootstrap::getObjectManager()->get(XmlConfig::class);
        $gridLayout = $xmlConfig->getGridLayout('default_grid');

        $gridNames = $gridLayout->getGridNames();
        $this->assertContains($gridName, $gridNames, var_export($gridNames, true));

        $grid = $gridLayout->getGridByName($gridName);
        $block = $grid->getBlock($blockAlias);
        $this->assertEquals($colSpan, $block->getColSpan());
        $this->assertEquals($mdColspan, $block->getMdColSpan());
    }

    /**
     * @return array<int, array{string, string, int, int}>
     */
    public static function getTestGridBlockArguments(): array
    {
        return [
            ['canada', 'city', 12, 6],
            ['canada', 'country_id', 12, 12],
        ];
    }
}
