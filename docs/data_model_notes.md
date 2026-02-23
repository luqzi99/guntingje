## Identity Model: Phone Account + Profiles

### Why
A single phone number can represent a household:
- Father brings multiple children
- Each child needs separate haircut history ("passport")
- Loyalty is often preferred as a single pool

### Core Rules
- **Account** is keyed by phone number.
- **Profiles** belong to an account.
- **Haircut passport** is stored per profile.
- **Loyalty** is stored per account (shared).

---

## Suggested Entities (MVP)

### accounts
- id
- phone (unique)
- phone_verified_at (nullable)
- created_at, updated_at

### profiles
- id
- account_id (FK)
- name
- relationship_label (optional: father/child)
- created_at, updated_at

### shops
- id
- owner_user_id
- name
- created_at, updated_at

### branches
- id
- shop_id
- name
- address
- chair_count (int)
- hours_json (nullable)
- created_at, updated_at

### services
- id
- shop_id
- name
- duration_min (int)
- price_cents (int)
- active (bool)
- created_at, updated_at

### barbers
- id
- shop_id
- user_id (FK)
- display_name
- phone (nullable)
- active (bool)

### queue_tickets
- id
- branch_id
- profile_id (nullable)
- guest_name (nullable)
- status (enum: WAITING, IN_PROGRESS, DONE, CANCELLED, NO_SHOW)
- number (int; per branch per day recommended)
- barber_id (nullable)
- chair_id (nullable, optional)
- started_at (nullable)
- completed_at (nullable)
- created_at, updated_at

### haircut_records
- id
- queue_ticket_id
- profile_id (nullable)
- barber_id
- service_id (nullable)
- remarks (nullable)
- created_at, updated_at

### haircut_photos
- id
- haircut_record_id
- kind (enum: FRONT, BACK, LEFT, RIGHT, OTHER)
- path
- created_at, updated_at

### loyalty_accounts
- id
- account_id
- shop_id
- points_int
- updated_at

### otp_verifications
- id
- phone
- code_hash
- expires_at
- verified_at (nullable)
- created_at

### payments (optional MVP-lite)
- id
- queue_ticket_id
- status (PAID/UNPAID)
- method (nullable)
- amount_cents (nullable)
- created_at, updated_at

---

## Queue Capacity Rule (Chair Count)
- `chair_count` defines how many tickets can be `IN_PROGRESS` concurrently per branch.
- Barber can only start a ticket if `IN_PROGRESS < chair_count` OR if barber is assigned a chair (advanced).

---

## Queue Progression Rule
- Only barber "Done Cut" changes ticket → `DONE`.
- Payment does not affect ticket status.

---

## Loyalty Rule (Account-level)
- On successful "Done Cut" + record save:
  - increment `loyalty_accounts.points_int` for the account tied to the profile
- If ticket has no profile/account (guest):
  - no loyalty increment unless ticket is later attached to a phone account
