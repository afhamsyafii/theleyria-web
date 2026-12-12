import type { APIRoute } from "astro";
import { canonicalFor, canonicalOrigin, indexablePaths } from "../utils/seo";

export function getStaticPaths() {
    return [
        { params: { seoDocument: "robots.txt" } },
        ...(canonicalOrigin
            ? [{ params: { seoDocument: "sitemap.xml" } }]
            : []),
    ];
}

const xml = (value: string) =>
    value.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");

export const GET: APIRoute = ({ params }) => {
    if (params.seoDocument === "robots.txt") {
        const body = canonicalOrigin
            ? `User-agent: *\nAllow: /\nSitemap: ${new URL("/sitemap.xml", canonicalOrigin).href}\n`
            : "User-agent: *\nDisallow: /\n";
        return new Response(body, {
            headers: { "Content-Type": "text/plain; charset=utf-8" },
        });
    }
    const urls = Array.from(
        indexablePaths,
        (path) => `  <url><loc>${xml(canonicalFor(path)!)}</loc></url>`,
    );
    return new Response(
        `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n${urls.join("\n")}\n</urlset>\n`,
        { headers: { "Content-Type": "application/xml; charset=utf-8" } },
    );
};
