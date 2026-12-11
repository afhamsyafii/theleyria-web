import approved from "../data/public-content.json";
import {
    validateCatalogue,
    identifier,
    type CatalogueSource,
} from "../content-model/validation.ts";
import type {
    Category,
    Collection,
    PublicReference,
    PublicEntry,
    PublicFaq,
    DisplayPrice,
} from "../content-model/schema.ts";

export { filmHref } from "../content-model/schema.ts";
export type {
    Collection,
    PublicEntry,
    PublicFaq,
    PublicImage,
    PublicBlock,
    PublicPolicy,
    PublicTestimonial,
} from "../content-model/schema.ts";

const fixture = __THELEYRIA_FIXTURE_BUILD__;
const source = fixture
    ? (await import("../../tests/fixtures/public-content.json")).default
    : approved;
const filename = fixture
    ? "tests/fixtures/public-content.json"
    : "src/data/public-content.json";
const mode: CatalogueSource = fixture ? "fixture" : "public";
const data = validateCatalogue(source, { filename, mode });

function findCategory(
    domain: Collection | "faq",
    slug?: string,
): Category | undefined {
    return slug
        ? data.categories.find(
              (category) =>
                  category.domain === domain && category.slug === slug,
          )
        : undefined;
}
export function categoriesFor(
    domain: Collection | "faq",
    items: { category?: Category }[],
) {
    const used = new Set(items.map((item) => item.category?.slug));
    return data.categories
        .filter(
            (category) => category.domain === domain && used.has(category.slug),
        )
        .sort((a, b) => a.order - b.order);
}
const ordered = <T extends { order: number }>(items: T[]) =>
    [...items].sort((a, b) => a.order - b.order);
const entries: PublicEntry[] = ordered(data.entries).map((item) => ({
    ...item,
    category: findCategory(item.collection, item.category),
}));
const faqs: PublicFaq[] = ordered(data.faqs).map((item) => ({
    ...item,
    category: findCategory("faq", item.category),
}));
export const content = {
    entries,
    faqs,
    policies: data.policies,
    testimonials: ordered(data.testimonials),
};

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
export const quoteRequirements =
    "Final quotations are subject to confirmed event requirements.";
export const packagesFor = (service: string) =>
    entriesFor("packages").filter((entry) => entry.service === service);
export { coverageLabels as eventLabel } from "./enquiry.ts";

export const linksTo = (references: PublicReference[], item: PublicEntry) =>
    references.some((ref) => identifier(ref) === identifier(item));
export const eligiblePolicies = () => content.policies;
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

export const enquiryPrice = (
    item: Pick<PublicEntry, "price" | "quotation">,
) => {
    const label = priceLabel(item.price, item.quotation);
    return label
        ? { label, mode: item.price?.mode ?? ("quotation" as const) }
        : undefined;
};
