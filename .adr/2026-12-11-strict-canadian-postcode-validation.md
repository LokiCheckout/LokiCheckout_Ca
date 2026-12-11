# Strict server-side validation of Canadian postal codes

- Date: 2026-12-11
- Status: Accepted

## Context
For Canadian addresses the module adds an input mask (`x-mask="a9a 9a9"`) to the shipping and billing postcode fields. A mask only works in the browser. On the server, the postcode is checked by the generic `postcode` validator of LokiCheckout Core, which uses Magento's patterns from `Magento_Directory` `etc/zip_codes.xml`. For Canada these patterns:
- use the range `[a-zA-z]`, which also accepts the characters `[ \ ] ^ _` and the backtick;
- accept only the first three characters (like `K1A`) as a complete postcode;
- accept letters that Canada Post never uses (`D F I O Q U`, and `W Z` in the first position).

As a result, malformed postcodes could be saved to the quote and order.

## Decision
Add the validator `LokiCheckout\Ca\Validator\CanadianPostcodeValidator`, registered as `ca_postcode` in `Loki\Components\Validator\ValidatorRegistry`. It is attached to the components `loki-checkout.shipping.address.postcode` and `loki-checkout.billing.address.postcode` via a new `etc/loki_components.xml`. The Core `postcode` validator stays in place, and the new validator runs alongside it.

The validator only acts when the address country is `CA` and the value is not empty. It accepts `A1A 1A1` and `A1A1A1` (case-insensitive), using only the letters that Canada Post allows. Its error message does not repeat the input.

Changing Magento's `zip_codes.xml` patterns was not chosen: that would affect every checkout and is outside the scope of this module.

## Consequences
- Backward compatibility: none for code. Postcodes that were accepted before, like `K1A` or `D1A 1A1`, are now rejected for Canadian addresses.
- Configuration, DI: new validator `ca_postcode` in `Loki\Components\Validator\ValidatorRegistry`; new file `etc/loki_components.xml`.
- Dependencies: `loki/magento2-components` and `ext-pcre` moved to or added in `require` of `composer.json`; `Loki_Components` added to the `etc/module.xml` sequence.
- Behavior: Canadian shoppers who enter an invalid postal code get the message "Please enter a valid Canadian postal code, like A1A 1A1" (with a `fr_CA` translation).

## Upgrade notes
No action needed. To change the stricter check, replace the `ca_postcode` item of `Loki\Components\Validator\ValidatorRegistry` with your own validator in `etc/di.xml`.
