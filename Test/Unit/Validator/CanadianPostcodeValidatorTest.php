<?php declare(strict_types=1);

namespace LokiCheckout\Ca\Test\Unit\Validator;

use Loki\Components\Component\ComponentInterface;
use LokiCheckout\Ca\Validator\CanadianPostcodeValidator;
use LokiCheckout\Core\Util\Component\AddressStateProvider;
use LokiCheckout\Core\ViewModel\State\AddressStateInterface;
use Magento\Framework\View\Element\AbstractBlock;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CanadianPostcodeValidatorTest extends TestCase
{
    private const ERROR = 'Please enter a valid Canadian postal code, like A1A 1A1';

    #[DataProvider('getValues')]
    public function testValidate(mixed $postcode, string $countryId, bool $expectedValid): void
    {
        $result = $this->getValidator($countryId)->validate($postcode, $this->getComponent());

        $this->assertSame($expectedValid ? true : [self::ERROR], $result);
    }

    /**
     * @return array<string, array{mixed, string, bool}>
     */
    public static function getValues(): array
    {
        return [
            'with space' => ['K1A 0B1', 'CA', true],
            'without space' => ['K1A0B1', 'CA', true],
            'lowercase' => ['k1a 0b1', 'CA', true],
            'padded' => [" H0H 0H0\n", 'CA', true],
            'lowercase country' => ['K1A 0B1', 'ca', true],
            'first letter X' => ['X0A 0H0', 'CA', true],
            'letter Z in later position' => ['T2Z 9Z9', 'CA', true],
            'empty' => ['', 'CA', true],
            'whitespace only' => [" \t", 'CA', true],
            'null' => [null, 'CA', true],
            'array' => [['K1A 0B1'], 'CA', true],
            'other country' => ['1012 AB', 'NL', true],
            'no country' => ['foo', '', true],
            'forward sortation area only' => ['K1A', 'CA', false],
            'invalid first letter D' => ['D1A 0B1', 'CA', false],
            'invalid first letter W' => ['W1A 0B1', 'CA', false],
            'invalid first letter Z' => ['Z1A 0B1', 'CA', false],
            'invalid letter O' => ['K1O 0B1', 'CA', false],
            'invalid letter U' => ['K1A 0U1', 'CA', false],
            'bracket from A-z range' => ['K1[ 0B1', 'CA', false],
            'underscore from A-z range' => ['K1_ 0_1', 'CA', false],
            'two spaces' => ['K1A  0B1', 'CA', false],
            'dash' => ['K1A-0B1', 'CA', false],
            'inner tab' => ["K1A\t0B1", 'CA', false],
            'trailing letters' => ['K1A 0B1X', 'CA', false],
            'US ZIP code' => ['90210', 'CA', false],
            'markup' => ['<b>K1A 0B1</b>', 'CA', false],
            'full-width digit' => ["K\u{FF11}A 0B1", 'CA', false],
            'integer' => [123456, 'CA', false],
        ];
    }

    public function testErrorMessageDoesNotContainTheInput(): void
    {
        $result = $this->getValidator('CA')->validate('<script>alert(1)</script>', $this->getComponent());

        $this->assertSame([self::ERROR], $result);
    }

    public function testValidationIsSkippedWithoutComponent(): void
    {
        $addressStateProvider = $this->createMock(AddressStateProvider::class);
        $addressStateProvider->expects($this->never())->method('getAddressState');

        $validator = new CanadianPostcodeValidator($addressStateProvider);

        $this->assertTrue($validator->validate('foo'));
    }

    public function testAddressStateIsResolvedFromTheComponentBlock(): void
    {
        $component = $this->getComponent();

        $addressState = $this->createMock(AddressStateInterface::class);
        $addressState->expects($this->once())->method('get')->with('country_id')->willReturn('CA');

        $addressStateProvider = $this->createMock(AddressStateProvider::class);
        $addressStateProvider->expects($this->once())
            ->method('getAddressState')
            ->with($component->getBlock())
            ->willReturn($addressState);

        $validator = new CanadianPostcodeValidator($addressStateProvider);

        $this->assertSame([self::ERROR], $validator->validate('K1A', $component));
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
        $block = $this->createStub(AbstractBlock::class);

        $component = $this->createStub(ComponentInterface::class);
        $component->method('getBlock')->willReturn($block);

        return $component;
    }
}
