export const STORE_NAME = 'wcssc/share';

/**
 * Dialog states. The dialog is a small state machine:
 *
 *   closed → (open) → verifying → loading → ready ⇄ email | save
 *                      ↑ captcha    ↓ error ↺ retry
 */
export const STATUS = {
	CLOSED: 'closed',
	VERIFYING: 'verifying',
	LOADING: 'loading',
	READY: 'ready',
	ERROR: 'error',
};

export const VIEW = {
	CHANNELS: 'channels',
	EMAIL: 'email',
	SAVE: 'save',
};
