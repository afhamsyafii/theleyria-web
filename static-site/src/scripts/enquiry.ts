import {
    coverageLabels,
    enquiryLimits,
    enquiryMessage,
    enquirySelection,
    validEventDate,
    whatsappHref,
    type Coverage,
    type EnquiryCatalogue,
} from "../utils/enquiry";

export function setupEnquiry() {
    const root = document.querySelector<HTMLElement>("[data-enquiry]");
    if (!root?.dataset.catalogueJson) return;
    const catalogue = JSON.parse(
        root.dataset.catalogueJson,
    ) as EnquiryCatalogue;
    const form = root.querySelector("form")!;
    const name = root.querySelector<HTMLInputElement>("#enquiry-name")!;
    const date = root.querySelector<HTMLInputElement>("#enquiry-date")!;
    const location = root.querySelector<HTMLInputElement>("#enquiry-location")!;
    const notes = root.querySelector<HTMLTextAreaElement>("#enquiry-notes")!;
    const service = root.querySelector<HTMLSelectElement>("#enquiry-service")!;
    const coverage =
        root.querySelector<HTMLSelectElement>("#enquiry-coverage")!;
    const preferred =
        root.querySelector<HTMLSelectElement>("#enquiry-package")!;
    const coverageField = root.querySelector<HTMLElement>(
        "[data-coverage-field]",
    )!;
    const packageField = root.querySelector<HTMLElement>(
        "[data-package-field]",
    )!;
    const price = root.querySelector<HTMLElement>("[data-selection-price]")!;
    const quote = root.querySelector<HTMLElement>("[data-quote-condition]")!;
    const validation = root.querySelector<HTMLElement>("[data-validation]")!;
    const feedback = root.querySelector<HTMLElement>(
        "[data-context-feedback]",
    )!;
    const review = root.querySelector<HTMLElement>("[data-review]")!;
    const message = root.querySelector<HTMLElement>("[data-message]")!;
    const heading = root.querySelector<HTMLElement>("#enquiry-review-title")!;
    const submit = form.querySelector<HTMLButtonElement>("[type=submit]")!;

    const initial = enquirySelection(
        catalogue,
        new URLSearchParams(window.location.search),
    );
    const serviceRecord = () =>
        catalogue.services.find((item) => item.slug === service.value);
    const getCoverage = (): Coverage | undefined => {
        const record = serviceRecord();
        if (!record) return undefined;
        if (!record.wedding) return "engagement";
        return coverage.value === "one-event" || coverage.value === "two-events"
            ? coverage.value
            : undefined;
    };
    const applicablePackages = () => {
        const scope = getCoverage();
        return catalogue.packages.filter(
            (item) =>
                item.service === service.value &&
                (!scope || item.coverage === scope),
        );
    };
    const selectedPackage = () =>
        applicablePackages().find((item) => item.slug === preferred.value);

    function updatePackages(wanted = preferred.value) {
        const wedding = serviceRecord()?.wedding === true;
        coverageField.hidden = !wedding;
        coverage.disabled = !wedding;
        const options = applicablePackages();
        packageField.hidden = !options.length;
        preferred.disabled = packageField.hidden;
        preferred.replaceChildren(
            new Option("Unsure", ""),
            ...options.map((item) => {
                const label = item.tier
                    ? item.tier[0].toUpperCase() + item.tier.slice(1)
                    : item.title;
                const scope = coverageLabels[item.coverage].split(" · ")[0];
                return new Option(
                    item.tier && !getCoverage() ? `${label} · ${scope}` : label,
                    item.slug,
                );
            }),
        );
        if (options.some((item) => item.slug === wanted))
            preferred.value = wanted;
        const amount = selectedPackage()?.price;
        price.textContent = amount ? `From ${amount}` : "";
        price.hidden = !amount;
        quote.hidden = !amount;
    }

    function restoreContext() {
        service.value = initial.service;
        coverage.value =
            initial.coverage === "engagement" ? "" : initial.coverage;
        const options = applicablePackages();
        updatePackages(
            initial.package ||
                (!serviceRecord()?.wedding && options.length === 1
                    ? options[0].slug
                    : ""),
        );
    }

    service.addEventListener("change", () => {
        coverage.value = "";
        const options = applicablePackages();
        updatePackages(
            !serviceRecord()?.wedding && options.length === 1
                ? options[0].slug
                : "",
        );
    });
    coverage.addEventListener("change", () => updatePackages());
    preferred.addEventListener("change", () => {
        const selected = selectedPackage();
        if (selected && selected.coverage !== "engagement")
            coverage.value = selected.coverage;
        updatePackages();
    });

    const textFields = [
        [name, enquiryLimits.name, "Enter your name."],
        [location, enquiryLimits.location, "Enter the event location."],
        [notes, enquiryLimits.notes, ""],
    ] as const;

    for (const field of [
        name,
        date,
        location,
        notes,
        service,
        coverage,
        preferred,
    ]) {
        field.addEventListener("input", () => {
            field.setCustomValidity("");
            field.removeAttribute("aria-invalid");
        });
    }

    form.addEventListener("submit", (event) => {
        event.preventDefault();
        for (const [field, limit, required] of textFields) {
            const value = field.value.trim();
            field.setCustomValidity(
                value.length > limit
                    ? `Use at most ${limit} characters.`
                    : value
                      ? ""
                      : required,
            );
        }
        date.setCustomValidity(
            date.validity.badInput ||
                (date.value && !validEventDate(date.value))
                ? "Enter a valid event date or leave it blank."
                : "",
        );
        const chosenService = serviceRecord();
        const scope = getCoverage();
        const chosenPackage = selectedPackage();
        service.setCustomValidity(
            service.value && !chosenService
                ? "Choose a listed service or select Unsure."
                : "",
        );
        coverage.setCustomValidity(
            coverage.value && chosenService?.wedding && !scope
                ? "Choose a listed event coverage or select Undecided."
                : "",
        );
        preferred.setCustomValidity(
            preferred.value && !chosenPackage
                ? "Choose a package for the selected service or select Unsure."
                : "",
        );
        const invalid = [
            name,
            date,
            location,
            service,
            coverage,
            preferred,
            notes,
        ].filter((field) => field.willValidate && !field.validity.valid);
        if (invalid.length) {
            for (const field of invalid)
                field.setAttribute("aria-invalid", "true");
            validation.textContent = invalid[0].validationMessage;
            validation.hidden = false;
            invalid[0].focus();
            invalid[0].reportValidity();
            return;
        }
        validation.hidden = true;
        validation.textContent = "";
        message.textContent = enquiryMessage({
            name: name.value.trim(),
            date: date.value,
            location: location.value.trim(),
            notes: notes.value.trim(),
            service: chosenService,
            coverage: chosenPackage?.coverage ?? scope,
            package: chosenPackage,
        });
        review.hidden = false;
        form.hidden = true;
        heading.focus();
    });

    root.querySelector("[data-edit]")?.addEventListener("click", () => {
        review.hidden = true;
        form.hidden = false;
        message.textContent = "";
        submit.focus();
    });

    root.querySelector("[data-continue]")?.addEventListener("click", () => {
        const href = whatsappHref(
            root.dataset.recipient ?? "",
            message.textContent ?? "",
        );
        if (!href || review.hidden) return;
        const link = document.createElement("a");
        link.href = href;
        link.rel = "noreferrer";
        link.referrerPolicy = "no-referrer";
        link.click();
    });

    window.addEventListener("pagehide", () => {
        form.reset();
        validation.hidden = true;
        validation.textContent = "";
        review.hidden = true;
        form.hidden = false;
        message.textContent = "";
        for (const field of [
            name,
            date,
            location,
            notes,
            service,
            coverage,
            preferred,
        ]) {
            field.setCustomValidity("");
            field.removeAttribute("aria-invalid");
        }
        restoreContext();
    });

    restoreContext();
    if (initial.invalid) {
        feedback.textContent =
            "That service or package could not be selected. You can choose from the options below.";
        feedback.hidden = false;
    }
    form.querySelector("fieldset")!.disabled = false;
}
