import {Field} from '@loki-checkout/checkout-objects';
import {expect} from '@loki/test';
import type {Locator, Page} from '@playwright/test';

export const labelText = (text: string): RegExp => {
    const escapedText = text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    return new RegExp('^\\s*' + escapedText + '\\s*\\*?\\s*$');
};

export async function waitForLokiAjax(page: Page, action: () => Promise<void>) {
    const ajaxDone = page.evaluate(() => new Promise(resolve => {
        document.addEventListener('loki-components.ajax.done', resolve, {once: true});
        setTimeout(resolve, 10000);
    }));

    await action();
    await ajaxDone;
}

export function getShippingAsBillingCheckbox(page: Page): Locator {
    return page.locator('#loki-checkout-billing-address-shipping-as-billing-field');
}

export async function switchCountry(page: Page, addressType: string, country: string) {
    const countryField = new Field(page, addressType + '.country_id');
    await waitForLokiAjax(page, () => countryField.fill(country));
    await expect(countryField.getLocator()).toHaveValue(country);
}

export async function expectCanadianFields(page: Page, addressType: string) {
    const postcodeField = new Field(page, addressType + '.postcode');
    await expect(postcodeField.getLocator()).toHaveAttribute('placeholder', 'A1A 1A1');
    await expect(postcodeField.getLabelLocator()).toHaveText(labelText('Postal code'));

    const regionField = new Field(page, addressType + '.region');
    await expect(regionField.getLocator()).toHaveRole('combobox');
    await expect(regionField.getLabelLocator()).toHaveText(labelText('Province'));

    await expect(new Field(page, addressType + '.street0').getLabelLocator()).toHaveText(labelText('Address'));
    await expect(new Field(page, addressType + '.street1').getLabelLocator())
        .toHaveText(labelText('Apartment, suite, etc (optional)'));
}

export async function expectNoCanadianFields(page: Page, addressType: string) {
    const postcodeField = new Field(page, addressType + '.postcode');
    await expect(postcodeField.getLocator()).not.toHaveAttribute('placeholder', 'A1A 1A1');
    await expect(postcodeField.getLocator()).not.toHaveAttribute('x-mask');
    await expect(postcodeField.getLabelLocator()).not.toHaveText(labelText('Postal code'));

    await expect(new Field(page, addressType + '.region').getLabelLocator()).not.toHaveText(labelText('Province'));
    await expect(new Field(page, addressType + '.street0').getLabelLocator()).not.toHaveText(labelText('Address'));
}
