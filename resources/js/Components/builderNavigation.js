const pages = new Map([
    ['home', '/'], ['tools', '/'], ['pricing', '/pricing'], ['faq', '/faq'], ['blog', '/blog'],
    ['contact', '/contact'], ['contact us', '/contact'], ['privacy', '/privacy'], ['privacy policy', '/privacy'],
    ['terms', '/terms'], ['terms of service', '/terms'], ['login', '/login'], ['log in', '/login'],
    ['sign up', '/register'], ['about', '/p/about'], ['about us', '/p/about'],
]);

export function safeHref(value) {
    const url = String(value || '').trim();
    return /^(?:\/(?![\/\\])|https?:\/\/|mailto:|tel:|#)/i.test(url) && !/[\x00-\x1f]/.test(url) ? url : '';
}

export function navigation(settings, user, isHeader) {
    const appearance = settings.appearance || {};
    const catalog = settings.navigationTools || [];
    const tools = catalog.filter((tool) => tool.enabled &&
        !(isHeader && tool.slug === 'scan-to-pdf' && appearance.show_scan_to_pdf === false));
    const asLink = (tool) => ({ label: tool.name, href: '/tools/' + tool.slug, tool });
    const group = (title, items) => ({ title, links: items.map(asLink) });
    const all = Object.entries(settings.toolCategories || {}).map(([key, title]) =>
        group(title, tools.filter((tool) => tool.category === key))).filter((item) => item.links.length);
    const conversions = tools.filter((tool) => tool.category === 'convert' || tool.slug === 'scan-to-pdf');
    const convert = [
        group('Convert to PDF', conversions.filter((tool) => !tool.slug.startsWith('pdf-to-'))),
        group('Convert from PDF', conversions.filter((tool) => tool.slug.startsWith('pdf-to-'))),
    ].filter((item) => item.links.length);

    function link(label, target) {
        const href = safeHref(target);
        if (!label || !href) return null;
        const path = href.split(/[?#]/)[0].replace(/\/$/, '');
        if (isHeader && path === '/pricing' && appearance.show_pricing === false) return null;
        if (path.startsWith('/tools/')) {
            const tool = tools.find((item) => '/tools/' + item.slug === path);
            return tool ? { label, href, tool } : null;
        }
        return { label, href };
    }

    function menu(value) {
        return String(value || '').split(',').map((item) => {
            const [label, href] = item.split('|').map((part) => part.trim());
            if (href !== undefined) return link(label, href);
            const key = label.toLowerCase();
            const groups = key === 'convert pdf' ? convert : key === 'all pdf tools' ? all : null;
            if (groups && isHeader) return groups.length ? { label, groups } : null;
            const match = tools.find((tool) => tool.slug === key.replaceAll(' ', '-') || tool.name.toLowerCase() === key);
            if (match) return asLink(match);
            return link(label, pages.get(key) || (groups ? '/' : ''));
        }).filter(Boolean);
    }

    function items(element) {
        const options = element.settings;
        if (element.type === 'account') {
            if (user) return [
                { label: 'Dashboard', href: '/dashboard' },
                ...(user.is_admin ? [{ label: 'Admin', href: '/admin' }] : []),
                { label: 'Profile', href: '/profile' },
                { label: 'Log out', href: '/logout', logout: true },
            ];
            return [
                link(options.label || 'Log in', options.href || '/login'),
                options.showRegistration !== false && { label: 'Sign up', href: '/register', primary: true },
            ].filter(Boolean);
        }
        if (element.type === 'button') {
            const item = link(options.label, options.href);
            return item ? [{ ...item, primary: options.variant !== 'outline' }] : [];
        }
        if (['menu', 'main-menu'].includes(element.type)) return menu(isHeader ? options.label : options.links);
        return [];
    }

    return { items, tools: tools.map(asLink) };
}
