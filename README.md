# Bank Mellat payment gateway (`paygw_mellat`)

> [!NOTE]
> **Beta release (MATURITY_BETA).** The plugin is feature-complete and being tested.
> Try it on a test site first and report any problems in the [issue tracker](https://github.com/imanirad73/moodle-paygw_mellat/issues).

A Moodle payment gateway for the Bank Mellat (Behpardakht Mellat, به‌پرداخت ملت) internet payment
gateway. Users pay in Iranian Rial with any Shetab bank card, for everything that uses Moodle payments,
such as *Enrolment on payment* (`enrol_fee`).

## Features

- Works with every Moodle feature that uses the core payment subsystem (course fees and other plugins).
- The amount is always calculated on the server; the browser cannot change it.
- Every payment is confirmed directly with the bank (verify) before the purchase is delivered, then
  settled, as the bank requires. Repeated or forged returns from the bank cannot deliver a purchase twice.
- If a purchase cannot be delivered after the bank took the money, the payment is reversed automatically
  so the money goes back to the payer's card.
- A scheduled task completes unfinished settlements, reverses uncertain payments and expires abandoned ones.
  Managers get a notification when a payment could not be reversed or settled automatically.
- Every status change is logged as a Moodle event.
- Transactions page for administrators and finance staff, with status filter and bank response codes.
- The Behpardakht Mellat logo is shown in Moodle's payment dialog.
- Persian or English bank payment page, automatically by the user's language.
- Optional: send the user's mobile number to the bank so saved cards are offered.
- Optional surcharge, like other Moodle payment gateways.
- No PHP SOAP extension needed.

## Requirements

- Moodle 4.5 or later (tested up to 5.3)
- PHP 8.1 or later
- A merchant contract with Behpardakht Mellat, which gives you a **terminal ID**, a **username** and a
  **password**
- The domain of your Moodle site registered with the bank, and the public IP address of your Moodle
  server registered with the bank (otherwise the bank answers with error 421)
- The Moodle server must be able to reach `https://bpm.shaparak.ir` (port 443)

## Installation

### Manual installation from a ZIP file

1. Download the latest release ZIP from the
   [Releases](https://github.com/imanirad73/moodle-paygw_mellat/releases) page.
2. Extract it into `<moodle dirroot>/payment/gateway/mellat`
   (for Moodle 5.1 and later: `<moodle dirroot>/public/payment/gateway/mellat`).
3. Log in as an administrator and visit *Site administration → Notifications* to finish the installation.

### Installation with Git

```bash
cd <moodle dirroot>          # add /public for Moodle 5.1+
git clone https://github.com/imanirad73/moodle-paygw_mellat.git payment/gateway/mellat
```
Then visit *Site administration → Notifications*.

## Configuration

1. Enable the gateway in *Site administration → Plugins → Payment gateways → Manage payment gateways*.
2. Go to *Site administration → Payments → Payment accounts*, create an account (or use an existing
   one) and click **Bank Mellat** in its row. Fill in:
   - **Terminal ID**, **Username**, **Password** — as given by Behpardakht Mellat;
   - **Payment page language** — automatic (Persian for Persian users, English for others), Persian or English;
   - **Send the mobile number to the bank** — off by default; when on, the mobile phone from the user's
     profile is sent so the bank can offer the payer's saved cards;
   - tick **Enable** and save.

   The form also shows the **return address** of your site. It must be on the domain registered with the bank.
3. Use the account where payments are set up. For course fees: enable *Enrolment on payment* in
   *Site administration → Plugins → Enrolments*, then add it to a course, choose the payment account and
   the currency **Iranian Rial**.

> [!IMPORTANT]
> Bank Mellat only accepts **Iranian Rial (IRR)**. Enter prices in Rial, not in Toman
> (1 Toman = 10 Rial). The gateway is only offered for items priced in IRR.

Site-wide settings are in *Site administration → Plugins → Payment gateways → Bank Mellat*:
- **Surcharge** — percentage added to the price when paying with this gateway;
- **Bank addresses** — the web service and payment page addresses (https only; empty means the default).
  Keep the defaults unless the bank gives you different addresses.

## Usage

1. The user clicks the payment button (for example *Select payment type* on a course), chooses
   **Bank Mellat** and continues.
2. The user is sent to the bank's payment page, enters the card details there, and is sent back to Moodle.
3. Moodle confirms the payment with the bank and completes the purchase (for example, enrols the user in
   the course). The user sees the bank reference number.

If the payment fails or is cancelled, the user sees the reason given by the bank and can try again.
Money taken from a card for a payment that could not be completed is returned by the bank.

### Transactions

*Site administration → Plugins → Payment gateways → Bank Mellat transactions* lists all payments with
their order number, bank reference number, masked card number, status and the last bank response.
Users with the right capability can click **Check now** to complete or clean up an unfinished
transaction immediately instead of waiting for the scheduled task. Managers who are not site
administrators open the page at `<your site>/payment/gateway/mellat/transactions.php`.

If a payment could not be reversed or settled automatically, users with the capability
`paygw/mellat:managetransactions` and site administrators receive a notification (*Bank Mellat payments
that need attention*) with the order and bank reference numbers, so the case can be resolved with
Behpardakht Mellat. Settlement is retried for 7 days; reversal of a payment that was taken but not
delivered is retried until it succeeds.

| Status | Meaning |
|---|---|
| New | Created, no payment token from the bank yet |
| Waiting for payment | The user was sent to the bank |
| Failed | The bank refused the request or the payment |
| Paid, awaiting settlement | Confirmed and delivered; settlement is retried automatically |
| Completed | Confirmed, delivered and settled |
| To be reversed | The bank may hold the money but the purchase was not delivered; it is reversed automatically |
| Reversed | Reversed; the bank returns the money to the card |
| Expired | The user never came back from the bank |

## Capabilities

| Capability | Description | Default roles |
|---|---|---|
| `paygw/mellat:viewtransactions` | View the Bank Mellat transactions page | Manager |
| `paygw/mellat:managetransactions` | Use *Check now* on unfinished transactions and receive notifications about payments that need attention | Manager |

## Scheduled tasks

| Task | Default schedule | Purpose |
|---|---|---|
| Complete Bank Mellat transactions (`\paygw_mellat\task\process_transactions`) | Every 10 minutes | Settles confirmed payments, reverses uncertain ones, expires abandoned ones |

Make sure Moodle cron runs regularly.

## Privacy

The plugin stores, for each payment: the user, what was paid for, the amount, the order number, the bank
payment token and reference number, the masked card number reported by the bank and the status. To
process a payment it sends the order number, the amount, what is paid for (and, only if enabled, the
user's mobile number) to Behpardakht Mellat; the card
details are entered on the bank's own page and never reach Moodle.
It implements the Moodle Privacy API, so data can be exported and deleted through the standard
data-privacy tools. When the data of a user is deleted while one of their payments is still being
settled or reversed, that payment is kept without the user and card number, so the bank process can finish.

## Languages

English and Persian (فارسی) are included, with full right-to-left support.
Further translations are welcome via [AMOS](https://lang.moodle.org/).

## Upgrading

Replace the plugin folder with the new version (or `git pull`) and visit
*Site administration → Notifications*. See [CHANGES.md](CHANGES.md) for what changed.

## Uninstalling

*Site administration → Plugins → Plugins overview → Uninstall*. The transaction records of this gateway
are deleted; the payment records kept by Moodle itself remain.

## Support and bug reports

Please report bugs and request features in the
[issue tracker](https://github.com/imanirad73/moodle-paygw_mellat/issues).
For security issues, do not open a public issue — email airid73@gmail.com instead.

Questions about your merchant contract, terminal, registered domain or IP address must be addressed to
Behpardakht Mellat.

## Moodle release support

| Plugin version | Moodle versions |
|---|---|
| 0.9 | 4.5 – 5.3 |

## Author

Ali Imanirad — [imanirad.ir](https://imanirad.ir)

## License

This program is free software: you can redistribute it and/or modify it under the terms of the
GNU General Public License as published by the Free Software Foundation, either version 3 of the
License, or (at your option) any later version. See [LICENSE](LICENSE).

© 2026 Ali Imanirad

Bank Mellat and Behpardakht Mellat are names of their respective owners. The Behpardakht Mellat logo
(`pix/img.png`, shown in the payment dialog) is a trademark of Behpardakht Mellat, taken from its official
website, and is not covered by the GPL licence of this plugin. This plugin is an independent project and is
not affiliated with or endorsed by them.

## راهنمای فارسی

<div dir="rtl">

> [!NOTE]
> **نسخه آزمایشی (Beta):** امکانات افزونه کامل است و در حال آزمایش است.
> لطفاً ابتدا آن را روی یک سایت آزمایشی نصب کنید و مشکلات را در [بخش Issues](https://github.com/imanirad73/moodle-paygw_mellat/issues) گزارش دهید.

### معرفی

درگاه پرداخت بانک ملت (به‌پرداخت ملت) برای Moodle. کاربران با همه کارت‌های عضو شبکه شتاب و به ریال
پرداخت می‌کنند؛ برای همه بخش‌هایی که از سامانه پرداخت Moodle استفاده می‌کنند، مانند «ثبت‌نام با پرداخت» (`enrol_fee`).

### امکانات

- مبلغ همیشه در سرور محاسبه می‌شود و مرورگر نمی‌تواند آن را تغییر دهد.
- هر پرداخت پیش از تحویل خرید، مستقیماً از بانک تأیید (Verify) و سپس تسویه (Settle) می‌شود. بازگشت تکراری
  یا جعلی از بانک نمی‌تواند خریدی را دو بار تحویل دهد.
- اگر پس از کسر مبلغ، تحویل خرید ممکن نباشد، پرداخت به‌طور خودکار برگشت (Reverse) داده می‌شود.
- یک وظیفه زمان‌بندی‌شده تسویه‌های ناتمام را کامل می‌کند، پرداخت‌های نامعلوم را برگشت می‌دهد و
  پرداخت‌های رهاشده را منقضی می‌کند. اگر برگشت یا تسویه خودکار ممکن نشود، به مدیران اعلان فرستاده می‌شود.
- صفحه فهرست تراکنش‌ها برای مدیران و کارشناسان مالی.
- نمایش نشان (لوگوی) به‌پرداخت ملت در پنجره انتخاب روش پرداخت Moodle.
- صفحه پرداخت بانک به فارسی یا انگلیسی، به‌طور خودکار مطابق زبان کاربر.
- امکان فرستادن شماره همراه کاربر به بانک برای نمایش کارت‌های ذخیره‌شده (اختیاری).
- نیازی به افزونه SOAP در PHP ندارد.

### پیش‌نیازها

- Moodle نسخه ۴٫۵ یا بالاتر (آزموده‌شده تا ۵٫۳) و PHP نسخه ۸٫۱ یا بالاتر
- قرارداد پذیرندگی با به‌پرداخت ملت و داشتن **شماره ترمینال**، **نام کاربری** و **رمز عبور**
- ثبت دامنه سایت Moodle و نشانی IP عمومی سرور Moodle نزد بانک (در غیر این صورت بانک خطای ۴۲۱ می‌دهد)
- دسترسی سرور Moodle به `https://bpm.shaparak.ir` (درگاه ۴۴۳)

### نصب

1. فایل ZIP آخرین نسخه را از صفحه [Releases](https://github.com/imanirad73/moodle-paygw_mellat/releases) دریافت کنید.
2. آن را در مسیر `payment/gateway/mellat` در پوشه Moodle باز کنید
   (در Moodle نسخه ۵٫۱ به بعد: `public/payment/gateway/mellat`).
3. با حساب مدیر وارد شوید و به *مدیریت سایت ← اعلان‌ها* بروید تا نصب کامل شود.

یا با Git:

<div dir="ltr">

```bash
git clone https://github.com/imanirad73/moodle-paygw_mellat.git payment/gateway/mellat
```

</div>

### پیکربندی

1. در *مدیریت سایت ← افزونه‌ها ← درگاه‌های پرداخت ← مدیریت درگاه‌های پرداخت*، درگاه «بانک ملت» را فعال کنید.
2. در *مدیریت سایت ← پرداخت‌ها ← حساب‌های پرداخت* یک حساب بسازید و در ردیف آن روی «بانک ملت» کلیک کنید.
   شماره ترمینال، نام کاربری و رمز عبور را وارد کنید، زبان صفحه پرداخت را انتخاب کنید، گزینه «فعال» را بزنید و ذخیره کنید.
   «نشانی بازگشت» نمایش‌داده‌شده در فرم باید روی دامنه ثبت‌شده نزد بانک باشد.
3. برای فروش درس: «ثبت‌نام با پرداخت» را در *مدیریت سایت ← افزونه‌ها ← ثبت‌نام‌ها* فعال کنید، سپس آن را به درس
   اضافه کنید و حساب پرداخت و واحد پول **ریال ایران** را انتخاب کنید.

> [!IMPORTANT]
> بانک ملت فقط **ریال (IRR)** را می‌پذیرد. قیمت‌ها را به ریال وارد کنید، نه تومان (هر تومان = ۱۰ ریال).

تنظیمات کلی (کارمزد اضافه و نشانی‌های بانک) در *مدیریت سایت ← افزونه‌ها ← درگاه‌های پرداخت ← بانک ملت* است.
نشانی‌های بانک را تا زمانی که بانک نشانی دیگری اعلام نکرده است تغییر ندهید.

### فهرست تراکنش‌ها

در *مدیریت سایت ← افزونه‌ها ← درگاه‌های پرداخت ← تراکنش‌های بانک ملت* همه پرداخت‌ها با شماره سفارش،
شماره مرجع بانک، شماره کارت پوشیده، وضعیت و آخرین پاسخ بانک دیده می‌شوند. با دکمه «بررسی اکنون» می‌توان
تراکنش ناتمام را بی‌درنگ تکمیل یا پاک‌سازی کرد. مدیرانی که مدیر کل سایت نیستند، این صفحه را در نشانی
`payment/gateway/mellat/transactions.php` سایت خود باز می‌کنند. اجرای منظم cron در Moodle لازم است.

### حریم خصوصی

برای هر پرداخت، کاربر، مبلغ، شماره سفارش، شماره مرجع بانک، شماره کارت پوشیده و وضعیت ذخیره می‌شود.
اطلاعات کارت در صفحه خود بانک وارد می‌شود و هرگز به Moodle نمی‌رسد.

### پشتیبانی

اشکال‌ها و پیشنهادها را در [بخش Issues](https://github.com/imanirad73/moodle-paygw_mellat/issues) ثبت کنید.
مشکلات امنیتی را به‌صورت عمومی ثبت نکنید و به airid73@gmail.com ایمیل بزنید.
پرسش‌های مربوط به قرارداد پذیرندگی، ترمینال، دامنه یا IP ثبت‌شده را باید از به‌پرداخت ملت بپرسید.

نام و نشان بانک ملت و به‌پرداخت ملت متعلق به صاحبان آن‌هاست. نشان به‌پرداخت (`pix/img.png`) از وب‌سایت رسمی
به‌پرداخت ملت گرفته شده و مشمول مجوز GPL این افزونه نیست. این افزونه پروژه‌ای مستقل است و وابستگی یا تأییدی
از سوی آن‌ها ندارد.

</div>
