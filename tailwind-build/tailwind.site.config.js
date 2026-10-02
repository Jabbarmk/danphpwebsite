// Storefront theme - mirrors the old inline tailwind.config in includes/header.php
module.exports = {
  darkMode: "class",
  content: [
    "../*.php",
    "../includes/*.php",
    "../wholesale/*.php",
  ],
  theme: {
    extend: {
      colors: {
        "primary": "#c2410c",
        "secondary": "#f97316",
        "accent": "#92400e",
        "background-light": "#fdfbf7",
        "background-dark": "#c2410c",
        "surface-light": "#ffffff",
        "surface-dark": "#f3f4f6",
        "border-light": "#e5e7eb",
        "text-main": "#1f2937",
        "text-muted": "#6b7280",
      },
      fontFamily: {
        "display": ["Manrope", "sans-serif"],
      },
      borderRadius: {
        "DEFAULT": "0.25rem",
        "lg": "0.5rem",
        "xl": "0.75rem",
        "full": "9999px",
      },
    },
  },
  plugins: [
    require("@tailwindcss/forms"),
    require("@tailwindcss/container-queries"),
  ],
};
