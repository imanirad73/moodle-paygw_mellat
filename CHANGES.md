# Changes

## 0.1.0 (2026-12-25) — alpha

First development version.

- Payments in Iranian Rial through the Bank Mellat (Behpardakht Mellat) gateway, for every Moodle
  feature that uses the core payment subsystem.
- Server-side amount, verification with the bank before delivery, settlement, automatic reversal when
  delivery fails, protection against repeated or forged returns from the bank.
- Scheduled task to settle, reverse or expire unfinished transactions.
- Transactions page with status filter and "Check now" action.
- Persian/English payment page, optional mobile number, surcharge, configurable bank addresses.
- Manager notifications for payments that could not be reversed or settled; events for status changes.
- Privacy API provider. English and Persian language packs.
