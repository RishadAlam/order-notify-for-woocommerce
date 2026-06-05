/**
 * General settings — Meta API credentials, enable toggle, admin alerts.
 */
import { useEffect, useRef, useState, type FormEvent } from 'react';
import {
	useSaveSettings,
	useSendTest,
	useSettings,
	useTestConnection,
} from '../hooks/useApi';

export const General = () => {
	const { data, isLoading } = useSettings();
	const save = useSaveSettings();
	const test = useTestConnection();
	const send = useSendTest();

	const [enabled, setEnabled] = useState(false);
	const [phoneNumberId, setPhoneNumberId] = useState('');
	const [accessToken, setAccessToken] = useState('');
	const [adminPhone, setAdminPhone] = useState('');
	const [notifyAdmin, setNotifyAdmin] = useState(false);
	const [showToken, setShowToken] = useState(false);
	const initialised = useRef(false);

	useEffect(() => {
		// Seed the form once; a later cache refresh must not overwrite edits
		// the user is in the middle of making.
		if (!data || initialised.current) {
			return;
		}
		initialised.current = true;

		setEnabled(data.enabled);
		setPhoneNumberId(data.phoneNumberId);
		// The token is never returned by the API; leave the field empty and
		// only send a value when the user types a new one.
		setAccessToken('');
		setAdminPhone(data.adminPhone);
		setNotifyAdmin(data.notifyAdmin);
	}, [data]);

	if (isLoading) {
		return <p>Loading…</p>;
	}

	const onSubmit = (event: FormEvent<HTMLFormElement>) => {
		event.preventDefault();
		save.mutate({
			enabled,
			phoneNumberId,
			adminPhone,
			notifyAdmin,
			// Only send the token when the user entered one; an empty field
			// leaves the stored token untouched.
			...(accessToken !== '' ? { accessToken } : {}),
		});
	};

	return (
		<form onSubmit={onSubmit}>
			{save.isSuccess && (
				<div className="notice notice-success">
					<p>Settings saved.</p>
				</div>
			)}

			<h2 className="wcwn-section">API configuration</h2>
			<table className="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label htmlFor="wcwn-enabled">
								Enable notifications
							</label>
						</th>
						<td>
							<input
								id="wcwn-enabled"
								type="checkbox"
								checked={enabled}
								onChange={(event) =>
									setEnabled(event.target.checked)
								}
							/>{' '}
							<span>
								Send WhatsApp notifications to customers
							</span>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label htmlFor="wcwn-phone-id">
								Phone Number ID
							</label>
						</th>
						<td>
							<input
								id="wcwn-phone-id"
								type="text"
								className="regular-text"
								value={phoneNumberId}
								onChange={(event) =>
									setPhoneNumberId(event.target.value)
								}
							/>
							<button
								type="button"
								className="button"
								style={{ marginLeft: '8px' }}
								disabled={test.isPending}
								onClick={() => test.mutate()}
							>
								{test.isPending
									? 'Testing…'
									: 'Test connection'}
							</button>
							{test.data && (
								<span
									className={
										test.data.success
											? 'wcwn-status sent'
											: 'wcwn-status failed'
									}
									style={{ marginLeft: '8px' }}
								>
									{test.data.success
										? 'Connected'
										: `Failed: ${test.data.error ?? 'error'}`}
								</span>
							)}
							<p className="description">
								From Meta Developer Console → WhatsApp → API
								Setup.
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label htmlFor="wcwn-token">Access Token</label>
						</th>
						<td>
							<input
								id="wcwn-token"
								type={showToken ? 'text' : 'password'}
								className="regular-text"
								value={accessToken}
								placeholder={
									data?.hasAccessToken
										? `Saved (${data.accessTokenHint}) — leave blank to keep`
										: ''
								}
								autoComplete="off"
								onChange={(event) =>
									setAccessToken(event.target.value)
								}
							/>
							<button
								type="button"
								className="button"
								style={{ marginLeft: '8px' }}
								onClick={() => setShowToken((value) => !value)}
							>
								{showToken ? 'Hide' : 'Show'}
							</button>
							{data?.hasAccessToken && (
								<button
									type="button"
									className="button"
									style={{ marginLeft: '8px' }}
									disabled={save.isPending}
									onClick={() => {
										// Explicit removal of the stored token;
										// a blank field only ever means "keep".
										setAccessToken('');
										save.mutate({
											clearAccessToken: true,
										});
									}}
								>
									Remove token
								</button>
							)}
						</td>
					</tr>
				</tbody>
			</table>

			<h2 className="wcwn-section">Admin notifications</h2>
			<table className="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label htmlFor="wcwn-admin-phone">
								Admin phone number
							</label>
						</th>
						<td>
							<input
								id="wcwn-admin-phone"
								type="text"
								className="regular-text"
								value={adminPhone}
								onChange={(event) =>
									setAdminPhone(event.target.value)
								}
							/>
							<button
								type="button"
								className="button"
								style={{ marginLeft: '8px' }}
								disabled={send.isPending || adminPhone === ''}
								onClick={() => send.mutate(adminPhone)}
							>
								{send.isPending
									? 'Sending…'
									: 'Send test message'}
							</button>
							{send.data && (
								<span
									className={
										send.data.success
											? 'wcwn-status sent'
											: 'wcwn-status failed'
									}
									style={{ marginLeft: '8px' }}
								>
									{send.data.success
										? 'Sent'
										: `Failed: ${send.data.error ?? 'error'}`}
								</span>
							)}
							<p className="description">
								International format, digits only (e.g.
								8801XXXXXXXXX).
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label htmlFor="wcwn-notify-admin">
								Notify admin
							</label>
						</th>
						<td>
							<input
								id="wcwn-notify-admin"
								type="checkbox"
								checked={notifyAdmin}
								onChange={(event) =>
									setNotifyAdmin(event.target.checked)
								}
							/>{' '}
							<span>
								Send me a WhatsApp message on every new order
							</span>
						</td>
					</tr>
				</tbody>
			</table>

			<p className="submit">
				<button
					type="submit"
					className="button button-primary"
					disabled={save.isPending}
				>
					{save.isPending ? 'Saving…' : 'Save changes'}
				</button>
			</p>
		</form>
	);
};
