# Enquiry privacy and data flow

1. The static page loads a projection of the public service and package catalogue. Only public catalogue slugs enter TheLeyria enquiry links.
2. The browser holds name, date, location and optional notes in the page controls. Review renders the generated text in the document. The form prevents default submission and starts disabled until JavaScript attaches the handlers. Personal controls have no form names. The page clears personal fields and review text when leaving it.
3. With an approved handoff enabled, the customer presses Continue to WhatsApp to transfer the displayed message as the click-to-chat URL payload. The destination is fixed to the verified configuration. The link omits the TheLeyria referrer. WhatsApp may retain the URL or message data under its own policies.
4. The customer can edit the message and decides whether to send it in WhatsApp.

The site adds no cookie, browser storage, submission endpoint, analytics or logging of enquiry content. Browser behaviour and third-party data retention are outside the application. The ordinary build omits the test recipient and has no live WhatsApp control.

## Draft notice for owner approval

> Continuing opens WhatsApp with the details shown in your review. WhatsApp receives those details when it opens. You decide whether to send the message.

This wording was used only in the isolated test configuration. Final legal publication and activation require separate owner approval.
