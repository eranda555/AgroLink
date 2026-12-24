# AgroLink System Sitemap and Information Architecture

DevSphere · CTEC 31013 Web Programming II · University of Kelaniya

The sitemap maps the SRS and handover workflows to pages and navigation. Indentation shows where users find a page. Actions such as accepting an offer or downloading a report appear on the relevant page. [UI wireframes](AgroLink_UI_Wireframes.md) use the screen names below.

```text
AgroLink
├── Public website
│   ├── Home
│   └── Marketplace
│       └── Product Detail
├── Authentication
│   ├── Login
│   ├── Register (Farmer, Buyer or Investor)
│   ├── Forgot Password
│   └── Reset Password (via reset link)
├── Farmer
│   ├── Farmer Dashboard
│   ├── Farms → Farm Detail → Add / Edit Farm
│   ├── Products → My Products → Add / Edit Product
│   ├── Future Harvests → My Harvest Listings → Add / Edit Harvest Listing
│   ├── Procurement → Open Requests → Request Detail → Submit Procurement Offer
│   │   └── My Procurement Offers → Offer Detail
│   ├── Incoming Orders → Order Detail
│   ├── Cultivation Plans → Plan Detail → Add / Edit Plan
│   │   └── Plan Detail sections: Expenses and Estimates
│   ├── Funding
│   │   ├── My Proposals → Proposal Detail → Add / Edit Proposal
│   │   │   └── Received Funding Offers → Offer Detail
│   │   └── Funding Agreements → Agreement Detail → Publish Progress Update
│   └── Shared account pages
├── Buyer
│   ├── Buyer Dashboard
│   ├── Marketplace → Product Detail → Cart → Checkout → Order Detail
│   ├── Future Harvests → Harvest Detail
│   ├── My Procurement Requests → Request Detail → Add / Edit Request
│   │   └── Received Procurement Offers → Offer Detail
│   ├── My Orders → Order Detail
│   └── Shared account pages
├── Investor
│   ├── Investor Dashboard
│   ├── Funding Opportunities → Opportunity Detail → Submit Funding Offer
│   ├── My Funding Offers → Offer Detail
│   ├── Funding Agreements → Agreement Detail → Project Progress
│   └── Shared account pages
└── Administrator
    ├── Administrator Dashboard
    ├── Users → User Detail / Provision Administrator
    ├── Categories → Add / Edit Category
    ├── Listing Review → Listing Review Detail
    ├── Funding Proposal Review → Proposal Review Detail
    ├── Orders → Order Detail (authorized oversight)
    ├── Subscriptions → Plans → Add / Edit Plan
    │   └── Subscription Records → Subscription Detail
    ├── Reports → Marketplace / Orders / Funding / Subscriptions
    ├── Audit Logs
    └── Shared account pages
```

## Navigation and permissions

Public navigation links to Home, Marketplace, Login and Register. After login, the application opens the assigned role dashboard. Use each role's first-level branches for sidebar navigation, with a menu on narrow screens. Each signed-in header exposes Notifications, Profile and Log Out. Notifications open the relevant detail page and can be marked as read. Subscription navigation appears for eligible accounts when the prototype module is enabled.

| Area | Access and actions | SRS reference |
| --- | --- | --- |
| Authentication and account | Guests register as Farmer, Buyer or Investor. Buyer registration distinguishes individual and business. Signed-in users edit their own profile. An authorized Administrator provisions Administrator accounts and manages account status. | FR-001–008, FR-072 |
| Farms | Farmer manages owned farms and their details. Product and cultivation forms use the farmer's own farms. | FR-009–014, FR-039 |
| Marketplace and listings | Guests can discover available products and open public Product Detail. Buyers can search/filter and add to Cart. Farmers manage their own listings. Administrator reviews submitted or reported listings and manages categories. | FR-013–020, FR-078, FR-081 |
| Future harvests | Buyer searches and views published harvests. Farmer creates, updates and closes own listings. | FR-021–023 |
| Procurement | Buyer manages owned requests and edits or closes them while open. Farmer browses open requests, submits an offer and views own offers. Request owner reviews offers and can accept one while open or explicitly reject a submitted offer. | FR-024–029 |
| Orders | Buyer checks out and sees own order history. Farmer sees orders for their products and can apply permitted status changes. Administrator detail access requires explicit permission. | FR-030–038 |
| Cultivation | Farmer manages own plans and itemized expenses. Plan Detail displays estimated cost, revenue and profit or loss. Break-even and ROI are handover calculator outputs to align with the approved SRS before implementation. | FR-039–046 |
| Funding | Farmer edits own proposals while editable. Administrator reviews proposals. Investor browses approved, published proposals and sees own offers. Proposal owner accepts or rejects offers. Agreement parties can review and individually accept the terms. Farmer publishes updates after agreement activation. The associated investor can view them. | FR-047–057, FR-078 |
| Subscriptions | Eligible users compare plans, submit a request and see their status. Administrator manages plans and can activate, change or cancel subscriptions in the simulation. Feature and usage gates depend on plan and status. | FR-058–068 |
| Notifications | Each recipient reads and marks their own notifications. Linked screens repeat the relevant permission check. | FR-069–071 |
| Oversight and reporting | Administrator views operational summaries and authorized reports. Reports offer PHP-generated XML for selected exports, with CSV where applicable. Audit Logs are administrator-only. | FR-076–080, NFR-018 |

The application checks role, account status, ownership or participation, and workflow state whenever it serves a protected page or processes an action. Direct links and AJAX requests use the same checks. When a session expires, prompt for login. When a record is inaccessible, display an access-denied or unavailable state without revealing private record data.

## Workflow links

- **Marketplace order.** Product Detail → Cart → Checkout → Order Detail → My Orders. Checkout confirms current stock and server-calculated prices before committing the order. A stock or price change returns the buyer to review the affected items. Order records have one farmer in FR-033. A cart spanning multiple farmers needs a confirmed checkout rule before implementation.
- **Procurement.** My Procurement Requests → Request Detail → Received Procurement Offers → Offer Detail. Accept and Reject are distinct actions. Acceptance closes eligibility for further acceptances on that request. A rejected offer updates the offer and notifies the relevant users.
- **Funding.** Plan Detail → Add Proposal → Proposal Review → Funding Opportunities → Submit Funding Offer → farmer decision → Agreement Detail. Both parties review the same final terms and each records their own acceptance. Display both timestamps to the parties. The agreement activates when both accept, and the final terms are preserved. Project Progress is reached from Agreement Detail.
- **Subscriptions.** Current Plan → Available Plans → Submit Subscription Request → Subscription Detail for authorized administrator action → updated Current Plan and notification. Show status, effective dates and configured limits. The SRS describes this as a proposed extension pending supervisor confirmation.

## Design decisions and scope checks

- Public Product Detail is a navigation decision based on FR-015 and FR-018. Use public listing fields and permitted farmer information. Future Harvests stays under Buyer navigation based on FR-023. Funding opportunity browsing stays under Investor navigation based on FR-050.
- Listing Review covers FR-019 and FR-078. The exact publication gate for new product listings still needs alignment with the approved activity flow.
- The handover supplies password reset and Cart/Checkout screens. Confirm persistence and reset-token handling during backend design against the existing Data Dictionary. Investor Profile uses the shared account screen and introduces no separate profile table.
- Harvest reservation and automatic conversion of a procurement offer into an order remain scope decisions. Funding screens support agreement coordination and records. The funding and subscription flows contain no payment collection.
- The sitemap defines screen hierarchy and access. Route names, table columns and foreign-key details are resolved in API and schema design.
