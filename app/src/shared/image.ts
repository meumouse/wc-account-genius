/**
 * Images shrunk in the browser before an upload: a 12 MP phone photo of several megabytes becomes a
 * few hundred kilobytes, so it uploads fast and never runs into the server's upload limit. The server
 * still processes whatever arrives (the profile picture becomes a 512 px AVIF there); this step only
 * saves bandwidth, so any failure sends the original file.
 */

/** Largest side sent by default: twice the 512 px the server keeps, room for its square crop. */
export const UPLOAD_MAX_SIDE = 1024;

/** Width and height of `width` × `height` fitted inside a `max` square, never enlarged. */
export function fitWithin(width: number, height: number, max: number): { width: number; height: number } {
  const scale = Math.min(1, max / Math.max(width, height));

  return { width: Math.max(1, Math.round(width * scale)), height: Math.max(1, Math.round(height * scale)) };
}

function toBlob(canvas: HTMLCanvasElement, type: string, quality: number): Promise<Blob | null> {
  return new Promise((resolve) => canvas.toBlob(resolve, type, quality));
}

/**
 * The image reduced to `maxSide` pixels at most (WebP, JPEG where the browser can't write WebP),
 * turned the way the camera recorded it. Returns the file unchanged when it is already small enough,
 * can't be decoded (HEIC, for example) or would not get smaller.
 */
export async function downscaleImage(file: File, maxSide = UPLOAD_MAX_SIDE, quality = 0.9): Promise<File> {
  if (typeof createImageBitmap !== 'function' || typeof document === 'undefined') {
    return file;
  }

  let bitmap: ImageBitmap | null = null;

  try {
    bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });

    if (Math.max(bitmap.width, bitmap.height) <= maxSide) {
      return file;
    }

    const size = fitWithin(bitmap.width, bitmap.height, maxSide);
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');

    if (!context) {
      return file;
    }

    canvas.width = size.width;
    canvas.height = size.height;
    context.imageSmoothingQuality = 'high';
    context.drawImage(bitmap, 0, 0, size.width, size.height);

    let blob = await toBlob(canvas, 'image/webp', quality);

    // Browsers that can't encode WebP hand back a PNG, usually larger than the photo itself.
    if (blob?.type !== 'image/webp') {
      blob = await toBlob(canvas, 'image/jpeg', quality);
    }

    if (!blob || !blob.type || blob.size >= file.size) {
      return file;
    }

    const extension = blob.type === 'image/webp' ? 'webp' : 'jpg';
    const name = `${file.name.replace(/\.[^.]*$/, '') || 'image'}.${extension}`;

    return new File([blob], name, { type: blob.type, lastModified: file.lastModified });
  } catch {
    return file;
  } finally {
    bitmap?.close();
  }
}
