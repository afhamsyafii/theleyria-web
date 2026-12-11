import { lstat, readdir, readFile, realpath } from "node:fs/promises";
import { basename, extname, join, relative } from "node:path";
import sharp from "sharp";
import { markdownToMdast } from "satteri";
import { validateSettings } from "./settings.ts";
import {
    identifier,
    isPublicHttps,
    publicPages,
    validateCatalogue,
    type CatalogueSource,
} from "./validation.ts";

export async function readJson(file: string): Promise<unknown> {
    try {
        return JSON.parse(await readFile(file, "utf8"));
    } catch {
        throw new Error(`${basename(file)}: cannot read a valid JSON document`);
    }
}

type MarkdownNode = {
    type: string;
    url?: string;
    depth?: number;
    children?: MarkdownNode[];
};
export function validateMarkdown(
    markdown: string,
    file: string,
    routes: Set<string>,
    external: Set<string>,
) {
    const fail = (reason: string): never => {
        throw new Error(`${file}: ${reason}`);
    };
    if (
        !markdown.trim() ||
        markdown.length > 200_000 ||
        markdown.includes("\0")
    )
        fail("empty or invalid Markdown");
    if (/^\uFEFF?---[ \t]*\r?\n/u.test(markdown))
        fail("put metadata in the catalogue, not Markdown frontmatter");
    let tree: MarkdownNode;
    try {
        tree = markdownToMdast(markdown, { features: { gfm: true } });
    } catch {
        return fail("Markdown could not be parsed");
    }
    function walk(node: MarkdownNode) {
        if (
            node.type === "html" ||
            node.type === "image" ||
            node.type === "imageReference"
        ) {
            fail(
                "raw HTML and inline images are not allowed; use approved editorial image blocks",
            );
        }
        if (node.type === "heading" && node.depth === 1)
            fail("the layout owns the article H1");
        if (node.type === "link" || node.type === "definition") {
            const url = node.url ?? "";
            const internal =
                /^\/(?:[a-z0-9]+(?:-[a-z0-9]+)*(?:\/[a-z0-9]+(?:-[a-z0-9]+)*)*)?(?:#[a-z0-9][a-z0-9_-]*)?$/u.test(
                    url,
                );
            const anchor = /^#[a-z0-9][a-z0-9_-]*$/u.test(url);
            if (
                !anchor &&
                !(internal && routes.has(url.split("#")[0])) &&
                !(isPublicHttps(url) && external.has(url))
            ) {
                fail(
                    "link must target an available public route or an explicitly approved HTTPS URL",
                );
            }
        }
        node.children?.forEach(walk);
    }
    walk(tree);
}

async function listedFiles(
    root: string,
    directory: string,
    description: string,
): Promise<string[]> {
    const stat = await lstat(directory).catch(() => undefined);
    if (!stat) return [];
    if (!stat.isDirectory() || stat.isSymbolicLink())
        throw new Error(`${description}: expected a real directory`);
    const children = await readdir(directory, { withFileTypes: true });
    return (
        await Promise.all(
            children.map(async (child) => {
                const file = join(directory, child.name);
                if (child.isSymbolicLink())
                    throw new Error(
                        "src/assets/approved: symbolic links are not allowed",
                    );
                if (child.isDirectory())
                    return listedFiles(root, file, description);
                if (child.name === ".gitkeep") return [];
                return [relative(root, file).replaceAll("\\", "/")];
            }),
        )
    ).flat();
}

async function validateImage(root: string, asset: string, label: string) {
    const file = join(root, asset);
    const expected = {
        ".jpg": "jpeg",
        ".jpeg": "jpeg",
        ".png": "png",
        ".webp": "webp",
        ".avif": "heif",
    }[extname(asset)];
    const stat = await lstat(file).catch(() => undefined);
    if (
        !stat?.isFile() ||
        stat.isSymbolicLink() ||
        (await realpath(file)) !== join(root, asset)
    ) {
        throw new Error(
            `${label}: approved raster file is missing or uses a symbolic link`,
        );
    }
    if (stat.size > 25 * 1024 * 1024)
        throw new Error(`${label}: raster file exceeds 25 MiB`);
    const info = await sharp(file)
        .metadata()
        .catch(() => undefined);
    if (
        !info ||
        info.format !== expected ||
        (expected === "heif" && info.compression !== "av1") ||
        (info.pages ?? 1) > 1
    ) {
        throw new Error(
            `${label}: file bytes do not match the declared static raster type`,
        );
    }
    if (info.exif || info.xmp || info.iptc)
        throw new Error(
            `${label}: remove EXIF, XMP and IPTC data before approval`,
        );
}

interface Inputs {
    catalogue: string;
    editorial: string;
    assets: string;
    site: string;
    publicDir: string;
    mode: CatalogueSource;
}
export function projectInputs(root: string, mode: CatalogueSource): Inputs {
    return {
        catalogue: join(
            root,
            mode === "fixture"
                ? "tests/fixtures/public-content.json"
                : "src/data/public-content.json",
        ),
        editorial: join(
            root,
            mode === "fixture"
                ? "tests/fixtures/editorial"
                : "src/content/editorial",
        ),
        assets: join(root, "src/assets"),
        site: join(root, "src/data/site.json"),
        publicDir: join(root, "public"),
        mode,
    };
}

export async function validateContentFiles(inputs: Inputs) {
    const passthrough = new Set([
        "favicon.png",
        "robots.txt",
        "licenses/jost-OFL.txt",
        "licenses/cormorant-garamond-OFL.txt",
    ]);
    const publicFiles = await listedFiles(
        inputs.publicDir,
        inputs.publicDir,
        "public",
    );
    if (
        publicFiles.length !== passthrough.size ||
        publicFiles.some((file) => !passthrough.has(file))
    ) {
        throw new Error(
            "public: only the reviewed favicon, robots and font licence files may be copied directly",
        );
    }
    const filename = basename(inputs.catalogue);
    const catalogue = validateCatalogue(await readJson(inputs.catalogue), {
        filename,
        mode: inputs.mode,
    });
    const settings = validateSettings(
        await readJson(inputs.site),
        basename(inputs.site),
    );
    const urls = new Set(catalogue.externalLinks.map((link) => link.url));
    for (const [index, link] of (inputs.mode === "public"
        ? (settings.contact?.social ?? [])
        : []
    ).entries()) {
        if (!urls.has(link.url))
            throw new Error(
                `${basename(inputs.site)}: contact.social.${index}.url: missing explicitly approved external URL`,
            );
    }
    const routes = new Set<string>([
        ...publicPages,
        ...catalogue.entries.map((entry) => `/${identifier(entry)}`),
        ...catalogue.policies.map((policy) => `/${policy.slug}`),
    ]);
    const markdown = new Set(
        catalogue.entries.flatMap((entry) =>
            entry.editorial ? [`${entry.editorial}.md`] : [],
        ),
    );
    const editorial = await readdir(inputs.editorial, {
        withFileTypes: true,
    }).catch(() => {
        throw new Error(
            "editorial: cannot read the approved Markdown directory",
        );
    });
    for (const entry of editorial) {
        if (entry.name === ".gitkeep" && entry.isFile()) continue;
        if (!entry.isFile() || !markdown.delete(entry.name)) {
            throw new Error(
                "editorial: unexpected file or a Markdown document without an approved journal reference",
            );
        }
        validateMarkdown(
            await readFile(join(inputs.editorial, entry.name), "utf8"),
            `editorial/${entry.name}`,
            routes,
            urls,
        );
    }
    if (markdown.size)
        throw new Error(
            `${filename}: editorial: approved journal references a missing Markdown file`,
        );

    const root = await realpath(inputs.assets).catch(() => {
        throw new Error("assets: cannot read the approved raster directory");
    });
    if (inputs.mode === "public") {
        const discovered = await listedFiles(
            root,
            join(root, "approved"),
            "src/assets/approved",
        );
        const listed = new Set(catalogue.media.map((item) => item.asset));
        if (discovered.some((file) => !listed.has(file))) {
            throw new Error(
                "src/assets/approved: file has no approved media manifest entry",
            );
        }
    }
    for (const [index, item] of catalogue.media.entries()) {
        await validateImage(
            root,
            item.asset,
            `${filename}: media.${index}.asset`,
        );
    }

    return {
        entries: catalogue.entries.length,
        faqs: catalogue.faqs.length,
        testimonials: catalogue.testimonials.length,
        policies: catalogue.policies.length,
        categories: catalogue.categories.length,
        media: catalogue.media.length,
        aliases: catalogue.aliases.length,
        articles: editorial.filter((entry) => entry.name.endsWith(".md"))
            .length,
        generatedPublicRoutes: routes.size,
    };
}
