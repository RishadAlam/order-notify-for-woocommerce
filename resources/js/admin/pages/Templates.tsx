/**
 * Message templates.
 *
 * Two parts:
 *  1. Default message — the fallback body per free trigger (always used when no
 *     rule matches), edited with the WhatsApp formatting editor.
 *  2. Targeted templates — a prioritised library of templates, each with
 *     conditions (product, category, customer, country). For an order the first
 *     matching rule (top-down) wins; otherwise the default is used.
 */
import { useEffect, useRef, useState, type FormEvent } from 'react';
import { MultiSelect, ProductMultiSelect } from '../components/MultiSelect';
import { WhatsAppEditor } from '../components/WhatsAppEditor';
import {
	useOptions,
	useSaveTemplateLibrary,
	useSaveTemplates,
	useTemplateLibrary,
	useTemplates,
} from '../hooks/useApi';
import type {
	CustomerType,
	LibraryTemplate,
	OptionsResponse,
	TemplateConditions,
} from '../types/api';

const uid = (): string =>
	typeof crypto !== 'undefined' && 'randomUUID' in crypto
		? crypto.randomUUID()
		: `tmp-${Math.random().toString(36).slice(2)}`;

const emptyConditions = (): TemplateConditions => ({
	products: [],
	categories: [],
	roles: [],
	customerType: 'any',
	countries: [],
});

const summarise = (
	conditions: TemplateConditions,
	options?: OptionsResponse
): string => {
	const parts: string[] = [];
	if (conditions.products.length) {
		parts.push(`${conditions.products.length} product(s)`);
	}
	if (conditions.categories.length) {
		parts.push(`${conditions.categories.length} category(ies)`);
	}
	if (conditions.roles.length) {
		const labels = conditions.roles.map(
			(r) => options?.roles.find((o) => o.value === r)?.label ?? r
		);
		parts.push(labels.join(', '));
	}
	if (conditions.customerType !== 'any') {
		parts.push(
			conditions.customerType === 'new' ? 'first-time' : 'returning'
		);
	}
	if (conditions.countries.length) {
		parts.push(conditions.countries.join(', '));
	}
	return parts.length ? parts.join(' · ') : 'All orders (catch-all)';
};

/* ------------------------------------------------------------------ */
/* Default messages                                                    */
/* ------------------------------------------------------------------ */

const DefaultMessages = () => {
	const { data, isLoading } = useTemplates();
	const save = useSaveTemplates();
	const [values, setValues] = useState<Record<string, string>>({});
	const initialised = useRef(false);

	useEffect(() => {
		// Initialise the editable fields once; later cache updates (e.g. our own
		// save response) must not clobber in-progress edits.
		if (!data || initialised.current) {
			return;
		}
		initialised.current = true;
		const next: Record<string, string> = {};
		data.triggers.forEach((t) => {
			if (!t.premium) {
				next[t.key] = t.template;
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

	return (
		<form onSubmit={onSubmit}>
			<h2 className="wcwn-section">Default messages</h2>
			<p className="description">
				The fallback message for each trigger. Used whenever no targeted
				rule below matches the order.
			</p>

			{save.isSuccess && (
				<div className="notice notice-success">
					<p>Default messages saved.</p>
				</div>
			)}

			{data.triggers
				.filter((t) => !t.premium)
				.map((trigger) => (
					<div key={trigger.key} className="wcwn-field-block">
						<span className="wcwn-field-label">
							{trigger.label}
						</span>
						<WhatsAppEditor
							value={values[trigger.key] ?? ''}
							onChange={(value) =>
								setValues((prev) => ({
									...prev,
									[trigger.key]: value,
								}))
							}
							placeholders={data.placeholders}
						/>
					</div>
				))}

			<details className="wcwn-premium-preview">
				<summary>Premium triggers (preview)</summary>
				{data.triggers
					.filter((t) => t.premium)
					.map((trigger) => (
						<div key={trigger.key} className="wcwn-field-block">
							<span className="wcwn-field-label">
								{trigger.label}
								<span className="wcwn-premium-badge">
									Premium — coming soon
								</span>
							</span>
							<textarea
								className="large-text code"
								rows={3}
								disabled
								value={trigger.template}
								readOnly
							/>
						</div>
					))}
			</details>

			<p className="submit">
				<button
					type="submit"
					className="button button-primary"
					disabled={save.isPending}
				>
					{save.isPending ? 'Saving…' : 'Save default messages'}
				</button>
			</p>
		</form>
	);
};

/* ------------------------------------------------------------------ */
/* Template editor form                                                */
/* ------------------------------------------------------------------ */

interface TemplateFormProps {
	template: LibraryTemplate;
	triggers: { key: string; label: string }[];
	placeholders: Record<string, string>;
	options: OptionsResponse | undefined;
	onSave: (template: LibraryTemplate) => void;
	onCancel: () => void;
}

const TemplateForm = ({
	template,
	triggers,
	placeholders,
	options,
	onSave,
	onCancel,
}: TemplateFormProps) => {
	const [draft, setDraft] = useState<LibraryTemplate>(template);

	const setConditions = (patch: Partial<TemplateConditions>) =>
		setDraft((d) => ({ ...d, conditions: { ...d.conditions, ...patch } }));

	const submit = (event: FormEvent<HTMLFormElement>) => {
		event.preventDefault();
		onSave(draft);
	};

	return (
		<form className="wcwn-rule-form" onSubmit={submit}>
			<div className="wcwn-rule-grid">
				<label className="wcwn-field-label" htmlFor="rule-name">
					Template name
				</label>
				<input
					id="rule-name"
					type="text"
					className="regular-text"
					required
					value={draft.name}
					placeholder="e.g. VIP customers"
					onChange={(event) =>
						setDraft((d) => ({ ...d, name: event.target.value }))
					}
				/>

				<label className="wcwn-field-label" htmlFor="rule-trigger">
					Trigger
				</label>
				<select
					id="rule-trigger"
					value={draft.trigger || triggers[0]?.key}
					onChange={(event) =>
						setDraft((d) => ({ ...d, trigger: event.target.value }))
					}
				>
					{triggers.map((t) => (
						<option key={t.key} value={t.key}>
							{t.label}
						</option>
					))}
				</select>
			</div>

			<span className="wcwn-field-label">Message</span>
			<WhatsAppEditor
				value={draft.body}
				onChange={(value) => setDraft((d) => ({ ...d, body: value }))}
				placeholders={placeholders}
			/>

			<h4 className="wcwn-cond-title">Apply this template when…</h4>
			<div className="wcwn-cond-grid">
				<span>Products</span>
				<ProductMultiSelect
					label="products"
					value={draft.conditions.products}
					onChange={(products) => setConditions({ products })}
				/>

				<span>Categories</span>
				<MultiSelect
					label="Categories"
					options={options?.categories ?? []}
					value={draft.conditions.categories.map(String)}
					onChange={(categories) =>
						setConditions({ categories: categories.map(Number) })
					}
					placeholder="Any category"
				/>

				<span>Customer role</span>
				<MultiSelect
					label="Customer role"
					options={options?.roles ?? []}
					value={draft.conditions.roles}
					onChange={(roles) => setConditions({ roles })}
					placeholder="Any role"
				/>

				<span>Customer type</span>
				<select
					aria-label="Customer type"
					value={draft.conditions.customerType}
					onChange={(event) =>
						setConditions({
							customerType: event.target.value as CustomerType,
						})
					}
				>
					{(
						options?.customerTypes ?? [
							{ value: 'any', label: 'Any customer' },
						]
					).map((o) => (
						<option key={o.value} value={o.value}>
							{o.label}
						</option>
					))}
				</select>

				<span>Country</span>
				<MultiSelect
					label="Country"
					options={options?.countries ?? []}
					value={draft.conditions.countries}
					onChange={(countries) => setConditions({ countries })}
					placeholder="Any country"
				/>
			</div>

			<p className="wcwn-cond-hint description">
				Leave a condition empty to ignore it. All set conditions must
				match (a template with no conditions matches every order).
			</p>

			<div className="wcwn-rule-actions">
				<button type="submit" className="button button-primary">
					Save template
				</button>
				<button type="button" className="button" onClick={onCancel}>
					Cancel
				</button>
			</div>
		</form>
	);
};

/* ------------------------------------------------------------------ */
/* Targeted templates (library)                                        */
/* ------------------------------------------------------------------ */

const TargetedTemplates = () => {
	const { data, isLoading } = useTemplateLibrary();
	const { data: options } = useOptions();
	const save = useSaveTemplateLibrary();

	const [library, setLibrary] = useState<LibraryTemplate[]>([]);
	const [editingId, setEditingId] = useState<string | null>(null);
	const initialised = useRef(false);

	useEffect(() => {
		// Seed local state from the server once. Subsequent changes are made
		// locally and persisted optimistically, so re-syncing on every cache
		// update would clobber freshly-committed edits.
		if (data && !initialised.current) {
			initialised.current = true;
			setLibrary(data.templates);
		}
	}, [data]);

	if (isLoading || !data) {
		return <p>Loading…</p>;
	}

	const commit = (next: LibraryTemplate[]) => {
		setLibrary(next);
		save.mutate(next);
	};

	const startAdd = (trigger: string) => {
		setEditingId('__new__');
		setLibrary((lib) => [
			...lib,
			{
				id: '__new__',
				name: '',
				trigger,
				body: '',
				enabled: true,
				conditions: emptyConditions(),
			},
		]);
	};

	const saveForm = (template: LibraryTemplate) => {
		const next = library.map((t) =>
			t.id === editingId
				? {
						...template,
						id: editingId === '__new__' ? uid() : template.id,
					}
				: t
		);
		setEditingId(null);
		commit(next);
	};

	const cancelForm = () => {
		setEditingId(null);
		setLibrary(data.templates);
	};

	const remove = (id: string) => commit(library.filter((t) => t.id !== id));

	const toggle = (id: string) =>
		commit(
			library.map((t) =>
				t.id === id ? { ...t, enabled: !t.enabled } : t
			)
		);

	const move = (id: string, dir: -1 | 1) => {
		const item = library.find((t) => t.id === id);
		if (!item) {
			return;
		}
		const sameTrigger = library.filter((t) => t.trigger === item.trigger);
		const pos = sameTrigger.findIndex((t) => t.id === id);
		const swapWith = sameTrigger[pos + dir];
		if (!swapWith) {
			return;
		}
		const a = library.indexOf(item);
		const b = library.indexOf(swapWith);
		const next = [...library];
		next[a] = swapWith;
		next[b] = item;
		commit(next);
	};

	return (
		<div className="wcwn-library">
			<h2 className="wcwn-section">Targeted templates</h2>
			<p className="description">
				Send different messages to different customers and products. For
				each order the first matching rule (top to bottom) is used; if
				none match, the default message above is sent.
			</p>

			{save.isError && (
				<div className="notice notice-error">
					<p>Could not save. Please try again.</p>
				</div>
			)}

			{data.triggers.map((trigger) => {
				const rules = library.filter((t) => t.trigger === trigger.key);
				return (
					<div key={trigger.key} className="wcwn-trigger-group">
						<h3>{trigger.label}</h3>

						{rules.length === 0 && editingId === null && (
							<p className="wcwn-empty-rules description">
								No targeted templates yet — the default message
								is used for every {trigger.label.toLowerCase()}.
							</p>
						)}

						<ol className="wcwn-rule-list">
							{rules.map((rule, index) => (
								<li key={rule.id} className="wcwn-rule">
									{editingId === rule.id ? (
										<TemplateForm
											template={rule}
											triggers={data.triggers}
											placeholders={data.placeholders}
											options={options}
											onSave={saveForm}
											onCancel={cancelForm}
										/>
									) : (
										<div className="wcwn-rule-row">
											<span className="wcwn-rule-priority">
												{index + 1}
											</span>
											<div className="wcwn-rule-main">
												<strong>
													{rule.name || '(untitled)'}
												</strong>
												<span className="wcwn-rule-cond">
													{summarise(
														rule.conditions,
														options
													)}
												</span>
											</div>
											<div className="wcwn-rule-controls">
												<button
													type="button"
													className="button-link"
													aria-label="Move up"
													disabled={index === 0}
													onClick={() =>
														move(rule.id, -1)
													}
												>
													▲
												</button>
												<button
													type="button"
													className="button-link"
													aria-label="Move down"
													disabled={
														index ===
														rules.length - 1
													}
													onClick={() =>
														move(rule.id, 1)
													}
												>
													▼
												</button>
												<label
													className="wcwn-rule-toggle"
													htmlFor={`on-${rule.id}`}
												>
													<input
														id={`on-${rule.id}`}
														type="checkbox"
														checked={rule.enabled}
														onChange={() =>
															toggle(rule.id)
														}
													/>{' '}
													On
												</label>
												<button
													type="button"
													className="button-link"
													onClick={() =>
														setEditingId(rule.id)
													}
												>
													Edit
												</button>
												<button
													type="button"
													className="button-link wcwn-rule-delete"
													onClick={() =>
														remove(rule.id)
													}
												>
													Delete
												</button>
											</div>
										</div>
									)}
								</li>
							))}
						</ol>

						{editingId === null && (
							<button
								type="button"
								className="button"
								onClick={() => startAdd(trigger.key)}
							>
								+ Add template
							</button>
						)}
					</div>
				);
			})}

			{save.isPending && (
				<p className="description wcwn-saving">Saving…</p>
			)}
		</div>
	);
};

/* ------------------------------------------------------------------ */

export const Templates = () => (
	<>
		<div className="notice notice-info">
			<p>
				WhatsApp supports <code>*bold*</code>, <code>_italic_</code>,{' '}
				<code>~strike~</code> and <code>```monospace```</code>. Use the
				toolbar — formatting is applied when the message is sent.
			</p>
		</div>
		<DefaultMessages />
		<hr className="wcwn-divider" />
		<TargetedTemplates />
	</>
);
