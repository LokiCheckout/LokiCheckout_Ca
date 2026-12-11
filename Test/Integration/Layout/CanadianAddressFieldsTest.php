<?php
declare(strict_types=1);

namespace LokiCheckout\Ca\Test\Integration\Layout;

use DOMDocument;
use DOMElement;
use Loki\Components\Util\Controller\LayoutLoader;
use LokiCheckout\Core\Config\Config;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\LayoutInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[DataFixture(GuestCartFixture::class, as: 'cart')]
#[AppArea('frontend')]
class CanadianAddressFieldsTest extends TestCase
{
    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    public function testCanadianFieldsWithDefaultSkin(): void
    {
        $layout = $this->getLayout('CA', 'CA');
        $this->assertCanadianFields($layout, 'shipping');
        $this->assertCanadianFields($layout, 'billing');
    }

    #[ConfigFixture('loki_checkout/general/theme', 'onestep', 'store', 'default')]
    public function testCanadianFieldsWithOnestepSkin(): void
    {
        $layout = $this->getLayout('CA', 'CA');
        $this->assertCanadianFields($layout, 'shipping');
        $this->assertCanadianFields($layout, 'billing');
    }

    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    public function testMixedCountriesWithCanadianBillingAddress(): void
    {
        $layout = $this->getLayout('DE', 'CA');
        $this->assertCanadianFields($layout, 'billing');
        $this->assertNotCanadianFields($layout, 'shipping');
        $this->assertGrids($layout, 'billing', 'shipping');
    }

    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    public function testMixedCountriesWithCanadianShippingAddress(): void
    {
        $layout = $this->getLayout('CA', 'DE');
        $this->assertCanadianFields($layout, 'shipping');
        $this->assertNotCanadianFields($layout, 'billing');
        $this->assertGrids($layout, 'shipping', 'billing');
    }

    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    public function testCanadianPostcodeAttributesAreRenderedEscaped(): void
    {
        $layout = $this->getLayout('CA', 'CA');

        foreach (['shipping', 'billing'] as $addressType) {
            $postcode = $this->getBlock($layout, $addressType, 'postcode');
            $input = $this->getPostcodeInput($postcode->toHtml(), $addressType);
            $this->assertSame('A1A 1A1', $input->getAttribute('placeholder'));
            $this->assertSame('a9a 9a9', $input->getAttribute('x-mask'));

            $maliciousPlaceholder = '"><script>alert(1)</script>';
            $maliciousMask = '" onfocus="alert(1)';
            $maliciousLabel = '<img src=x onerror=alert(1)>';
            $postcode->setPlaceholder($maliciousPlaceholder);
            $postcode->setFieldAttributes(['x-mask' => $maliciousMask]);
            $postcode->setFieldLabel($maliciousLabel);
            $html = $postcode->toHtml();

            $input = $this->getPostcodeInput($html, $addressType);
            $this->assertSame($maliciousPlaceholder, $input->getAttribute('placeholder'));
            $this->assertSame($maliciousMask, $input->getAttribute('x-mask'));
            $this->assertFalse($input->hasAttribute('onfocus'));
            $this->assertStringNotContainsString('<script>', $html);
            $this->assertStringNotContainsString($maliciousLabel, $html);
        }
    }

    private function getPostcodeInput(string $html, string $addressType): DOMElement
    {
        $document = new DOMDocument();
        $previousUseInternalErrors = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previousUseInternalErrors);

        $input = $document->getElementById('loki-checkout-' . $addressType . '-address-postcode-field');
        $this->assertInstanceOf(DOMElement::class, $input);

        return $input;
    }

    private function assertCanadianFields(LayoutInterface $layout, string $addressType): void
    {
        $expectedLabels = [
            'street0' => 'Address',
            'street1' => 'Apartment, suite, etc (optional)',
            'postcode' => 'Postal code',
            'region' => 'Province',
        ];

        foreach ($expectedLabels as $field => $expectedLabel) {
            $block = $this->getBlock($layout, $addressType, $field);
            $this->assertEquals($expectedLabel, (string)$block->getFieldLabel(), $block->getNameInLayout());
        }

        $street1 = $this->getBlock($layout, $addressType, 'street1');
        $this->assertEquals(12, (int)$street1->getColSpan(), $street1->getNameInLayout().' col_span');
        $this->assertEquals(12, (int)$street1->getMdColSpan(), $street1->getNameInLayout().' md_col_span');

        $postcode = $this->getBlock($layout, $addressType, 'postcode');
        $this->assertEquals('A1A 1A1', $postcode->getPlaceholder());
        $this->assertEquals('a9a 9a9', $postcode->getFieldAttributes()['x-mask'] ?? null);
    }

    private function assertNotCanadianFields(LayoutInterface $layout, string $addressType): void
    {
        $postcode = $this->getBlock($layout, $addressType, 'postcode');
        $this->assertNotEquals('A1A 1A1', (string)$postcode->getPlaceholder());
        $this->assertArrayNotHasKey('x-mask', (array)$postcode->getFieldAttributes());
        $this->assertNotEquals('Postal code', (string)$postcode->getFieldLabel());

        $street0 = $this->getBlock($layout, $addressType, 'street0');
        $this->assertNotEquals('Address', (string)$street0->getFieldLabel());

        $street1 = $this->getBlock($layout, $addressType, 'street1');
        $this->assertNotEquals(12, (int)$street1->getMdColSpan(), $street1->getNameInLayout().' md_col_span');

        $region = $this->getBlock($layout, $addressType, 'region');
        $this->assertNotEquals('Province', (string)$region->getFieldLabel());
    }

    private function assertGrids(LayoutInterface $layout, string $canadianType, string $otherType): void
    {
        /** @var Config $config */
        $config = Bootstrap::getObjectManager()->get(Config::class);
        $canadianForm = $layout->getBlock('loki-checkout.'.$canadianType.'.address.form');
        $otherForm = $layout->getBlock('loki-checkout.'.$otherType.'.address.form');
        $this->assertInstanceOf(AbstractBlock::class, $canadianForm);
        $this->assertInstanceOf(AbstractBlock::class, $otherForm);
        $this->assertEquals('canada', $config->getGrid($canadianForm)->getName());
        $this->assertNotEquals('canada', $config->getGrid($otherForm)->getName());
    }

    private function getBlock(LayoutInterface $layout, string $addressType, string $field): AbstractBlock
    {
        $blockName = 'loki-checkout.'.$addressType.'.address.'.$field;
        $block = $layout->getBlock($blockName);
        $this->assertInstanceOf(AbstractBlock::class, $block, $blockName);

        return $block;
    }

    private function getLayout(string $shippingCountryId, string $billingCountryId): LayoutInterface
    {
        $objectManager = Bootstrap::getObjectManager();
        /** @var DataFixtureStorageManager $fixtureStorageManager */
        $fixtureStorageManager = $objectManager->get(DataFixtureStorageManager::class);
        /** @var CartInterface $fixtureCart */
        $fixtureCart = $fixtureStorageManager->getStorage()->get('cart');
        /** @var CartRepositoryInterface $cartRepository */
        $cartRepository = $objectManager->get(CartRepositoryInterface::class);
        /** @var Quote $cart */
        $cart = $cartRepository->get((int)$fixtureCart->getId());
        $cart->getShippingAddress()->setCountryId($shippingCountryId);
        $cart->getBillingAddress()->setCountryId($billingCountryId);

        /** @var CheckoutState $checkoutState */
        $checkoutState = $objectManager->get(CheckoutState::class);
        $checkoutState->setQuote($cart);
        $checkoutState->setQuoteId((int)$fixtureCart->getId());
        /** @var CheckoutSession $checkoutSession */
        $checkoutSession = $objectManager->get(CheckoutSession::class);
        $checkoutSession->replaceQuote($cart);

        /** @var LayoutLoader $layoutLoader */
        $layoutLoader = $objectManager->get(LayoutLoader::class);

        return $layoutLoader->load(['checkout_index_index'], [], true);
    }
}
