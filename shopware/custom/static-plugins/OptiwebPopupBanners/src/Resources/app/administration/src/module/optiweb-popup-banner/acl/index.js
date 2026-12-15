/*
 * Roles for Settings > Users & permissions > Roles, under Content: lets the shop give a
 * non-admin user (e.g. sales staff) the banners and nothing else.
 */
Shopware.Service('privileges').addPrivilegeMappingEntry({
    category: 'permissions',
    parent: 'content',
    key: 'optiweb_popup_banner',
    roles: {
        viewer: {
            privileges: [
                'optiweb_popup_banner:read',
                'optiweb_popup_banner_translation:read',
                'media:read',
                'media_folder:read',
                'category:read',
                'sales_channel:read',
                'language:read',
                'user_config:read',
                'user_config:create',
                'user_config:update',
            ],
            dependencies: [],
        },
        editor: {
            privileges: [
                'optiweb_popup_banner:update',
                'optiweb_popup_banner_translation:create',
                'optiweb_popup_banner_translation:update',
                Shopware.Service('privileges').getPrivileges('media.creator'),
            ],
            dependencies: ['optiweb_popup_banner.viewer'],
        },
        creator: {
            privileges: ['optiweb_popup_banner:create'],
            dependencies: ['optiweb_popup_banner.viewer', 'optiweb_popup_banner.editor'],
        },
        deleter: {
            privileges: ['optiweb_popup_banner:delete', 'optiweb_popup_banner_translation:delete'],
            dependencies: ['optiweb_popup_banner.viewer'],
        },
    },
});
