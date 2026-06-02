/**
 * React Query hooks for the REST API.
 */
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
	clearLogs,
	fetchLogs,
	fetchSettings,
	fetchTemplates,
	saveSettings,
	saveTemplates,
	sendTest,
	testConnection,
} from '../api/endpoints';
import type {
	ApiResult,
	ClearResult,
	LogsResponse,
	Settings,
	TemplatesResponse,
} from '../types/api';

export const useSettings = () =>
	useQuery<Settings>({ queryKey: ['settings'], queryFn: fetchSettings });

export const useSaveSettings = () => {
	const queryClient = useQueryClient();

	return useMutation<Settings, Error, Partial<Settings>>({
		mutationFn: saveSettings,
		onSuccess: (data) => {
			queryClient.setQueryData(['settings'], data);
		},
	});
};

export const useTemplates = () =>
	useQuery<TemplatesResponse>({
		queryKey: ['templates'],
		queryFn: fetchTemplates,
	});

export const useSaveTemplates = () => {
	const queryClient = useQueryClient();

	return useMutation<TemplatesResponse, Error, Record<string, string>>({
		mutationFn: saveTemplates,
		onSuccess: (data) => {
			queryClient.setQueryData(['templates'], data);
		},
	});
};

export const useLogs = () =>
	useQuery<LogsResponse>({ queryKey: ['logs'], queryFn: fetchLogs });

export const useClearLogs = () => {
	const queryClient = useQueryClient();

	return useMutation<ClearResult, Error, void>({
		mutationFn: clearLogs,
		onSuccess: () => {
			void queryClient.invalidateQueries({ queryKey: ['logs'] });
		},
	});
};

export const useTestConnection = () =>
	useMutation<ApiResult, Error, void>({ mutationFn: testConnection });

export const useSendTest = () =>
	useMutation<ApiResult, Error, string>({ mutationFn: sendTest });
