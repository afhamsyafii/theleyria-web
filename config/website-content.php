<?php

// Stable component keys; layouts, ordering and source photography are not editable.
return json_decode(<<<'JSON'
{
  "home": {
    "label": "Homepage",
    "path": "/",
    "legal": false,
    "fields": {
      "featured_story_label": {
        "label": "Featured Story Label",
        "type": "text",
        "fallback": "Featured wedding story",
        "max": 1000
      },
      "featured_story_cta": {
        "label": "Featured Story Cta",
        "type": "text",
        "fallback": "Read the full story",
        "max": 1000
      },
      "featured_story_quote": {
        "label": "Featured Story Quote",
        "type": "text",
        "fallback": "“We watch more than we direct.”",
        "max": 1000
      },
      "stories_label": {
        "label": "Stories Label",
        "type": "text",
        "fallback": "Wedding Stories",
        "max": 1000
      },
      "stories_heading": {
        "label": "Stories Heading",
        "type": "text",
        "fallback": "Whole days, told",
        "max": 1000
      },
      "stories_heading_emphasis": {
        "label": "Stories Heading Emphasis",
        "type": "text",
        "fallback": "properly",
        "max": 1000
      },
      "stories_intro": {
        "label": "Stories Intro",
        "type": "text",
        "fallback": "Longer edits with the context that single images can't carry.",
        "max": 1000
      },
      "stories_cta": {
        "label": "Stories Cta",
        "type": "text",
        "fallback": "Read all stories",
        "max": 1000
      },
      "testimonials_label": {
        "label": "Testimonials Label",
        "type": "text",
        "fallback": "Kind words",
        "max": 1000
      },
      "testimonials_heading": {
        "label": "Testimonials Heading",
        "type": "text",
        "fallback": "What couples",
        "max": 1000
      },
      "testimonials_heading_emphasis": {
        "label": "Testimonials Heading Emphasis",
        "type": "text",
        "fallback": "say",
        "max": 1000
      },
      "testimonials_intro": {"label": "Testimonials introduction", "type": "text", "fallback": "Shared with client permission.", "max": 1000},
      "hero_p_1": {
        "label": "Hero P 1",
        "type": "text",
        "fallback": "Wedding Photography · Kluang, Johor",
        "max": 1000
      },
      "hero_p_2": {
        "label": "Hero P 2",
        "type": "text",
        "fallback": "&",
        "max": 1000
      },
      "hero_p_3": {
        "label": "Hero P 3",
        "type": "text",
        "fallback": "Beyond",
        "max": 1000
      },
      "hero_h1_1": {
        "label": "Hero H1 1",
        "type": "text",
        "fallback": "The moments between",
        "max": 1000
      },
      "hero_span_1": {
        "label": "Hero Span 1",
        "type": "text",
        "fallback": "the moments",
        "max": 1000
      },
      "hero_h1_2": {
        "label": "Hero H1 2",
        "type": "text",
        "fallback": "you planned.",
        "max": 1000
      },
      "hero_p_4": {
        "label": "Hero P 4",
        "type": "text",
        "fallback": "Candid, emotional wedding photography for couples in Kluang, Johor and\n                        across Malaysia. We watch more than we direct — and the gallery shows it.",
        "max": 1000
      },
      "hero_a_1": {
        "label": "Hero A 1",
        "type": "text",
        "fallback": "Book a Session",
        "max": 1000
      },
      "hero_a_2": {
        "label": "Hero A 2",
        "type": "text",
        "fallback": "View Portfolio",
        "max": 1000
      },
      "hero_p_5": {
        "label": "Hero P 5",
        "type": "text",
        "fallback": "Documentary · Editorial · Cinematic",
        "max": 1000
      },
      "hero_a_3": {
        "label": "Hero A 3",
        "type": "text",
        "fallback": "Enquire on Whatsapp",
        "max": 1000
      },
      "at_a_glance_p_1": {
        "label": "At A Glance P 1",
        "type": "text",
        "fallback": "Based in",
        "max": 1000
      },
      "at_a_glance_p_2": {
        "label": "At A Glance P 2",
        "type": "text",
        "fallback": "Kluang, Johor",
        "max": 1000
      },
      "at_a_glance_p_3": {
        "label": "At A Glance P 3",
        "type": "text",
        "fallback": "Available",
        "max": 1000
      },
      "at_a_glance_p_4": {
        "label": "At A Glance P 4",
        "type": "text",
        "fallback": "Malaysia",
        "max": 1000
      },
      "at_a_glance_p_5": {
        "label": "At A Glance P 5",
        "type": "text",
        "fallback": "Singapore",
        "max": 1000
      },
      "at_a_glance_p_6": {
        "label": "At A Glance P 6",
        "type": "text",
        "fallback": "Weddings a Year",
        "max": 1000
      },
      "at_a_glance_p_7": {
        "label": "At A Glance P 7",
        "type": "text",
        "fallback": "Commemorate to Memories",
        "max": 1000
      },
      "philosophy_p_1": {
        "label": "Philosophy P 1",
        "type": "text",
        "fallback": "Our philosophy",
        "max": 1000
      },
      "philosophy_h2_1": {
        "label": "Philosophy H2 1",
        "type": "text",
        "fallback": "The moments between",
        "max": 1000
      },
      "philosophy_h2_2": {
        "label": "Philosophy H2 2",
        "type": "text",
        "fallback": "are the",
        "max": 1000
      },
      "philosophy_span_1": {
        "label": "Philosophy Span 1",
        "type": "text",
        "fallback": "whole story",
        "max": 1000
      },
      "philosophy_h2_3": {
        "label": "Philosophy H2 3",
        "type": "text",
        "fallback": ".",
        "max": 1000
      },
      "philosophy_p_2": {
        "label": "Philosophy P 2",
        "type": "text",
        "fallback": "A wedding is remembered in fragments — the glance across\n                                the dewan, the grandmother straightening a veil, the five\n                                quiet minutes before six hundred guests arrive. TheLeyria\n                                exists to hold on to those. We photograph the celebration\n                                you planned, and everything that happened around it.",
        "max": 1000
      },
      "philosophy_a_1": {
        "label": "Philosophy A 1",
        "type": "text",
        "fallback": "More About the Studio",
        "max": 1000
      },
      "selected_work_p_1": {
        "label": "Selected Work P 1",
        "type": "text",
        "fallback": "Selected work",
        "max": 1000
      },
      "selected_work_h2_1": {
        "label": "Selected Work H2 1",
        "type": "text",
        "fallback": "Frames from recent",
        "max": 1000
      },
      "selected_work_span_1": {
        "label": "Selected Work Span 1",
        "type": "text",
        "fallback": "seasons",
        "max": 1000
      },
      "selected_work_p_2": {
        "label": "Selected Work P 2",
        "type": "text",
        "fallback": "A short edit from weddings, pre-weddings and engagements\n                        across Johor and beyond.",
        "max": 1000
      },
      "selected_work_a_1": {
        "label": "Selected Work A 1",
        "type": "text",
        "fallback": "Explore the Full Portfolio",
        "max": 1000
      },
      "enquiry_p_1": {
        "label": "Enquiry P 1",
        "type": "text",
        "fallback": "Dates go quickly",
        "max": 1000
      },
      "enquiry_h2_1": {
        "label": "Enquiry H2 1",
        "type": "text",
        "fallback": "Tell us your wedding date — we'll confirm in a day.",
        "max": 1000
      },
      "enquiry_p_2": {
        "label": "Enquiry P 2",
        "type": "text",
        "fallback": "Grab your preferred date, and we'll get back to you within 24 hours.",
        "max": 1000
      },
      "enquiry_a_1": {
        "label": "Enquiry A 1",
        "type": "text",
        "fallback": "Whatsapp Us",
        "max": 1000
      },
      "investment_p_1": {
        "label": "Investment P 1",
        "type": "text",
        "fallback": "Investment",
        "max": 1000
      },
      "investment_h2_1": {
        "label": "Investment H2 1",
        "type": "text",
        "fallback": "Three ways to be",
        "max": 1000
      },
      "investment_span_1": {
        "label": "Investment Span 1",
        "type": "text",
        "fallback": "photographed",
        "max": 1000
      },
      "investment_h2_2": {
        "label": "Investment H2 2",
        "type": "text",
        "fallback": ".",
        "max": 1000
      },
      "investment_p_2": {
        "label": "Investment P 2",
        "type": "text",
        "fallback": "From an intimate akad nikah to multi-day celebrations with film coverage. Every\n                            package includes a private online gallery and edits done in-house.",
        "max": 1000
      },
      "investment_a_1": {
        "label": "Investment A 1",
        "type": "text",
        "fallback": "See Packages",
        "max": 1000
      },
      "investment_a_2": {
        "label": "Investment A 2",
        "type": "text",
        "fallback": "&",
        "max": 1000
      },
      "investment_a_3": {
        "label": "Investment A 3",
        "type": "text",
        "fallback": "Pricing",
        "max": 1000
      },
      "coverage_p_1": {
        "label": "Coverage P 1",
        "type": "text",
        "fallback": "Where we shoot",
        "max": 1000
      },
      "coverage_h2_1": {
        "label": "Coverage H2 1",
        "type": "text",
        "fallback": "Wedding photography in",
        "max": 1000
      },
      "coverage_span_1": {
        "label": "Coverage Span 1",
        "type": "text",
        "fallback": "Kluang, Johor",
        "max": 1000
      },
      "coverage_h2_2": {
        "label": "Coverage H2 2",
        "type": "text",
        "fallback": "— and beyond.",
        "max": 1000
      },
      "coverage_p_2": {
        "label": "Coverage P 2",
        "type": "text",
        "fallback": "TheLeyria is a Kluang-based wedding photography studio covering Malay,\n                            Chinese and mixed-culture weddings across Johor. Because we live here, we\n                            plan around the weather, the traffic and the way afternoon light falls in the\n                            venues you're considering — not a generic timeline.",
        "max": 1000
      },
      "coverage_p_3": {
        "label": "Coverage P 3",
        "type": "text",
        "fallback": "Travel within Johor is included in every package. Melaka, Kuala Lumpur and\n                            Singapore are quoted on request.",
        "max": 1000
      },
      "coverage_a_1": {
        "label": "Coverage A 1",
        "type": "text",
        "fallback": "Check your date",
        "max": 1000
      },
      "coverage_p_4": {
        "label": "Coverage P 4",
        "type": "text",
        "fallback": "01",
        "max": 1000
      },
      "coverage_h3_1": {
        "label": "Coverage H3 1",
        "type": "text",
        "fallback": "Kluang",
        "max": 1000
      },
      "coverage_p_5": {
        "label": "Coverage P 5",
        "type": "text",
        "fallback": "Home base. Garden akad nikah, family homes along Jalan Mersing and the rain-tree light we know hour by hour.",
        "max": 1000
      },
      "coverage_p_6": {
        "label": "Coverage P 6",
        "type": "text",
        "fallback": "02",
        "max": 1000
      },
      "coverage_h3_2": {
        "label": "Coverage H3 2",
        "type": "text",
        "fallback": "Johor Bahru",
        "max": 1000
      },
      "coverage_h3_3": {
        "label": "Coverage H3 3",
        "type": "text",
        "fallback": "&",
        "max": 1000
      },
      "coverage_h3_4": {
        "label": "Coverage H3 4",
        "type": "text",
        "fallback": "Iskandar",
        "max": 1000
      },
      "coverage_p_7": {
        "label": "Coverage P 7",
        "type": "text",
        "fallback": "Hotel ballrooms, waterfront receptions and same-day city portraits — under an hour and a half from the studio.",
        "max": 1000
      },
      "coverage_p_8": {
        "label": "Coverage P 8",
        "type": "text",
        "fallback": "03",
        "max": 1000
      },
      "coverage_h3_5": {
        "label": "Coverage H3 5",
        "type": "text",
        "fallback": "Batu Pahat",
        "max": 1000
      },
      "coverage_h3_6": {
        "label": "Coverage H3 6",
        "type": "text",
        "fallback": "&",
        "max": 1000
      },
      "coverage_h3_7": {
        "label": "Coverage H3 7",
        "type": "text",
        "fallback": "Muar",
        "max": 1000
      },
      "coverage_p_9": {
        "label": "Coverage P 9",
        "type": "text",
        "fallback": "Dewan receptions with hundreds of guests, photographed with two shooters so nothing is missed.",
        "max": 1000
      },
      "coverage_p_10": {
        "label": "Coverage P 10",
        "type": "text",
        "fallback": "04",
        "max": 1000
      },
      "coverage_h3_8": {
        "label": "Coverage H3 8",
        "type": "text",
        "fallback": "Segamat",
        "max": 1000
      },
      "coverage_h3_9": {
        "label": "Coverage H3 9",
        "type": "text",
        "fallback": "&",
        "max": 1000
      },
      "coverage_h3_10": {
        "label": "Coverage H3 10",
        "type": "text",
        "fallback": "Mersing",
        "max": 1000
      },
      "coverage_p_11": {
        "label": "Coverage P 11",
        "type": "text",
        "fallback": "Hometown kenduri and east-coast beach pre-weddings at Air Papan, timed to the last twenty minutes of light.",
        "max": 1000
      },
      "coverage_p_12": {
        "label": "Coverage P 12",
        "type": "text",
        "fallback": "05",
        "max": 1000
      },
      "coverage_h3_11": {
        "label": "Coverage H3 11",
        "type": "text",
        "fallback": "Melaka",
        "max": 1000
      },
      "coverage_p_13": {
        "label": "Coverage P 13",
        "type": "text",
        "fallback": "Heritage shophouses, riverside portraits and evening receptions — a favourite escape just over the state line.",
        "max": 1000
      },
      "coverage_p_14": {
        "label": "Coverage P 14",
        "type": "text",
        "fallback": "06",
        "max": 1000
      },
      "coverage_h3_12": {
        "label": "Coverage H3 12",
        "type": "text",
        "fallback": "Kuala Lumpur",
        "max": 1000
      },
      "coverage_h3_13": {
        "label": "Coverage H3 13",
        "type": "text",
        "fallback": "&",
        "max": 1000
      },
      "coverage_h3_14": {
        "label": "Coverage H3 14",
        "type": "text",
        "fallback": "Singapore",
        "max": 1000
      },
      "coverage_p_15": {
        "label": "Coverage P 15",
        "type": "text",
        "fallback": "Quoted on request. We travel light, arrive early, and bring the same unhurried approach wherever the wedding is.",
        "max": 1000
      },
      "closing_p_1": {
        "label": "Closing P 1",
        "type": "text",
        "fallback": "Check availability",
        "max": 1000
      },
      "closing_h2_1": {
        "label": "Closing H2 1",
        "type": "text",
        "fallback": "Your date is only one detail.",
        "max": 1000
      },
      "closing_span_1": {
        "label": "Closing Span 1",
        "type": "text",
        "fallback": "Your memories are forever.",
        "max": 1000
      },
      "closing_p_2": {
        "label": "Closing P 2",
        "type": "text",
        "fallback": "Tell us when and where you're getting married. We'll reply within one working day with availability and a full package guide.",
        "max": 1000
      },
      "closing_a_1": {
        "label": "Closing A 1",
        "type": "text",
        "fallback": "Check Availability",
        "max": 1000
      },
      "closing_a_2": {
        "label": "Closing A 2",
        "type": "text",
        "fallback": "WhatsApp Us",
        "max": 1000
      },
      "closing_p_3": {
        "label": "Closing P 3",
        "type": "text",
        "fallback": "Wedding Photography · Kluang, Johor",
        "max": 1000
      },
      "closing_p_4": {
        "label": "Closing P 4",
        "type": "text",
        "fallback": "&",
        "max": 1000
      },
      "closing_p_5": {
        "label": "Closing P 5",
        "type": "text",
        "fallback": "Beyond",
        "max": 1000
      },
      "seo_title": {
        "label": "Seo Title",
        "type": "text",
        "fallback": null,
        "max": 255
      },
      "seo_description": {
        "label": "Seo Description",
        "type": "text",
        "fallback": null,
        "max": 500
      },
      "canonical_path": {
        "label": "Canonical Path",
        "type": "canonical",
        "fallback": null,
        "max": 255
      },
      "social_image_id": {
        "label": "Social Image Id",
        "type": "asset",
        "fallback": null,
        "max": null
      },
      "cta_6_path": {
        "label": "CTA 6 destination",
        "type": "path",
        "fallback": "/contact"
      },
      "cta_5_path": {
        "label": "CTA 5 destination",
        "type": "path",
        "fallback": "/contact"
      },
      "cta_4_path": {
        "label": "CTA 4 destination",
        "type": "path",
        "fallback": "/packages"
      },
      "cta_3_path": {
        "label": "CTA 3 destination",
        "type": "path",
        "fallback": "/stories"
      },
      "cta_2_path": {
        "label": "CTA 2 destination",
        "type": "path",
        "fallback": "/portfolio"
      },
      "cta_1_path": {
        "label": "CTA 1 destination",
        "type": "path",
        "fallback": "/contact"
      }
    }
  },
  "about": {
    "label": "About",
    "path": "/about",
    "legal": false,
    "fields": {
      "section_1_p_1": {
        "label": "Section 1 P 1",
        "type": "text",
        "fallback": "The way we see",
        "max": 1000
      },
      "section_1_h2_1": {
        "label": "Section 1 H2 1",
        "type": "text",
        "fallback": "Your story,",
        "max": 1000
      },
      "section_1_em_1": {
        "label": "Section 1 Em 1",
        "type": "text",
        "fallback": "beautifully remembered.",
        "max": 1000
      },
      "section_1_p_2": {
        "label": "Section 1 P 2",
        "type": "text",
        "fallback": "We watch more than we direct. The fleeting glance before a ceremony, the hands held under a table, the embrace that lasts a little longer — these are the moments that give a wedding its meaning.",
        "max": 1000
      },
      "section_1_p_3": {
        "label": "Section 1 P 3",
        "type": "text",
        "fallback": "TheLeyria brings a documentary sensibility and an editorial eye to celebrations across Malaysia and Singapore. Our starting point is always the same: the people, the atmosphere, and the way it felt to be there.",
        "max": 1000
      },
      "section_2_p_1": {
        "label": "Section 2 P 1",
        "type": "text",
        "fallback": "What matters",
        "max": 1000
      },
      "section_3_p_1": {
        "label": "Section 3 P 1",
        "type": "text",
        "fallback": "Behind the camera",
        "max": 1000
      },
      "section_3_h2_1": {
        "label": "Section 3 H2 1",
        "type": "text",
        "fallback": "Meet the",
        "max": 1000
      },
      "section_3_em_1": {
        "label": "Section 3 Em 1",
        "type": "text",
        "fallback": "studio.",
        "max": 1000
      },
      "section_3_p_2": {
        "label": "Section 3 P 2",
        "type": "text",
        "fallback": "Our personal introduction and behind-the-scenes portraits are being prepared. We look forward to sharing the people behind TheLeyria.",
        "max": 1000
      },
      "crew_image_id": {"label": "Crew Lineup Image", "type": "asset", "group": "Behind the Camera", "fallback": null},
      "fixed_item_3_title": {
        "label": "Fixed Item 3 Title",
        "type": "text",
        "fallback": "Intention",
        "max": 1000
      },
      "fixed_item_3_description": {
        "label": "Fixed Item 3 Description",
        "type": "text",
        "fallback": "Photographs and films shaped around the feeling of your celebration.",
        "max": 1000
      },
      "fixed_item_2_title": {
        "label": "Fixed Item 2 Title",
        "type": "text",
        "fallback": "Attention",
        "max": 1000
      },
      "fixed_item_2_description": {
        "label": "Fixed Item 2 Description",
        "type": "text",
        "fallback": "Care for the small details and the people who make your day yours.",
        "max": 1000
      },
      "fixed_item_1_title": {
        "label": "Fixed Item 1 Title",
        "type": "text",
        "fallback": "Presence",
        "max": 1000
      },
      "fixed_item_1_description": {
        "label": "Fixed Item 1 Description",
        "type": "text",
        "fallback": "Room to be yourselves, with gentle guidance when you need it.",
        "max": 1000
      },
      "hero_eyebrow": {
        "label": "Hero Eyebrow",
        "type": "text",
        "fallback": "Our philosophy",
        "max": 1000
      },
      "hero_title": {
        "label": "Hero Title",
        "type": "text",
        "fallback": "Quiet presence. Lasting memories.",
        "max": 1000
      },
      "hero_intro": {
        "label": "Hero Intro",
        "type": "text",
        "fallback": "Wedding photography and cinematic films rooted in Kluang, Johor.",
        "max": 1000
      },
      "seo_title": {
        "label": "Seo Title",
        "type": "text",
        "fallback": "About TheLeyria",
        "max": 255
      },
      "seo_description": {
        "label": "Seo Description",
        "type": "text",
        "fallback": "Wedding photography and cinematic films rooted in Kluang, Johor.",
        "max": 500
      },
      "canonical_path": {
        "label": "Canonical Path",
        "type": "canonical",
        "fallback": null,
        "max": 255
      },
      "social_image_id": {
        "label": "Social Image Id",
        "type": "asset",
        "fallback": null,
        "max": null
      }
    }
  },
  "experience": {
    "label": "Experience",
    "path": "/experience",
    "legal": false,
    "fields": {
      "section_1_p_1": {
        "label": "Section 1 P 1",
        "type": "text",
        "fallback": "A guide to the journey we can plan together. Your exact workflow, booking requirements and delivery schedule will be confirmed personally.",
        "max": 1000
      },
      "fixed_item_8_title": {
        "label": "Fixed Item 8 Title",
        "type": "text",
        "fallback": "Remember",
        "max": 1000
      },
      "fixed_item_8_description": {
        "label": "Fixed Item 8 Description",
        "type": "text",
        "fallback": "Receive your gallery or film in the format and timeframe agreed in your proposal.",
        "max": 1000
      },
      "fixed_item_7_title": {
        "label": "Fixed Item 7 Title",
        "type": "text",
        "fallback": "Curate",
        "max": 1000
      },
      "fixed_item_7_description": {
        "label": "Fixed Item 7 Description",
        "type": "text",
        "fallback": "Your photographs and film are edited with care and intention.",
        "max": 1000
      },
      "fixed_item_6_title": {
        "label": "Fixed Item 6 Title",
        "type": "text",
        "fallback": "Celebrate",
        "max": 1000
      },
      "fixed_item_6_description": {
        "label": "Fixed Item 6 Description",
        "type": "text",
        "fallback": "Be with your people. Make room for the moments as they unfold.",
        "max": 1000
      },
      "fixed_item_5_title": {
        "label": "Fixed Item 5 Title",
        "type": "text",
        "fallback": "Prepare",
        "max": 1000
      },
      "fixed_item_5_description": {
        "label": "Fixed Item 5 Description",
        "type": "text",
        "fallback": "Talk through your timeline, important people and meaningful details.",
        "max": 1000
      },
      "fixed_item_4_title": {
        "label": "Fixed Item 4 Title",
        "type": "text",
        "fallback": "Confirm",
        "max": 1000
      },
      "fixed_item_4_description": {
        "label": "Fixed Item 4 Description",
        "type": "text",
        "fallback": "Review availability, your proposal and the booking requirements.",
        "max": 1000
      },
      "fixed_item_3_title": {
        "label": "Fixed Item 3 Title",
        "type": "text",
        "fallback": "Connect",
        "max": 1000
      },
      "fixed_item_3_description": {
        "label": "Fixed Item 3 Description",
        "type": "text",
        "fallback": "Discuss your celebration and the coverage you are considering.",
        "max": 1000
      },
      "fixed_item_2_title": {
        "label": "Fixed Item 2 Title",
        "type": "text",
        "fallback": "Enquire",
        "max": 1000
      },
      "fixed_item_2_description": {
        "label": "Fixed Item 2 Description",
        "type": "text",
        "fallback": "Share your date, venue, traditions and priorities.",
        "max": 1000
      },
      "fixed_item_1_title": {
        "label": "Fixed Item 1 Title",
        "type": "text",
        "fallback": "Discover",
        "max": 1000
      },
      "fixed_item_1_description": {
        "label": "Fixed Item 1 Description",
        "type": "text",
        "fallback": "Explore our approach and think about what you want to remember.",
        "max": 1000
      },
      "hero_eyebrow": {
        "label": "Hero Eyebrow",
        "type": "text",
        "fallback": "From first hello to final gallery",
        "max": 1000
      },
      "hero_title": {
        "label": "Hero Title",
        "type": "text",
        "fallback": "An unhurried journey.",
        "max": 1000
      },
      "hero_intro": {
        "label": "Hero Intro",
        "type": "text",
        "fallback": "A conversation, a celebration, and memories to return to.",
        "max": 1000
      },
      "seo_title": {
        "label": "Seo Title",
        "type": "text",
        "fallback": "The Experience",
        "max": 255
      },
      "seo_description": {
        "label": "Seo Description",
        "type": "text",
        "fallback": "A conversation, a celebration, and memories to return to.",
        "max": 500
      },
      "canonical_path": {
        "label": "Canonical Path",
        "type": "canonical",
        "fallback": null,
        "max": 255
      },
      "social_image_id": {
        "label": "Social Image Id",
        "type": "asset",
        "fallback": null,
        "max": null
      }
    }
  },
  "contact": {
    "label": "Contact",
    "path": "/contact",
    "legal": false,
    "fields": {
      "section_1_p_1": {
        "label": "Section 1 P 1",
        "type": "text",
        "fallback": "Kluang, Johor",
        "max": 1000
      },
      "section_1_h2_1": {
        "label": "Section 1 H2 1",
        "type": "text",
        "fallback": "Let’s make room",
        "max": 1000
      },
      "section_1_h2_2": {
        "label": "Section 1 H2 2",
        "type": "text",
        "fallback": "for",
        "max": 1000
      },
      "section_1_em_1": {
        "label": "Section 1 Em 1",
        "type": "text",
        "fallback": "your memories.",
        "max": 1000
      },
      "section_1_p_2": {
        "label": "Section 1 P 2",
        "type": "text",
        "fallback": "Serving celebrations across Malaysia and Singapore. Share the details you know, and tell us where you would like some guidance.",
        "max": 1000
      },
      "section_1_p_3": {
        "label": "Section 1 P 3",
        "type": "text",
        "fallback": "An enquiry does not reserve your date or confirm a booking. Availability and all terms are verified personally.",
        "max": 1000
      },
      "hero_eyebrow": {
        "label": "Hero Eyebrow",
        "type": "text",
        "fallback": "Begin a conversation",
        "max": 1000
      },
      "hero_title": {
        "label": "Hero Title",
        "type": "text",
        "fallback": "Tell us your story.",
        "max": 1000
      },
      "hero_intro": {
        "label": "Hero Intro",
        "type": "text",
        "fallback": "A date. A place. The people you want beside you. We would love to hear what you are imagining.",
        "max": 1000
      },
      "seo_title": {
        "label": "Seo Title",
        "type": "text",
        "fallback": "Contact & Wedding Enquiry",
        "max": 255
      },
      "seo_description": {
        "label": "Seo Description",
        "type": "text",
        "fallback": "Share your celebration with TheLeyria. Enquire about wedding photography and films in Malaysia and Singapore.",
        "max": 500
      },
      "canonical_path": {
        "label": "Canonical Path",
        "type": "canonical",
        "fallback": null,
        "max": 255
      },
      "social_image_id": {
        "label": "Social Image Id",
        "type": "asset",
        "fallback": null,
        "max": null
      }
    }
  },
  "portfolio": {
    "label": "Portfolio",
    "path": "/portfolio",
    "legal": false,
    "fields": {
      "hero_eyebrow": {
        "label": "Hero Eyebrow",
        "type": "text",
        "fallback": "Selected frames",
        "max": 1000
      },
      "hero_title": {
        "label": "Hero Title",
        "type": "text",
        "fallback": "The art of remembering.",
        "max": 1000
      },
      "hero_intro": {
        "label": "Hero Intro",
        "type": "text",
        "fallback": "Documentary feeling. An editorial eye. Room for the unexpected.",
        "max": 1000
      },
      "seo_title": {
        "label": "Seo Title",
        "type": "text",
        "fallback": "Portfolio",
        "max": 255
      },
      "seo_description": {
        "label": "Seo Description",
        "type": "text",
        "fallback": "Explore TheLeyria’s photographic direction and wedding collections.",
        "max": 500
      },
      "canonical_path": {
        "label": "Canonical Path",
        "type": "canonical",
        "fallback": null,
        "max": 255
      },
      "social_image_id": {
        "label": "Social Image Id",
        "type": "asset",
        "fallback": null,
        "max": null
      }
    }
  },
  "stories": {
    "label": "Stories",
    "path": "/stories",
    "legal": false,
    "fields": {
      "hero_eyebrow": {
        "label": "Hero Eyebrow",
        "type": "text",
        "fallback": "The journal of a day",
        "max": 1000
      },
      "hero_title": {
        "label": "Hero Title",
        "type": "text",
        "fallback": "Stories worth holding.",
        "max": 1000
      },
      "hero_intro": {
        "label": "Hero Intro",
        "type": "text",
        "fallback": "A space for the people, places and moments behind each celebration.",
        "max": 1000
      },
      "seo_title": {
        "label": "Seo Title",
        "type": "text",
        "fallback": "Wedding Stories",
        "max": 255
      },
      "seo_description": {
        "label": "Seo Description",
        "type": "text",
        "fallback": "A space for the people, places and moments behind each celebration.",
        "max": 500
      },
      "canonical_path": {
        "label": "Canonical Path",
        "type": "canonical",
        "fallback": null,
        "max": 255
      },
      "social_image_id": {
        "label": "Social Image Id",
        "type": "asset",
        "fallback": null,
        "max": null
      }
    }
  },
  "services": {
    "label": "Services",
    "path": "/services",
    "legal": false,
    "fields": {
      "hero_eyebrow": {
        "label": "Hero Eyebrow",
        "type": "text",
        "fallback": "Photography & film",
        "max": 1000
      },
      "hero_title": {
        "label": "Hero Title",
        "type": "text",
        "fallback": "For every feeling.",
        "max": 1000
      },
      "hero_intro": {
        "label": "Hero Intro",
        "type": "text",
        "fallback": "Explore our wedding photography and cinematic storytelling.",
        "max": 1000
      },
      "seo_title": {
        "label": "Seo Title",
        "type": "text",
        "fallback": "Services",
        "max": 255
      },
      "seo_description": {
        "label": "Seo Description",
        "type": "text",
        "fallback": "Explore our wedding photography and cinematic storytelling.",
        "max": 500
      },
      "canonical_path": {
        "label": "Canonical Path",
        "type": "canonical",
        "fallback": null,
        "max": 255
      },
      "social_image_id": {
        "label": "Social Image Id",
        "type": "asset",
        "fallback": null,
        "max": null
      }
    }
  },
  "packages": {
    "label": "Packages",
    "path": "/packages",
    "legal": false,
    "fields": {
      "hero_eyebrow": {
        "label": "Hero Eyebrow",
        "type": "text",
        "fallback": "The collections",
        "max": 1000
      },
      "hero_title": {
        "label": "Hero Title",
        "type": "text",
        "fallback": "Considered around you.",
        "max": 1000
      },
      "hero_intro": {
        "label": "Hero Intro",
        "type": "text",
        "fallback": "A personal quotation for a celebration that is uniquely yours.",
        "max": 1000
      },
      "seo_title": {
        "label": "Seo Title",
        "type": "text",
        "fallback": "Wedding Packages",
        "max": 255
      },
      "seo_description": {
        "label": "Seo Description",
        "type": "text",
        "fallback": "A personal quotation for a celebration that is uniquely yours.",
        "max": 500
      },
      "canonical_path": {
        "label": "Canonical Path",
        "type": "canonical",
        "fallback": null,
        "max": 255
      },
      "social_image_id": {
        "label": "Social Image Id",
        "type": "asset",
        "fallback": null,
        "max": null
      }
    }
  },
  "journal": {
    "label": "Journal",
    "path": "/journal",
    "legal": false,
    "fields": {
      "hero_eyebrow": {
        "label": "Hero Eyebrow",
        "type": "text",
        "fallback": "TheLeyria Journal",
        "max": 1000
      },
      "hero_title": {
        "label": "Hero Title",
        "type": "text",
        "fallback": "Notes on the meaningful.",
        "max": 1000
      },
      "hero_intro": {
        "label": "Hero Intro",
        "type": "text",
        "fallback": "A place for wedding inspiration, considered planning and the art of remembering.",
        "max": 1000
      },
      "seo_title": {
        "label": "Seo Title",
        "type": "text",
        "fallback": "Journal",
        "max": 255
      },
      "seo_description": {
        "label": "Seo Description",
        "type": "text",
        "fallback": "Wedding inspiration, photography perspectives and considered planning from TheLeyria.",
        "max": 500
      },
      "canonical_path": {
        "label": "Canonical Path",
        "type": "canonical",
        "fallback": null,
        "max": 255
      },
      "social_image_id": {
        "label": "Social Image Id",
        "type": "asset",
        "fallback": null,
        "max": null
      }
    }
  },
  "faq": {
    "label": "Faq",
    "path": "/faq",
    "legal": false,
    "fields": {
      "hero_eyebrow": {
        "label": "Hero Eyebrow",
        "type": "text",
        "fallback": "A few things to know",
        "max": 1000
      },
      "hero_title": {
        "label": "Hero Title",
        "type": "text",
        "fallback": "Before we begin.",
        "max": 1000
      },
      "hero_intro": {
        "label": "Hero Intro",
        "type": "text",
        "fallback": "Thoughtful answers to the questions you may be holding.",
        "max": 1000
      },
      "seo_title": {
        "label": "Seo Title",
        "type": "text",
        "fallback": "Frequently Asked Questions",
        "max": 255
      },
      "seo_description": {
        "label": "Seo Description",
        "type": "text",
        "fallback": "Planning, collections and booking questions for TheLeyria.",
        "max": 500
      },
      "canonical_path": {
        "label": "Canonical Path",
        "type": "canonical",
        "fallback": null,
        "max": 255
      },
      "social_image_id": {
        "label": "Social Image Id",
        "type": "asset",
        "fallback": null,
        "max": null
      }
    }
  },
  "shared": {
    "label": "Shared interior CTA",
    "path": null,
    "legal": false,
    "fields": {
      "section_1_p_1": {
        "label": "Section 1 P 1",
        "type": "text",
        "fallback": "Begin your story",
        "max": 1000
      },
      "section_1_h2_1": {
        "label": "Section 1 H2 1",
        "type": "text",
        "fallback": "A day that is",
        "max": 1000
      },
      "section_1_em_1": {
        "label": "Section 1 Em 1",
        "type": "text",
        "fallback": "entirely yours.",
        "max": 1000
      },
      "section_1_p_2": {
        "label": "Section 1 P 2",
        "type": "text",
        "fallback": "Tell us what you are imagining. Let’s begin with a conversation.",
        "max": 1000
      },
      "section_1_a_1": {
        "label": "Section 1 A 1",
        "type": "text",
        "fallback": "Enquire about your date",
        "max": 1000
      },
      "cta_path": {
        "label": "CTA destination",
        "type": "path",
        "fallback": "/contact"
      }
    }
  },
  "privacy": {
    "label": "Privacy Policy",
    "path": "/privacy-policy",
    "legal": true,
    "fields": {
      "title": {
        "label": "Document title",
        "type": "text",
        "fallback": "Privacy Policy",
        "max": 255
      },
      "sections": {
        "label": "Legal sections",
        "type": "sections",
        "fallback": []
      },
      "seo_title": {
        "label": "Seo Title",
        "type": "text",
        "fallback": null,
        "max": 255
      },
      "seo_description": {
        "label": "Seo Description",
        "type": "text",
        "fallback": null,
        "max": 500
      },
      "canonical_path": {
        "label": "Canonical Path",
        "type": "canonical",
        "fallback": null,
        "max": 255
      },
      "social_image_id": {
        "label": "Social Image Id",
        "type": "asset",
        "fallback": null,
        "max": null
      }
    }
  },
  "terms": {
    "label": "Terms and Conditions",
    "path": "/terms-and-conditions",
    "legal": true,
    "fields": {
      "title": {
        "label": "Document title",
        "type": "text",
        "fallback": "Terms and Conditions",
        "max": 255
      },
      "sections": {
        "label": "Legal sections",
        "type": "sections",
        "fallback": []
      },
      "seo_title": {
        "label": "Seo Title",
        "type": "text",
        "fallback": null,
        "max": 255
      },
      "seo_description": {
        "label": "Seo Description",
        "type": "text",
        "fallback": null,
        "max": 500
      },
      "canonical_path": {
        "label": "Canonical Path",
        "type": "canonical",
        "fallback": null,
        "max": 255
      },
      "social_image_id": {
        "label": "Social Image Id",
        "type": "asset",
        "fallback": null,
        "max": null
      }
    }
  },
  "cookies": {
    "label": "Cookie Policy",
    "path": "/cookie-policy",
    "legal": true,
    "fields": {
      "title": {
        "label": "Document title",
        "type": "text",
        "fallback": "Cookie Policy",
        "max": 255
      },
      "sections": {
        "label": "Legal sections",
        "type": "sections",
        "fallback": []
      },
      "seo_title": {
        "label": "Seo Title",
        "type": "text",
        "fallback": null,
        "max": 255
      },
      "seo_description": {
        "label": "Seo Description",
        "type": "text",
        "fallback": null,
        "max": 500
      },
      "canonical_path": {
        "label": "Canonical Path",
        "type": "canonical",
        "fallback": null,
        "max": 255
      },
      "social_image_id": {
        "label": "Social Image Id",
        "type": "asset",
        "fallback": null,
        "max": null
      }
    }
  }
}
JSON, true, 512, JSON_THROW_ON_ERROR);
