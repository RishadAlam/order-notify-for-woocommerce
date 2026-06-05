/**
 * Typed REST endpoint callers (paths are relative to the order-notify-for-woocommerce/v1 namespace).
 */
import { apiClient } from './client';
import type {
	ApiResult,
	ClearResult,
	LibraryTemplate,
	LogsResponse,
	OptionsResponse,
	Settings,
	TemplateLibraryResponse,
	TemplatesResponse,
} from '../types/api';

export interface ProductOption {
	value: number;
	label: string;
}

export const fetchSettings = async (): Promise<Settings> => {
	const { data } = await apiClient.get<Settings>('settings');

	return data;
};

export const saveSettings = async (
	payload: Partial<Settings>
): Promise<Settings> => {
	const { data } = await apiClient.post<Settings>('settings', payload);

	return data;
};

export const fetchTemplates = async (): Promise<TemplatesResponse> => {
	const { data } = await apiClient.get<TemplatesResponse>('templates');

	return data;
};

export const saveTemplates = async (
	templates: Record<string, string>
): Promise<TemplatesResponse> => {
	const { data } = await apiClient.post<TemplatesResponse>('templates', {
		templates,
	});

	return data;
};

export const fetchLogs = async (): Promise<LogsResponse> => {
	const { data } = await apiClient.get<LogsResponse>('logs');

	return data;
};

export const clearLogs = async (): Promise<ClearResult> => {
	const { data } = await apiClient.delete<ClearResult>('logs');

	return data;
};

export const testConnection = async (): Promise<ApiResult> => {
	const { data } = await apiClient.post<ApiResult>('test-connection', {});

	return data;
};

export const sendTest = async (phone: string): Promise<ApiResult> => {
	const { data } = await apiClient.post<ApiResult>('send-test', { phone });

	return data;
};

export const fetchTemplateLibrary =
	async (): Promise<TemplateLibraryResponse> => {
		const { data } =
			await apiClient.get<TemplateLibraryResponse>('template-library');

		return data;
	};

export const saveTemplateLibrary = async (
	templates: LibraryTemplate[]
): Promise<TemplateLibraryResponse> => {
	const { data } = await apiClient.post<TemplateLibraryResponse>(
		'template-library',
		{ templates }
	);

	return data;
};

export const fetchOptions = async (): Promise<OptionsResponse> => {
	const { data } = await apiClient.get<OptionsResponse>('options');

	return data;
};

export const searchProducts = async (
	search: string
): Promise<ProductOption[]> => {
	const { data } = await apiClient.get<ProductOption[]>('products', {
		params: { search },
	});

	return data;
};

export const fetchProductsByIds = async (
	ids: number[]
): Promise<ProductOption[]> => {
	const { data } = await apiClient.get<ProductOption[]>('products', {
		params: { include: ids.join(',') },
	});

	return data;
};
