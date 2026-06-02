/**
 * Message templates — editable for free triggers, locked preview for premium.
 */
import { useEffect, useState, type FormEvent } from 'react';
import { useSaveTemplates, useTemplates } from '../hooks/useApi';

export const Templates = () => {
	const { data, isLoading } = useTemplates();
	const save = useSaveTemplates();
	const [values, setValues] = useState<Record<string, string>>({});

	useEffect(() => {
		if (!data) {
			return;
		}

		const next: Record<string, string> = {};
		data.triggers.forEach((trigger) => {
			if (!trigger.premium) {
				next[trigger.key] = trigger.template;
			}
		});
		setValues(next);
	}, [data]);

	if (isLoading || !data) {
		return <p>Loading…</p>;
	}

	const onSubmit = (event: FormEvent<HTMLFormElement>) => {
		event.preventDefault();
		save.mutate(values);
	};

	const setValue = (key: string, value: string) => {
		setValues((previous) => ({ ...previous, [key]: value }));
	};

	return (
		<form onSubmit={onSubmit}>
			{save.isSuccess && (
				<div className="notice notice-success">
					<p>Templates saved.</p>
				</div>
			)}

			<div className="notice notice-info">
				<p>
					Available placeholders:{' '}
					{Object.keys(data.placeholders).map((token) => (
						<code key={token} style={{ marginRight: '6px' }}>
							{token}
						</code>
					))}
				</p>
			</div>

			{data.triggers.map((trigger) => (
				<div key={trigger.key} style={{ marginBottom: '1.25rem' }}>
					<label
						htmlFor={`wcwn-tpl-${trigger.key}`}
						style={{
							fontWeight: 600,
							display: 'block',
							marginBottom: '4px',
						}}
					>
						{trigger.label}
						{trigger.premium && (
							<span className="wcwn-premium-badge">
								Premium — coming soon
							</span>
						)}
					</label>
					<textarea
						id={`wcwn-tpl-${trigger.key}`}
						className="large-text code"
						rows={5}
						disabled={trigger.premium}
						value={
							trigger.premium
								? trigger.template
								: (values[trigger.key] ?? '')
						}
						onChange={(event) =>
							!trigger.premium &&
							setValue(trigger.key, event.target.value)
						}
					/>
				</div>
			))}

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
