import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import tailwindcss from "@tailwindcss/vite";
import { sentryVitePlugin } from "@sentry/vite-plugin";

// Source maps are only generated (and uploaded to Sentry) when an auth token is
// present — i.e. during the deploy build. Local `npm run build` stays lean.
const sentryUpload = Boolean(process.env.SENTRY_AUTH_TOKEN);

// Upload to the server that receives Spark's errors. Without a URL, the plugin uses sentry.io.
const sentryDsn = process.env.SENTRY_LARAVEL_DSN;
const sentryUrl = sentryDsn ? new URL(sentryDsn).origin : undefined;

export default defineConfig({
    build: {
        sourcemap: sentryUpload ? "hidden" : false,
    },
    plugins: [
        laravel({
            input: ["resources/css/app.css", "resources/js/app.js"],
            refresh: true,
        }),
        tailwindcss(),
        sentryUpload &&
            sentryVitePlugin({
                url: sentryUrl,
                org: process.env.SENTRY_ORG,
                project: process.env.SENTRY_PROJECT,
                authToken: process.env.SENTRY_AUTH_TOKEN,
                // The page sets window.SENTRY_RELEASE itself. By default, the plugin overwrites
                // it with an object, which Sentry discards as an invalid release.
                release: { name: process.env.SENTRY_RELEASE, inject: false },
                sourcemaps: {
                    filesToDeleteAfterUpload: ["./public/build/**/*.map"],
                },
                // Source-map upload is best-effort — never fail a deploy build because
                // Sentry was briefly unreachable.
                errorHandler: (err) => {
                    console.warn(`[sentry-vite-plugin] ${err.message}`);
                },
            }),
    ],
    server: {
        cors: true,
    },
});
