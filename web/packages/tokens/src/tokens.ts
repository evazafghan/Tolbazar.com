// GENERATED from design/tokens.json by web/packages/tokens/scripts/build.mjs. Do not edit.
export const tokens = {
  "color": {
    "primary": "#23978E",
    "primary-pattern": "#319F96",
    "primary-hero": "#3A9188",
    "primary-dark": "#147D76",
    "primary-soft": "#EAF5F4",
    "on-primary": "#FFFFFF",
    "surface": "#FFFFFF",
    "background": "#F5F5F5",
    "text": "#1D1D1D",
    "text-muted": "#919191",
    "text-muted-strong": "#6E6E6E",
    "border": "#E6E6E6",
    "nav-inactive": "#A6A6A6",
    "success": "#439D53",
    "pending": "#E8912D",
    "danger": "#D03F3F",
    "info": "#2F7FC1"
  },
  "font": {
    "arabicScript": "Vazirmatn, 'Noto Sans Arabic', Tahoma, sans-serif",
    "latin": "Inter, Vazirmatn, system-ui, sans-serif",
    "size": {
      "xs": 12,
      "sm": 14,
      "md": 16,
      "lg": 18,
      "xl": 22,
      "2xl": 28,
      "3xl": 34
    },
    "weight": {
      "regular": 400,
      "medium": 500,
      "bold": 700
    },
    "lineHeightArabicScript": 1.7,
    "lineHeightLatin": 1.5
  },
  "space": {
    "1": 4,
    "2": 8,
    "3": 12,
    "4": 16,
    "5": 20,
    "6": 24,
    "8": 32,
    "10": 40,
    "12": 48
  },
  "radius": {
    "sm": 8,
    "md": 12,
    "lg": 16,
    "xl": 24,
    "pill": 999
  },
  "shadow": {
    "card": "0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04)",
    "raised": "0 4px 12px rgba(0,0,0,0.08)"
  },
  "size": {
    "touch-min": 44,
    "bottom-nav-height": 64,
    "header-height": 56
  },
  "motion": {
    "fast": "120ms",
    "base": "200ms"
  }
} as const;

export type ColorToken = keyof typeof tokens.color;
