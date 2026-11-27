import { describe, expect, it } from 'vitest';
import { labelStep, niceMax, ticks } from './scale';

describe('niceMax', () => {
  it('rounds up to 1, 2, 2.5 or 5 times a power of ten', () => {
    expect(niceMax(0)).toBe(1);
    expect(niceMax(7)).toBe(10);
    expect(niceMax(180)).toBe(200);
    expect(niceMax(210)).toBe(250);
    expect(niceMax(420)).toBe(500);
    expect(niceMax(1000)).toBe(1000);
    expect(niceMax(1001)).toBe(2000);
  });
});

describe('ticks', () => {
  it('spreads the axis from zero to the bound', () => {
    expect(ticks(200, 4)).toEqual([0, 50, 100, 150, 200]);
  });
});

describe('labelStep', () => {
  it('skips labels that would overlap', () => {
    expect(labelStep(12, 600)).toBe(1);
    expect(labelStep(12, 240)).toBe(3);
    expect(labelStep(0, 100)).toBe(1);
  });
});
