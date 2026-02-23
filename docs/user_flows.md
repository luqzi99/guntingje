
## Overview
This document describes the end-to-end workflows for:
- Customer (including Family use case: 1 phone with multiple profiles)
- Barber
- Owner
- Cashier (optional operational role)

### Global Non-Negotiable Rules
1. Queue progression is triggered by **Barber "Done Cut"**, NOT payment.
2. Shop service capacity is defined by **Chair Count**, NOT Barber count.
3. Phone OTP is **soft verification**: customers can join queue first, verify later.
4. Haircut photo capture: **1 required photo**, +3 optional.
5. Haircut Passport is per **Profile**. Loyalty is per **Account (Phone)**.

---

## Glossary
- **Account**: identity keyed by phone number (phone is the primary identifier).
- **Profile**: person under an account (Father, Child 1, Child 2, etc.).
- **Queue Ticket**: a single queue entry for one profile/person.
- **Haircut Passport**: haircut history timeline for a profile.
- **Loyalty**: points tracked at account level (shared across profiles under the same phone).

---

# 1) CUSTOMER FLOW

## 1.1 Arrive & Join Queue (QR)
**Entry points**
- Scan Shop QR code (recommended)
- Enter shop code manually (fallback)

**Steps**
1. Customer opens "Join Queue" page (shop info visible).
2. System asks for: Name + Phone (phone recommended but not mandatory).
3. Customer taps **Join Queue**.

**Result**
- Ticket created in `WAITING`.
- Customer sees queue number and queue status screen.

---

## 1.2 Family Use Case (Father brings 3 children)
**Goal**: A father uses one phone number, but each child has a separate haircut passport.

**Steps**
1. Father scans QR.
2. Enters phone number (soft verification).
3. If phone exists, system shows **Profile Picker**:
   - Father
   - Child 1
   - Child 2
   - + Add Profile
4. Father selects a profile (e.g., Child 1), then taps **Join Queue**.
5. System creates ticket for that profile.
6. System then prompts:
   - "Add another person?" → Yes/No
7. If Yes, father repeats selection for Child 2/Child 3.
   - Phone stays the same.
   - Only profile changes.

**Result**
- Multiple queue tickets created (one per child).
- All haircut passports remain separate per profile.
- Loyalty accumulates to the same phone/account.

---

## 1.3 Guest Walk-in (No phone / No verification)
**Reason**: peak hours, low friction.

**Steps**
1. Customer joins queue with name only (or guest nickname).
2. Ticket created with `guest_name` and no account/profile.

**Later Attach (Optional)**
- At barber or cashier:
  - "Attach to Phone" flow:
    - input phone
    - create account if not exists
    - create profile (if needed)
    - link ticket to profile

---

## 1.4 Soft OTP Verification (WhatsApp)
**When**
- Immediately after queue join OR later while waiting.

**Steps**
1. Customer taps "Send WhatsApp OTP".
2. Receives OTP (simulated in MVP; real integration later).
3. Enters OTP and verifies phone.

**Rules**
- Verification should NOT block queue entry.
- Verification unlocks:
  - full access to haircut passport
  - easier future queue joins (auto profile picker)

---

## 1.5 Queue Status Screen
Displays:
- Queue number
- People ahead
- Estimated wait time (simple heuristic)
- Current state:
  - WAITING / IN_PROGRESS / DONE
Actions:
- Browse styles (first-time guidance)
- Preferences (simple list)
- View last cut (if exists; if unverified, show limited preview or prompt verify)

---

## 1.6 After Cut
When barber completes "Done Cut", customer can:
- See updated haircut passport record for the selected profile.
- Loyalty points updated at the account level.

---

# 2) BARBER FLOW

## 2.1 Start Shift / My Chair
Barber sees:
- Current ticket (if any)
- Up Next list (WAITING tickets)
- Quick actions: Start Cut, Done Cut

---

## 2.2 Start Cut
1. Barber selects next ticket.
2. System sets ticket to `IN_PROGRESS` and assigns `barber_id` (and optionally `chair_id`).
3. Barber sees customer preview:
   - profile name
   - preferences
   - last haircut record (if profile exists)

---

## 2.3 Done Cut (Queue Advancement Source of Truth)
1. Barber taps **Done Cut** (this is the key event).
2. System opens "Save Haircut Record":
   - Required: 1 photo
   - Optional: up to 3 extra photos (front/back/left/right)
   - Optional: remarks
   - Optional: select service performed
3. Barber taps **Save Record**.

**Result**
- Ticket status: `DONE`
- HaircutRecord created and attached to ticket/profile
- Photos stored
- Loyalty points incremented for account (phone)
- Queue is free for next ticket start

---

## 2.4 Edge Cases
- Customer No Show → status `NO_SHOW` (or CANCELLED if cancelled by customer)
- Wrong profile selected → allow owner/cashier override to re-link ticket to correct profile

---

# 3) OWNER FLOW

## 3.1 Setup / Onboarding (Owner only)
1. Create shop and branch.
2. Set chair count (capacity baseline).
3. Create services & pricing.
4. Register barbers (create users + role assignment).
5. Configure loyalty rule placeholder (e.g., "5 cuts reward") at shop level.

---

## 3.2 Daily Monitoring
Owner dashboard:
- Waiting count
- Active barbers
- Simple metrics (today's completed cuts, etc.)

Live Queue view:
- Tickets by status
- Assignments (barber / chair)
- Manual override (admin only, minimal UI):
  - mark cancelled/no show
  - re-link ticket to profile

---

# 4) CASHIER FLOW (Optional Role)
Cashier is optional but recommended for operational reality.

## 4.1 Payment is Separate from Queue Status
- Queue ends at barber "Done Cut".
- Payment status is tracked separately (PAID / UNPAID).

## 4.2 Collect Payment
1. Cashier searches ticket by:
   - queue number
   - phone number
2. Cashier selects ticket(s) to pay (supports multiple kids).
3. Cashier marks payment status = PAID and records method/amount (optional in MVP).

**Important**
- Payment must NOT block queue progression.
