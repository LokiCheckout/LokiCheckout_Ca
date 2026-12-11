<?php
declare(strict_types=1);

namespace LokiCheckout\Ca\Test\Integration\I18n;

use Magento\Framework\App\Area;
use Magento\Framework\TranslateInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend')]
class TranslationTest extends TestCase
{
    #[DataProvider('getTranslations')]
    public function testCanadianTranslation(string $locale, string $text, string $expectedTranslation): void
    {
        /** @var TranslateInterface $translate */
        $translate = Bootstrap::getObjectManager()->create(TranslateInterface::class);
        $translate->setLocale($locale);
        $translate->loadData(Area::AREA_FRONTEND, true);

        $translations = $translate->getData();
        $this->assertArrayHasKey($text, $translations, 'No '.$locale.' translation for "'.$text.'"');
        $this->assertSame($expectedTranslation, $translations[$text]);
    }

    /**
     * @return array<int, array{string, string, string}>
     */
    public static function getTranslations(): array
    {
        return [
            ['fr_CA', 'Address', 'Adresse'],
            ['fr_CA', 'Apartment, suite, etc (optional)', 'Appartement, bureau, etc. (facultatif)'],
            ['fr_CA', 'Postal code', 'Code postal'],
            [
                'fr_CA',
                'Please enter a valid Canadian postal code, like A1A 1A1',
                'Veuillez saisir un code postal canadien valide, par exemple A1A 1A1',
            ],
        ];
    }
}
