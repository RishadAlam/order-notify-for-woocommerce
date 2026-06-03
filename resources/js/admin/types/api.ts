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
