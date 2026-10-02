// Dashboard theme - mirrors the old inline tailwind.config in
// dashboard/includes/header.php (white theme with orange accent; dark-named
// tokens are remapped to light values, see that file for the reasoning)
module.exports = {
  darkMode: "class",
  content: [
    "../dashboard/*.php",
    "../dashboard/includes/*.php",
  ],
  theme: {
    extend: {
      colors: {
        "primary": "#ea580c",
        "background-dark": "#f5f6f8",
        "surface-dark": "#ffffff",
        "border-dark": "#e5e7eb",
        "white": "#1e293b",
        "slate": {
          300: "#334155",
          400: "#64748b",
          500: "#6b7280",
          600: "#94a3b8",
          700: "#e2e8f0",
          800: "#f1f5f9",
        },
        "green": { 400: "#15803d" },
        "red": { 400: "#dc2626" },
        "yellow": { 400: "#ca8a04" },
        "blue": { 400: "#2563eb" },
      },
    },
  },
  plugins: [],
};
