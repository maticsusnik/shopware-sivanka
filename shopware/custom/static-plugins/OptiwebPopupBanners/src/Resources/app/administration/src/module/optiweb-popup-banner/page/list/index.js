import template from './optiweb-popup-banner-list.html.twig';

const { Component, Mixin, Data } = Shopware;
const { Criteria } = Data;

Component.register('optiweb-popup-banner-list', {
    template,

    inject: ['repositoryFactory', 'acl'],

    mixins: [
        Mixin.getByName('listing'),
        Mixin.getByName('notification'),
    ],

    data() {
        return {
            items: null,
            total: 0,
            isLoading: false,
            sortBy: 'priority',
            sortDirection: 'DESC',
        };
    },

    computed: {
        repository() {
            return this.repositoryFactory.create('optiweb_popup_banner');
        },

        columns() {
            return [
                { property: 'name', label: this.$tc('optiweb-popup-banner.list.columnName'), routerLink: 'optiweb.popup.banner.detail', primary: true, allowResize: true },
                { property: 'active', label: this.$tc('optiweb-popup-banner.list.columnActive'), align: 'center', allowResize: true },
                { property: 'position', label: this.$tc('optiweb-popup-banner.list.columnPosition'), allowResize: true },
                { property: 'validFrom', label: this.$tc('optiweb-popup-banner.list.columnPeriod'), allowResize: true },
                { property: 'priority', label: this.$tc('optiweb-popup-banner.list.columnPriority'), align: 'right', allowResize: true },
            ];
        },
    },

    methods: {
        getList() {
            this.isLoading = true;

            const criteria = new Criteria(this.page, this.limit);
            criteria.setTerm(this.term);
            criteria.addSorting(Criteria.sort(this.sortBy, this.sortDirection));
            criteria.addSorting(Criteria.sort('name', 'ASC'));

            return this.repository.search(criteria, Shopware.Context.api)
                .then((result) => {
                    this.items = result;
                    this.total = result.total;
                    this.isLoading = false;
                })
                .catch(() => {
                    this.isLoading = false;
                });
        },

        onChangeLanguage() {
            this.getList();
        },

        formatDate(value) {
            return value ? Shopware.Utils.format.date(value) : '';
        },

        period(item) {
            if (!item.validFrom && !item.validUntil) {
                return this.$tc('optiweb-popup-banner.list.always');
            }

            return [
                item.validFrom ? `${this.$tc('optiweb-popup-banner.list.from')} ${this.formatDate(item.validFrom)}` : '',
                item.validUntil ? `${this.$tc('optiweb-popup-banner.list.until')} ${this.formatDate(item.validUntil)}` : '',
            ].filter(Boolean).join(' ');
        },
    },
});
