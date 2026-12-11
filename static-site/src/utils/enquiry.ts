export type Coverage = "one-event" | "two-events" | "engagement";

export interface EnquiryCatalogue {
    services: { slug: string; title: string; wedding: boolean }[];
    packages: {
        slug: string;
        title: string;
        service: string;
        coverage: Coverage;
        tier?: string;
        price?: { label: string; mode: "starting" | "exact" | "quotation" };
    }[];
}

export const coverageLabels = {
    "one-event": "One event · Akad Nikah or Reception",
    "two-events": "Two events · Akad Nikah and Reception",
    engagement: "Engagement",
} as const;

export const enquiryLimits = { name: 100, location: 160, notes: 800 } as const;

export function enquirySelection(
    catalogue: EnquiryCatalogue,
    params: URLSearchParams,
) {
    const services = params.getAll("service");
    const packages = params.getAll("package");
    const service = catalogue.services.find(
        (item) => item.slug === services[0],
    );
    const selectedPackage = catalogue.packages.find(
        (item) => item.slug === packages[0],
    );
    if (
        services.length > 1 ||
        packages.length > 1 ||
        (services.length && !service) ||
        (packages.length &&
            (!selectedPackage ||
                (service && selectedPackage.service !== service.slug)))
    ) {
        return {
            invalid: true,
            service: "",
            package: "",
            coverage: "",
        } as const;
    }
    return {
        invalid: false,
        service: selectedPackage?.service ?? service?.slug ?? "",
        package: selectedPackage?.slug ?? "",
        coverage: selectedPackage?.coverage ?? "",
    };
}

export function validEventDate(date: string) {
    if (!/^[1-9]\d{3}-\d{2}-\d{2}$/.test(date)) return false;
    const parsed = new Date(date);
    return (
        Number.isFinite(parsed.getTime()) &&
        parsed.toISOString().slice(0, 10) === date
    );
}

export function enquiryMessage(details: {
    name: string;
    date: string;
    location: string;
    notes: string;
    service?: EnquiryCatalogue["services"][number];
    coverage?: Coverage;
    package?: EnquiryCatalogue["packages"][number];
}) {
    const {
        name,
        date,
        location,
        notes,
        service,
        coverage,
        package: selectedPackage,
    } = details;
    return [
        "Hi TheLeyria!",
        "",
        "I would like to enquire about your photography or videography services.",
        "",
        `Name: ${name}`,
        `Event date: ${date || "Not yet confirmed"}`,
        `Location: ${location}`,
        ...(service ? [`Service: ${service.title}`] : []),
        ...(coverage ? [`Coverage: ${coverageLabels[coverage]}`] : []),
        ...(selectedPackage ? [`Package: ${selectedPackage.title}`] : []),
        ...(selectedPackage?.price
            ? [
                  selectedPackage.price.mode === "starting"
                      ? `Starting price: ${selectedPackage.price.label.replace(/^From /, "")}`
                      : `Price: ${selectedPackage.price.label}`,
              ]
            : []),
        ...(notes ? ["", "Additional requirements:", notes] : []),
        "",
        "May I check your availability and request a final quotation?",
        "",
        "Thank you.",
    ].join("\n");
}

export const internationalRecipient = /^\+[1-9]\d{7,14}$/;

export function whatsappHref(recipient: string, message: string) {
    if (!internationalRecipient.test(recipient)) return undefined;
    const url = new URL(`https://wa.me/${recipient.slice(1)}`);
    url.searchParams.set("text", message);
    return url.href;
}
