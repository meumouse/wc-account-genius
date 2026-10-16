/** Boxicons packs: outline (basic), solid (filled) and brand logos. */
export type IconPack = 'basic' | 'filled' | 'brands';

/**
 * Reference to an icon, as stored in the settings: a Boxicons name or an icon uploaded by the merchant.
 */
export type IconRef = { source: 'boxicons'; name: string; pack?: IconPack } | { source: 'custom'; id: number };

/** Raw SVG data: the viewBox and the inner markup (already sanitized by the server for custom icons). */
export type IconSvg = [viewBox: string, content: string];

/** Data of an icon resolved by the server: SVG data, or an image URL (PNG/WebP uploads). */
export type IconData = IconSvg | { url: string };
