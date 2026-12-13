import { z } from "zod";

export const collections = [
    "portfolio",
    "stories",
    "services",
    "packages",
    "journal",
] as const;
export type Collection = (typeof collections)[number];

export const slug = z
    .string()
    .max(100)
    .regex(/^[a-z0-9]+(?:-[a-z0-9]+)*$/);
export const text = z.string().trim().min(1);
const approval = z.enum(["public", "fixture"]);
const order = z.number().int().min(0).default(0);
const collection = z.enum(collections);
export const categoryDomains = [...collections, "faq"] as const;
const category = z.strictObject({
    domain: z.enum(categoryDomains),
    slug,
    label: text,
    order,
});

export const rasterPath = z
    .string()
    .regex(
        /^(?:[a-z0-9]+(?:-[a-z0-9]+)*\/)*[a-z0-9]+(?:-[a-z0-9]+)*\.(?:avif|webp|jpe?g|png)$/,
    );
const image = z.strictObject({
    asset: rasterPath,
    alt: text,
    caption: text.optional(),
    emphasis: z.enum(["standard", "wide", "pair"]).default("standard"),
});
const price = z.strictObject({
    currency: z.enum(["MYR", "SGD"]),
    amount: z
        .string()
        .regex(/^(?:0|[1-9]\d{0,7})\.\d{2}$/)
        .refine((amount) => amount !== "0.00"),
    mode: z.enum(["exact", "starting"]),
});
const seo = z.strictObject({
    title: text.max(160),
    description: text.max(320),
});
const serviceType = z.enum([
    "wedding-photography",
    "wedding-videography",
    "engagement-photography",
    "engagement-videography",
]);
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
    id: slug,
    approval,
    slug,
    order,
    title: text,
    excerpt: text,
    category: slug.optional(),
    featured: z.boolean().default(false),
    seo: seo.optional(),
    description: text.optional(),
    serviceType: serviceType.optional(),
    service: slug.optional(),
    tier: z.enum(["basic", "premium", "exclusive"]).optional(),
    eventCoverage: z.enum(["one-event", "two-events", "engagement"]).optional(),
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
    staffLevel: z.literal("senior").optional(),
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

export const catalogueSchema = z.strictObject({
    version: z.literal(1),
    categories: z.array(category),
    media: z.array(
        z.strictObject({
            asset: rasterPath,
            approval,
            usageRightsApproved: z.literal(true),
        }),
    ),
    aliases: z.array(z.strictObject({ from: text, to: text, approval })),
    externalLinks: z.array(z.strictObject({ url: text, approval })),
    entries: z.array(entry),
    faqs: z.array(
        z.strictObject({
            id: slug,
            approval,
            order,
            question: text,
            answer: text,
            category: slug.optional(),
            related: z.array(reference).default([]),
        }),
    ),
    policies: z.array(
        z.strictObject({
            approval,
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
            id: slug,
            approval,
            order,
            publicationConsent: z.literal(true),
            quote: text,
            attribution: text,
            cover: image.optional(),
            related: z.array(reference).default([]),
        }),
    ),
});

export type Catalogue = z.infer<typeof catalogueSchema>;
export type Entry = z.infer<typeof entry>;
export type Category = Pick<
    z.infer<typeof category>,
    "slug" | "label" | "order"
>;
export type PublicEntry = Omit<Entry, "category"> & { category?: Category };
export type PublicImage = z.infer<typeof image>;
export type PublicBlock = z.infer<typeof block>;
export type PublicPolicy = z.infer<typeof catalogueSchema>["policies"][number];
export type PublicFaq = Omit<Catalogue["faqs"][number], "category"> & {
    category?: Category;
};
export type PublicTestimonial = z.infer<
    typeof catalogueSchema
>["testimonials"][number];
export type DisplayPrice = z.infer<typeof price>;

export type PublicReference = z.infer<typeof reference>;
