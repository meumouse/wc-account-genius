import { describe, expect, it } from 'vitest';
import { nextIndex, place } from './menu';

describe('nextIndex', () => {
  it('moves down and up, wrapping at both ends', () => {
    expect(nextIndex('ArrowDown', 0, 3)).toBe(1);
    expect(nextIndex('ArrowDown', 2, 3)).toBe(0);
    expect(nextIndex('ArrowUp', 0, 3)).toBe(2);
    expect(nextIndex('ArrowUp', 2, 3)).toBe(1);
  });

  it('enters at the first or last item when nothing has the focus', () => {
    expect(nextIndex('ArrowDown', -1, 3)).toBe(0);
    expect(nextIndex('ArrowUp', -1, 3)).toBe(2);
  });

  it('jumps with Home and End and ignores other keys', () => {
    expect(nextIndex('Home', 2, 3)).toBe(0);
    expect(nextIndex('End', 0, 3)).toBe(2);
    expect(nextIndex('Enter', 0, 3)).toBeNull();
    expect(nextIndex('ArrowDown', -1, 0)).toBeNull();
  });
});

describe('place', () => {
  const viewport = { width: 1280, height: 800 };
  const menu = { width: 288, height: 300 };

  it('opens below the button, aligned with its end edge', () => {
    expect(place({ top: 20, bottom: 64, left: 1100, right: 1200 }, menu, viewport, 'end')).toEqual({ top: 64, left: 912 });
  });

  it('aligns with the start edge', () => {
    expect(place({ top: 20, bottom: 64, left: 100, right: 200 }, menu, viewport, 'start')).toEqual({ top: 64, left: 100 });
  });

  it('flips above the button when there is no room below', () => {
    expect(place({ top: 700, bottom: 744, left: 100, right: 200 }, menu, viewport, 'start').top).toBe(700 - 300 - 16);
  });

  it('stays below when there is no room above either', () => {
    expect(place({ top: 100, bottom: 144, left: 100, right: 200 }, { width: 288, height: 700 }, viewport, 'start').top).toBe(144);
  });

  it('keeps the menu inside the viewport', () => {
    expect(place({ top: 20, bottom: 64, left: 0, right: 40 }, menu, viewport, 'end').left).toBe(12);
    expect(place({ top: 20, bottom: 64, left: 1260, right: 1280 }, menu, viewport, 'start').left).toBe(1280 - 288 - 12);
  });
});
