# HRIS Billing page on real subscription data — design

Approved by the user on 2026-12-21 ("yeah thats correct").

## Intent

The HRIS Billing page (`/admin/billing`, frontend `rworkcentral-saas-frontend`) shows sample data
from a browser-only preview (`composables/saas/useTenantBilling.ts`). The company admin must see
their real subscription — the plan, price, status and paid-until the Super Admin set, the modules
they get, their employee usage and the payments recorded — so it matches what the Super Admin sees.

## Goals

- Current plan card: real plan name, effective price (promo shown when active), status
  (Active / Pending / Ended), paid until; "Amount due" becomes "Next payment: ₱X due on {paid_until}".
- Employees used: real employee count vs the plan's `max_employees` (0 = unlimited) and the plan's
  real module list.
- Plans section: every plan (real price, promo, employee limit, module count), current one marked.
  Switch/Upgrade buttons become "Request this plan": stores a request the Super Admin sees on the
  Tenants page and can Apply (changes the plan) or Dismiss.
- Payment history (was Invoices): the tenant's recorded payments — period covered, date paid,
  method, reference, amount.
- Pay button becomes "How to pay": shows payment instructions (from backend config) until HitPay
  is connected.
- Due banner from real data: from 7 days before paid_until.
- The sample preview switcher and the fake HitPay flow are removed.

## Non-goals

- No online payment, invoices or automatic billing; no self-service plan change.
- No backend enforcement of `max_employees` (the frontend's "at limit" redirect keeps working
  with the real numbers).
- The Super Admin Inquiries page stays as it is (browser-only); plan requests live on Tenants.
- `pages/admin/billing/records` and the other client-billing pages are a different feature and stay.

## Rules

- Pending or ended companies already get HTTP 402 from the backend on every HRIS call, so the
  in-app lock screen (`SubscriptionLock`) cannot load data; the existing 402 handling (sign-out with
  the message) stays the lock. The 402 body gains `payment_instructions` and the HRIS shows them
  with the message.
- One pending request per tenant: a new request replaces the target of an existing pending one.
  Requesting the current plan is refused (422).
- When the Super Admin changes the tenant's plan (existing tenant update), any pending request
  is marked done.
- Billing API is core in the plan-module map and uses the same privilege the Billing menu uses
  (`settings:system.view`).

## Approaches

1. **One read endpoint + one request endpoint, frontend composable rewritten over them (chosen).**
2. Reuse Super Admin endpoints from the HRIS. Rejected: different auth (super-admin guard).
3. Keep the frontend mock and only swap a few fields. Rejected: the banner/lock/plans would still lie.

## Left to the builder

Exact response field names (fixed in the plan), payment-instructions wording, UI layout details
within the existing page styling.
