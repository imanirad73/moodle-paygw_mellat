# Changes

## 0.9.1 (2026-12-25) — beta

- Show the Behpardakht Mellat logo in the "Select payment type" dialog.

## 0.9.0 (2026-12-25) — beta

- First beta release. Installed and checked on a production-like site.
- Transactions page: the Item column shows the plugin name with the payment area and item id.
- Transactions page: unpaid or expired transactions no longer show the payment request code 0 as
  "Transaction successful".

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
