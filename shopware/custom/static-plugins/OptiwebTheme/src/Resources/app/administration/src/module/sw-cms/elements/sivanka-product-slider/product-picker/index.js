import template from './optiweb-product-slider-picker.html.twig';
import './optiweb-product-slider-picker.scss';

const { Component } = Shopware;
const { Criteria } = Shopware.Data;

const CHUNK = 500;

/**
 * Hand-picks the products of a slider: quick search or the product browser to add, a table
 * with configurable columns to see, order and remove them. `value` is the ordered id list.
 *
 * Only active, buyable products are offered (no inactive ones, no variant parents). One that
 * was picked earlier and deactivated since stays in the table, marked as not shown.
 */
Component.register('optiweb-product-slider-picker', {
    template,
    inject: ['repositoryFactory'],
    emits: ['update:value'],
    props: {
        value: { type: Array, required: true },
    },
    data() {
        return {
            products: [],
            isLoading: false,
            showBrowser: false,
        };
    },
    computed: {
        productRepository() { return this.repositoryFactory.create('product'); },
        // Variants take name, price, cover and active state from their parent.
        productContext() { return { ...Shopware.Context.api, inheritance: true }; },
        selectableFilters() {
            return [Criteria.equals('active', true), Criteria.equals('childCount', 0)];
        },
        searchCriteria() {
            const criteria = this.withAssociations(new Criteria(1, 25));
            this.selectableFilters.forEach((filter) => criteria.addFilter(filter));
            return criteria;
        },
        // One row per product; `position` is what the arrows swap.
        rows() {
            return this.products.map((product, index) => ({ id: product.id, position: index + 1, product }));
        },
        columns() {
            const column = (property, label, options = {}) => ({
                property, label: this.$t(label), allowResize: true, sortable: false, ...options,
            });
            return [
                column('position', 'sw-cms.elements.sivankaProductSlider.picker.position', { width: '118px' }),
                column('name', 'sw-product.list.columnName', { primary: true, width: '290px' }),
                column('productNumber', 'sw-product.list.columnProductNumber', { width: '145px' }),
                column('stock', 'sw-product.list.columnInStock', { align: 'right', width: '105px' }),
                column('price', 'sw-cms.elements.sivankaProductSlider.picker.price', { align: 'right', width: '90px' }),
                column('active', 'sw-product.list.columnActive', { align: 'center', visible: false }),
                column('manufacturer', 'sw-product.list.columnManufacturer', { visible: false }),
                column('sales', 'sw-cms.elements.sivankaProductSlider.picker.sales', { align: 'right', visible: false }),
                column('createdAt', 'sw-cms.elements.sivankaProductSlider.picker.createdAt', { visible: false }),
            ];
        },
        // Core's product browser with narrower columns, so that the number, stock and price are
        // visible next to the name without scrolling. Every column can be shown and resized.
        browserColumns() {
            const column = (property, label, options = {}) => ({ property, label: this.$t(label), allowResize: true, ...options });
            const { systemCurrencyId, systemCurrencyISOCode } = Shopware.Context.app;
            return [
                column('name', 'sw-product.list.columnName', { primary: true, width: '350px' }),
                column('productNumber', 'sw-product.list.columnProductNumber', { naturalSorting: true, width: '150px' }),
                column('stock', 'sw-product.list.columnInStock', { align: 'right', width: '110px' }),
                column(`price-${systemCurrencyISOCode}`, 'sw-cms.elements.sivankaProductSlider.picker.price', {
                    dataIndex: `price.${systemCurrencyId}`, currencyId: systemCurrencyId, useCustomSort: true, align: 'right', width: '100px',
                }),
                column('manufacturer.name', 'sw-product.list.columnManufacturer', { visible: false }),
                column('releaseDate', 'sw-product.list.columnReleaseDate', { visible: false }),
                column('categories', 'sw-product.list.columnCategories', { sortable: false, visible: false }),
                column('tags', 'sw-product.list.columnTags', { sortable: false, visible: false }),
            ];
        },
        browserAssociations() {
            return ['cover.media', 'manufacturer', 'options.group', 'visibilities.salesChannel', 'categories', 'tags'];
        },
        currencyFilter() { return Shopware.Filter.getByName('currency'); },
        dateFilter() { return Shopware.Filter.getByName('date'); },
        stockColorVariantFilter() { return Shopware.Filter.getByName('stockColorVariant'); },
    },
    created() {
        this.loadProducts();
    },
    methods: {
        withAssociations(criteria) {
            return criteria
                .addAssociation('options.group')
                .addAssociation('manufacturer')
                .addAssociation('cover.media');
        },

        async loadProducts() {
            const ids = [...this.value];
            if (ids.length === 0) return;

            this.isLoading = true;
            try {
                const byId = new Map();
                for (let i = 0; i < ids.length; i += CHUNK) {
                    const criteria = this.withAssociations(new Criteria(1, CHUNK));
                    criteria.setIds(ids.slice(i, i + CHUNK));
                    const result = await this.productRepository.search(criteria, this.productContext);
                    result.forEach((product) => byId.set(product.id, product));
                }
                // Deleted products have no row; they leave the list with the next change.
                this.products = ids.map((id) => byId.get(id)).filter(Boolean);
            } finally {
                this.isLoading = false;
            }
        },

        update(products) {
            this.products = products;
            this.$emit('update:value', products.map((product) => product.id));
        },

        isSelected(item) {
            return this.products.some((product) => product.id === item.id);
        },

        onToggle(id, item) {
            if (!id || !item) return;
            this.update(this.isSelected(item)
                ? this.products.filter((product) => product.id !== id)
                : [...this.products, item]);
        },

        // The browser returns the whole selection: keep the current order, append the new ones.
        onBrowserSubmit(selection) {
            const selectedIds = new Set(selection.map((product) => product.id));
            this.update([
                ...this.products.filter((product) => selectedIds.has(product.id)),
                ...selection.filter((product) => !this.isSelected(product)),
            ]);
        },

        onPositionChanged(rows) {
            this.update([...rows].sort((a, b) => a.position - b.position).map((row) => row.product));
        },

        // Row menu actions wait until the menu has closed: moving or removing a row while its
        // (teleported) menu is still open breaks Vue's rendering of the whole modal.
        afterMenuClosed(callback) {
            window.setTimeout(callback);
        },

        onMoveTo(row, position) {
            const products = this.products.filter((product) => product.id !== row.id);
            products.splice(position - 1, 0, row.product);
            this.update(products);
        },

        onRemove(row) {
            this.update(this.products.filter((product) => product.id !== row.id));
        },

        grossPrice(product) {
            const price = product.price?.find((entry) => entry.currencyId === Shopware.Context.app.systemCurrencyId);
            return price ? this.currencyFilter(price.gross, Shopware.Context.app.systemCurrencyISOCode) : '–';
        },
    },
});
