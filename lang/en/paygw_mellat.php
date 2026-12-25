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
 * English strings for paygw_mellat.
 *
 * @package    paygw_mellat
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allstatuses'] = 'All statuses';
$string['amount'] = 'Amount';
$string['bankaddresses'] = 'Bank addresses';
$string['bankaddresses_desc'] = 'Addresses of the Bank Mellat web service and payment pages. Keep the default values unless the bank gives you different addresses.';
$string['bankresponse'] = 'Bank response';
$string['callbackurl'] = 'Return address';
$string['callbackurl_desc'] = 'The bank sends the payer back to this address. It must be on the domain you registered with Behpardakht Mellat, and the IP address of this Moodle server must be registered with the bank.';
$string['cardpan'] = 'Card';
$string['erroramount'] = 'The amount to pay must be greater than zero.';
$string['errorbankconnection'] = 'The bank could not be reached. Please try again in a few minutes.';
$string['errorbankresponse'] = 'The bank sent an answer that could not be read.';
$string['errorbusy'] = 'This payment is being processed. Please wait a moment and reload the page.';
$string['errorcallback'] = 'The payment information sent by the bank does not match any payment on this site.';
$string['errorcurrency'] = 'Bank Mellat only accepts payments in Iranian Rial (IRR), not in {$a}.';
$string['errordeliver'] = 'The payment was received but the purchase could not be completed.';
$string['errorhttpsurl'] = 'Enter an address that starts with https://, or leave the field empty to use the default address.';
$string['errorpayrequest'] = 'The payment could not be started. Bank response: {$a}';
$string['errorterminalid'] = 'The terminal ID must contain digits only.';
$string['errortoomany'] = 'You have started too many payments in a short time. Please wait a few minutes and try again.';
$string['eventtransactionstatuschanged'] = 'Bank Mellat transaction status changed';
$string['gatewaydescription'] = 'Pay with any Shetab bank card through the Bank Mellat (Behpardakht) payment gateway.';
$string['gatewayname'] = 'Bank Mellat';
$string['gotobank'] = 'Go to the bank payment page';
$string['item'] = 'Item';
$string['language'] = 'Payment page language';
$string['language_auto'] = 'Same as the user\'s language (Persian or English)';
$string['language_en'] = 'English';
$string['language_fa'] = 'Persian';
$string['language_help'] = 'Language of the bank payment page. With the automatic setting, users who use Moodle in Persian see the Persian page and all other users see the English page.';
$string['mellat:managetransactions'] = 'Check and complete Bank Mellat transactions';
$string['mellat:viewtransactions'] = 'View Bank Mellat transactions';
$string['messageprovider:transactionproblem'] = 'Bank Mellat payments that need attention';
$string['notransactions'] = 'There are no transactions.';
$string['orderid'] = 'Order number';
$string['password'] = 'Password';
$string['password_help'] = 'The merchant password given by Behpardakht Mellat.';
$string['paymentresult'] = 'Payment result';
$string['paymentsuccessful'] = 'Your payment was successful. Bank reference number: {$a}';
$string['paymenturl'] = 'Payment page (Persian)';
$string['paymenturlen'] = 'Payment page (English)';
$string['pluginname'] = 'Bank Mellat';
$string['pluginname_desc'] = 'The Bank Mellat (Behpardakht Mellat) plugin lets users pay in Iranian Rial with any Shetab bank card. Enter the merchant details in the payment account settings. See also the <a href="{$a}">list of transactions</a>.';
$string['privacy:metadata:bank'] = 'To process a payment, data is sent to the Behpardakht Mellat payment gateway. The payer enters the card details on the bank\'s own page.';
$string['privacy:metadata:bank:additionaldata'] = 'What is being paid for (component, payment area and item).';
$string['privacy:metadata:bank:amount'] = 'The amount to pay.';
$string['privacy:metadata:bank:mobile'] = 'The payer\'s mobile number, only if this is enabled in the payment account.';
$string['privacy:metadata:bank:orderid'] = 'The order number of the payment.';
$string['privacy:metadata:paygw_mellat_tx'] = 'Payments made through Bank Mellat.';
$string['privacy:metadata:paygw_mellat_tx:amount'] = 'The amount of the payment.';
$string['privacy:metadata:paygw_mellat_tx:cardpan'] = 'The masked card number reported by the bank.';
$string['privacy:metadata:paygw_mellat_tx:finalamount'] = 'The amount taken from the card, as reported by the bank.';
$string['privacy:metadata:paygw_mellat_tx:item'] = 'What was paid for (component, payment area and item).';
$string['privacy:metadata:paygw_mellat_tx:orderid'] = 'The order number sent to the bank.';
$string['privacy:metadata:paygw_mellat_tx:paymentid'] = 'The Moodle payment record created for this payment.';
$string['privacy:metadata:paygw_mellat_tx:refid'] = 'The payment token returned by the bank.';
$string['privacy:metadata:paygw_mellat_tx:rescode'] = 'The last response code of the bank.';
$string['privacy:metadata:paygw_mellat_tx:salereferenceid'] = 'The bank reference number of the payment.';
$string['privacy:metadata:paygw_mellat_tx:status'] = 'The state of the payment.';
$string['privacy:metadata:paygw_mellat_tx:timecreated'] = 'The time the payment was started.';
$string['privacy:metadata:paygw_mellat_tx:userid'] = 'The user who made the payment.';
$string['problem_body'] = 'The Bank Mellat payment {$a->id} (order number {$a->orderid}, bank reference number {$a->salereferenceid}) could not be completed automatically and is in the status "{$a->status}". If the payment could not be reversed or settled, contact Behpardakht Mellat with these numbers and refund or settle it manually.

Transactions: {$a->url}';
$string['problem_subject'] = 'Bank Mellat payment {$a->id} needs attention';
$string['processdone'] = 'Transaction {$a->id} checked: {$a->before} → {$a->after}.';
$string['processnow'] = 'Check now';
$string['redirecting'] = 'You are being sent to the Bank Mellat payment page.';
$string['rescode_0'] = 'Transaction successful';
$string['rescode_11'] = 'Invalid card number';
$string['rescode_111'] = 'Invalid card issuer';
$string['rescode_112'] = 'Card issuer switch error';
$string['rescode_113'] = 'No answer from the card issuer';
$string['rescode_114'] = 'The cardholder is not allowed to make this transaction';
$string['rescode_12'] = 'Insufficient funds';
$string['rescode_13'] = 'Wrong PIN';
$string['rescode_14'] = 'Too many wrong PIN entries';
$string['rescode_15'] = 'Invalid card';
$string['rescode_16'] = 'Too many withdrawals';
$string['rescode_17'] = 'The payment was cancelled by the user';
$string['rescode_18'] = 'The card has expired';
$string['rescode_19'] = 'The amount exceeds the allowed limit';
$string['rescode_21'] = 'Invalid merchant';
$string['rescode_23'] = 'Security error';
$string['rescode_24'] = 'Invalid merchant user details';
$string['rescode_25'] = 'Invalid amount';
$string['rescode_31'] = 'Invalid response';
$string['rescode_32'] = 'The data format is not correct';
$string['rescode_33'] = 'Invalid account';
$string['rescode_34'] = 'System error';
$string['rescode_35'] = 'Invalid date';
$string['rescode_41'] = 'Duplicate order number';
$string['rescode_412'] = 'Invalid bill ID';
$string['rescode_413'] = 'Invalid payment ID';
$string['rescode_414'] = 'Invalid bill issuer';
$string['rescode_415'] = 'The session has expired';
$string['rescode_416'] = 'Error while saving the data';
$string['rescode_417'] = 'Invalid payer ID';
$string['rescode_418'] = 'Error in the customer details';
$string['rescode_419'] = 'Too many data entry attempts';
$string['rescode_42'] = 'Sale transaction not found';
$string['rescode_421'] = 'Invalid IP address (the server IP is not registered with the bank)';
$string['rescode_43'] = 'The transaction was already verified';
$string['rescode_44'] = 'Verify request not found';
$string['rescode_45'] = 'The transaction was already settled';
$string['rescode_46'] = 'The transaction is not settled';
$string['rescode_47'] = 'Settle transaction not found';
$string['rescode_48'] = 'The transaction was reversed';
$string['rescode_51'] = 'Duplicate transaction';
$string['rescode_54'] = 'Reference transaction not found';
$string['rescode_55'] = 'Invalid transaction';
$string['rescode_61'] = 'Deposit error';
$string['rescode_62'] = 'The return address is not on the domain registered for the merchant';
$string['rescode_98'] = 'The static PIN usage limit has been reached';
$string['rescode_995'] = 'The bank card does not belong to the customer';
$string['rescode_none'] = 'No answer from the bank';
$string['rescode_other'] = 'Code {$a}';
$string['result_failed'] = 'The payment was not completed: {$a}. If money was taken from your card, the bank returns it automatically.';
$string['result_reversed'] = 'The payment could not be completed and was cancelled. The money will be returned to your card by the bank.';
$string['result_unknown'] = 'The result of the payment could not be confirmed with the bank. If money was taken from your card, it will be returned automatically. Please check your account or contact the site administrator before paying again.';
$string['salereferenceid'] = 'Bank reference number';
$string['sendmobile'] = 'Send the mobile number to the bank';
$string['sendmobile_help'] = 'If enabled, the mobile phone number in the user\'s profile is sent to the payment page, so the bank can offer the cards the payer saved with that number. Only Iranian mobile numbers are sent.';
$string['serviceurl'] = 'Web service';
$string['status'] = 'Status';
$string['status_completed'] = 'Completed';
$string['status_expired'] = 'Expired';
$string['status_failed'] = 'Failed';
$string['status_new'] = 'New';
$string['status_pending'] = 'Waiting for payment';
$string['status_reversed'] = 'Reversed';
$string['status_unknown'] = 'To be reversed';
$string['status_verified'] = 'Paid, awaiting settlement';
$string['taskprocesstransactions'] = 'Complete Bank Mellat transactions';
$string['terminalid'] = 'Terminal ID';
$string['terminalid_help'] = 'The terminal number given by Behpardakht Mellat.';
$string['transactions'] = 'Bank Mellat transactions';
$string['username'] = 'Username';
$string['username_help'] = 'The merchant username given by Behpardakht Mellat.';
