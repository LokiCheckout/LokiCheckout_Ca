<?php declare(strict_types=1);

namespace LokiCheckout\Ca\Test\Eris\Validator;

use Eris\Generators;
use Eris\TestTrait;
use Loki\Components\Component\ComponentInterface;
use LokiCheckout\Ca\Validator\CanadianPostcodeValidator;
use LokiCheckout\Core\Util\Component\AddressStateProvider;
use LokiCheckout\Core\ViewModel\State\AddressStateInterface;
use Magento\Framework\View\Element\AbstractBlock;
use PHPUnit\Framework\TestCase;

class CanadianPostcodeValidatorPropertyTest extends TestCase
{
    use TestTrait;

    private const FIRST_LETTERS = 'ABCEGHJKLMNPRSTVXY';
    private const OTHER_LETTERS = 'ABCEGHJKLMNPRSTVWXYZ';

    public function testEveryWellFormedPostalCodeIsAccepted(): void
    {
        $validator = $this->getValidator('CA');
        $component = $this->getComponent();

        $this->forAll(
            Generators::elements(str_split(self::FIRST_LETTERS)),
            Generators::elements(str_split(self::OTHER_LETTERS)),
            Generators::elements(str_split(self::OTHER_LETTERS)),
            Generators::tuple(Generators::choose(0, 9), Generators::choose(0, 9), Generators::choose(0, 9)),
            Generators::elements(['', ' ']),
            Generators::bool()
        )->then(function (
            string $first,
            string $second,
            string $third,
            array $digits,
            string $separator,
            bool $lowercase
        ) use ($validator, $component): void {
            $postcode = $first . $digits[0] . $second . $separator . $digits[1] . $third . $digits[2];
            if ($lowercase) {
                $postcode = strtolower($postcode);
            }

            $this->assertTrue($validator->validate($postcode, $component), $postcode);
        });
    }

    public function testAnyPostalCodeWithAForbiddenCharacterIsRejected(): void
    {
        $validator = $this->getValidator('CA');
        $component = $this->getComponent();

        $this->forAll(
            Generators::string(),
            Generators::elements(str_split('DFIOQU[]\\^_`<>"\'&-./;:')),
            Generators::string()
        )->then(function (string $prefix, string $forbidden, string $suffix) use ($validator, $component): void {
            $postcode = $prefix . $forbidden . $suffix;

            $this->assertSame(
                ['Please enter a valid Canadian postal code, like A1A 1A1'],
                $validator->validate($postcode, $component),
                $postcode
            );
        });
    }

    public function testNonCanadianAddressesAreNeverValidated(): void
    {
        $component = $this->getComponent();

        $this->forAll(
            Generators::elements(['NL', 'US', 'DE', 'GB', '']),
            Generators::string()
        )->then(function (string $countryId, string $postcode) use ($component): void {
            $this->assertTrue($this->getValidator($countryId)->validate($postcode, $component));
        });
    }

    private function getValidator(string $countryId): CanadianPostcodeValidator
    {
        $addressState = $this->createStub(AddressStateInterface::class);
        $addressState->method('get')->willReturn($countryId);

        $addressStateProvider = $this->createStub(AddressStateProvider::class);
        $addressStateProvider->method('getAddressState')->willReturn($addressState);

        return new CanadianPostcodeValidator($addressStateProvider);
    }

    private function getComponent(): ComponentInterface
    {
        $component = $this->createStub(ComponentInterface::class);
        $component->method('getBlock')->willReturn($this->createStub(AbstractBlock::class));

        return $component;
    }
}
