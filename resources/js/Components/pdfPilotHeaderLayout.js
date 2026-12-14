const element = (id, type, settings) => ({ id, type, settings });
const logo = (width) => element('logo', 'logo', {
    label: 'PDFPilot', imageUrl: '', width, stickyWidth: width, addDimensions: true,
});

const row = (id, name, columns, options = {}) => ({
    id, name, columns, columnKeys: Object.keys(columns),
    visibleDesktop: true, visibleMobile: true, borderTop: false, borderBottom: false,
    background: '#ffffff', textColor: '#33333b', ...options,
});

const hidden = { visibleDesktop: false, visibleMobile: false };
const headerRow = (id, name, height, columns, options) => row(id, name, {
    left: [], center: [], right: [], ...columns,
}, { height, ...options });

export const mainMenu = 'Merge PDF, Split PDF, Compress PDF, Convert PDF, All PDF Tools';
export const secondaryMenu = 'Blog, FAQ, Contact';

const headerRows = (mobile) => [
    headerRow('announcement', 'Announcement Bar', 38, {
        center: [
            element('announcement-copy', 'text', { content: 'Try our PDF tools for free.' }),
            element('announcement-link', 'button', { label: 'Try Merge PDF', href: '/tools/merge-pdf', variant: 'outline' }),
        ],
    }, { ...hidden, background: '#e5322d', textColor: '#ffffff' }),
    headerRow('top', 'Top Bar', 38, {
        right: [element('top-menu', 'menu', { label: secondaryMenu, align: 'right' })],
    }, { ...hidden, background: '#f5f5fa' }),
    headerRow('main', 'Main Header', 64, {
        left: [logo(112)],
        center: mobile ? [] : [element('main-navigation', 'main-menu', { label: mainMenu, align: 'left' })],
        right: mobile ? [
            element('mobile-navigation-toggle', 'mobile-menu', { label: 'Menu', showLabel: false }),
        ] : [
            element('pricing-link', 'button', { label: 'Pricing', href: '/pricing', variant: 'outline' }),
            element('account-links', 'account', { label: 'Log in', href: '/login', showRegistration: true }),
        ],
    }, { borderBottom: true }),
    headerRow('bottom', 'Bottom Bar', 44, {
        center: [element('bottom-menu', 'menu', { label: 'Scan to PDF, All PDF Tools', align: 'center' })],
    }, { ...hidden, borderBottom: true }),
];

const layout = (kind, name, isDefault, settings, rows) => ({
    id: kind + '-' + Math.random().toString(36).slice(2),
    name, isDefault, updatedAt: new Date().toISOString().slice(0, 10), settings,
    devices: { desktop: rows(false), mobile: rows(true) },
});

export const createPdfPilotHeaderLayout = (name = 'PDFPilot Header', isDefault = true) =>
    layout('header', name, isDefault, {
        sticky: true, overlap: false, boxed: false, announcementDismissible: true, pdfPilotHeaderVersion: 3,
    }, headerRows);

export const createPdfPilotFooterLayout = (footer = {}, name = 'PDFPilot Footer', isDefault = true) => {
    const links = (footer.links || []).map(({ label, url }) => label + '|' + url).join(', ');
    return layout('footer', name, isDefault, { boxed: false }, () => [
        row('top', 'Prefooter Bar', { left: [], right: [] }, hidden),
        row('main', 'Main Footer', {
            col1: [logo(110), element('description', 'text', { content: '{footer}' })],
            col2: [element('product', 'menu', { heading: 'Product', links: 'Merge PDF, Split PDF, Compress PDF, Pricing' })],
            col3: [element('resources', 'menu', { heading: 'Resources', links: 'Blog, FAQ, Contact, Scan to PDF' })],
            col4: [element('legal', 'menu', { heading: 'Legal', links: 'Privacy Policy, Terms of Service' })],
        }, { borderTop: true }),
        row('copyright', 'Copyright Bar', {
            left: [element('copyright', 'copyright', { text: footer.copyright || '© {brand} — All rights reserved.' })],
            right: links ? [element('quick-links', 'menu', { heading: '', links })] : [],
        }, { borderTop: true }),
    ]);
};

export function normalizeHeader(source) {
    const defaults = createPdfPilotHeaderLayout();
    const settings = { ...defaults.settings, ...source.settings, pdfPilotHeaderVersion: 3 };
    delete settings.announcementEnabled;
    const devices = {};
    for (const device of ['desktop', 'mobile']) {
        const rows = source.devices[device];
        const ids = defaults.devices[device].map((item) => item.id);
        devices[device] = defaults.devices[device].map((preset) => {
            const saved = rows.find((item) => item.id === preset.id);
            if (!saved) return preset;
            const current = { ...preset, ...saved, name: preset.name };
            if (preset.id === 'announcement' && source.settings?.announcementEnabled === false) {
                Object.assign(current, hidden);
            }
            return current;
        });
        devices[device].push(...rows.filter((item) => !ids.includes(item.id)));
    }
    return { ...source, settings, devices };
}

export function builderLayouts(kind, settings) {
    const saved = settings[kind + '_layouts'];
    const layouts = Array.isArray(saved) ? saved.filter((item) =>
        Array.isArray(item?.devices?.desktop) && Array.isArray(item?.devices?.mobile)) : [];
    const available = kind === 'header'
        ? layouts.filter((item) => item.settings?.pdfPilotHeaderVersion >= 2 ||
            !item.devices.desktop.some((row) => Object.values(row.columns || {}).flat().some((el) => el.type === 'cart')))
            .map(normalizeHeader)
        : layouts;
    if (!available.length) {
        return [kind === 'header' ? createPdfPilotHeaderLayout() : createPdfPilotFooterLayout(settings.footer_settings)];
    }
    const selected = available.find((item) => item.isDefault) || available[0];
    return available.map((item) => ({ ...item, isDefault: item === selected }));
}
