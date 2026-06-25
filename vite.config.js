import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";

export default defineConfig({
    plugins: [
        laravel({
            input: ["resources/css/app.css", "resources/js/app.js"],
            refresh: true,
        }),
    ],
    esbuild: {
        jsx: "automatic", // <-- TAMBAH INI
    },
    server: {
        watch: {
            ignored: ["**/storage/framework/views/**"],
        },
    },
});
