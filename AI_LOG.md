# AI Usage Log — Tech Nova Wellness

This document records the use of generative AI tools during development of the Tech Nova Wellness website. AI-generated suggestions and assets were reviewed by the project team before being accepted. The team remained responsible for checking the implementation against the requirements, testing the result, and making the final decisions.

## GitHub Copilot

### 8 September 2026 — Customer contact and shipping details

- **Tool:** GitHub Copilot Chat in Visual Studio Code (Agent mode)
- **Purpose:** Implement customer contact and delivery-address fields on the CakePHP customer registration page.
- **Prompt summary:** Copilot was asked to add `first_name`, `last_name`, `phone`, `address_line_1`, optional `address_line_2`, `city`, `state_province`, `postal_code`, and ISO alpha-2 `country_code`. The request required a reversible migration, server-side validation and normalisation, protected entity fields, an accessible and responsive registration form, updated fixtures and tests, and preservation of the existing enquiry, administrator, and commerce functions. Copilot was also instructed not to access secrets, dependencies, Git remotes, or deployment systems.
- **How the output was used:** Copilot inspected the existing CakePHP structure and produced changes covering the customer migration, entity/table validation, registration template, fixtures, controller tests, and supporting styles. The generated work was reviewed for consistent field names, safe handling of existing rows, international-friendly validation, mass-assignment protection, and compatibility with the existing application.
- **Human review and verification:** The changes were checked against the registration requirements and existing project conventions. Tests were used to verify successful registration, validation failures, normalised stored values, and regression behaviour. The team retained responsibility for the final implementation.

### 9 September 2026 — Immutable checkout and order shipping snapshots

- **Tool:** GitHub Copilot Chat in Visual Studio Code (Agent mode)
- **Purpose:** Ensure that a completed order permanently retains the delivery details selected when checkout begins.
- **Prompt summary:** Copilot was asked to trace checkout creation, the trusted checkout-session cart snapshot, Stripe session handling, and order fulfilment before editing. It was then asked to add nullable migration columns for shipping snapshots, copy the authenticated customer's details into the checkout session on the server, block checkout when required details are incomplete, and copy the stored snapshot into the order during fulfilment. The request also required protected snapshot fields, idempotency, transaction safety, ownership and payment checks, updated fixtures, and focused tests.
- **How the output was used:** Copilot assisted with the shipping-snapshot migration and changes to the checkout controller, checkout-session and order models, order-fulfilment service, fixtures, and automated tests. The resulting design stores the address at checkout time instead of treating later customer-profile data as the authoritative address for an existing order.
- **Human review and verification:** The implementation was reviewed to confirm that address data comes from the authenticated customer rather than browser-supplied identity fields, that optional `address_line_2` is supported, and that repeated fulfilment remains idempotent. The combined work was included in commit `e1e4455` (`Add customer shipping details and order snapshots`) after review.

## Google Gemini

### Product imagery for the online catalogue

- **Tool:** Google Gemini image generation
- **Conversation record:** [Tech Nova Wellness Product Image](https://gemini.google.com/share/d/1d2wa6IYnObAQn1S0OVs3ANjNxraYDqPq?usp=sharing)
- **Purpose:** Create consistent ecommerce hero images for the product catalogue where original product photography was not available.
- **Prompt approach:** For each product, Gemini was given the product name, intended senior and older-adult audience, important physical and accessibility features, desired premium home-wellness appearance, square ecommerce composition, lighting and background requirements, official-logo placement, and restrictions. The prompts explicitly excluded prices, sale labels, unrelated branding, clinical scenes, people, exaggerated medical claims, and cheap marketplace styling.
- **Generated and used assets:**
  - EasyView Digital Blood Pressure Monitor
  - ClearCheck Pulse Oximeter
  - Weekly Easy-Open Pill Organiser
  - SmartDose Medication Reminder
  - ComfortGrip Adjustable Walking Cane
  - FoldEasy Walking Stick
  - SafeStep Anti-Slip Bath Mat
  - NightGuard Motion Sensor Light
  - SecureGrip Shower Support Bar
  - WarmEase Electric Heating Pad
  - RelaxStep Foot Massager
- **Unsuccessful attempt:** Gemini was also prompted to generate an EasyReach Grabber Tool image, but the daily image-generation limit was reached and no image was produced from that attempt.
- **How the output was used:** The selected generated images were saved under `webroot/img/products/` and used on the Featured Products, Shop, and Product Detail interfaces. They provide a consistent visual style across the catalogue.
- **Human review and verification:** The team selected the usable outputs and checked product recognisability, overall consistency, legibility, composition, and suitability for the intended audience. The images are illustrative AI-generated representations rather than photographs of real branded products, and no medical-treatment claims from the generated content were adopted as factual website claims.

## Responsibility statement

Generative AI was used as an assisting tool for implementation and visual asset creation. The project team reviewed, adapted, and tested the outputs and takes responsibility for the submitted code, content, design decisions, licensing considerations, and compliance with the assessment requirements.
