import assert from "node:assert/strict";
import {
    readFile,
    writeFile,
    copyFile,
    mkdir,
    mkdtemp,
    rm,
    symlink,
} from "node:fs/promises";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { fileURLToPath, URL } from "node:url";
import { test } from "node:test";
import sharp from "sharp";
import {
    projectInputs,
    validateContentFiles,
    validateMarkdown,
} from "../src/content-model/files.ts";
import { validateCatalogue } from "../src/content-model/validation.ts";
import { validateSettings } from "../src/content-model/settings.ts";

const root = fileURLToPath(new URL("../", import.meta.url));
const fixture = JSON.parse(
    await readFile(
        new URL("./fixtures/public-content.json", import.meta.url),
        "utf8",
    ),
);
const options = {
    mode: "fixture",
    filename: "catalogue.json",
    today: "2026-12-11",
};
const pkg = (data) =>
    data.entries.find((item) => item.collection === "packages");
const service = (data) =>
    data.entries.find((item) => item.collection === "services");

test("valid fixture covers all five domains and has a required service/package relationship", () => {
    const content = validateCatalogue(fixture, options);
    assert.equal(
        new Set(content.entries.map((item) => item.collection)).size,
        5,
    );
    assert.equal(pkg(content).service, service(content).slug);
    assert.equal(pkg(content).price.amount, "1200.00");
});

const catalogueCases = [
    [
        "duplicate service and event coverage tier combination",
        (data) =>
            data.entries.push({
                ...pkg(data),
                id: "separate-package-id",
                slug: "separate-package-slug",
            }),
        /eventCoverage: duplicate identifier/,
    ],
    [
        "duplicate route",
        (d) => d.entries.push({ ...d.entries[0], id: "distinct-id" }),
        /entries\.9\.slug: duplicate/,
    ],
    [
        "duplicate entity ID across domains",
        (d) => {
            d.faqs[0].id = d.entries[0].id;
        },
        /faqs\.0\.id: duplicate/,
    ],
    [
        "invalid collection",
        (d) => {
            d.entries[0].collection = "customers";
        },
        /entries\.0\.collection: invalid_value/,
    ],
    [
        "duplicate category",
        (d) => d.categories.push(d.categories[0]),
        /categories\.\d+\.slug: duplicate/,
    ],
    [
        "missing category",
        (d) => {
            d.entries[0].category = "unavailable";
        },
        /missing category/,
    ],
    [
        "missing required service",
        (d) => {
            delete pkg(d).service;
        },
        /package needs an approved service/,
    ],
    [
        "wrong reference domain",
        (d) => {
            pkg(d).service = d.entries[0].slug;
        },
        /package needs an approved service/,
    ],
    [
        "missing relationship",
        (d) => {
            d.entries[0].related[0].slug = "missing";
        },
        /entries\.0\.related\.0: reference/,
    ],
    [
        "broken FAQ relationship",
        (d) => {
            d.faqs[0].related[0].slug = "missing";
        },
        /faqs\.0\.related\.0: reference/,
    ],
    [
        "broken testimonial relationship",
        (d) => {
            d.testimonials[0].related[0].slug = "missing";
        },
        /testimonials\.0\.related\.0: reference/,
    ],
    [
        "negative decimal",
        (d) => {
            pkg(d).price.amount = "-100.00";
        },
        /price\.amount: invalid_format/,
    ],
    [
        "zero price",
        (d) => {
            pkg(d).price.amount = "0.00";
        },
        /price\.amount: custom/,
    ],
    [
        "invalid currency",
        (d) => {
            pkg(d).price.currency = "USD";
        },
        /price\.currency: invalid_value/,
    ],
    [
        "invalid price mode",
        (d) => {
            pkg(d).price.mode = "discount";
        },
        /price\.mode: invalid_value/,
    ],
    [
        "ambiguous quotation",
        (d) => {
            pkg(d).quotation = true;
        },
        /quotation cannot contain a display amount/,
    ],
    [
        "hidden price field",
        (d) => {
            pkg(d).internalAmount = "499.99";
        },
        /entries\.3: unrecognized_keys/,
    ],
    [
        "mismatched event coverage",
        (d) => {
            pkg(d).eventCoverage = "engagement";
        },
        /wedding package needs a tier/,
    ],
    [
        "missing cover",
        (d) => {
            delete d.entries[0].cover;
        },
        /needs a cover/,
    ],
    [
        "unlisted media",
        (d) => {
            d.entries[0].cover.asset = "missing.png";
        },
        /no approved media manifest entry/,
    ],
    [
        "unsupported SVG",
        (d) => {
            d.entries[0].cover.asset = "untrusted.svg";
        },
        /cover\.asset: invalid_format/,
    ],
    [
        "asset path traversal",
        (d) => {
            d.entries[0].cover.asset = "../secret.png";
        },
        /cover\.asset: invalid_format/,
    ],
    [
        "unknown block",
        (d) => {
            d.entries[0].blocks[0].type = "html";
        },
        /blocks\.0\.type: invalid_union/,
    ],
    [
        "missing metadata",
        (d) => {
            delete d.entries[0].excerpt;
        },
        /entries\.0\.excerpt: invalid_type/,
    ],
    [
        "invalid date",
        (d) => {
            d.entries[4].published = "2025-02-30";
        },
        /published: invalid_format/,
    ],
    [
        "future editorial date",
        (d) => {
            d.entries[4].published = "2099-01-01";
        },
        /future publication date/,
    ],
    [
        "future legal revision",
        (d) => {
            d.policies[0].effective = "2099-01-01";
        },
        /future effective date/,
    ],
    [
        "unsafe external URL",
        (d) =>
            d.externalLinks.push({
                url: "javascript:alert(1)",
                approval: "fixture",
            }),
        /public HTTPS URL/,
    ],
    [
        "private external address",
        (d) =>
            d.externalLinks.push({
                url: "https://127.0.0.1/abc",
                approval: "fixture",
            }),
        /public HTTPS URL/,
    ],
    [
        "unsafe alias",
        (d) =>
            d.aliases.push({
                from: "/../private",
                to: "/about",
                approval: "fixture",
            }),
        /unsafe or reserved alias/,
    ],
    [
        "unknown alias target",
        (d) =>
            d.aliases.push({ from: "/old", to: "/admin", approval: "fixture" }),
        /alias target must be a generated public route/,
    ],
    [
        "unapproved testimonial",
        (d) => {
            d.testimonials[0].publicationConsent = false;
        },
        /publicationConsent: invalid_value/,
    ],
];

for (const [name, mutation, error] of catalogueCases) {
    test(`rejects ${name}`, () => {
        const input = JSON.parse(JSON.stringify(fixture));
        mutation(input);
        assert.throws(() => validateCatalogue(input, options), error);
    });
}

test("public parser rejects fixture approvals, unpublished candidates and private field values", async () => {
    assert.throws(
        () => validateCatalogue(fixture, { ...options, mode: "public" }),
        /explicit public approval/,
    );
    const candidate = JSON.parse(
        await readFile(
            new URL(
                "../../docs/content-templates/candidate-catalogue.json",
                import.meta.url,
            ),
            "utf8",
        ),
    );
    assert.equal(candidate.services.length, 4);
    assert.equal(candidate.packages.length, 14);
    assert(
        candidate.packages.every(
            (item) =>
                item.priceMode === null &&
                item.publicationApproval === "pending",
        ),
    );
    assert.throws(
        () => validateCatalogue(candidate, { ...options, mode: "public" }),
        /catalogue:/,
    );
    const input = JSON.parse(JSON.stringify(fixture));
    input.entries[0]["private-token-shaped-key"] = "never-echo-this-secret";
    assert.throws(
        () => validateCatalogue(input, options),
        (error) =>
            /entries\.0: unrecognized_keys/.test(error.message) &&
            !/private-token-shaped-key|never-echo-this-secret/.test(
                error.message,
            ),
    );
});

test("owner examples exercise the existing schemas without granting public approval", async () => {
    const template = JSON.parse(
        await readFile(
            new URL(
                "../../docs/content-templates/catalogue.example.json",
                import.meta.url,
            ),
            "utf8",
        ),
    );
    assert.equal(validateCatalogue(template, options).aliases.length, 1);
    assert.throws(() =>
        validateCatalogue(template, { ...options, mode: "public" }),
    );
    const siteExample = JSON.parse(
        await readFile(
            new URL(
                "../../docs/content-templates/site.example.json",
                import.meta.url,
            ),
            "utf8",
        ),
    );
    assert.throws(() => validateSettings(siteExample), /contact\.approval/);
    siteExample.contact.approval = "public";
    assert.equal(
        validateSettings(siteExample).contact.email,
        "hello@example.com",
    );
    siteExample.canonicalOrigin = "not a URL";
    assert.throws(
        () => validateSettings(siteExample),
        /canonicalOrigin: custom/,
    );
    siteExample.canonicalOrigin = "https://example.com/private";
    assert.throws(() => validateSettings(siteExample), /canonicalOrigin/);
    const article = await readFile(
        new URL(
            "../../docs/content-templates/journal.example.md",
            import.meta.url,
        ),
        "utf8",
    );
    validateMarkdown(
        article,
        "journal.example.md",
        new Set(["/journal"]),
        new Set(),
    );
});

for (const [problem, markdown] of [
    ["raw HTML", '<iframe src="https://example.com"></iframe>'],
    ["inline image", "![photo](https://example.com/private.png)"],
    ["image reference", "![photo][x]\n\n[x]: /journal"],
    ["unsafe scheme", "[click](javascript:alert%281%29)"],
    ["unsafe path", "[click](/journal/../private)"],
    ["unavailable route", "[click](/unpublished)"],
    ["unapproved GFM autolink", "Visit https://example.com/private today."],
    ["frontmatter", "---\ntitle: duplicate\n---\nBody"],
    ["duplicate article H1", "# Another title"],
]) {
    test(`Markdown rejects ${problem}`, () => {
        assert.throws(
            () =>
                validateMarkdown(
                    markdown,
                    "body.md",
                    new Set(["/journal"]),
                    new Set(),
                ),
            /body.md:/,
        );
    });
}

test("Markdown permits approved public routes and listed HTTPS destinations", () => {
    validateMarkdown(
        "## Heading\n\n[Journal](/journal) or [reference](https://example.com/about).",
        "body.md",
        new Set(["/journal"]),
        new Set(["https://example.com/about"]),
    );
});

test("empty approved catalogue remains a valid publication state", () => {
    const empty = Object.fromEntries(
        Object.keys(fixture).map((key) => [key, key === "version" ? 1 : []]),
    );
    assert.equal(
        validateCatalogue(empty, { ...options, mode: "public" }).entries.length,
        0,
    );
});

test("ordinary and fixture inputs validate without writing to the repository", async () => {
    const ordinary = await validateContentFiles(projectInputs(root, "public"));
    const populated = await validateContentFiles(
        projectInputs(root, "fixture"),
    );
    assert.equal(
        ordinary.generatedPublicRoutes,
        10 + ordinary.entries + ordinary.policies,
    );
    assert.deepEqual(
        [
            populated.entries,
            populated.policies,
            populated.generatedPublicRoutes,
        ],
        [9, 3, 22],
    );
});

async function stagedInputs() {
    const dir = await mkdtemp(join(tmpdir(), "theleyria-content-test-"));
    const assets = join(dir, "assets");
    const editorial = join(dir, "editorial");
    const catalogue = join(dir, "staged.json");
    const files = {
        ...projectInputs(root, "public"),
        catalogue,
        assets,
        editorial,
    };
    await mkdir(join(assets, "approved", "portfolio"), { recursive: true });
    await mkdir(editorial);
    const image = "approved/portfolio/sample.png";
    await sharp({
        create: { width: 16, height: 16, channels: 3, background: "black" },
    })
        .png()
        .toFile(join(assets, image));
    const publishedCatalogue = JSON.parse(
        await readFile(projectInputs(root, "public").catalogue, "utf8"),
    );
    const data = {
        version: 1,
        categories: [],
        aliases: [],
        externalLinks: publishedCatalogue.externalLinks,
        faqs: [],
        testimonials: [],
        policies: [],
        entries: [
            {
                id: "sample-project",
                approval: "public",
                collection: "portfolio",
                slug: "sample-project",
                title: "Stage-only test",
                excerpt: "Synthetic file validation in a temporary directory",
                cover: { asset: image, alt: "Test pattern" },
            },
        ],
        media: [
            { asset: image, approval: "public", usageRightsApproved: true },
        ],
    };
    await writeFile(catalogue, JSON.stringify(data));
    return { dir, files, image, data };
}

test("read-only staged import validates manifest and media and rejects missing files, disguised SVG, and metadata", async (t) => {
    const { dir, files, image, data } = await stagedInputs();
    t.after(() => rm(dir, { recursive: true, force: true }));
    const file = join(files.assets, image);
    const before = await readFile(files.catalogue);
    assert.equal((await validateContentFiles(files)).entries, 1);
    assert.deepEqual(await readFile(files.catalogue), before);
    await rm(file);
    await assert.rejects(validateContentFiles(files), /raster file is missing/);
    await writeFile(file, '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
    await assert.rejects(
        validateContentFiles(files),
        /file bytes do not match/,
    );
    await sharp({
        create: { width: 16, height: 16, channels: 3, background: "black" },
    })
        .withExif({ IFD0: { Copyright: "Synthetic fixture" } })
        .png()
        .toFile(file);
    await assert.rejects(validateContentFiles(files), /remove EXIF/);
    await rm(file);
    const validLogo = join(root, "src/assets/logo-dark.png");
    await symlink(validLogo, file);
    await assert.rejects(
        validateContentFiles(files),
        /symbolic links are not allowed/,
    );
    await rm(file);
    await copyFile(validLogo, file);
    data.entries.push({
        approval: "public",
        id: "missing-body",
        collection: "journal",
        slug: "missing-body",
        title: "Stage-only test",
        excerpt: "Staged article",
        published: "2025-01-20",
        editorial: "missing-body",
    });
    await writeFile(files.catalogue, JSON.stringify(data));
    await assert.rejects(
        validateContentFiles(files),
        /references a missing Markdown file/,
    );
});

test("build preflight rejects an accidental passthrough export or unlisted approved asset", async (t) => {
    const { dir, files } = await stagedInputs();
    t.after(() => rm(dir, { recursive: true, force: true }));
    const publicDir = join(dir, "public");
    await mkdir(publicDir);
    await writeFile(join(publicDir, "private-export.json"), "{}");
    await assert.rejects(
        validateContentFiles({ ...files, publicDir }),
        /reviewed favicon and font licence/,
    );
    await writeFile(
        join(files.assets, "approved", "unlisted.webp"),
        "unlisted",
    );
    await assert.rejects(
        validateContentFiles(files),
        /no approved media manifest entry/,
    );
});

test("WhatsApp handoff settings require explicit approval, privacy text and an international recipient", async () => {
    const settings = JSON.parse(
        await readFile(join(root, "src/data/site.json"), "utf8"),
    );
    const approval = { approval: "public", privacyNotice: "Fixture notice" };
    assert.throws(
        () =>
            validateSettings({
                ...settings,
                contact: { approval: "public", whatsappHandoff: approval },
            }),
        /requires a verified recipient/,
    );
    assert.throws(
        () =>
            validateSettings({
                ...settings,
                contact: {
                    approval: "public",
                    whatsapp: "12025550123",
                    whatsappHandoff: approval,
                },
            }),
        /contact.whatsapp/,
    );
    assert.throws(
        () =>
            validateSettings({
                ...settings,
                contact: {
                    approval: "public",
                    whatsapp: "+12025550123",
                    whatsappHandoff: { ...approval, approval: "pending" },
                },
            }),
        /contact.whatsappHandoff.approval/,
    );
    assert.throws(
        () =>
            validateSettings({
                ...settings,
                contact: {
                    approval: "public",
                    whatsapp: "+12025550123",
                    whatsappHandoff: { ...approval, privacyNotice: " " },
                },
            }),
        /contact.whatsappHandoff.privacyNotice/,
    );
    assert.equal(
        validateSettings({
            ...settings,
            contact: { approval: "public", whatsapp: "+12025550123" },
        }).contact.whatsappHandoff,
        undefined,
    );
});

test("production indexing requires owner approval, a verified origin and ordinary content", async () => {
    const { indexingMode } = await import("../src/utils/indexing.ts");
    const settings = JSON.parse(
        await readFile(join(root, "src/data/site.json"), "utf8"),
    );
    assert.equal(indexingMode(undefined, false, settings), "preview");
    assert.equal(indexingMode(undefined, true, settings), "fixture");
    assert.throws(() => indexingMode("true", false, settings), /Unrecognised/);
    assert.throws(
        () => indexingMode("production", false, settings),
        /requires a verified HTTPS canonical origin/,
    );
    const canonicalOrigin = "https://release-candidate.example.com";
    assert.throws(
        () =>
            indexingMode("production", false, { ...settings, canonicalOrigin }),
        /owner approval/,
    );
    assert.throws(
        () =>
            validateSettings({
                ...settings,
                indexingApproval: "owner-approved",
            }),
        /canonical origin/,
    );
    assert.throws(
        () =>
            validateSettings({
                ...settings,
                canonicalOrigin: "http://127.0.0.1:4321",
            }),
        /canonicalOrigin/,
    );
    const approved = validateSettings({
        ...settings,
        canonicalOrigin,
        indexingApproval: "owner-approved",
    });
    assert.throws(
        () => indexingMode("production", true, approved),
        /Fixture builds cannot/,
    );
    assert.equal(indexingMode(undefined, false, approved), "preview");
    assert.throws(
        () => indexingMode("production", false, approved, "branch-preview"),
        /restricted to Workers Builds main/,
    );
    assert.equal(
        indexingMode("production", false, approved, "main"),
        "production",
    );
    assert.equal(indexingMode("production", false, approved), "production");
});

test("enquiry messages distinguish all public pricing modes without leaking a hidden value", async () => {
    const { enquiryMessage } = await import("../src/utils/enquiry.ts");
    const draft = {
        name: "Fixture",
        date: "",
        location: "Fixture venue",
        notes: "",
    };
    const packageInfo = {
        slug: "fixture",
        title: "Fixture",
        service: "fixture",
        coverage: "one-event",
    };
    for (const [price, match] of [
        [
            { label: "From MYR 1,100.00", mode: "starting" },
            /Starting price: MYR 1,100.00/,
        ],
        [{ label: "SGD 375.00", mode: "exact" }, /Price: SGD 375.00/],
        [{ label: "By quotation", mode: "quotation" }, /Price: By quotation/],
    ]) {
        assert.match(
            enquiryMessage({ ...draft, package: { ...packageInfo, price } }),
            match,
        );
    }
    assert.doesNotMatch(
        enquiryMessage({ ...draft, package: packageInfo }),
        /price:/i,
    );
});

test("approved contact settings separate display and international telephone numbers", async () => {
    const source = JSON.parse(
        await readFile(
            new URL("../src/data/site.json", import.meta.url),
            "utf8",
        ),
    );
    const { contact, canonicalOrigin } = validateSettings(source);
    assert.equal(contact.approval, "public");
    assert.equal(contact.email, "theleyria@gmail.com");
    assert.equal(contact.phone, "+60134179637");
    assert.equal(contact.phoneDisplay, "+60 13-417 9637");
    assert.equal(contact.whatsapp, "+60134179637");
    assert.equal(contact.whatsappHandoff, undefined);
    assert.equal(canonicalOrigin, null);

    for (const changes of [
        { phone: "+60 13-417 9637" },
        { phoneDisplay: "+60 13-417 9638" },
        { phone: undefined },
        { phoneDisplay: "+60 13-417 9637 extension 8" },
    ]) {
        assert.throws(
            () =>
                validateSettings({
                    ...source,
                    contact: { ...source.contact, ...changes },
                }),
            /contact\.phone/,
        );
    }
});
