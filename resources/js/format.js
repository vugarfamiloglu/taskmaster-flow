import { format, parseISO, differenceInCalendarDays, isValid } from 'date-fns';

export function fmtDate(d, pattern = 'MMM d') {
  if (!d) return '—';
  const date = typeof d === 'string' ? parseISO(d) : d;
  return isValid(date) ? format(date, pattern) : '—';
}

export function daysUntil(d) {
  if (!d) return null;
  const date = typeof d === 'string' ? parseISO(d) : d;
  return isValid(date) ? differenceInCalendarDays(date, new Date()) : null;
}

export function fmtHours(seconds) {
  const h = (seconds || 0) / 3600;
  if (h < 1) return `${Math.round((seconds || 0) / 60)}m`;
  return `${h.toFixed(1)}h`;
}

export function fmtDuration(seconds) {
  const s = Math.max(0, Math.floor(seconds || 0));
  const h = Math.floor(s / 3600);
  const m = Math.floor((s % 3600) / 60);
  const sec = s % 60;
  return [h, m, sec].map((n) => String(n).padStart(2, '0')).join(':');
}

export function initials(name) {
  return (name || '?')
    .split(' ')
    .map((p) => p[0])
    .slice(0, 2)
    .join('')
    .toUpperCase();
}

export const PRIORITY_LABEL = { high: 'High', medium: 'Medium', low: 'Low' };
export const STATUS_LABEL = { pending: 'Pending', doing: 'In Progress', done: 'Done' };

/** Map a task to a frappe-gantt bar (start→end, progress, priority class). */
export function toGanttTask(t) {
  const today = format(new Date(), 'yyyy-MM-dd');
  let start = t.start_date || t.deadline || today;
  let end = t.deadline || t.start_date || start;
  if (end < start) end = start;
  const progress = t.status === 'done' ? 100 : t.status === 'doing' ? 50 : 8;
  return {
    id: String(t.id),
    name: t.title,
    start,
    end,
    progress,
    custom_class: `g-${t.priority}` + (t.is_overdue ? ' g-overdue' : ''),
  };
}

