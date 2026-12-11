import { fileURLToPath, URL } from "node:url";
import { parseArgs } from "node:util";
import process from "node:process";
import console from "node:console";
import {
    projectInputs,
    validateContentFiles,
} from "../src/content-model/files.ts";

try {
    const { values } = parseArgs({
        options: {
            catalogue: { type: "string" },
            editorial: { type: "string" },
            assets: { type: "string" },
            site: { type: "string" },
        },
    });
    const root = fileURLToPath(new URL("../", import.meta.url));
    const result = await validateContentFiles({
        ...projectInputs(root, "public"),
        ...values,
    });
    console.log(
        JSON.stringify(
            { status: "valid", mode: "dry-run", ...result },
            null,
            2,
        ),
    );
} catch (error) {
    console.error(
        error instanceof Error ? error.message : "Content validation failed.",
    );
    process.exitCode = 1;
}
