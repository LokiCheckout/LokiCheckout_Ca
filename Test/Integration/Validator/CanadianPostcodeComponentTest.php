<?php declare(strict_types=1);

namespace LokiCheckout\Ca\Test\Integration\Validator;

use Loki\Components\Component\ComponentInterface;
use Loki\Components\Util\Controller\RepositoryDispatcher;
use Loki\Components\Validator\ValidatorRegistry;
use LokiCheckout\Ca\Validator\CanadianPostcodeValidator;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

#[
    DbIsolation(true),
    AppArea('frontend'),
    DataFixture(GuestCartFixture::class, as: 'cart'),
]
final class CanadianPostcodeComponentTest extends LokiCheckoutTestCase
{
    private const ERROR = 'Please enter a valid Canadian postal code, like A1A 1A1';

    private const BLOCK_NAMES = [
        'loki-checkout.shipping.address.postcode',
        'loki-checkout.billing.address.postcode',
    ];

    public function testValidatorIsRegistered(): void
    {
        /** @var ValidatorRegistry $validatorRegistry */
        $validatorRegistry = $this->getObjectManager()->get(ValidatorRegistry::class);
        $validators = $validatorRegistry->getApplicableValidators(['ca_postcode']);

        $this->assertInstanceOf(CanadianPostcodeValidator::class, $validators['ca_postcode'] ?? null);
    }

    public function testValidatorIsAddedToBothPostcodeComponents(): void
    {
        $this->setCountries('CA', 'CA');

        foreach (self::BLOCK_NAMES as $blockName) {
            $component = $this->getCheckoutComponent($blockName);
            $this->assertComponentValidators(['postcode', 'ca_postcode'], $component);
            $this->assertComponentValidationCases($component, [
                ['K1A 0B1', true, []],
                ['K1A0B1', true, []],
                ['K1A', false, [self::ERROR]],
                ['D1A 0B1', false, [self::ERROR]],
                ['K1[ 0B1', false, [self::ERROR]],
            ]);
        }
    }

    public function testEachAddressUsesItsOwnCountry(): void
    {
        $this->setCountries('CA', 'NL');

        $this->assertComponentValidationCases($this->getCheckoutComponent(self::BLOCK_NAMES[0]), [
            ['K1A', false, [self::ERROR]],
        ]);

        $this->assertComponentValidationCases($this->getCheckoutComponent(self::BLOCK_NAMES[1]), [
            ['1012 AB', true, []],
        ]);
    }

    public function testInvalidPostcodeIsNotSaved(): void
    {
        $this->setCountries('CA', 'CA');
        $component = $this->getCheckoutComponent(self::BLOCK_NAMES[0]);

        $this->postValue($component, 'K1A');
        $this->assertNotSame('K1A', $this->getQuote()->getShippingAddress()->getPostcode());
        $this->assertComponentHasError($component, self::ERROR);

        $component->getLocalMessageRegistry()->clearMessages();
        $this->postValue($component, 'K1A 0B1');
        $this->assertSame('K1A 0B1', $this->getQuote()->getShippingAddress()->getPostcode());
    }

    private function setCountries(string $shippingCountryId, string $billingCountryId): void
    {
        $quote = $this->getCart();
        $quote->getShippingAddress()->setCountryId($shippingCountryId);
        $quote->getBillingAddress()->setCountryId($billingCountryId);
    }

    private function postValue(ComponentInterface $component, string $value): void
    {
        $this->setAsAjaxRequest();
        /** @var RepositoryDispatcher $repositoryDispatcher */
        $repositoryDispatcher = $this->getObjectManager()->get(RepositoryDispatcher::class);
        $repositoryDispatcher->dispatch($component, $value);
    }
}
