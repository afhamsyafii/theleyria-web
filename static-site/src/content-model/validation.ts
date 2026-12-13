import { catalogueSchema, type PublicReference } from "./schema.ts";

export type CatalogueSource = "public" | "fixture";
type Options = { filename: string; mode: CatalogueSource; today?: string };

export const publicPages = [
    "/",
    "/about",
    "/experience",
    "/portfolio",
    "/stories",
    "/services",
    "/packages",
    "/journal",
    "/faq",
    "/contact",
] as const;
const legalPages = [
    "/privacy-policy",
    "/terms-and-conditions",
    "/cookie-policy",
];
export const identifier = (entry: PublicReference) =>
    `${entry.collection}/${entry.slug}`;
export const todayInMalaysia = () =>
    new Intl.DateTimeFormat("en-CA", {
        dateStyle: "short",
        timeZone: "Asia/Kuala_Lumpur",
    }).format(new Date());

export function isPublicHttps(value: string) {
    if (
        !/^https:\/\/[^\s\\]+$/u.test(value) ||
        /[\u0000-\u001f\u007f]/u.test(value)
    )
        return false;
    try {
        const url = new URL(value);
        return (
            !url.username &&
            !url.password &&
            !url.port &&
            /^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/u.test(
                url.hostname,
            ) &&
            !/\.(?:localhost|local|internal|test|invalid)$/u.test(url.hostname)
        );
    } catch {
        return false;
    }
}

const safePath = (value: string) =>
    /^\/(?:[A-Za-z0-9][A-Za-z0-9._-]*(?:\/[A-Za-z0-9][A-Za-z0-9._-]*)*)?$/u.test(
        value,
    );

export function validateCatalogue(
    input: unknown,
    { filename, mode, today = todayInMalaysia() }: Options,
) {
    const result = catalogueSchema.safeParse(input);
    if (!result.success) {
        // Zod messages can echo data (including unrecognised keys). Report only schema paths and codes.
        throw new Error(
            result.error.issues
                .map(
                    (issue) =>
                        `${filename}: ${issue.path.join(".") || "catalogue"}: ${issue.code}`,
                )
                .join("\n"),
        );
    }

    const data = result.data;
    const issues: string[] = [];
    const error = (path: string, message: string) =>
        issues.push(`${filename}: ${path}: ${message}`);
    const uniqueness = (set: Set<string>, value: string, location: string) => {
        if (set.has(value)) error(location, "duplicate identifier or path");
        set.add(value);
    };
    const ids = new Set<string>();
    const routes = new Set<string>(publicPages);
    const entries = new Map(
        data.entries.map((entry) => [identifier(entry), entry]),
    );
    const categories = new Set<string>();
    const policySlugs = new Set<string>();
    const media = new Set<string>();
    const mediaUsed = new Set<string>();
    const externalLinks = new Set<string>();
    const aliases = new Set<string>();
    const editorial = new Set<string>();
    const serviceTypes = new Set<string>();
    const packageCombinations = new Set<string>();
    const featuredStories = new Set<string>();

    function checkApproval(value: CatalogueSource, location: string) {
        if (value !== mode)
            error(location, `requires explicit ${mode} approval`);
    }
    function checkMedia(asset: string, location: string) {
        if (!media.has(asset))
            error(location, "asset has no approved media manifest entry");
        mediaUsed.add(asset);
    }
    function checkRelated(
        references: PublicReference[],
        location: string,
        owner?: string,
    ) {
        const related = new Set<string>();
        for (const [index, reference] of references.entries()) {
            const target = identifier(reference);
            const path = `${location}.${index}`;
            uniqueness(related, target, path);
            if (!entries.has(target))
                error(path, "reference must resolve to an approved entry");
            else if (target === owner)
                error(path, "self-reference is not allowed");
        }
    }

    data.categories.forEach((category, index) => {
        uniqueness(
            categories,
            `${category.domain}/${category.slug}`,
            `categories.${index}.slug`,
        );
    });
    data.media.forEach((item, index) => {
        const path = `media.${index}`;
        checkApproval(item.approval, path + ".approval");
        uniqueness(media, item.asset, path + ".asset");
        if (mode === "public" && !item.asset.startsWith("approved/")) {
            error(
                path + ".asset",
                "public derivatives must be under src/assets/approved/",
            );
        }
    });
    data.externalLinks.forEach((item, index) => {
        const path = `externalLinks.${index}`;
        checkApproval(item.approval, path + ".approval");
        uniqueness(externalLinks, item.url, path + ".url");
        if (!isPublicHttps(item.url))
            error(
                path + ".url",
                "expected a public HTTPS URL without credentials or a custom port",
            );
    });
    data.entries.forEach((item, index) => {
        const path = `entries.${index}`;
        checkApproval(item.approval, path + ".approval");
        uniqueness(ids, item.id, path + ".id");
        uniqueness(routes, `/${identifier(item)}`, path + ".slug");
        if (
            item.category &&
            !categories.has(`${item.collection}/${item.category}`)
        ) {
            error(path + ".category", "missing category in the same domain");
        }
        if (
            (item.collection === "portfolio" ||
                item.collection === "stories") &&
            !item.cover
        ) {
            error(
                path + ".cover",
                "a published photo project or wedding story needs a cover",
            );
        }
        if (item.cover) checkMedia(item.cover.asset, path + ".cover.asset");
        item.gallery.forEach((image, index) =>
            checkMedia(image.asset, `${path}.gallery.${index}.asset`),
        );
        item.blocks.forEach((block, index) => {
            if (block.type === "images") {
                block.images.forEach((image, imageIndex) =>
                    checkMedia(
                        image.asset,
                        `${path}.blocks.${index}.images.${imageIndex}.asset`,
                    ),
                );
            }
            if (block.type === "link") {
                checkRelated(
                    [block.target],
                    `${path}.blocks.${index}.target`,
                    identifier(item),
                );
            }
        });
        checkRelated(item.related, path + ".related", identifier(item));
        if (item.collection === "stories" && item.featured)
            uniqueness(featuredStories, "featured", path + ".featured");
        if (item.published && item.published > today)
            error(path + ".published", "future publication date");
        if (
            item.collection === "journal" &&
            (!item.published || (!item.editorial && !item.blocks.length))
        ) {
            error(
                path,
                "a journal article needs a publication date and Markdown or editorial blocks",
            );
        }
        if (item.editorial) {
            uniqueness(editorial, item.editorial, path + ".editorial");
            if (item.collection !== "journal")
                error(
                    path + ".editorial",
                    "Markdown files are for journal entries",
                );
        }
        if (item.price && item.quotation)
            error(path + ".price", "quotation cannot contain a display amount");
        if (
            item.staffLevel &&
            (item.collection !== "packages" ||
                !(item.photographers || item.cinematographers))
        ) {
            error(
                path + ".staffLevel",
                "staff level requires package staffing",
            );
        }
        if (item.serviceType)
            uniqueness(serviceTypes, item.serviceType, path + ".serviceType");
        if (item.collection === "services" && !item.serviceType)
            error(
                path + ".serviceType",
                "a service needs its commercial category",
            );
        if (item.collection !== "services" && item.serviceType)
            error(
                path + ".serviceType",
                "only services have a commercial category",
            );
        if (item.collection === "packages") {
            const service = entries.get(`services/${item.service ?? ""}`);
            if (!service?.serviceType)
                error(path + ".service", "a package needs an approved service");
            else {
                const wedding = service.serviceType.startsWith("wedding-");
                uniqueness(
                    packageCombinations,
                    JSON.stringify([
                        service.serviceType,
                        item.eventCoverage,
                        item.tier,
                    ]),
                    path + ".eventCoverage",
                );
                if (
                    wedding &&
                    (!item.tier ||
                        (item.eventCoverage !== "one-event" &&
                            item.eventCoverage !== "two-events"))
                ) {
                    error(
                        path,
                        "a wedding package needs a tier and one-event or two-event coverage",
                    );
                } else if (!wedding && item.eventCoverage !== "engagement") {
                    error(
                        path + ".eventCoverage",
                        "an engagement package needs engagement coverage",
                    );
                }
            }
        } else if (
            item.service ||
            item.tier ||
            item.eventCoverage ||
            item.additions.length
        ) {
            error(
                path,
                "service association, tier, event coverage and add-ons are for packages",
            );
        }
        if (
            item.collection !== "packages" &&
            item.collection !== "services" &&
            (item.price || item.quotation)
        ) {
            error(path + ".price", "pricing is for offerings");
        }
    });
    data.faqs.forEach((item, index) => {
        const path = `faqs.${index}`;
        checkApproval(item.approval, path + ".approval");
        uniqueness(ids, item.id, path + ".id");
        if (item.category && !categories.has(`faq/${item.category}`))
            error(path + ".category", "missing FAQ category");
        checkRelated(item.related, path + ".related");
    });
    data.testimonials.forEach((item, index) => {
        const path = `testimonials.${index}`;
        checkApproval(item.approval, path + ".approval");
        uniqueness(ids, item.id, path + ".id");
        if (item.cover) checkMedia(item.cover.asset, path + ".cover.asset");
        checkRelated(item.related, path + ".related");
    });
    data.policies.forEach((item, index) => {
        const path = `policies.${index}`;
        checkApproval(item.approval, path + ".approval");
        uniqueness(policySlugs, item.slug, path + ".slug");
        if (item.effective > today)
            error(
                path + ".effective",
                "future effective date; keep pending revisions outside the catalogue",
            );
        else routes.add(`/${item.slug}`);
    });
    const reserved = new Set([
        ...routes,
        ...legalPages,
        "/404",
        "/404.html",
        "/robots.txt",
        "/sitemap.xml",
    ]);
    data.aliases.forEach((item, index) => {
        const path = `aliases.${index}`;
        checkApproval(item.approval, path + ".approval");
        const from = item.from.toLowerCase();
        uniqueness(aliases, from, path + ".from");
        if (
            !safePath(item.from) ||
            reserved.has(from) ||
            /^\/(?:admin|api|login|register|storage|up|_astro|dashboard|profile|password|reset-password)(?:\/|$)/u.test(
                from,
            )
        ) {
            error(path + ".from", "unsafe or reserved alias source");
        }
        if (!routes.has(item.to))
            error(
                path + ".to",
                "alias target must be a generated public route",
            );
    });
    data.media.forEach((item, index) => {
        if (!mediaUsed.has(item.asset))
            error(
                `media.${index}.asset`,
                "asset is not referenced by approved content",
            );
    });
    if (issues.length) throw new Error(issues.join("\n"));
    return data;
}
