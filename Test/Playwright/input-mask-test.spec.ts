import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import config, {themes, withTheme} from './config/config';
import {switchCountry} from './helpers/ca-objects';

const expectations = [
    {input: 'K1A0B1', expected: 'K1A 0B1'},
    {input: 'k1a0b1', expected: 'k1a 0b1'},
    {input: 'K1A 0B1', expected: 'K1A 0B1'},
    {input: 'K1A0B1XYZ', expected: 'K1A 0B1'},
    {input: '1A1A1A', expected: 'A1A 1A'},
    {input: 'K1', expected: 'K1'},
];

test.describe('LokiCheckout_Ca postal code mask', () => {
    for (const theme of themes) {
        for (const expectation of expectations) {
            test(`should mask "${expectation.input}" to "${expectation.expected}" (${theme.name})`, async ({page, context}) => {
                await setupCheckout(page, context, withTheme(config, theme));
                await switchCountry(page, 'shipping', 'CA');

                const postcodeField = new Field(page, 'shipping.postcode');
                await postcodeField.getLocator().clear();
                await postcodeField.getLocator().pressSequentially(expectation.input);
                await expect(postcodeField.getLocator()).toHaveValue(expectation.expected);
            });
        }
    }
});
