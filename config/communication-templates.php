<?php

return json_decode(<<<'JSON'
{
  "enquiry_ack": {
    "label": "Enquiry acknowledgement",
    "subject": "We received your enquiry — {{studio_name}}",
    "body": "Hello {{customer_name}},\n\nThank you for contacting {{studio_name}}. Your enquiry reference is {{enquiry_reference}}.\n\nThe studio will review the details you shared and contact you about the next steps. An enquiry does not reserve a date or confirm a booking.\n\n{{studio_name}}\n{{studio_email}}\n{{studio_phone}}",
    "staff": false,
    "variables": [
      "customer_name",
      "enquiry_reference",
      "studio_name",
      "event_date",
      "selected_service",
      "selected_package",
      "studio_email",
      "studio_phone",
      "contact_url"
    ]
  },
  "new_enquiry": {
    "label": "New enquiry staff alert",
    "subject": "New enquiry {{enquiry_reference}}",
    "body": "New enquiry {{enquiry_reference}}\n\nName: {{customer_name}}\nEmail: {{customer_email}}\nEvent date: {{event_date}}\nVenue: {{venue}}\n\n{{selected_offerings}}\n\nCustomer message:\n{{customer_message}}\n\nReview securely: {{admin_url}}",
    "staff": true,
    "variables": [
      "customer_name",
      "enquiry_reference",
      "studio_name",
      "event_date",
      "selected_service",
      "selected_package",
      "studio_email",
      "studio_phone",
      "contact_url",
      "customer_email",
      "venue",
      "customer_message",
      "selected_offerings",
      "admin_url",
      "follow_up_date"
    ]
  },
  "booking_confirmation": {
    "label": "Booking confirmation",
    "subject": "Booking update — {{enquiry_reference}}",
    "body": "Hello {{customer_name}},\n\nThe studio calendar records your booking for {{event_date}} as confirmed. Please contact the studio if you need to discuss the details.\n\nThis message does not confirm payment or change your agreed terms.\n\n{{studio_name}}\n{{studio_email}}",
    "staff": false,
    "variables": [
      "customer_name",
      "enquiry_reference",
      "studio_name",
      "event_date",
      "selected_service",
      "selected_package",
      "studio_email",
      "studio_phone",
      "contact_url"
    ]
  },
  "booking_release": {
    "label": "Booking release",
    "subject": "Booking status update — {{enquiry_reference}}",
    "body": "Hello {{customer_name}},\n\nYour booking has been released in the studio calendar. Please contact the studio if you need clarification.\n\nThis message does not confirm any payment, refund or change to agreed terms.\n\n{{studio_name}}\n{{studio_email}}",
    "staff": false,
    "variables": [
      "customer_name",
      "enquiry_reference",
      "studio_name",
      "event_date",
      "selected_service",
      "selected_package",
      "studio_email",
      "studio_phone",
      "contact_url"
    ]
  },
  "manual_followup": {
    "label": "Manual enquiry follow-up",
    "subject": "Following up — {{enquiry_reference}}",
    "body": "Hello {{customer_name}},\n\nWe are following up on your enquiry. If you would like to discuss the next steps, please reply to the studio. This message does not reserve a date or confirm a booking.\n\n{{studio_name}}\n{{studio_email}}",
    "staff": false,
    "variables": [
      "customer_name",
      "enquiry_reference",
      "studio_name",
      "event_date",
      "selected_service",
      "selected_package",
      "studio_email",
      "studio_phone",
      "contact_url"
    ]
  },
  "quotation_cover": {
    "label": "Quotation cover message",
    "subject": "Your enquiry — {{enquiry_reference}}",
    "body": "Hello {{customer_name}},\n\nPlease contact the studio about the quotation or documents discussed with you. This message does not create a quotation, attach documents or confirm pricing.\n\n{{studio_name}}\n{{studio_email}}",
    "staff": false,
    "variables": [
      "customer_name",
      "enquiry_reference",
      "studio_name",
      "event_date",
      "selected_service",
      "selected_package",
      "studio_email",
      "studio_phone",
      "contact_url"
    ]
  },
  "staff_reminder": {
    "label": "Staff follow-up reminder",
    "subject": "Follow-up reminder — {{enquiry_reference}}",
    "body": "Follow-up for {{enquiry_reference}} is scheduled for {{follow_up_date}}.\n\nReview securely: {{admin_url}}",
    "staff": true,
    "variables": [
      "customer_name",
      "enquiry_reference",
      "studio_name",
      "event_date",
      "selected_service",
      "selected_package",
      "studio_email",
      "studio_phone",
      "contact_url",
      "customer_email",
      "venue",
      "customer_message",
      "selected_offerings",
      "admin_url",
      "follow_up_date"
    ]
  }
}
JSON, true, 512, JSON_THROW_ON_ERROR);
