import { defineCollection } from "astro:content";
import { glob } from "astro/loaders";
import { z } from "zod";

const editorial = defineCollection({
    loader: glob({
        base:
            process.env.THELEYRIA_FIXTURE_BUILD === "1"
                ? "./tests/fixtures/editorial"
                : "./src/content/editorial",
        pattern: "**/*.md",
    }),
    schema: z.strictObject({}),
});

export const collections = { editorial };
