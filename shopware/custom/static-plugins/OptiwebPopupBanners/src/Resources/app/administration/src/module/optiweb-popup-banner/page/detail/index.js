import template from './optiweb-popup-banner-detail.html.twig';

const { Component, Mixin, Data } = Shopware;
const { Criteria } = Data;

const POSITIONS = ['above-header', 'bottom-bar', 'center', 'top-left', 'top-right', 'bottom-left', 'bottom-right'];
const BAR_POSITIONS = ['above-header', 'bottom-bar'];
const SIZES = ['s', 'm', 'l'];
const COLOR_SCHEMES = ['light', 'dark', 'brand'];
const PAGE_KINDS = ['home', 'category', 'product', 'search', 'cart'];

Component.register('optiweb-popup-banner-detail', {
    template,

    inject: ['repositoryFactory', 'acl'],

    mixins: [
        Mixin.getByName('notification'),
        Mixin.getByName('placeholder'),
    ],

    data() {
        return {
            banner: null,
            isLoading: false,
            isSaveSuccessful: false,
        };
    },

    metaInfo() {
        return {
            title: this.$createTitle(this.banner?.name),
        };
    },

    computed: {
        repository() {
            return this.repositoryFactory.create('optiweb_popup_banner');
        },

        categoryRepository() {
            return this.repositoryFactory.create('category');
        },

        salesChannelRepository() {
            return this.repositoryFactory.create('sales_channel');
        },

        bannerId() {
            return this.$route.params.id || null;
        },

        isNew() {
            return !this.bannerId;
        },

        canEdit() {
            return this.isNew
                ? this.acl.can('optiweb_popup_banner.creator')
                : this.acl.can('optiweb_popup_banner.editor');
        },

        isBar() {
            return !!this.banner && BAR_POSITIONS.includes(this.banner.position);
        },

        positionOptions() {
            return this.options(POSITIONS, 'position');
        },

        sizeOptions() {
            return this.options(SIZES, 'size');
        },

        colorSchemeOptions() {
            return this.options(COLOR_SCHEMES, 'colorScheme');
        },

        pageKindOptions() {
            return this.options(PAGE_KINDS, 'displayOn');
        },
    },

    watch: {
        bannerId() {
            this.loadItem();
        },
    },

    created() {
        this.loadItem();
    },

    methods: {
        options(values, group) {
            return values.map((value) => ({
                value,
                label: this.$tc(`optiweb-popup-banner.${group}.${value}`),
            }));
        },

        loadItem() {
            if (this.isNew) {
                if (Shopware.Context.api.languageId !== Shopware.Context.api.systemLanguageId) {
                    Shopware.Store.get('context').resetLanguageToDefault();
                }

                this.banner = this.repository.create(Shopware.Context.api);
                Object.assign(this.banner, {
                    active: false,
                    priority: 0,
                    position: 'center',
                    size: 'm',
                    colorScheme: 'light',
                    delaySeconds: 0,
                    dismissDays: 7,
                    buttonNewTab: false,
                    displayOn: [],
                    categoryIds: [],
                    salesChannelIds: [],
                });

                return Promise.resolve();
            }

            this.isLoading = true;

            const criteria = new Criteria();
            criteria.addAssociation('media');

            return this.repository.get(this.bannerId, Shopware.Context.api, criteria)
                .then((banner) => {
                    banner.displayOn = banner.displayOn || [];
                    banner.categoryIds = banner.categoryIds || [];
                    banner.salesChannelIds = banner.salesChannelIds || [];
                    this.banner = banner;
                })
                .finally(() => {
                    this.isLoading = false;
                });
        },

        onChangeLanguage() {
            this.loadItem();
        },

        onSave() {
            if (!this.canEdit) {
                return Promise.resolve();
            }

            this.isSaveSuccessful = false;
            this.isLoading = true;

            return this.repository.save(this.banner, Shopware.Context.api)
                .then(() => {
                    this.isSaveSuccessful = true;
                    this.createNotificationSuccess({ message: this.$tc('optiweb-popup-banner.detail.saved') });

                    if (this.isNew) {
                        this.$router.push({ name: 'optiweb.popup.banner.detail', params: { id: this.banner.id } });

                        return;
                    }

                    this.loadItem();
                })
                .catch(() => {
                    this.createNotificationError({ message: this.$tc('optiweb-popup-banner.detail.saveError') });
                })
                .finally(() => {
                    this.isLoading = false;
                });
        },

        onSaveFinish() {
            this.isSaveSuccessful = false;
        },

        onCancel() {
            this.$router.push({ name: 'optiweb.popup.banner.list' });
        },
    },
});
