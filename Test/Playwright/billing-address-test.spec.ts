import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import {billingConfig, themes, withTheme} from './config/config';
import {
    expectCanadianFields,
    expectNoCanadianFields,
    getShippingAsBillingCheckbox,
    switchCountry,
    waitForLokiAjax,
} from './helpers/ca-objects';

test.describe('LokiCheckout_Ca billing address', () => {
    for (const theme of themes) {
        test(`should apply Canadian fields to the billing address only (${theme.name})`, async ({page, context}) => {
            await setupCheckout(page, context, withTheme(billingConfig, theme));
            await switchCountry(page, 'shipping', 'US');

            const checkbox = getShippingAsBillingCheckbox(page);
            await expect(checkbox).toBeChecked();
            await waitForLokiAjax(page, () => checkbox.uncheck());
            await expect(new Field(page, 'billing.country_id').getLocator()).toBeVisible();

            await switchCountry(page, 'billing', 'CA');
            await expectCanadianFields(page, 'billing');
            await expectNoCanadianFields(page, 'shipping');

            const postcodeField = new Field(page, 'billing.postcode');
            await postcodeField.getLocator().clear();
            await postcodeField.getLocator().pressSequentially('h2x1y4');
            await expect(postcodeField.getLocator()).toHaveValue('h2x 1y4');
        });
    }
});
