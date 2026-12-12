import { expect, test, type Page } from "@playwright/test";
import { readFile } from "node:fs/promises";
import type { Catalogue } from "../src/content-model/schema";
import { validEventDate, whatsappHref } from "../src/utils/enquiry";

const content = JSON.parse(
    await readFile("src/data/public-content.json", "utf8"),
) as Catalogue;
const fixture = JSON.parse(
    await readFile("tests/fixtures/enquiry-contact.json", "utf8"),
) as {
    whatsapp: string;
    whatsappHandoff: { privacyNotice: string };
};
const fixtureURL = "http://127.0.0.1:4324";
const services = content.entries.filter(
    (item) => item.collection === "services",
);
const packages = content.entries.filter(
    (item) => item.collection === "packages",
);
const money = (amount: string) => amount.replace(/\B(?=(\d{3})+\.)/g, ",");

for (const item of packages) {
    test(`approved package preselection and price: ${item.slug}`, async ({
        page,
    }) => {
        await page.goto(`/packages/${item.slug}`);
        await page
            .getByRole("link", { name: "Enquire about this package" })
            .click();
        await expect(page.getByLabel("Interested service")).toHaveValue(
            item.service!,
        );
        await expect(page.getByLabel("Preferred package")).toHaveValue(
            item.slug,
        );
        await expect(page.locator("[data-selection-price]")).toHaveText(
            `From MYR ${money(item.price!.amount)}`,
        );
        await expect(
            page.getByText(
                "Final quotations are subject to confirmed event requirements.",
            ),
        ).toBeVisible();
        if (item.eventCoverage === "engagement") {
            await expect(page.getByLabel("Event coverage")).toBeHidden();
        } else {
            await expect(page.getByLabel("Event coverage")).toHaveValue(
                item.eventCoverage!,
            );
        }
    });
}

for (const item of services) {
    test(`service page enquiry preselection: ${item.slug}`, async ({
        page,
    }) => {
        await page.goto(`/services/${item.slug}`);
        await page
            .getByRole("link", { name: "Enquire about this service" })
            .click();
        await expect(page.getByLabel("Interested service")).toHaveValue(
            item.slug,
        );
        const wedding = item.serviceType!.startsWith("wedding");
        if (wedding)
            await expect(page.getByLabel("Event coverage")).toBeVisible();
        else await expect(page.getByLabel("Event coverage")).toBeHidden();
        await expect(
            page.getByLabel("Preferred package").locator("option"),
        ).toHaveCount(wedding ? 7 : 2);
    });
}

test("service, package and event changes always resolve an approved combination", async ({
    page,
}) => {
    await page.goto("/contact");
    const service = page.getByLabel("Interested service");
    const coverage = page.getByLabel("Event coverage");
    const preferred = page.getByLabel("Preferred package");
    await service.selectOption("wedding-photography");
    await coverage.selectOption("one-event");
    await expect(preferred.locator("option")).toHaveCount(4);
    await preferred.selectOption("wedding-photography-one-event-basic");
    await expect(page.locator("[data-selection-price]")).toHaveText(
        "From MYR 1,100.00",
    );
    await coverage.selectOption("two-events");
    await expect(preferred).toHaveValue("");
    await expect(page.locator("[data-selection-price]")).toBeHidden();
    await preferred.selectOption("wedding-photography-two-events-exclusive");
    await expect(page.locator("[data-selection-price]")).toHaveText(
        "From MYR 2,500.00",
    );
    await service.selectOption("engagement-videography");
    await expect(coverage).toBeHidden();
    await expect(preferred).toHaveValue("engagement-videography");
    await expect(page.locator("[data-selection-price]")).toHaveText(
        "From MYR 1,200.00",
    );
    await service.selectOption("");
    await expect(preferred).toBeHidden();
    await expect(page.locator("[data-selection-price]")).toBeHidden();
});

test("invalid, mismatched and duplicate context returns to a general enquiry", async ({
    page,
}) => {
    for (const query of [
        "package=withdrawn&price=1",
        "service=unlisted",
        "service=wedding-videography&package=engagement-photography",
        "service=wedding-photography&service=wedding-photography",
        "package=engagement-photography&package=engagement-videography",
    ]) {
        await page.goto(`/contact?${query}`);
        await expect(page.getByText(/could not be selected/)).toBeVisible();
        await expect(page.getByLabel("Interested service")).toHaveValue("");
        await expect(page.locator("[data-selection-price]")).toBeHidden();
    }
    await page.goto(
        "/contact?service=engagement-photography&package=engagement-photography&price=1&recipient=300",
    );
    await expect(page.locator("[data-selection-price]")).toHaveText(
        "From MYR 800.00",
    );
    await expect(page.getByText(/could not be selected/)).toHaveCount(0);
});

async function fillEnquiry(page: Page) {
    await page.getByLabel("Your name").fill("Ain O’Connor & 李 🌿");
    await page.getByLabel("Event location").fill("Kluang & Johor");
    await page
        .getByLabel("Additional requirements")
        .fill("First line\n<em>Second line & 🌿</em>");
}

test("accessible review validates required fields and treats notes as text", async ({
    page,
}) => {
    await page.goto("/contact");
    const review = page.getByRole("button", { name: "Review enquiry message" });
    await review.click();
    await expect(page.getByLabel("Your name")).toBeFocused();
    await expect(page.getByLabel("Your name")).toHaveAttribute(
        "aria-invalid",
        "true",
    );
    await expect(page.getByRole("alert")).toHaveText("Enter your name.");
    await page.locator("#enquiry-name").evaluate((field: HTMLInputElement) => {
        field.value = "X".repeat(300);
    });
    await review.click();
    await expect(page.getByRole("alert")).toHaveText(
        "Use at most 100 characters.",
    );
    await fillEnquiry(page);
    await review.click();
    await expect(
        page.getByRole("heading", { name: "Review your message" }),
    ).toBeFocused();
    const message = page.locator("[data-message]");
    await expect(message).toContainText("Event date: Not yet confirmed");
    await expect(message).toContainText("<em>Second line & 🌿</em>");
    await expect(message.locator("em")).toHaveCount(0);
    await page.getByRole("button", { name: "Edit enquiry" }).click();
    await expect(review).toBeFocused();
    await expect(page.getByLabel("Your name")).toHaveValue(
        "Ain O’Connor & 李 🌿",
    );
    await page.goto("/packages");
    await page.goBack();
    await expect(page.getByLabel("Your name")).toHaveValue("");
});

test("isolated recipient opens only after review and explicit consent to continue", async ({
    page,
}) => {
    const external: string[] = [];
    let referrer: string | undefined;
    await page.route("https://wa.me/**", async (route) => {
        external.push(route.request().url());
        referrer = route.request().headers()["referer"];
        await route.abort();
    });
    await page.goto(
        `${fixtureURL}/contact?package=phase-02-fixture-packages&recipient=99999&price=1`,
    );
    await expect(
        page.getByText(fixture.whatsappHandoff.privacyNotice),
    ).toBeVisible();
    await fillEnquiry(page);
    await page.locator("#enquiry-date").fill("2028-02-29");
    await page.getByRole("button", { name: "Review enquiry message" }).click();
    await expect(page.locator("[data-message]")).toContainText(
        "Starting price: MYR 1,200.00",
    );
    expect(external).toEqual([]);
    await page.getByRole("button", { name: "Continue to WhatsApp" }).click();
    await expect.poll(() => external.length).toBe(1);
    const url = new URL(external[0]);
    expect(url.origin).toBe("https://wa.me");
    expect(url.pathname).toBe(`/${fixture.whatsapp.slice(1)}`);
    expect(url.searchParams.get("text")).toContain(
        "Name: Ain O’Connor & 李 🌿",
    );
    expect(url.searchParams.get("text")).toContain("Event date: 2028-02-29");
    expect(url.searchParams.get("text")).toContain(
        "Coverage: One event · Akad Nikah or Reception",
    );
    expect(url.searchParams.get("text")).toContain(
        "First line\n<em>Second line & 🌿</em>",
    );
    expect(referrer).toBeUndefined();
    expect(page.url()).not.toContain("Ain");
});

test("recipient and calendar helpers reject unsafe or malformed values", () => {
    for (const recipient of [
        "",
        "6012345678",
        "+1234",
        "+12025550123?text=override",
        "https://example.com",
    ]) {
        expect(whatsappHref(recipient, "test")).toBeUndefined();
    }
    for (const date of ["2026-02-29", "2028-13-01", "2028-2-1", "2028-09-31"]) {
        expect(validEventDate(date)).toBe(false);
    }
    expect(validEventDate("2028-02-29")).toBe(true);
});

test("without JavaScript personal controls are inert and approved content stays readable", async ({
    browser,
}) => {
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    try {
        await page.goto("http://127.0.0.1:4321/contact");
        await expect(page.getByLabel("Your name")).toBeDisabled();
        await expect(
            page.getByRole("button", { name: "Review enquiry message" }),
        ).toBeDisabled();
        await expect(page.getByText(/Turn on JavaScript/)).toBeVisible();
        await page.goto("http://127.0.0.1:4321/packages");
        await expect(
            page.getByRole("heading", { name: "Room for what matters." }),
        ).toBeVisible();
        await page.goto(`${fixtureURL}/faq`);
        await page.locator("main summary").click();
        await expect(
            page.getByText(
                "This answer exists only in the isolated test build.",
            ),
        ).toBeVisible();
        await page.goto(`${fixtureURL}/portfolio/phase-02-fixture-portfolio`);
        await expect(page.locator("main figure img").first()).toBeVisible();
        await expect(
            page.getByRole("button", { name: /Enlarge photo/ }),
        ).toHaveCount(0);
    } finally {
        await context.close();
    }
});

for (const width of [320, 375, 390, 430, 768, 1024, 1280, 1440, 1920]) {
    test(`enquiry selection and message review at ${width}px`, async ({
        page,
    }) => {
        await page.setViewportSize({ width, height: 850 });
        await page.goto(
            "/contact?package=wedding-videography-two-events-exclusive",
        );
        await fillEnquiry(page);
        await expect(page.locator("[data-selection-price]")).toHaveText(
            "From MYR 2,700.00",
        );
        expect(
            await page.evaluate(() => document.documentElement.scrollWidth),
        ).toBeLessThanOrEqual(width);
        await page
            .getByRole("button", { name: "Review enquiry message" })
            .click();
        await expect(page.locator("[data-message]")).toContainText(
            "MYR 2,700.00",
        );
        expect(
            await page.evaluate(() => document.documentElement.scrollWidth),
        ).toBeLessThanOrEqual(width);
    });
}
