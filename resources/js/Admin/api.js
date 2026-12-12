export const getXsrfToken = () => {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
};

export const apiRequest = async (url, method, payload = null) => {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-XSRF-TOKEN': getXsrfToken(),
        },
        body: payload ? JSON.stringify(payload) : null,
    });

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
        throw new Error(firstError || data.message || `Request failed (${response.status})`);
    }
    return data;
};

export const jobStatusMap = (status) => {
    if (status === 'done') return 'success';
    if (status === 'failed') return 'error';
    if (status === 'processing') return 'info';
    return 'warning';
};
