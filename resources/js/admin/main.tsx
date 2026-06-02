/**
 * Admin React entry point.
 *
 * Mounts the application into the root node rendered by the admin page.
 */
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { App } from './App';
import { ErrorBoundary } from './components/ErrorBoundary';

import './styles/main.css';

const container = document.getElementById('order-notify-for-woocommerce-root');

if (container) {
	const root = createRoot(container);

	if (window.OrderNotifyForWoocommerce) {
		root.render(
			<StrictMode>
				<ErrorBoundary>
					<App />
				</ErrorBoundary>
			</StrictMode>
		);
	} else {
		root.render(
			<div
				className="order-notify-for-woocommerce-error p-6 text-red-600"
				role="alert"
			>
				Order Notify for WooCommerce could not initialise: configuration
				data is missing. Please reload the page.
			</div>
		);
	}
}
