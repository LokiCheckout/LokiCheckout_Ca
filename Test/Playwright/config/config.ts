import coreConfig from '@loki-checkout/config';
import merge from '@loki/util/merge';

export type Theme = {
    name: string;
    theme: string;
};

export const themes: Theme[] = [
    {name: 'Luma', theme: 'Magento/luma'},
    {name: 'Hyvä', theme: 'Hyva/default-csp'},
];

export const withTheme = (config: any, theme: Theme) => merge(config, {theme: theme.theme});

const config = merge(coreConfig, {
    modules: [
        'LokiCheckout_Ca',
    ],
    config: {
        'general/country/allow': 'CA,DE,NL,US',
        'loki_checkout/fields/hide_region_when_optional': 0,
    }
});

export const billingConfig = merge(config, {
    config: {
        'loki_checkout/fields/enable_same_as_billing': 1,
    }
});

export default config;
