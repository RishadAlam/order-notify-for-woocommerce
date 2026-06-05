/**
 * Dependency-free multi-select controls used by the template targeting UI.
 *
 * `MultiSelect` works on string-valued option lists (roles, categories,
 * countries). `ProductMultiSelect` searches products on the server and stores
 * numeric product IDs.
 */
import { useEffect, useId, useRef, useState } from 'react';
import { useProductSearch, useProductsByIds } from '../hooks/useApi';
import type { OptionItem } from '../types/api';

const useOutsideClick = (onClose: () => void) => {
	const ref = useRef<HTMLDivElement>(null);

	useEffect(() => {
		const handler = (event: MouseEvent) => {
			if (ref.current && !ref.current.contains(event.target as Node)) {
				onClose();
			}
		};
		document.addEventListener('mousedown', handler);
		return () => document.removeEventListener('mousedown', handler);
	}, [onClose]);

	return ref;
};

interface MultiSelectProps {
	options: OptionItem[];
	value: string[];
	onChange: (value: string[]) => void;
	placeholder?: string;
	label?: string;
}

export const MultiSelect = ({
	options,
	value,
	onChange,
	placeholder = 'Any',
	label,
}: MultiSelectProps) => {
	const [open, setOpen] = useState(false);
	const [filter, setFilter] = useState('');
	const fieldId = useId();
	const ref = useOutsideClick(() => setOpen(false));

	const toggle = (val: string) => {
		onChange(
			value.includes(val)
				? value.filter((v) => v !== val)
				: [...value, val]
		);
	};

	const selectedLabels = options
		.filter((o) => value.includes(o.value))
		.map((o) => o.label);

	const visible = options.filter((o) =>
		o.label.toLowerCase().includes(filter.toLowerCase())
	);

	return (
		<div className="ms" ref={ref}>
			<button
				type="button"
				className="ms-field"
				onClick={() => setOpen((o) => !o)}
				aria-expanded={open}
				aria-label={label}
			>
				{selectedLabels.length === 0 ? (
					<span className="ms-placeholder">{placeholder}</span>
				) : (
					<span className="ms-chips">
						{selectedLabels.map((selected) => (
							<span className="ms-chip" key={selected}>
								{selected}
							</span>
						))}
					</span>
				)}
				<span className="ms-caret" aria-hidden="true">
					▾
				</span>
			</button>

			{open && (
				<div className="ms-panel">
					<input
						type="search"
						className="ms-search"
						placeholder="Filter…"
						aria-label={
							label ? `Filter ${label}` : 'Filter options'
						}
						value={filter}
						onChange={(event) => setFilter(event.target.value)}
					/>
					<div className="ms-list">
						{visible.length === 0 && (
							<p className="ms-empty">No matches.</p>
						)}
						{visible.map((option) => (
							<label
								className="ms-option"
								key={option.value}
								htmlFor={`${fieldId}-${option.value}`}
							>
								<input
									id={`${fieldId}-${option.value}`}
									type="checkbox"
									checked={value.includes(option.value)}
									onChange={() => toggle(option.value)}
								/>
								<span>{option.label}</span>
							</label>
						))}
					</div>
				</div>
			)}
		</div>
	);
};

interface ProductMultiSelectProps {
	value: number[];
	onChange: (value: number[]) => void;
	label?: string;
}

export const ProductMultiSelect = ({
	value,
	onChange,
	label = 'products',
}: ProductMultiSelectProps) => {
	const [search, setSearch] = useState('');
	const [labels, setLabels] = useState<Record<number, string>>({});
	const { data, isFetching } = useProductSearch(search);

	const missing = value.filter((id) => !(id in labels));
	const { data: hydrated } = useProductsByIds(missing);

	useEffect(() => {
		if (!hydrated || hydrated.length === 0) {
			return;
		}

		setLabels((prev) => {
			const merged = { ...prev };
			hydrated.forEach((product) => {
				merged[product.value] = product.label;
			});
			return merged;
		});
	}, [hydrated]);

	const add = (id: number, name: string) => {
		setLabels((prev) => ({ ...prev, [id]: name }));
		if (!value.includes(id)) {
			onChange([...value, id]);
		}
		setSearch('');
	};

	const remove = (id: number) => onChange(value.filter((v) => v !== id));

	return (
		<div className="ms ms-product">
			{value.length > 0 && (
				<div className="ms-chips ms-chips-block">
					{value.map((id) => (
						<span className="ms-chip" key={id}>
							{labels[id] ?? `Product #${id}`}
							<button
								type="button"
								className="ms-chip-x"
								aria-label="Remove"
								onClick={() => remove(id)}
							>
								×
							</button>
						</span>
					))}
				</div>
			)}
			<input
				type="search"
				className="ms-search"
				placeholder="Search products by name…"
				aria-label={`Search ${label}`}
				value={search}
				onChange={(event) => setSearch(event.target.value)}
			/>
			{search.trim().length >= 2 && (
				<div className="ms-results">
					{isFetching && <p className="ms-empty">Searching…</p>}
					{!isFetching && (data ?? []).length === 0 && (
						<p className="ms-empty">No products found.</p>
					)}
					{(data ?? []).map((product) => (
						<button
							type="button"
							className="ms-result"
							key={product.value}
							onClick={() => add(product.value, product.label)}
							disabled={value.includes(product.value)}
						>
							{product.label}
						</button>
					))}
				</div>
			)}
		</div>
	);
};
