var config = {
    map: {
        '*': {
            // Sustituye a LeanCommerce_SmartCheckout/template/shipping.html (el módulo carga después).
            'Magento_Checkout/template/shipping.html': 'GDMexico_RedirectCheckout/template/shipping.html'
        }
    },
    config: {
        mixins: {
            'Magento_Checkout/js/view/shipping': {
                'GDMexico_RedirectCheckout/js/mixin/shipping-mixin': true
            }
        }
    }
};
