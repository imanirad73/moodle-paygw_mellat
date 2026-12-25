<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Persian strings for paygw_mellat.
 *
 * @package    paygw_mellat
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allstatuses'] = 'همه وضعیت‌ها';
$string['amount'] = 'مبلغ';
$string['bankaddresses'] = 'نشانی‌های بانک';
$string['bankaddresses_desc'] = 'نشانی وب‌سرویس و صفحه‌های پرداخت بانک ملت. تا زمانی که بانک نشانی دیگری اعلام نکرده است، مقدارهای پیش‌فرض را تغییر ندهید.';
$string['bankresponse'] = 'پاسخ بانک';
$string['callbackurl'] = 'نشانی بازگشت';
$string['callbackurl_desc'] = 'بانک پرداخت‌کننده را به این نشانی برمی‌گرداند. این نشانی باید روی دامنه‌ای باشد که نزد به‌پرداخت ملت ثبت کرده‌اید و نشانی IP این سرور Moodle نیز باید در بانک ثبت شده باشد.';
$string['cardpan'] = 'کارت';
$string['erroramount'] = 'مبلغ پرداخت باید بیشتر از صفر باشد.';
$string['errorbankconnection'] = 'ارتباط با بانک برقرار نشد. لطفاً چند دقیقه دیگر دوباره تلاش کنید.';
$string['errorbankresponse'] = 'پاسخ دریافت‌شده از بانک قابل خواندن نبود.';
$string['errorbusy'] = 'این پرداخت در حال پردازش است. لطفاً کمی صبر کنید و صفحه را دوباره بارگذاری کنید.';
$string['errorcallback'] = 'اطلاعات پرداختی که بانک فرستاده است با هیچ پرداختی در این سایت مطابقت ندارد.';
$string['errorcurrency'] = 'بانک ملت فقط پرداخت به ریال ایران (IRR) را می‌پذیرد، نه {$a}.';
$string['errordeliver'] = 'پرداخت دریافت شد اما خرید کامل نشد.';
$string['errorhttpsurl'] = 'نشانی‌ای وارد کنید که با https:// شروع شود، یا برای استفاده از نشانی پیش‌فرض، این بخش را خالی بگذارید.';
$string['errorpayrequest'] = 'شروع پرداخت ممکن نشد. پاسخ بانک: {$a}';
$string['errorterminalid'] = 'شماره ترمینال فقط باید شامل رقم باشد.';
$string['errortoomany'] = 'در مدت کوتاهی پرداخت‌های زیادی را شروع کرده‌اید. لطفاً چند دقیقه صبر کنید و دوباره تلاش کنید.';
$string['eventtransactionstatuschanged'] = 'تغییر وضعیت تراکنش بانک ملت';
$string['gatewaydescription'] = 'پرداخت با همه کارت‌های عضو شبکه شتاب از طریق درگاه پرداخت بانک ملت (به‌پرداخت ملت).';
$string['gatewayname'] = 'بانک ملت';
$string['gotobank'] = 'رفتن به صفحه پرداخت بانک';
$string['item'] = 'مورد';
$string['language'] = 'زبان صفحه پرداخت';
$string['language_auto'] = 'مطابق زبان کاربر (فارسی یا انگلیسی)';
$string['language_en'] = 'انگلیسی';
$string['language_fa'] = 'فارسی';
$string['language_help'] = 'زبان صفحه پرداخت بانک. در حالت خودکار، کاربرانی که Moodle را به فارسی می‌بینند صفحه فارسی و بقیه کاربران صفحه انگلیسی را می‌بینند.';
$string['mellat:managetransactions'] = 'بررسی و تکمیل تراکنش‌های بانک ملت';
$string['mellat:viewtransactions'] = 'مشاهده تراکنش‌های بانک ملت';
$string['messageprovider:transactionproblem'] = 'پرداخت‌های بانک ملت که نیاز به بررسی دارند';
$string['notransactions'] = 'هیچ تراکنشی وجود ندارد.';
$string['orderid'] = 'شماره سفارش';
$string['password'] = 'رمز عبور';
$string['password_help'] = 'رمز عبور پذیرنده که به‌پرداخت ملت در اختیار شما گذاشته است.';
$string['paymentresult'] = 'نتیجه پرداخت';
$string['paymentsuccessful'] = 'پرداخت شما با موفقیت انجام شد. شماره مرجع بانک: {$a}';
$string['paymenturl'] = 'صفحه پرداخت (فارسی)';
$string['paymenturlen'] = 'صفحه پرداخت (انگلیسی)';
$string['pluginname'] = 'بانک ملت';
$string['pluginname_desc'] = 'افزونه بانک ملت (به‌پرداخت ملت) امکان پرداخت به ریال را با همه کارت‌های عضو شبکه شتاب فراهم می‌کند. اطلاعات پذیرنده را در تنظیمات حساب پرداخت وارد کنید. <a href="{$a}">فهرست تراکنش‌ها</a> را هم ببینید.';
$string['privacy:metadata:bank'] = 'برای انجام پرداخت، اطلاعاتی به درگاه پرداخت به‌پرداخت ملت فرستاده می‌شود. پرداخت‌کننده اطلاعات کارت را در صفحه خود بانک وارد می‌کند.';
$string['privacy:metadata:bank:additionaldata'] = 'آنچه برای آن پرداخت می‌شود (مؤلفه، بخش پرداخت و مورد).';
$string['privacy:metadata:bank:amount'] = 'مبلغ قابل پرداخت.';
$string['privacy:metadata:bank:mobile'] = 'شماره تلفن همراه پرداخت‌کننده، فقط اگر در حساب پرداخت فعال شده باشد.';
$string['privacy:metadata:bank:orderid'] = 'شماره سفارش پرداخت.';
$string['privacy:metadata:paygw_mellat_tx'] = 'پرداخت‌هایی که از طریق بانک ملت انجام شده است.';
$string['privacy:metadata:paygw_mellat_tx:amount'] = 'مبلغ پرداخت.';
$string['privacy:metadata:paygw_mellat_tx:cardpan'] = 'شماره کارت پوشیده‌شده‌ای که بانک گزارش داده است.';
$string['privacy:metadata:paygw_mellat_tx:finalamount'] = 'مبلغ کسرشده از کارت، طبق گزارش بانک.';
$string['privacy:metadata:paygw_mellat_tx:item'] = 'آنچه برای آن پرداخت شده است (مؤلفه، بخش پرداخت و مورد).';
$string['privacy:metadata:paygw_mellat_tx:orderid'] = 'شماره سفارشی که به بانک فرستاده شده است.';
$string['privacy:metadata:paygw_mellat_tx:paymentid'] = 'رکورد پرداخت Moodle که برای این پرداخت ساخته شده است.';
$string['privacy:metadata:paygw_mellat_tx:refid'] = 'شناسه پرداختی که بانک برگردانده است.';
$string['privacy:metadata:paygw_mellat_tx:rescode'] = 'آخرین کد پاسخ بانک.';
$string['privacy:metadata:paygw_mellat_tx:salereferenceid'] = 'شماره مرجع بانکی پرداخت.';
$string['privacy:metadata:paygw_mellat_tx:status'] = 'وضعیت پرداخت.';
$string['privacy:metadata:paygw_mellat_tx:timecreated'] = 'زمان شروع پرداخت.';
$string['privacy:metadata:paygw_mellat_tx:userid'] = 'کاربری که پرداخت را انجام داده است.';
$string['problem_body'] = 'پرداخت {$a->id} بانک ملت (شماره سفارش {$a->orderid}، شماره مرجع بانک {$a->salereferenceid}) به‌طور خودکار کامل نشد و در وضعیت «{$a->status}» است. اگر برگشت یا تسویه این پرداخت ممکن نشده است، با این شماره‌ها با به‌پرداخت ملت تماس بگیرید و آن را دستی برگشت یا تسویه کنید.

تراکنش‌ها: {$a->url}';
$string['problem_subject'] = 'پرداخت {$a->id} بانک ملت نیاز به بررسی دارد';
$string['processdone'] = 'تراکنش {$a->id} بررسی شد: {$a->before} ← {$a->after}.';
$string['processnow'] = 'بررسی اکنون';
$string['redirecting'] = 'در حال انتقال به صفحه پرداخت بانک ملت هستید.';
$string['rescode_0'] = 'تراکنش با موفقیت انجام شد';
$string['rescode_11'] = 'شماره کارت نامعتبر است';
$string['rescode_111'] = 'صادرکننده کارت نامعتبر است';
$string['rescode_112'] = 'خطای سوییچ صادرکننده کارت';
$string['rescode_113'] = 'پاسخی از صادرکننده کارت دریافت نشد';
$string['rescode_114'] = 'دارنده کارت مجاز به انجام این تراکنش نیست';
$string['rescode_12'] = 'موجودی کافی نیست';
$string['rescode_13'] = 'رمز نادرست است';
$string['rescode_14'] = 'تعداد دفعات وارد کردن رمز بیش از حد مجاز است';
$string['rescode_15'] = 'کارت نامعتبر است';
$string['rescode_16'] = 'دفعات برداشت وجه بیش از حد مجاز است';
$string['rescode_17'] = 'کاربر از انجام تراکنش منصرف شده است';
$string['rescode_18'] = 'تاریخ انقضای کارت گذشته است';
$string['rescode_19'] = 'مبلغ برداشت وجه بیش از حد مجاز است';
$string['rescode_21'] = 'پذیرنده نامعتبر است';
$string['rescode_23'] = 'خطای امنیتی رخ داده است';
$string['rescode_24'] = 'اطلاعات کاربری پذیرنده نامعتبر است';
$string['rescode_25'] = 'مبلغ نامعتبر است';
$string['rescode_31'] = 'پاسخ نامعتبر است';
$string['rescode_32'] = 'فرمت اطلاعات واردشده صحیح نیست';
$string['rescode_33'] = 'حساب نامعتبر است';
$string['rescode_34'] = 'خطای سیستمی';
$string['rescode_35'] = 'تاریخ نامعتبر است';
$string['rescode_41'] = 'شماره درخواست تکراری است';
$string['rescode_412'] = 'شناسه قبض نادرست است';
$string['rescode_413'] = 'شناسه پرداخت نادرست است';
$string['rescode_414'] = 'سازمان صادرکننده قبض نامعتبر است';
$string['rescode_415'] = 'زمان جلسه کاری به پایان رسیده است';
$string['rescode_416'] = 'خطا در ثبت اطلاعات';
$string['rescode_417'] = 'شناسه پرداخت‌کننده نامعتبر است';
$string['rescode_418'] = 'اشکال در تعریف اطلاعات مشتری';
$string['rescode_419'] = 'تعداد دفعات ورود اطلاعات از حد مجاز گذشته است';
$string['rescode_42'] = 'تراکنش Sale یافت نشد';
$string['rescode_421'] = 'IP نامعتبر است (نشانی IP سرور در بانک ثبت نشده است)';
$string['rescode_43'] = 'قبلاً درخواست Verify داده شده است';
$string['rescode_44'] = 'درخواست Verify یافت نشد';
$string['rescode_45'] = 'تراکنش Settle شده است';
$string['rescode_46'] = 'تراکنش Settle نشده است';
$string['rescode_47'] = 'تراکنش Settle یافت نشد';
$string['rescode_48'] = 'تراکنش Reverse شده است';
$string['rescode_51'] = 'تراکنش تکراری است';
$string['rescode_54'] = 'تراکنش مرجع موجود نیست';
$string['rescode_55'] = 'تراکنش نامعتبر است';
$string['rescode_61'] = 'خطا در واریز';
$string['rescode_62'] = 'مسیر بازگشت به سایت در دامنه ثبت‌شده برای پذیرنده قرار ندارد';
$string['rescode_98'] = 'سقف استفاده از رمز ایستا به پایان رسیده است';
$string['rescode_995'] = 'تعلق کارت بانکی به مشتری احراز نشد';
$string['rescode_none'] = 'پاسخی از بانک دریافت نشد';
$string['rescode_other'] = 'کد {$a}';
$string['result_failed'] = 'پرداخت انجام نشد: {$a}. اگر مبلغی از کارت شما کسر شده باشد، بانک آن را به‌طور خودکار برمی‌گرداند.';
$string['result_reversed'] = 'پرداخت کامل نشد و لغو شد. مبلغ از طرف بانک به کارت شما برگردانده می‌شود.';
$string['result_unknown'] = 'نتیجه پرداخت از بانک تأیید نشد. اگر مبلغی از کارت شما کسر شده باشد، به‌طور خودکار برگردانده می‌شود. لطفاً پیش از پرداخت دوباره، حساب خود را بررسی کنید یا با مدیر سایت تماس بگیرید.';
$string['salereferenceid'] = 'شماره مرجع بانک';
$string['sendmobile'] = 'فرستادن شماره همراه به بانک';
$string['sendmobile_help'] = 'در صورت فعال بودن، شماره تلفن همراه پروفایل کاربر به صفحه پرداخت فرستاده می‌شود تا بانک کارت‌هایی را که پرداخت‌کننده با این شماره ذخیره کرده است نمایش دهد. فقط شماره‌های همراه ایران فرستاده می‌شوند.';
$string['serviceurl'] = 'وب‌سرویس';
$string['status'] = 'وضعیت';
$string['status_completed'] = 'تکمیل‌شده';
$string['status_expired'] = 'منقضی‌شده';
$string['status_failed'] = 'ناموفق';
$string['status_new'] = 'جدید';
$string['status_pending'] = 'در انتظار پرداخت';
$string['status_reversed'] = 'برگشت‌خورده';
$string['status_unknown'] = 'در انتظار برگشت';
$string['status_verified'] = 'پرداخت‌شده، در انتظار تسویه';
$string['taskprocesstransactions'] = 'تکمیل تراکنش‌های بانک ملت';
$string['terminalid'] = 'شماره ترمینال';
$string['terminalid_help'] = 'شماره ترمینالی که به‌پرداخت ملت در اختیار شما گذاشته است.';
$string['transactions'] = 'تراکنش‌های بانک ملت';
$string['username'] = 'نام کاربری';
$string['username_help'] = 'نام کاربری پذیرنده که به‌پرداخت ملت در اختیار شما گذاشته است.';
