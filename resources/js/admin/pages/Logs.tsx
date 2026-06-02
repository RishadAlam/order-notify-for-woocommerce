/**
 * Delivery log — recent WhatsApp send attempts with a clear-all action.
 */
import { useClearLogs, useLogs } from '../hooks/useApi';

const preview = (message: string): string =>
	message.length > 60 ? `${message.slice(0, 60)}…` : message;

export const Logs = () => {
	const { data, isLoading } = useLogs();
	const clear = useClearLogs();

	if (isLoading || !data) {
		return <p>Loading…</p>;
	}

	if (data.logs.length === 0) {
		return (
			<div className="wcwn-empty">
				<p>No messages have been sent yet.</p>
				<p className="description">
					Add your Meta API credentials in the General tab to get
					started.
				</p>
			</div>
		);
	}

	const onClear = () => {
		// eslint-disable-next-line no-alert -- a native confirm is the documented pattern for destructive admin actions.
		if (window.confirm('Delete all log entries? This cannot be undone.')) {
			clear.mutate();
		}
	};

	return (
		<>
			<p>
				<button
					type="button"
					className="button wcwn-btn-danger"
					disabled={clear.isPending}
					onClick={onClear}
				>
					{clear.isPending ? 'Clearing…' : 'Clear all logs'}
				</button>{' '}
				<span className="description">
					Showing the latest {data.count} of up to {data.limit}{' '}
					entries.
				</span>
			</p>

			<table className="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th scope="col">Order</th>
						<th scope="col">Phone</th>
						<th scope="col">Trigger</th>
						<th scope="col">Status</th>
						<th scope="col">Message</th>
						<th scope="col">Date</th>
					</tr>
				</thead>
				<tbody>
					{data.logs.map((log) => (
						<tr key={log.id}>
							<td>#{log.orderId}</td>
							<td>{log.phone}</td>
							<td>{log.trigger}</td>
							<td>
								<mark className={`wcwn-status ${log.status}`}>
									{log.status}
								</mark>
							</td>
							<td>{preview(log.message)}</td>
							<td>{log.createdAt}</td>
						</tr>
					))}
				</tbody>
			</table>
		</>
	);
};
