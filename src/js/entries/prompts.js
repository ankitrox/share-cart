/**
 * Admin prompts (notices, teasers): styles and the close, snooze and undo
 * buttons, and "new" markers recorded on click (data-wcssc-mark-seen).
 * Enqueued on screens that render a prompt; enqueue the wcssc-prompts handle
 * on other screens that use data-wcssc-mark-seen.
 */
import '../../scss/prompts.scss';
import { initPrompts } from '../admin/prompts';
import { initSeenMarkers } from '../admin/seen';

initPrompts();
initSeenMarkers();
