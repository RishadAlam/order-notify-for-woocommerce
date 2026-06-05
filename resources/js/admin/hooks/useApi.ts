/**
 * React Query hooks for the REST API.
 */
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
	clearLogs,
	fetchLogs,
	fetchOptions,
	fetchProductsByIds,
	fetchSettings,
	fetchTemplateLibrary,
	fetchTemplates,
	saveSettings,
	saveTemplateLibrary,
	saveTemplates,
	searchProducts,
	sendTest,
	testConnection,
	type ProductOption,
} from '../api/endpoints';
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

export const useTemplateLibrary = () =>
	useQuery<TemplateLibraryResponse>({
		queryKey: ['template-library'],
		queryFn: fetchTemplateLibrary,
	});

export const useSaveTemplateLibrary = () => {
	const queryClient = useQueryClient();

	return useMutation<TemplateLibraryResponse, Error, LibraryTemplate[]>({
		mutationFn: saveTemplateLibrary,
		onSuccess: (data) => {
			queryClient.setQueryData(['template-library'], data);
		},
	});
};

export const useOptions = () =>
	useQuery<OptionsResponse>({
		queryKey: ['options'],
		queryFn: fetchOptions,
		staleTime: 5 * 60_000,
	});

export const useProductSearch = (search: string) =>
	useQuery<ProductOption[]>({
		queryKey: ['products', search],
		queryFn: () => searchProducts(search),
		enabled: search.trim().length >= 2,
		staleTime: 60_000,
	});

export const useProductsByIds = (ids: number[]) =>
	useQuery<ProductOption[]>({
		queryKey: ['products', 'by-ids', [...ids].sort().join(',')],
		queryFn: () => fetchProductsByIds(ids),
		enabled: ids.length > 0,
		staleTime: 60_000,
	});
