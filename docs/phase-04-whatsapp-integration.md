# WhatsApp integration and activation

The ordinary site settings have no verified WhatsApp recipient. The contact page permits local preparation and review and omits the handoff control in that state.

## Activation after owner approval

1. Verify the international business number with the owner and record approval for the number and customer-facing notice.
2. In `static-site/src/data/site.json`, set the approved public `contact.whatsapp` in international format with a leading plus. Set `contact.whatsappHandoff.approval` to `public` and `contact.whatsappHandoff.privacyNotice` to the approved text. The enclosing contact record also requires `approval: "public"`.
3. Run the read-only settings/content validation and the static regression suite. In an authorized review, confirm the destination on a real device before enabling a release. The customer controls Send in WhatsApp.
4. To withdraw the handoff, remove `contact.whatsappHandoff`, rebuild and follow the separately approved deployment and cache withdrawal process.

The settings validator requires approval, nonblank bounded privacy copy and a syntactically valid number. Administrative verification of business ownership happens outside the site. A configured public number alone leaves the handoff disabled. The fixtures use a reserved North American fictional number from isolated test settings. Browser tests intercept the navigation before network access.

The typed utility constructs an HTTPS `wa.me` URL with the validated number and encodes message text via URL search parameters. The contact page only constructs it after the customer presses Continue to WhatsApp on the review. It uses a no-referrer link. Query parameters are limited to approved service and package context. Package price and coverage come from the allowlisted projection of eligible catalogue fields, and only starting prices enter this message.
