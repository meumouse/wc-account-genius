import { onBeforeUnmount, onMounted, ref, type Ref } from 'vue';

/** One value of a chart. */
export interface ChartPoint {
  label: string;
  value: number;
  /** Value as text (money, counts) for tooltips and the data table. */
  formatted?: string;
}

/** Tones of the chart palette (`--ag-chart-1` … `--ag-chart-6`). */
export const CHART_COLORS = ['var(--ag-chart-1)', 'var(--ag-chart-2)', 'var(--ag-chart-3)', 'var(--ag-chart-4)', 'var(--ag-chart-5)', 'var(--ag-chart-6)'];

/** Chart color of a status tone (orders by status). */
export const TONE_COLORS: Record<string, string> = {
  info: 'var(--ag-chart-1)',
  success: 'var(--ag-chart-2)',
  warning: 'var(--ag-chart-3)',
  danger: 'var(--ag-chart-4)',
  neutral: 'var(--ag-chart-6)',
};

/**
 * A round upper bound for an axis: 1, 2, 2.5 or 5 times a power of ten, at least `value`.
 *
 * @param value Largest value of the data.
 */
export function niceMax(value: number): number {
  if (!Number.isFinite(value) || value <= 0) {
    return 1;
  }

  const power = 10 ** Math.floor(Math.log10(value));

  for (const step of [1, 2, 2.5, 5, 10]) {
    if (step * power >= value) {
      return step * power;
    }
  }

  return 10 * power;
}

/**
 * Evenly spaced axis values from 0 to `max` (inclusive).
 *
 * @param max Upper bound (from niceMax).
 * @param count Intervals.
 */
export function ticks(max: number, count = 4): number[] {
  return Array.from({ length: count + 1 }, (_, index) => (max / count) * index);
}

/**
 * Short axis label: 1.2k, 3.4M.
 *
 * @param value Number.
 */
export function compactNumber(value: number): string {
  try {
    return new Intl.NumberFormat(document.documentElement.lang || undefined, { notation: 'compact', maximumFractionDigits: 1 }).format(value);
  } catch {
    return String(Math.round(value));
  }
}

/**
 * Show every n-th label so labels never overlap (about `minGap` pixels each).
 *
 * @param count Labels.
 * @param width Available width in pixels.
 * @param minGap Pixels a label needs.
 */
export function labelStep(count: number, width: number, minGap = 44): number {
  return count === 0 ? 1 : Math.max(1, Math.ceil((count * minGap) / Math.max(width, 1)));
}

/**
 * Width of an element, kept up to date with a ResizeObserver (charts redraw to the space they get).
 *
 * @param element Element to measure.
 */
export function useElementWidth(element: Ref<HTMLElement | null>): Ref<number> {
  const width = ref(0);
  let observer: ResizeObserver | null = null;

  onMounted(() => {
    if (!element.value) {
      return;
    }

    width.value = element.value.clientWidth;
    observer = new ResizeObserver((entries) => (width.value = entries[0]?.contentRect.width ?? width.value));
    observer.observe(element.value);
  });

  onBeforeUnmount(() => observer?.disconnect());

  return width;
}
