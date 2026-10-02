# Tailwind build

The site used to load Tailwind's Play CDN (`cdn.tailwindcss.com`), which ships a
~350 KB JavaScript compiler and rebuilds every style in the visitor's browser on
each page view - the main reason pages felt slow. The styles are now compiled
once, here, into two small static files:

- `assets/css/site.css` - storefront (theme: `tailwind.site.config.js`)
- `dashboard/assets/admin.css` - dashboard (theme: `tailwind.admin.config.js`)

## When to rebuild

Only when you USE A TAILWIND CLASS THAT WAS NEVER USED BEFORE in a PHP file
(new page, new utility class). Content/data changes never need a rebuild.

```bash
cd tailwind-build
npm install        # first time only
npm run build
```

Then commit the regenerated CSS files together with your PHP changes.
