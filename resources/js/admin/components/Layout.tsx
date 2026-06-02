/**
 * Admin shell — page title and WordPress-native tab navigation.
 */
import { NavLink, Outlet } from 'react-router-dom';

const tabs = [
	{ to: '/', label: 'General', end: true },
	{ to: '/templates', label: 'Message Templates', end: false },
	{ to: '/logs', label: 'Logs', end: false },
];

export const Layout = () => (
	<>
		<h1>Order Notify for WooCommerce</h1>

		<nav
			className="nav-tab-wrapper wp-clearfix"
			aria-label="Plugin settings"
		>
			{tabs.map((tab) => (
				<NavLink
					key={tab.to}
					to={tab.to}
					end={tab.end}
					className={({ isActive }) =>
						isActive ? 'nav-tab nav-tab-active' : 'nav-tab'
					}
				>
					{tab.label}
				</NavLink>
			))}
		</nav>

		<div className="wcwn-tab-content" style={{ marginTop: '1rem' }}>
			<Outlet />
		</div>
	</>
);
