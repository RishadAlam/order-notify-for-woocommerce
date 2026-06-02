/**
 * Typed REST endpoint callers (paths are relative to the order-notify-for-woocommerce/v1 namespace).
 */
import { apiClient } from './client';
import type {
	ApiResult,
	ClearResult,
	LogsResponse,
	Settings,
	TemplatesResponse,
} from '../types/api';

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
