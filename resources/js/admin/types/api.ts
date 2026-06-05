/**
 * Shared API response types.
 */

export interface Settings {
	enabled: boolean;
	phoneNumberId: string;
	adminPhone: string;
	notifyAdmin: boolean;
	hasCredentials: boolean;
	/** Whether an access token is stored. The token itself is never returned. */
	hasAccessToken: boolean;
	/** Masked hint for the stored token, e.g. "••••1234" (empty when unset). */
	accessTokenHint: string;
	/** Write-only: send a new token to update it. Never present in responses. */
	accessToken?: string;
	/** Write-only: send `true` to remove the stored token. Never present in responses. */
	clearAccessToken?: boolean;
}

export interface TemplateItem {
	key: string;
	label: string;
	template: string;
	premium: boolean;
}

export interface TemplatesResponse {
	triggers: TemplateItem[];
	placeholders: Record<string, string>;
}

export interface LogItem {
	id: number;
	orderId: number;
	phone: string;
	trigger: string;
	status: string;
	message: string;
	createdAt: string;
}

export interface LogsResponse {
	logs: LogItem[];
	count: number;
	limit: number;
}

export interface ApiResult {
	success: boolean;
	error?: string;
	messageId?: string;
	code?: number;
}

export interface ClearResult {
	cleared: boolean;
	deleted: number;
}

export type CustomerType = 'any' | 'new' | 'returning';

export interface TemplateConditions {
	products: number[];
	categories: number[];
	roles: string[];
	customerType: CustomerType;
	countries: string[];
}

export interface LibraryTemplate {
	id: string;
	name: string;
	trigger: string;
	body: string;
	enabled: boolean;
	conditions: TemplateConditions;
}

export interface TriggerInfo {
	key: string;
	label: string;
}

export interface TemplateLibraryResponse {
	templates: LibraryTemplate[];
	triggers: TriggerInfo[];
	placeholders: Record<string, string>;
}

export interface OptionItem {
	value: string;
	label: string;
}

export interface OptionsResponse {
	roles: OptionItem[];
	countries: OptionItem[];
	categories: OptionItem[];
	customerTypes: OptionItem[];
}
