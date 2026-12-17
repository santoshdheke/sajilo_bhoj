---
paths:
  - "app/Billing/**"
  - "app/Models/Billing/**"
  - "app/Console/Commands/SettleBilling.php"
  - "app/Console/Commands/ReferralWithdrawals.php"
  - "Modules/**/app/Http/Controllers/**/Billing*.php"
  - "Modules/**/app/Http/Controllers/**/Subscription*.php"
  - "Modules/**/app/Http/Controllers/**/Referral*.php"
  - "config/billing.php"
---
# Billing, wallet and payments

This code moves real money (eSewa and Khalti top-ups, wallet balances, referral earnings, withdrawals).

- Wrap every balance change in `DB::transaction()` and lock the row (`lockForUpdate()`) before you read a balance
  you are going to change.
- Every balance change writes a matching `WalletTransaction` / `EarningTransaction` row, so the ledger always
  adds up to the balance.
- Gateway callbacks: verify the payment with the gateway's server API (amount, reference id, status) before you
  credit anything. Make the callback idempotent: a top-up that is already credited must not be credited again.
- Use decimal strings or integer paisa for amounts. Never compare floats.
- `billing:settle` runs hourly with `withoutOverlapping()`. It must stay safe to run twice.
- Never log gateway secrets, tokens or full callback payloads that contain them.
- Ask before you change plan prices, limits or the settlement schedule.
