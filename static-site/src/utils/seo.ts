import { publicPages } from "../content-model/validation.ts";
import { content, entryHref, labels, type PublicEntry } from "./public-content";
import { site } from "./site";

export const seoMode = import.meta.env.DEV
    ? "development"
    : __THELEYRIA_INDEXING_MODE__;
export const canonicalOrigin =
    seoMode === "production" ? site.canonicalOrigin : null;

const optionalListings = new Map([
    [
        "/portfolio",
        content.entries.some(({ collection }) => collection === "portfolio"),
    ],
    [
        "/stories",
        content.entries.some(({ collection }) => collection === "stories"),
    ],
    [
        "/journal",
        content.entries.some(({ collection }) => collection === "journal"),
    ],
    ["/faq", content.faqs.length > 0],
]);

export const indexablePaths = new Set([
    ...publicPages.filter((path) => optionalListings.get(path) !== false),
    ...content.entries.map(entryHref),
    ...content.policies.map(({ slug }) => `/${slug}`),
]);

export function canonicalFor(path: string) {
    const normalized = path.replace(/\/$/, "") || "/";
    if (canonicalOrigin && indexablePaths.has(normalized))
        return new URL(normalized, canonicalOrigin).href;
}

export function formattedTitle(title: string) {
    const lower = title.toLowerCase();
    const brand = site.name.toLowerCase();
    return lower.endsWith(` ${brand}`) ||
        lower === brand ||
        lower.startsWith(`${brand} |`)
        ? title
        : `${title} | ${site.name}`;
}

export function detailMetadata(item: PublicEntry) {
    if (item.collection === "packages") {
        const engagement = item.eventCoverage === "engagement";
        const title =
            item.seo?.title ??
            (engagement ? `${item.title} Package` : item.title);
        const description =
            item.seo?.description ??
            `${item.title}${engagement ? " package" : ""}. ${item.excerpt}`;
        return { title, description };
    }
    return {
        title: item.seo?.title ?? item.title,
        description: item.seo?.description ?? item.excerpt,
    };
}

export function structuredData(
    path: string,
    item?: PublicEntry,
    socialImage?: string,
) {
    const url = canonicalFor(path);
    if (!url) return [];
    const home = canonicalFor("/")!;
    if (path === "/") {
        return [
            { "@type": "Organization", name: site.name, url: home },
            {
                "@type": "WebSite",
                name: site.name,
                url: home,
                inLanguage: "en",
            },
        ];
    }
    if (!item) return [];
    const parent = canonicalFor(`/${item.collection}`);
    const crumbs = {
        "@type": "BreadcrumbList",
        itemListElement: [
            ...(parent
                ? [
                      {
                          "@type": "ListItem",
                          position: 1,
                          name: labels[item.collection],
                          item: parent,
                      },
                  ]
                : []),
            {
                "@type": "ListItem",
                position: parent ? 2 : 1,
                name: item.title,
                item: url,
            },
        ],
    };
    if (item.collection === "services") {
        return [
            crumbs,
            {
                "@type": "Service",
                name: item.title,
                description: item.excerpt,
                url,
                provider: {
                    "@type": "Organization",
                    name: site.name,
                    url: home,
                },
            },
        ];
    }
    if (item.collection === "journal" && item.published) {
        return [
            crumbs,
            {
                "@type": "Article",
                headline: item.title,
                description: item.excerpt,
                url,
                datePublished: item.published,
                inLanguage: "en",
                ...(item.author
                    ? { author: { "@type": "Person", name: item.author } }
                    : {}),
                ...(socialImage ? { image: socialImage } : {}),
            },
        ];
    }
    return [crumbs];
}

export const jsonLdText = (records: object[]) =>
    JSON.stringify({
        "@context": "https://schema.org",
        "@graph": records,
    }).replace(/</g, "\\u003c");
