import template from './sw-cms-el-config-sivanka-product-slider.html.twig';
import './sw-cms-el-config-sivanka-product-slider.scss';
import { fillNestedConfigDefaults } from '../../../element-config';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;

const MODES = ['manual', 'from-category', 'best-sellers', 'newest', 'on-sale', 'random', 'mix'];
const SNIPPETS = 'sw-cms.elements.sivankaProductSlider.config';

Component.register('sw-cms-el-config-sivanka-product-slider', {
    template,
    emits: ['element-update'],
    mixins: [Mixin.getByName('cms-element')],
    inject: ['repositoryFactory'],
    data() {
        return {
            selectionModeLocal: 'manual',
            parentCategoryIdLocal: '',
            productIdsLocal: [],
            imageIdLocal: null,
        };
    },
    computed: {
        categoryRepository() { return this.repositoryFactory.create('category'); },
        categoryCriteria() {
            const criteria = new Criteria(1, 100);
            criteria.addFilter(Criteria.range('level', { gte: 1, lte: 2 }));
            return criteria;
        },
        selectionModeOptions() {
            return MODES.map((value) => ({ value, label: this.$t(`${SNIPPETS}.mode.${value}`) }));
        },
        modeHelpText() {
            return this.$t(`${SNIPPETS}.modeHelp.${this.selectionModeLocal}`);
        },
        isCategoryRequired() {
            return this.selectionModeLocal === 'from-category';
        },
    },
    created() {
        this.initElementConfig();
        fillNestedConfigDefaults(this);
        const cfg = this.element?.config || {};
        const mode = cfg.selectionMode?.value;
        this.selectionModeLocal = MODES.includes(mode) ? mode : 'manual';
        this.parentCategoryIdLocal = cfg.parentCategoryId?.value || '';
        this.productIdsLocal = Array.isArray(cfg.productIds?.value) ? cfg.productIds.value : [];
        this.imageIdLocal = cfg.image?.value || null;
    },
    watch: {
        // Products and category stay saved when the mode changes, so trying out another
        // mode does not throw away a hand-picked list. The storefront ignores the unused one.
        selectionModeLocal(val) {
            this.element.config.selectionMode.value = val;
            this.onElementUpdate();
        },
        parentCategoryIdLocal(val) {
            this.element.config.parentCategoryId.value = val || '';
            this.onElementUpdate();
        },
        productIdsLocal(val) {
            this.element.config.productIds.value = Array.isArray(val) ? val : [];
            this.onElementUpdate();
        },
        imageIdLocal(val) {
            this.element.config.image.value = val || null;
            this.onElementUpdate();
        },
    },
    methods: {
        onElementUpdate() {
            this.$emit('element-update', this.element);
        },
    }
});
