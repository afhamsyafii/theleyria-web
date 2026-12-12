const assets = import.meta.glob<ImageMetadata>(
    "../assets/approved/**/*.{avif,webp,jpg,jpeg,png}",
    { eager: true, import: "default" },
);

export const approvedPhoto = (asset: string) => assets[`../assets/${asset}`];
