import { z } from "astro/zod";
import approved from "../data/public-content.json";

export const collections = [
    "portfolio",
    "stories",
    "services",
    "packages",
    "journal",
] as const;
export type Collection = (typeof collections)[number];

const slug = z.string().regex(/^[a-z0-9]+(?:-[a-z0-9]+)*$/);
const text = z.string().trim().min(1);
const collection = z.enum(collections);
const category = z.strictObject({ slug, label: text });

const image = z.strictObject({
    asset: z.string().regex(/^[a-z0-9][a-z0-9._-]*\.(avif|webp|jpe?g|png)$/),
    alt: text,
    caption: text.optional(),
    emphasis: z.enum(["standard", "wide", "pair"]).default("standard"),
});

const price = z.strictObject({
    currency: z.enum(["MYR", "SGD"]),
    amount: z.string().regex(/^\d{1,8}\.\d{2}$/),
    mode: z.enum(["exact", "starting"]),
});

const reference = z.strictObject({ collection, slug });
const film = z.strictObject({
    provider: z.enum(["youtube", "vimeo"]),
    id: z.string().regex(/^[A-Za-z0-9_-]+$/),
    title: text,
});
type PublicFilm = z.infer<typeof film>;
export const filmHref = (film: PublicFilm) =>
    film.provider === "youtube"
        ? `https://www.youtube.com/watch?v=${film.id}`
        : `https://vimeo.com/${film.id}`;

const block = z.discriminatedUnion("type", [
    z.strictObject({
        type: z.literal("text"),
        heading: text.optional(),
        text,
        subheading: text.optional(),
        align: z.enum(["left", "center"]).default("left"),
    }),
    z.strictObject({ type: z.literal("quote"), text, credit: text.optional() }),
    z.strictObject({
        type: z.literal("images"),
        layout: z.enum([
            "single",
            "pair",
            "triple",
            "asymmetric",
            "image-left",
            "image-right",
            "gallery",
        ]),
        images: z.array(image).min(1),
        text: text.optional(),
    }),
    z.strictObject({
        type: z.literal("list"),
        heading: text,
        items: z.array(text).min(1),
        numbered: z.boolean().default(false),
    }),
    z.strictObject({
        type: z.literal("divider"),
        spacing: z.enum(["compact", "roomy"]).default("compact"),
    }),
    z.strictObject({ type: z.literal("link"), label: text, target: reference }),
    z.strictObject({ type: z.literal("film"), film }),
]);

const entry = z.strictObject({
    collection,
    slug,
    title: text,
    excerpt: text,
    category: category.optional(),
    featured: z.boolean().default(false),
    cover: image.optional(),
    gallery: z.array(image).default([]),
    blocks: z.array(block).default([]),
    related: z.array(reference).default([]),
    editorial: slug.optional(),
    published: z.iso.date().optional(),
    author: text.optional(),
    // These fields hold only values individually cleared for public display.
    publicDetails: z
        .strictObject({
            couple: text.optional(),
            date: z.iso.date().optional(),
            venue: text.optional(),
            location: text.optional(),
        })
        .optional(),
    film: film.optional(),
    price: price.optional(),
    quotation: z.boolean().default(false),
    coverage: text.optional(),
    photographers: z.number().int().nonnegative().optional(),
    cinematographers: z.number().int().nonnegative().optional(),
    groups: z
        .array(
            z.strictObject({
                label: z.enum([
                    "Features",
                    "Inclusions",
                    "Deliverables",
                    "Exclusions",
                ]),
                items: z.array(text).min(1),
            }),
        )
        .default([]),
    additions: z
        .array(
            z.strictObject({
                title: text,
                description: text,
                price: price.optional(),
            }),
        )
        .default([]),
});

const catalogue = z.strictObject({
    entries: z.array(entry),
    faqs: z.array(
        z.strictObject({
            question: text,
            answer: text,
            category: category.optional(),
            related: z.array(reference).default([]),
        }),
    ),
    policies: z.array(
        z.strictObject({
            slug: z.enum([
                "privacy-policy",
                "terms-and-conditions",
                "cookie-policy",
            ]),
            title: text,
            description: text,
            effective: z.iso.date(),
            revision: z.number().int().positive(),
            sections: z.array(z.strictObject({ heading: text, text })).min(1),
        }),
    ),
    testimonials: z.array(
        z.strictObject({
            quote: text,
            attribution: text,
            cover: image.optional(),
            related: z.array(reference).default([]),
        }),
    ),
});

export type PublicEntry = z.infer<typeof entry>;
export type PublicImage = z.infer<typeof image>;
export type PublicBlock = z.infer<typeof block>;
export type PublicPolicy = z.infer<typeof catalogue>["policies"][number];
export type PublicFaq = z.infer<typeof catalogue>["faqs"][number];
export type PublicTestimonial = z.infer<
    typeof catalogue
>["testimonials"][number];
export type DisplayPrice = z.infer<typeof price>;

const source = __THELEYRIA_FIXTURE_BUILD__
    ? (await import("../../tests/fixtures/public-content.json")).default
    : approved;
export const content = catalogue.parse(source);
const identifier = (item: { collection: Collection; slug: string }) =>
    `${item.collection}/${item.slug}`;
const ids = new Set(content.entries.map(identifier));
if (ids.size !== content.entries.length)
    throw new Error("Duplicate public entry route");
if (
    new Set(content.policies.map((policy) => policy.slug)).size !==
    content.policies.length
) {
    throw new Error("Duplicate public policy route");
}

export const labels: Record<Collection, string> = {
    portfolio: "Portfolio",
    stories: "Wedding Stories",
    services: "Services",
    packages: "Packages",
    journal: "Journal",
};
export const entryHref = (item: { collection: Collection; slug: string }) =>
    `/${identifier(item)}`;
export const entriesFor = (kind: Collection) =>
    content.entries.filter((item) => item.collection === kind);
export const staticPathsFor = (kind: Collection) =>
    entriesFor(kind).map((item) => ({
        params: { slug: item.slug },
        props: { item },
    }));
export const relatedTo = (item: PublicEntry) =>
    item.related.flatMap((reference) => {
        const target = content.entries.find(
            (entry) => identifier(entry) === identifier(reference),
        );
        return target && target !== item ? [target] : [];
    });
export const linksTo = (
    references: z.infer<typeof reference>[],
    item: PublicEntry,
) => references.some((ref) => identifier(ref) === identifier(item));
export const eligiblePolicies = (date = new Date()) => {
    const today = new Intl.DateTimeFormat("en-CA", {
        dateStyle: "short",
        timeZone: "Asia/Kuala_Lumpur",
    }).format(date);
    return content.policies.filter((policy) => policy.effective <= today);
};
export const formatDate = (date: string) =>
    new Intl.DateTimeFormat("en-GB", {
        day: "numeric",
        month: "long",
        year: "numeric",
        timeZone: "UTC",
    }).format(new Date(date));
export const priceLabel = (price?: DisplayPrice, quotation = false) => {
    if (price)
        return `${price.mode === "starting" ? "From " : ""}${price.currency} ${price.amount.replace(/\B(?=(\d{3})+\.)/g, ",")}`;
    return quotation ? "By quotation" : undefined;
};
