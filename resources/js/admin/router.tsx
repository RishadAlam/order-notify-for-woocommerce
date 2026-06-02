/**
 * Admin sub-routing (hash-based, so it works inside one wp-admin page).
 */
import { createHashRouter } from 'react-router-dom';
import { Layout } from './components/Layout';
import { General } from './pages/General';
import { Logs } from './pages/Logs';
import { Templates } from './pages/Templates';

export const router = createHashRouter([
	{
		path: '/',
		element: <Layout />,
		children: [
			{ index: true, element: <General /> },
			{ path: 'templates', element: <Templates /> },
			{ path: 'logs', element: <Logs /> },
		],
	},
]);
