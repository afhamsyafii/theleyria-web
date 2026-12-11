import { defineCollection } from "astro:content";
import { glob } from "astro/loaders";
import { z } from "astro/zod";

const editorial = defineCollection({
    loader: glob({
        base:
            process.env.THELEYRIA_FIXTURE_BUILD === "1"
                ? "./tests/fixtures/editorial"
                : "./src/content/editorial",
        pattern: "**/*.md",
    }),
    schema: z.strictObject({
        title: z.string().min(1),
        description: z.string().min(1),
    }),
});

export const collections = { editorial };
