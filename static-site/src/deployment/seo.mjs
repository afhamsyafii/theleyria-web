import { parse } from "parse5";
import { SaxesParser } from "saxes";

function* elements(parent) {
    for (const node of parent.childNodes ?? []) {
        if (node.tagName) yield node;
        yield* elements(node);
    }
}

const attribute = (node, name) =>
    node.attrs.find((item) => item.name === name)?.value;

export function verifyPageMetadata(html, file, expectedCanonical) {
    const duplicateAttributes = new Set();
    const document = parse(html, {
        sourceCodeLocationInfo: true,
        onParseError(error) {
            if (error.code === "duplicate-attribute")
                duplicateAttributes.add(error.startOffset);
        },
    });
    const canonicals = [];
    const directives = [];
    const crawlerNames = new Set([
        "robots",
        "googlebot",
        "googlebot-news",
        "bingbot",
    ]);

    for (const node of elements(document)) {
        const terms = (attribute(node, "rel") ?? "").toLowerCase().split(/\s+/);
        const crawler = (attribute(node, "name") ?? "").trim().toLowerCase();
        const canonical =
            node.tagName === "link" && terms.includes("canonical");
        const robots = node.tagName === "meta" && crawlerNames.has(crawler);
        if (!canonical && !robots) continue;
        const tag = node.sourceCodeLocation.startTag;
        if (
            [...duplicateAttributes].some(
                (offset) => offset >= tag.startOffset && offset < tag.endOffset,
            )
        )
            throw new Error(`Duplicate SEO attributes in ${file}.`);
        if (node.parentNode?.tagName !== "head")
            throw new Error(`SEO metadata must be in the head of ${file}.`);
        if (canonical) canonicals.push(attribute(node, "href"));
        if (robots) directives.push([crawler, attribute(node, "content")]);
    }

    if (!expectedCanonical) {
        if (
            directives.length !== 1 ||
            directives[0][0] !== "robots" ||
            directives[0][1] !== "noindex, nofollow"
        )
            throw new Error(`Expected non-indexable HTML in ${file}.`);
        if (canonicals.length)
            throw new Error(
                `Unexpected canonical in non-indexable HTML: ${file}.`,
            );
    } else if (canonicals.length !== 1 || canonicals[0] !== expectedCanonical) {
        throw new Error(
            `Expected exactly one canonical ${expectedCanonical} in ${file}.`,
        );
    } else if (directives.length) {
        throw new Error(
            `Unexpected robots override on indexable HTML in ${file}.`,
        );
    }
}

const sitemapNamespace = "http://www.sitemaps.org/schemas/sitemap/0.9";

export function verifySitemap(xml, expectedUrls) {
    const parser = new SaxesParser({ xmlns: true });
    const tags = ["urlset", "url", "loc"];
    const urls = new Set();
    let depth = 0;
    let location;
    const fail = (reason) => {
        throw new Error(`Invalid sitemap: ${reason}.`);
    };
    parser.on("error", (error) => fail(error.message));
    parser.on("doctype", () => fail("DOCTYPE is prohibited"));
    parser.on("processinginstruction", () =>
        fail("unexpected processing instruction"),
    );
    parser.on("opentag", (tag) => {
        if (
            tag.uri !== sitemapNamespace ||
            tag.local !== tags[depth] ||
            Object.values(tag.attributes).some(
                ({ uri }) => uri !== "http://www.w3.org/2000/xmlns/",
            )
        )
            fail("unexpected element, namespace or attribute");
        if (depth === 1) location = undefined;
        if (depth === 2) {
            if (location !== undefined)
                fail("multiple loc elements in one URL");
            location = "";
        }
        depth++;
    });
    const text = (value) => {
        if (depth === 3) location += value;
        else if (value.trim()) fail("unexpected text outside loc");
    };
    parser.on("text", text);
    parser.on("cdata", text);
    parser.on("closetag", () => {
        if (--depth !== 1) return;
        if (!expectedUrls.has(location))
            fail(`unexpected URL ${location ?? "(missing loc)"}`);
        if (urls.has(location)) fail(`duplicate URL ${location}`);
        urls.add(location);
    });
    parser.write(xml).close();
    const missing = [...expectedUrls].filter((url) => !urls.has(url));
    if (missing.length) fail(`missing URLs ${missing.join(", ")}`);
}
