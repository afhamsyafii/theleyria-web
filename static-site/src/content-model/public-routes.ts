import type { PublicReference } from "./schema.ts";
import { identifier, publicPages } from "./validation.ts";

type RouteContent = {
    entries: readonly PublicReference[];
    policies: readonly { slug: string }[];
    faqs: readonly unknown[];
};

export function publicRoutes({ entries, policies, faqs }: RouteContent) {
    const optionalListings = new Map([
        [
            "/portfolio",
            entries.some(({ collection }) => collection === "portfolio"),
        ],
        [
            "/stories",
            entries.some(({ collection }) => collection === "stories"),
        ],
        [
            "/journal",
            entries.some(({ collection }) => collection === "journal"),
        ],
        ["/faq", faqs.length > 0],
    ]);
    return [
        ...publicPages.map((path) => ({
            path,
            indexable: optionalListings.get(path) !== false,
        })),
        ...entries.map((entry) => ({
            path: `/${identifier(entry)}`,
            indexable: true,
        })),
        ...policies.map(({ slug }) => ({ path: `/${slug}`, indexable: true })),
    ];
}
