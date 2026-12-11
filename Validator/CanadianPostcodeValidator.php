<?php declare(strict_types=1);

namespace LokiCheckout\Ca\Validator;

use Loki\Components\Component\ComponentInterface;
use Loki\Components\Validator\ValidatorInterface;
use LokiCheckout\Core\Util\Component\AddressStateProvider;

/**
 * Validates postcodes of Canadian addresses against the Canada Post format "A1A 1A1"
 */
class CanadianPostcodeValidator implements ValidatorInterface
{
    private const PATTERN = '/^[ABCEGHJ-NPRSTVXY][0-9][ABCEGHJ-NPRSTV-Z] ?[0-9][ABCEGHJ-NPRSTV-Z][0-9]$/iD';

    /**
     * @param AddressStateProvider $addressStateProvider
     */
    public function __construct(
        private readonly AddressStateProvider $addressStateProvider
    ) {
    }

    /**
     * Validate a postcode when the address belongs to Canada
     *
     * @param mixed $value
     * @param ComponentInterface|null $component
     * @return true|string[]
     */
    public function validate(mixed $value, ?ComponentInterface $component = null): bool|array
    {
        $block = $component?->getBlock();
        if ($block === null || false === is_scalar($value)) {
            return true;
        }

        $postcode = trim((string)$value, " \f\n\r\t\v\x00");
        if ($postcode === '') {
            return true;
        }

        $countryId = $this->addressStateProvider->getAddressState($block)->get('country_id');
        if (false === is_string($countryId) || strtoupper($countryId) !== 'CA') {
            return true;
        }

        if (1 === preg_match(self::PATTERN, $postcode)) {
            return true;
        }

        return [(string)__('Please enter a valid Canadian postal code, like A1A 1A1')];
    }
}
