# AgroLink UI Wireframes

DevSphere · CTEC 31013 Web Programming II

Low-fidelity layouts for the [System Sitemap](AgroLink_System_Sitemap.md). Brackets indicate controls and pipes indicate adjacent regions. Each signed-in screen uses the role sidebar from the sitemap and a header with Notifications and the account menu. On narrow screens the sidebar becomes a menu, adjacent regions stack in reading order, and each row retains its label and action.

## Public website and authentication

```text
HOME
[AgroLink]   [Marketplace]                       [Login] [Register]
Agricultural marketplace and farmer funding coordination
[Browse marketplace] [Create an account]
Available products
[Image + Product + Price/unit] [Image + Product + Price/unit]

MARKETPLACE
[Home] > Marketplace
[Search products] [Category] [Location] [Price] [Availability]
[Results count]                                     [Sort by]
[Image + Product + Price/unit + Location + View product] × results
[Previous] [Page] [Next]

LOGIN                                   REGISTER
Email                                   Role [Farmer / Buyer / Investor]
Password                                Buyer type [Individual / Business]
[Log in]                                Name or business details
[Forgot password] [Register]            Email · Password
                                        [Create account] [Back to login]

FORGOT PASSWORD                         RESET PASSWORD
Email                                   New password · Confirm password
[Request reset link]                    [Save password]
Request result                          Result or [Request another link]
```

## Farmer

```text
FARMER DASHBOARD
[Add product] [Publish harvest] [Create cultivation plan]
[Products] [Future harvests] [Orders] [Cultivation plans] [Proposals]
Incoming orders                        | Funding proposals
Order · Buyer · Status · [View]        | Proposal · Status · [View]

MY PRODUCTS / MY HARVEST LISTINGS
[Add product / Add harvest listing]                 [Filter status]
Name · Quantity · Price or indicative price · Status · [View] [Edit]
Add / Edit Product: Farm · Name · Category · Description · Unit
                    Price · Available quantity · Image · [Save]
Add / Edit Harvest: Crop · Estimated quantity · Expected harvest date
                    Location · Indicative price · [Save]
Harvest Detail:     Listing fields · Status · [Edit] [Close listing]

OPEN REQUESTS → REQUEST DETAIL
Crop · Required quantity · Price range · District · Required date
Request status
Submit Procurement Offer: Quantity · Price · Comments · [Submit offer]

INCOMING ORDERS → ORDER DETAIL
Order number · Buyer · Current status · Items and quantities
Status history                                    [Permitted status] [Update]

PLAN DETAIL
Crop · Farm · Area · Planting date · Harvest date · Estimated yield
[Edit plan] [Add expense]
Expenses                              | Estimates
Description · Category · Date         | Yield · Expected selling price
Estimated amount · [Edit] [Remove]    | Cost · Revenue · Profit or loss
                                      | [Save estimates]
[Create funding proposal]

MY PROPOSALS → PROPOSAL DETAIL
Cultivation plan · Description · Crop · Purpose · Required amount
Duration · Estimated costs · Proposed terms · Review status
[Edit draft] [Submit for review]
Received funding offers
Investor · Amount · Arrangement · Status · [View offer]
Offer detail: Full terms · [Accept offer] [Reject offer]
After acceptance: [Review agreement] → Agreement Detail
```

Use the record-list and detail/form layouts for Farms and My Procurement Offers. Keep actions on the associated record. The agreement layout below also serves the farmer, with **Publish progress update** available after activation.

## Buyer

```text
BUYER DASHBOARD
[Browse marketplace] [Browse future harvests] [Create request]
[Procurement requests] [Received offers] [Orders]
Recent requests · Status · [View]     | Recent orders · Status · [View]

PRODUCT DETAIL
[Marketplace] > Product name
[Product image]                        | Name · Category · Farmer information
                                       | Price per unit · Available quantity
                                       | [Quantity] [Add to cart]
Description                            | Guest action: [Log in as buyer]

CART                                   CHECKOUT
Product · Unit price · Quantity        Review items · Quantity · Unit price
Line total · [Update] [Remove]          Current total · Availability feedback
Subtotal · [Review checkout]           [Back to cart] [Place order]

MY ORDERS → ORDER DETAIL
Order number · Farmer · Total · Status · [View order]
Order Detail: Items · Quantity · Unit price · Subtotal · Total
              Current status · Status history

FUTURE HARVESTS → HARVEST DETAIL
[Search harvests]
Crop · Location · Expected date · Estimated quantity · Indicative price

MY PROCUREMENT REQUESTS → REQUEST DETAIL
[Create request]
Form: Crop/product · Quantity · Price range · Location · Required date
Request Detail: Status · [Edit] [Close request]
Received offers: Farmer · Quantity · Price · Status · [View offer]
Offer Detail: Comments · [Accept offer] [Reject offer] · Decision result
```

## Investor

```text
INVESTOR DASHBOARD
[Browse funding opportunities]
[Submitted offers] [Accepted agreements] [Recent progress updates]
Offer · Proposal · Status · [View]     | Project · Last update · [View]

FUNDING OPPORTUNITIES → OPPORTUNITY DETAIL
Crop · Project · Required amount · Duration · [View opportunity]
Opportunity Detail
Project description · Cultivation overview · Funding purpose
Required amount · Duration · Estimated costs · Proposed terms
[Submit funding offer]
Offer form: Offered amount · Arrangement · Terms · [Submit offer]

FUNDING AGREEMENTS → AGREEMENT DETAIL (SHARED WITH FARMER)
Project · Parties · Agreement status
Final agreed amount and terms
Farmer acceptance: Pending or timestamp
Investor acceptance: Pending or timestamp
[Accept final terms] shown to the signed-in party if still pending

PROJECT PROGRESS
Date · Update title · Description
[Publish progress update] shown to the farmer after activation
```

My Funding Offers uses the record list with Proposal, Amount, Status and View Offer. Projected values carry an estimate label. A party returning after acceptance sees the recorded status and terms.

## Administrator

```text
ADMINISTRATOR DASHBOARD
[Users] [Listings] [Orders] [Funding proposals] [Subscriptions]
Listings awaiting review              | Funding proposals awaiting review
Listing · Farmer · [Review]           | Proposal · Farmer · [Review]
[View reports]

USERS → USER DETAIL
[Search users] [Role] [Status]         [Provision administrator]
Name · Role · Account status · [View]
User Detail: Account fields · [Activate] [Suspend] [Deactivate]

LISTING REVIEW / FUNDING PROPOSAL REVIEW
Subject · Owner · Current status · [Review]
Review Detail: Submitted fields · Current status
[Approve] [Reject] · Result
Listing Review Detail: [Remove listing] where applicable

SUBSCRIPTIONS
Plans: Name · Price in LKR · Period · Features · Limits · Status · [Edit]
Subscription Records: User · Plan · Status · Dates · [View]
Subscription Detail: [Activate] [Change plan] [Cancel subscription]

REPORTS                              AUDIT LOGS
[Marketplace / Orders / Funding /     Date · Actor · Action · Record
 Subscriptions] [Date range]
Summary · Results
[Download XML] [Download CSV where applicable]
```

Category management uses the editable record list. Authorized order oversight uses Order Detail with controls governed by administrator permissions. For enabled subscriptions, the user-facing Current Plan screen shows status and dates above the Available Plans comparison, followed by **Submit subscription request** for eligible users.

## Interaction states

| Screen or action | States to depict |
| --- | --- |
| Marketplace search and pagination | Loading, results, no matches with clear filters action, and retry on failure |
| Forms | Visible labels, field-level validation, preserved entries on error, and success feedback |
| Checkout | Empty cart, changed price or insufficient stock, and successful order detail |
| Offer decisions | Distinct confirmations for Accept and Reject, stale or closed request feedback, and recorded status |
| Agreement | Awaiting either party, awaiting the other party, active, and empty progress history |
| Notifications | Unread count, mark as read, empty state, and unavailable linked record |
| Protected pages | Expired session, inaccessible record and recovery link |

Use visible keyboard focus, text labels for status, and an announced status message for AJAX updates. The desktop sidebar and mobile menu share labels and order.
