# Gara Full Implementation Plan

## Outcome

Deliver a production-ready Gara platform for customers, Pilots, Mobility Partners, Service Partners and administrators while preserving the approved Gara terminology, the supplied identity colours and the role-based workflows in the PRD.

The project should evolve from the current Expo and Laravel prototype into a modular order, dispatch, payment and operations platform. Existing prototype routes remain available behind a local preview flag until production flows are proven.

## Product principles

- Backend calculations are authoritative for prices, earnings, waiting charges, commissions, rewards and status.
- Every completed transaction keeps the exact rule versions used to calculate it.
- Every financial adjustment creates a ledger entry.
- Every administrative change records the actor, timestamp, previous value, new value and reason.
- Customer, Pilot, Mobility Partner and Service Partner capabilities are explicit and permission checked.
- Status is communicated with text, icons and layout as well as colour.
- Production functionality is enabled by zone and cohort through feature flags.

## Target architecture

```text
Expo apps
  Customer, Pilot, Mobility Partner, Service Partner
        |
Versioned Laravel API
        |
Application services and authorization policies
        |
Order, pricing, dispatch, waiting, compliance and ledger domains
        |
PostgreSQL/MySQL + Redis + object storage
        |
Queues and events
  Firebase push, payments, maps, analytics and support
```

The current `apps/mobile` client can remain a unified role-based build for the first release. Split it into separate binaries only when app-store operations or role-specific permissions require that separation.

## Delivery workstreams

### Workstream A: product decisions and launch policy

Resolve before production development:

- Operating countries, cities and launch zones
- Currency, tax and invoicing rules
- Payment provider and payout provider
- Cancellation, refund and no-show rules
- Waiting grace periods, rates and compensation allocation
- Delivery insurance, prohibited items and liability limits
- Vehicle eligibility and inspection standards
- Package weight, volume and dimension limits
- Partner commissions and bonus qualification
- Data retention, privacy and support escalation rules

Deliverables:

- Signed product policy matrix
- Versioned configuration catalogue
- Market launch checklist
- Legal and insurance approval record

Acceptance:

- No production pricing or financial value is hard-coded.
- Every configurable value has an owner, effective date and audit requirement.

### Workstream B: production platform foundation

Implement:

- PostgreSQL or MySQL for production
- Redis for queues, locks, rate limits and short-lived dispatch state
- Laravel API versioning under `/api/v1`
- Authentication with phone/email, OTP, refresh tokens and revocation
- Capability-based authorization for all four roles
- Idempotency keys for quote confirmation, transitions, payments and webhooks
- Consistent API resources and error codes
- Structured logging, request IDs and audit events
- Object storage for private documents and proof media
- Queue workers and failed-job monitoring
- Environment separation for local, staging and production

Acceptance:

- Preview authentication is unavailable in production.
- Replaying any write request with the same idempotency key produces one result.
- Unauthorized role changes and cross-account reads are rejected.

### Workstream C: shared order domain

Add additive migrations and application services for:

- `service_orders`
- `order_participants`
- `order_status_history`
- `order_stops`
- `order_location_events`
- `pricing_quotes`
- `charge_snapshots`

Supported service types:

- Ride
- Delivery
- Service Partner assisted transaction

Deliverables:

- Order state machine
- Public order number
- Status transition policy
- Order API resources
- Compatibility adapter for existing ride records

Acceptance:

- Every order has a stable ID, public number, customer, service type, status history and immutable quote reference.
- Status changes are transactional and idempotent.
- Historical orders retain legacy identifiers and terminology mappings.

### Workstream D: pricing and quote engine

Build a dedicated pricing module with:

- Versioned pricing rule sets
- Zone-specific pricing
- Base fare
- Distance fare
- Package weight and volume surcharges
- Handling surcharges
- Peak-period rules
- Minimum fares
- Waiting charges
- Cancellation and return fees
- Discounts and referral credits
- Currency and tax components

Quote lifecycle:

```text
request -> calculate -> preview -> expire or confirm -> snapshot
```

Acceptance:

- Customers see a complete price breakdown before confirmation.
- Confirmation revalidates the quote against the active rule version.
- Completed orders never change when a later tariff is edited.
- Quote expiry and duplicate confirmation are tested.

### Workstream E: mobility booking and operations

Implement:

- Address autocomplete and geocoding
- Route distance and traffic ETA
- Passenger count
- Group or solo booking
- Luggage count and capacity
- Additional stops
- Accessibility requirements
- Scheduled rides
- Economy shared rides
- VIP private rides
- First Class eligibility
- Mobility Partner assignment
- Live trip tracking
- Ratings and receipts
- SOS and support

Vehicle onboarding must collect:

- Make and model
- Model year
- Registration number
- Seats
- Luggage capacity
- Photos
- Registration and insurance documents
- Vehicle condition

Acceptance:

- A booking cannot exceed vehicle seat or luggage capacity.
- Shared rides require informed customer consent and compatible routes.
- VIP remains private.
- First Class requires approved make/model, model year, condition and documents.

### Workstream F: delivery and Pilot operations

Implement:

- Package details and prohibited-item disclosure
- Flexi, Economy and Swift categories
- Package weight, volume and dimensions
- Pickup and delivery stops
- Pilot availability and acceptance
- Flexi batching with capacity and route checks
- Swift priority dispatch
- Pickup OTP or QR verification
- Pickup and delivery photos
- Recipient name, OTP or signature
- Failed delivery reasons
- Redelivery scheduling
- Return-to-sender workflow
- Package manifest and batch sequence

Acceptance:

- Flexi never exceeds configured safety, capacity or operating-window limits.
- Economy supports oversized, fragile and special-handling rules.
- Swift cannot be delayed by incompatible Flexi batches.
- Every completed or failed delivery has traceable proof or exception evidence.

### Workstream G: arrival, waiting and fair compensation

Create a waiting state machine:

```text
en_route -> arrival_pending_verification -> arrived -> grace -> chargeable -> resolved
```

Implement separately for:

- Ride pickup
- Package pickup
- Package delivery
- Shared-ride stops

Required behaviour:

- GPS and accuracy validation
- Correct-location verification
- Customer arrival notification
- Customer acknowledgement
- Grace-period countdown
- Pre-charge warning
- Chargeable waiting notification
- Waiver and dispute reason
- Partner compensation allocation
- Immutable waiting receipt

Acceptance:

- Waiting cannot start at an incorrect location.
- Duplicate waiting charges are impossible.
- Customer charge, platform commission, partner credit and waiver are separately visible.
- Pickup and delivery waiting appear as distinct receipt entries.

### Workstream H: ledger, payments and payouts

Implement:

- Payment intent creation
- Payment authorization and capture
- Payment failure recovery
- Provider webhooks
- Customer ledger
- Partner earnings ledger
- Platform commission ledger
- Referral and bonus ledger
- Refund and adjustment entries
- Wallet balance projection
- Withdrawal requests
- Payout provider integration
- Daily reconciliation

Acceptance:

- Every money movement has an idempotency key and source transaction.
- Order totals reconcile to customer charges and partner credits.
- Webhook retries do not duplicate entries.
- Admin adjustments require a reason and compensating ledger entry.

### Workstream I: Service Partner product

Create Service Partner flows for:

- Outlet profile
- Customer-assisted ride booking
- Package registration
- Customer lookup
- Payment and commission preview
- Order lookup
- Pickup coordination
- Customer support
- Transaction history
- Referral and bonus progress

Acceptance:

- A Service Partner can act for a customer without gaining customer account privileges.
- Commission is calculated by the backend and appears in transaction history.
- Service Partner transactions are included in reconciliation and reward qualification.

### Workstream J: notifications and realtime

Connect Laravel domain events to queued delivery and Firebase functions.

Events:

- Quote created
- Order confirmed
- Partner assigned
- Partner approaching
- Partner arrived
- Grace period ending
- Waiting charge started
- Pickup completed
- Delivery completed
- Failed delivery
- Return initiated
- Payment success or failure
- Support reply
- Reward qualified

Acceptance:

- Notifications are retryable and idempotent.
- Users can view notification history.
- Active order state updates without manual refresh.

### Workstream K: admin operations

Expand the current Laravel dashboard into an operations console:

- Live order map
- Dispatch queue
- Partner availability
- Active batches
- Waiting timers
- Vehicle and document verification
- Pricing and zone rules
- Waiting policies
- Incentive campaigns
- Refund and waiver approvals
- Support queue
- Payment reconciliation
- Audit history
- Feature flags

Acceptance:

- Every mutating action is permission checked and audited.
- Effective-dated changes apply to new work only.
- Historical orders retain their original pricing and policy versions.

### Workstream L: mobile product and design system

Refine the current reference-inspired UI into reusable components:

- Booking category cards
- Location selector
- Price breakdown
- Capacity warning
- Order status timeline
- Waiting banner
- Earnings ledger row
- Proof capture step
- Policy disclosure
- Support composer
- Role workspace switcher

Use the supplied Gara logo artwork and approved colours:

- Warm Stone `#B8B3A8`
- Pearl Silver `#D9D9D6`
- Charcoal `#343434`
- Champagne Gold `#D6B46A`
- Deep Black `#111111`

Acceptance:

- Customer, Pilot, Mobility Partner and Service Partner flows use consistent components.
- All interactive controls have accessible labels.
- Status is understandable without colour alone.
- The app works on small Android and iOS screens.

## Data migration plan

1. Inventory existing GoCab users, rides, vehicles, wallets, commissions and referrals.
2. Add canonical role and capability mappings.
3. Create immutable legacy references on migrated records.
4. Backfill order IDs and public order numbers.
5. Import historical pricing and payment records without recalculating them.
6. Run shadow quote calculations against current fares.
7. Compare reconciliation totals before enabling new settlement.
8. Migrate one launch zone and one partner cohort first.
9. Keep old read paths during the compatibility window.
10. Remove legacy write paths only after reconciliation and support sign-off.

## Testing strategy

### Backend

- Unit tests for pricing, capacity, eligibility, batching and waiting
- Feature tests for authorization and state transitions
- Payment webhook and idempotency tests
- Ledger reconciliation tests
- Migration compatibility tests
- Queue retry and notification tests

### Mobile

- Component tests for category cards, quote breakdowns and status timelines
- Tests for accessibility labels and disabled states
- Offline retry and interrupted booking tests
- Vehicle upload and proof capture tests

### End-to-end acceptance

- Ride booking from quote to completion
- Economy shared ride with compatible route
- VIP private ride
- First Class eligibility rejection and approval
- Flexi delivery window and package limit
- Economy special handling
- Swift priority
- Waiting charge, waiver and partner credit
- Failed delivery and return
- Referral qualification
- Service Partner assisted booking
- Admin tariff change with historical snapshot preservation

## Deployment plan

### Environments

- Local
- Development
- Staging
- Production

### Infrastructure

- Managed PostgreSQL/MySQL
- Managed Redis
- Object storage
- Queue workers
- HTTPS API and admin domain
- Firebase project per environment
- Payment sandbox and production accounts
- Map provider keys per environment
- Error monitoring and uptime monitoring

### Release controls

- Feature flags per zone and partner cohort
- Database backups before every migration
- Expand-and-contract migrations
- Canary release
- Rollback procedure
- Reconciliation report after every release

## Suggested sequence and sizing

These are planning ranges and depend on policy decisions and integrations.

| Phase | Scope | Estimate |
|---|---|---:|
| 0 | Policies, architecture and migration inventory | 1–2 weeks |
| 1 | Auth, API versioning, orders, audit and infrastructure | 2–4 weeks |
| 2 | Pricing engine, ledger adapter and payments | 3–5 weeks |
| 3 | Mobility booking, maps and vehicle compliance | 3–5 weeks |
| 4 | Delivery, Pilot operations and proof of delivery | 3–5 weeks |
| 5 | Waiting, realtime notifications and support | 2–4 weeks |
| 6 | Service Partner operations, referrals and payouts | 3–5 weeks |
| 7 | Admin operations, migration, UAT and launch hardening | 3–5 weeks |

## Definition of done for launch

Gara is ready for a controlled production launch when:

- Authentication and permissions are production-grade.
- Live maps, routing and location updates work on real devices.
- Customer payments and partner payouts reconcile end to end.
- Ride and delivery states are event-driven and recoverable.
- Waiting charges and waivers are auditable.
- Pilot, Mobility Partner and Service Partner workflows pass UAT.
- Vehicle and identity verification is operational.
- Admin operations can resolve exceptions without database access.
- Push notifications and support workflows are monitored.
- A zone-level migration and rollback procedure has been rehearsed.
- Legal, insurance and market policy approvals are recorded.

## Immediate next sprint

1. Finalize launch market and policy decisions.
2. Replace preview tokens with OTP authentication.
3. Add `/api/v1` resources and authorization policies.
4. Introduce `service_orders` and immutable quote snapshots.
5. Choose the payment, maps and push providers.
6. Add Redis, queue workers and structured logs.
7. Build a staging environment.
8. Convert the current test suite into contract tests for the new API.

