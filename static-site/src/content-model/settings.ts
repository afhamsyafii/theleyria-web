import { z } from "zod";
import { text } from "./schema.ts";
import { isPublicHttps, publicPages } from "./validation.ts";

import { internationalRecipient } from "../utils/enquiry.ts";

const international = z.string().regex(internationalRecipient);
const navigation = z.strictObject({
    path: z.enum(publicPages),
    label: text,
    enabled: z.boolean().optional(),
    desktopSide: z.enum(["left", "right"]).optional(),
    desktopLabel: text.optional(),
    footerLabel: text.optional(),
    mobileOrder: z.number().int().nonnegative().optional(),
    footerOrder: z.number().int().nonnegative().optional(),
});
const https = z.string().refine(isPublicHttps);
const settings = z.strictObject({
    name: text,
    tagline: text,
    location: text,
    serviceAreas: text,
    studioDescription: z.tuple([text, text]).optional(),
    canonicalOrigin: z
        .string()
        .refine(
            (value) => isPublicHttps(value) && value === new URL(value).origin,
        )
        .nullable(),
    indexingApproval: z.literal("owner-approved").optional(),
    defaultSeo: z.strictObject({
        title: text.max(160),
        description: text.max(320),
    }),
    contact: z
        .strictObject({
            approval: z.literal("public"),
            email: z.email().optional(),
            phone: international.optional(),
            phoneDisplay: z
                .string()
                .regex(/^\+\d+(?:[ -]\d+)*$/)
                .optional(),
            enquiriesDaily: z.boolean().optional(),
            whatsapp: international.optional(),
            whatsappHandoff: z
                .strictObject({
                    approval: z.literal("public"),
                    privacyNotice: text.max(500),
                })
                .optional(),
            social: z
                .array(z.strictObject({ label: text, url: https }))
                .default([]),
        })
        .optional(),
    navigation: z.array(navigation),
});

export function validateSettings(
    input: unknown,
    filename = "src/data/site.json",
) {
    const result = settings.safeParse(input);
    if (!result.success)
        throw new Error(
            result.error.issues
                .map(
                    (issue) =>
                        `${filename}: ${issue.path.join(".") || "settings"}: ${issue.code}`,
                )
                .join("\n"),
        );
    if (
        new Set(result.data.navigation.map((item) => item.path)).size !==
        result.data.navigation.length
    ) {
        throw new Error(`${filename}: navigation: duplicate public path`);
    }
    const contact = result.data.contact;
    if (
        contact?.phoneDisplay &&
        contact.phoneDisplay.replace(/[ -]/g, "") !== contact.phone
    ) {
        throw new Error(
            `${filename}: contact.phoneDisplay must match contact.phone`,
        );
    }
    if (result.data.contact?.whatsappHandoff && !result.data.contact.whatsapp) {
        throw new Error(
            `${filename}: contact.whatsappHandoff requires a verified recipient`,
        );
    }
    if (result.data.indexingApproval && !result.data.canonicalOrigin) {
        throw new Error(
            `${filename}: indexingApproval requires a canonical origin`,
        );
    }
    return result.data;
}

export type NavigationItem = z.infer<typeof navigation>;
