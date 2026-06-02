/**
 * Ambient typings for the data WordPress injects into the page via
 * `wp_add_inline_script` as `window.OrderNotifyForWoocommerce`.
 */
export {};

declare global {
	interface OrderNotifyForWoocommerceBootData {
		apiUrl: string;
		nonce: string;
		currentUser: {
			id: number;
			caps: string[];
		};
	}

	interface Window {
		// Injected by wp_add_inline_script; absent if the boot script failed to run.
		OrderNotifyForWoocommerce?: OrderNotifyForWoocommerceBootData;
	}
}
