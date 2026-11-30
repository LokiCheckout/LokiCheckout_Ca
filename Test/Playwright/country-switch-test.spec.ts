import {test} from '@loki/test';
import {setupCheckout} from '@loki/setup-checkout';
import config, {themes, withTheme} from './config/config';
import {expectCanadianFields, expectNoCanadianFields, switchCountry} from './helpers/ca-objects';

test.describe('LokiCheckout_Ca country switch', () => {
    for (const theme of themes) {
        test(`should show Canadian labels and placeholders only for Canada (${theme.name})`, async ({page, context}) => {
            await setupCheckout(page, context, withTheme(config, theme));

            for (const country of ['US', 'CA', 'DE', 'CA', 'US']) {
                await switchCountry(page, 'shipping', country);
                if (country === 'CA') {
                    await expectCanadianFields(page, 'shipping');
                } else {
                    await expectNoCanadianFields(page, 'shipping');
                }
            }
        });
    }
});
