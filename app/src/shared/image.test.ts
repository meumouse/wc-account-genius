// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from 'vitest';
import { downscaleImage, fitWithin } from './image';

function photo(size = 4_000_000): File {
  return new File([new Uint8Array(size)], 'IMG_0001.JPG', { type: 'image/jpeg' });
}

function bitmap(width: number, height: number) {
  return { width, height, close: vi.fn() };
}

/** Canvas whose toBlob answers with a blob of `type` and `size` (happy-dom draws nothing). */
function stubCanvas(blobs: Record<string, number>) {
  const drawImage = vi.fn();
  const created = document.createElement.bind(document);

  vi.spyOn(document, 'createElement').mockImplementation((tag: string) => {
    const element = created(tag);

    if (tag === 'canvas') {
      Object.assign(element, {
        getContext: () => ({ drawImage, imageSmoothingQuality: 'low' }),
        toBlob: (resolve: (blob: Blob | null) => void, type: string) => {
          const size = blobs[type];

          resolve(size === undefined ? new Blob([new Uint8Array(10)], { type: 'image/png' }) : new Blob([new Uint8Array(size)], { type }));
        },
      });
    }

    return element;
  });

  return { drawImage };
}

describe('fitWithin', () => {
  it('fits the longest side inside the square', () => {
    expect(fitWithin(4000, 3000, 1024)).toEqual({ width: 1024, height: 768 });
    expect(fitWithin(3000, 4000, 1024)).toEqual({ width: 768, height: 1024 });
  });

  it('never enlarges', () => {
    expect(fitWithin(300, 200, 1024)).toEqual({ width: 300, height: 200 });
  });
});

describe('downscaleImage', () => {
  afterEach(() => {
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
  });

  it('sends the original when the browser can not decode images', async () => {
    vi.stubGlobal('createImageBitmap', undefined);
    const file = photo();

    expect(await downscaleImage(file)).toBe(file);
  });

  it('sends the original when the file can not be decoded', async () => {
    vi.stubGlobal('createImageBitmap', vi.fn().mockRejectedValue(new Error('HEIC')));
    const file = photo();

    expect(await downscaleImage(file)).toBe(file);
  });

  it('keeps an image that is already small enough', async () => {
    const small = bitmap(800, 600);

    vi.stubGlobal('createImageBitmap', vi.fn().mockResolvedValue(small));
    const file = photo();

    expect(await downscaleImage(file)).toBe(file);
    expect(small.close).toHaveBeenCalled();
  });

  it('shrinks a large photo to WebP', async () => {
    vi.stubGlobal('createImageBitmap', vi.fn().mockResolvedValue(bitmap(4000, 3000)));
    const { drawImage } = stubCanvas({ 'image/webp': 150_000 });

    const result = await downscaleImage(photo());

    expect(drawImage).toHaveBeenCalledWith(expect.anything(), 0, 0, 1024, 768);
    expect(result.type).toBe('image/webp');
    expect(result.name).toBe('IMG_0001.webp');
    expect(result.size).toBe(150_000);
  });

  it('falls back to JPEG where the browser can not write WebP', async () => {
    vi.stubGlobal('createImageBitmap', vi.fn().mockResolvedValue(bitmap(4000, 3000)));
    stubCanvas({ 'image/jpeg': 200_000 });

    const result = await downscaleImage(photo());

    expect(result.type).toBe('image/jpeg');
    expect(result.name).toBe('IMG_0001.jpg');
  });

  it('sends the original when the result would not be smaller', async () => {
    vi.stubGlobal('createImageBitmap', vi.fn().mockResolvedValue(bitmap(4000, 3000)));
    stubCanvas({ 'image/webp': 5_000_000 });
    const file = photo();

    expect(await downscaleImage(file)).toBe(file);
  });
});
