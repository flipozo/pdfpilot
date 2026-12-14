import { HEADER_BUILDER_CONFIG } from '@flipozo/admin-ui';

const createElement = (id, type, settings) => ({ id, type, settings });

const createRow = ({ id, name, height, background, textColor, borderBottom = false, columns }) => ({
    id,
    name,
    visibleDesktop: true,
    visibleMobile: true,
    height,
    background,
    textColor,
    borderTop: false,
    borderBottom,
    columnKeys: ['left', 'center', 'right'],
    columns,
});

export const createPdfPilotHeaderLayout = () => {
    const layout = HEADER_BUILDER_CONFIG.createDefaultLayout('PDFPilot Header');
    const logo = () => createElement(`logo-${Math.random().toString(36).slice(2, 8)}`, 'logo', {
        label: 'PDFPilot',
        width: 180,
        imageUrl: '',
        addDimensions: true,
        stickyWidth: 140,
    });

    layout.settings = {
        sticky: true,
        overlap: false,
        boxed: false,
        pdfPilotHeaderVersion: 2,
        announcementEnabled: false,
        announcementDismissible: true,
    };

    layout.devices = {
        desktop: [
            createRow({
                id: 'announcement',
                name: 'Announcement Bar',
                height: 38,
                background: '#e5322d',
                textColor: '#ffffff',
                columns: {
                    left: [createElement('announcement-copy', 'text', {
                        content: 'New: Pure-PHP & instant PDF processing is now live!',
                    })],
                    center: [],
                    right: [createElement('announcement-link', 'button', {
                        label: 'Try Merge PDF',
                        href: '/tools/merge-pdf',
                        variant: 'outline',
                    })],
                },
            }),
            createRow({
                id: 'main',
                name: 'Main header',
                height: 76,
                background: '#ffffff',
                textColor: '#33333b',
                borderBottom: true,
                columns: {
                    left: [logo()],
                    center: [createElement('main-navigation', 'main-menu', {
                        label: 'Merge PDF, Split PDF, Compress PDF, Convert PDF, All PDF Tools',
                        align: 'left',
                    })],
                    right: [
                        createElement('pricing-link', 'button', {
                            label: 'Pricing',
                            href: '/pricing',
                            variant: 'outline',
                        }),
                        createElement('account-links', 'account', {
                            label: 'Log in',
                            href: '/login',
                        }),
                    ],
                },
            }),
        ],
        mobile: [
            createRow({
                id: 'announcement',
                name: 'Announcement Bar',
                height: 38,
                background: '#e5322d',
                textColor: '#ffffff',
                columns: {
                    left: [],
                    center: [createElement('announcement-copy', 'text', {
                        content: 'New: Pure-PHP & instant PDF processing is now live!',
                    })],
                    right: [createElement('announcement-link', 'button', {
                        label: 'Try Merge PDF',
                        href: '/tools/merge-pdf',
                        variant: 'outline',
                    })],
                },
            }),
            createRow({
                id: 'main',
                name: 'Main header',
                height: 60,
                background: '#ffffff',
                textColor: '#33333b',
                borderBottom: true,
                columns: {
                    left: [createElement('mobile-navigation-toggle', 'mobile-menu', {
                        label: 'Menu',
                        showLabel: false,
                    })],
                    center: [logo()],
                    right: [],
                },
            }),
        ],
    };

    return layout;
};

