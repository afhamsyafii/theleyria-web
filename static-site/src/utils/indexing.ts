export function indexingMode(
    requested: string | undefined,
    fixtures: boolean,
    site: {
        canonicalOrigin: string | null;
        indexingApproval?: "owner-approved";
    },
    workersBranch?: string,
) {
    if (requested !== undefined && requested !== "production")
        throw new Error("Unrecognised THELEYRIA_INDEXING mode");
    if (requested === "production") {
        if (fixtures) throw new Error("Fixture builds cannot enable indexing");
        if (!site.canonicalOrigin || site.indexingApproval !== "owner-approved")
            throw new Error(
                "Production indexing requires a verified HTTPS canonical origin and owner approval",
            );
        if (workersBranch && workersBranch !== "main")
            throw new Error(
                "Production indexing is restricted to Workers Builds main.",
            );
        return "production";
    }
    return fixtures ? "fixture" : "preview";
}
