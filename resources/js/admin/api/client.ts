/**
 * Axios client configured for the WordPress REST API.
 *
 * The request interceptor attaches the REST nonce to every call so
 * cookie-authenticated requests pass WordPress's nonce check. `withCredentials`
 * keeps the auth cookie attached even when the REST root is on another origin.
 */
import axios from 'axios';

const boot = window.OrderNotifyForWoocommerce;

/*
 * Pin the REST base URL to the origin the admin page is served from.
 *
 * `rest_url()` derives its host from the site's "WordPress Address" (home_url),
 * which can differ from the admin origin (site_url) on multisite, headless or
 * local setups. Calling that other host fails with ERR_NAME_NOT_RESOLVED. The
 * admin page (and its auth cookie) already live on `window.location.origin`, so
 * we keep the REST path and query but force the current origin — same host,
 * same cookie, no cross-origin surprises.
 */
const sameOriginApiUrl = (raw: string | undefined): string => {
	if (!raw) {
		return '';
	}

	try {
		const url = new URL(raw, window.location.origin);
		url.protocol = window.location.protocol;
		url.host = window.location.host;

		return url.toString();
	} catch {
		return raw;
	}
};

export const apiClient = axios.create({
	baseURL: sameOriginApiUrl(boot?.apiUrl),
	withCredentials: true,
	headers: {
		'Content-Type': 'application/json',
	},
});

apiClient.interceptors.request.use((config) => {
	if (boot?.nonce) {
		config.headers.set('X-WP-Nonce', boot.nonce);
	}

	return config;
});
