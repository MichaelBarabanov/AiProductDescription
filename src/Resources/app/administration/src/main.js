import './components/micha-ai-description';
import './styles.css';

const { Component } = Shopware;

/**
 * In Shopware 6.7, the description field lives in sw-product-basic-form,
 * block sw_product_basic_form_description_field.
 * Source: module/sw-product/component/sw-product-basic-form/sw-product-basic-form.html.twig
 */
Component.override('sw-product-basic-form', {
    template: `
        {% block sw_product_basic_form_description_field %}
            <micha-ai-description />
            {% parent %}
        {% endblock %}
    `,
});
