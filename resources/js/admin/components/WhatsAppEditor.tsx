/**
 * WhatsApp message editor.
 *
 * A plain-text editor with a formatting toolbar that emits WhatsApp's own
 * markers (*bold*, _italic_, ~strike~, ```mono```), a placeholder inserter, and
 * a live phone-style preview. WhatsApp messages are plain text, so this never
 * produces HTML — the preview only renders the markers for convenience.
 */
import { useRef } from 'react';

interface WhatsAppEditorProps {
	id?: string;
	value: string;
	onChange: (value: string) => void;
	placeholders: Record<string, string>;
	rows?: number;
}

const SAMPLE: Record<string, string> = {
	'{order_id}': '1042',
	'{customer_name}': 'John Smith',
	'{order_total}': '$59.00',
	'{order_items}': 'T-Shirt x2, Mug x1',
	'{order_url}': 'https://shop.example/order/1042',
	'{site_name}': 'Acme Store',
};

const escapeHtml = (text: string): string =>
	text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

/* Render WhatsApp markers in already-escaped text to preview HTML. */
const renderPreview = (raw: string): string => {
	let html = escapeHtml(raw);

	Object.entries(SAMPLE).forEach(([token, sample]) => {
		html = html.split(escapeHtml(token)).join(`<mark>${sample}</mark>`);
	});

	html = html
		.replace(/```([\s\S]+?)```/g, '<code>$1</code>')
		.replace(/\*(.+?)\*/g, '<strong>$1</strong>')
		.replace(/_(.+?)_/g, '<em>$1</em>')
		.replace(/~(.+?)~/g, '<del>$1</del>')
		.replace(/\n/g, '<br />');

	return html;
};

export const WhatsAppEditor = ({
	id,
	value,
	onChange,
	placeholders,
	rows = 6,
}: WhatsAppEditorProps) => {
	const ref = useRef<HTMLTextAreaElement>(null);

	const surround = (marker: string, end = marker) => {
		const el = ref.current;
		if (!el) {
			return;
		}

		const start = el.selectionStart;
		const finish = el.selectionEnd;
		const selected = value.slice(start, finish) || 'text';
		const next =
			value.slice(0, start) +
			marker +
			selected +
			end +
			value.slice(finish);

		onChange(next);

		requestAnimationFrame(() => {
			el.focus();
			el.selectionStart = start + marker.length;
			el.selectionEnd = start + marker.length + selected.length;
		});
	};

	const insert = (token: string) => {
		const el = ref.current;
		const at = el ? el.selectionStart : value.length;
		const next = value.slice(0, at) + token + value.slice(at);

		onChange(next);

		requestAnimationFrame(() => {
			if (el) {
				el.focus();
				el.selectionStart = at + token.length;
				el.selectionEnd = at + token.length;
			}
		});
	};

	return (
		<div className="wa-editor">
			<div className="wa-toolbar" role="toolbar" aria-label="Formatting">
				<button
					type="button"
					className="wa-tool"
					title="Bold"
					aria-label="Bold"
					onClick={() => surround('*')}
				>
					<strong>B</strong>
				</button>
				<button
					type="button"
					className="wa-tool"
					title="Italic"
					aria-label="Italic"
					onClick={() => surround('_')}
				>
					<em>I</em>
				</button>
				<button
					type="button"
					className="wa-tool"
					title="Strikethrough"
					aria-label="Strikethrough"
					onClick={() => surround('~')}
				>
					<span style={{ textDecoration: 'line-through' }}>S</span>
				</button>
				<button
					type="button"
					className="wa-tool"
					title="Monospace"
					aria-label="Monospace"
					onClick={() => surround('```')}
				>
					<code>{'</>'}</code>
				</button>
				<span className="wa-sep" aria-hidden="true" />
				<select
					className="wa-insert"
					aria-label="Insert placeholder"
					value=""
					onChange={(event) => {
						if (event.target.value) {
							insert(event.target.value);
							event.target.value = '';
						}
					}}
				>
					<option value="">Insert placeholder…</option>
					{Object.entries(placeholders).map(([token, label]) => (
						<option key={token} value={token}>
							{token} — {label}
						</option>
					))}
				</select>
			</div>

			<textarea
				id={id}
				ref={ref}
				className="wa-textarea large-text code"
				rows={rows}
				value={value}
				onChange={(event) => onChange(event.target.value)}
			/>

			<div className="wa-preview" aria-live="polite">
				<span className="wa-preview-label">Preview</span>
				<div className="wa-bubble">
					{value.trim() === '' ? (
						<span className="wa-bubble-empty">
							Your message preview appears here…
						</span>
					) : (
						// Rendered after HTML-escaping the raw input, so the
						// markers cannot inject markup.
						// eslint-disable-next-line react/no-danger
						<div
							dangerouslySetInnerHTML={{
								__html: renderPreview(value),
							}}
						/>
					)}
				</div>
			</div>
		</div>
	);
};
