import './acl';
import './page/list';
import './page/detail';

const { Module } = Shopware;

Module.register('optiweb-popup-banner', {
    type: 'plugin',
    name: 'OptiwebPopupBanner',
    title: 'optiweb-popup-banner.general.mainMenuItem',
    description: 'optiweb-popup-banner.general.description',
    color: '#ff68b4',
    icon: 'regular-content',
    entity: 'optiweb_popup_banner',

    routes: {
        list: {
            component: 'optiweb-popup-banner-list',
            path: 'list',
            meta: {
                privilege: 'optiweb_popup_banner.viewer',
            },
        },
        create: {
            component: 'optiweb-popup-banner-detail',
            path: 'create',
            meta: {
                parentPath: 'optiweb.popup.banner.list',
                privilege: 'optiweb_popup_banner.creator',
            },
        },
        detail: {
            component: 'optiweb-popup-banner-detail',
            path: 'detail/:id',
            meta: {
                parentPath: 'optiweb.popup.banner.list',
                privilege: 'optiweb_popup_banner.viewer',
            },
        },
    },

    navigation: [
        {
            id: 'optiweb-popup-banner',
            label: 'optiweb-popup-banner.general.mainMenuItem',
            color: '#ff68b4',
            path: 'optiweb.popup.banner.list',
            icon: 'regular-content',
            parent: 'sw-content',
            position: 100,
            privilege: 'optiweb_popup_banner.viewer',
        },
    ],
});
