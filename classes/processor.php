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

namespace paygw_mellat;

use core_payment\helper;

/**
 * Runs a payment through the Bank Mellat gateway and keeps the transaction record up to date.
 *
 * Life cycle of a transaction (field status of paygw_mellat_tx):
 * - new: record created, no token from the bank yet;
 * - pending: token (RefId) received, the user was sent to the bank;
 * - failed: the bank refused the request or the payment (see rescode);
 * - verified: the bank confirmed the sale and the order was delivered, settlement still to be done;
 * - completed: delivered and settled;
 * - unknown: money may be held by the bank but the order was not delivered; it must be reversed;
 * - reversed: the sale was reversed, the money goes back to the card;
 * - expired: the user never came back from the bank.
 *
 * @package    paygw_mellat
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class processor {
    /** @var string Gateway name in core_payment. */
    public const GATEWAY = 'mellat';

    /** @var string Status: record created. */
    public const STATUS_NEW = 'new';
    /** @var string Status: user sent to the bank. */
    public const STATUS_PENDING = 'pending';
    /** @var string Status: payment failed or refused. */
    public const STATUS_FAILED = 'failed';
    /** @var string Status: verified and delivered, not settled yet. */
    public const STATUS_VERIFIED = 'verified';
    /** @var string Status: delivered and settled. */
    public const STATUS_COMPLETED = 'completed';
    /** @var string Status: result uncertain, must be reversed. */
    public const STATUS_UNKNOWN = 'unknown';
    /** @var string Status: reversed. */
    public const STATUS_REVERSED = 'reversed';
    /** @var string Status: the user never returned from the bank. */
    public const STATUS_EXPIRED = 'expired';

    /** @var string[] All statuses, in display order. */
    public const STATUSES = [
        self::STATUS_NEW, self::STATUS_PENDING, self::STATUS_FAILED, self::STATUS_VERIFIED,
        self::STATUS_COMPLETED, self::STATUS_UNKNOWN, self::STATUS_REVERSED, self::STATUS_EXPIRED,
    ];

    /** @var int Seconds after which a transaction without an answer from the bank expires. */
    public const EXPIRE_AFTER = HOURSECS;

    /** @var int Seconds after which a sale that was never verified is given up (the bank reverses it itself). */
    public const GIVE_UP_AFTER = DAYSECS;

    /** @var int Seconds after which managers are told about a sale that could not be reversed. */
    public const NOTIFY_UNKNOWN_AFTER = 2 * HOURSECS;

    /** @var int Seconds after which managers are told about a sale that could not be settled. */
    public const NOTIFY_UNSETTLED_AFTER = DAYSECS;

    /** @var int Seconds after verification after which the task stops trying to settle a sale. */
    public const STOP_SETTLING_AFTER = 7 * DAYSECS;

    /** @var int Maximum number of payments a user can start in RATE_PERIOD seconds. */
    public const RATE_LIMIT = 10;

    /** @var int Period of RATE_LIMIT, in seconds. */
    public const RATE_PERIOD = 10 * MINSECS;

    /** @var int How many times verification is attempted before the result is treated as unknown. */
    protected const VERIFY_ATTEMPTS = 3;

    /** @var callable|null Factory returning a client for a gateway configuration (used by tests). */
    protected $clientfactory;

    /**
     * Constructor.
     *
     * @param callable|null $clientfactory function(array $config): client, null for the real client
     */
    public function __construct(?callable $clientfactory = null) {
        $this->clientfactory = $clientfactory;
    }

    /**
     * Returns the gateway configuration of a payment account, also when the gateway was disabled since.
     *
     * @param int $accountid Payment account id
     * @return array
     */
    public static function get_account_config(int $accountid): array {
        $account = new \core_payment\account($accountid);
        $gateways = $account->get_gateways(false);
        if (empty($gateways[self::GATEWAY])) {
            return [];
        }
        return $gateways[self::GATEWAY]->get_configuration();
    }

    /**
     * Creates a client for a payment account.
     *
     * @param int $accountid Payment account id
     * @return client
     */
    protected function get_client(int $accountid): client {
        $config = self::get_account_config($accountid);
        if ($this->clientfactory) {
            return call_user_func($this->clientfactory, $config);
        }
        return client::from_config($config);
    }

    /**
     * Computes the amount to pay for an item, surcharge included, in Rial.
     *
     * @param string $component Component
     * @param string $paymentarea Payment area
     * @param int $itemid Item id
     * @return array [\core_payment\local\entities\payable $payable, int $amount]
     * @throws \moodle_exception When the item cannot be paid with this gateway
     */
    public static function get_amount(string $component, string $paymentarea, int $itemid): array {
        $payable = helper::get_payable($component, $paymentarea, $itemid);
        $currency = $payable->get_currency();
        if (!in_array($currency, gateway::get_supported_currencies(), true)) {
            throw new \moodle_exception('errorcurrency', 'paygw_mellat', '', $currency);
        }
        $surcharge = helper::get_gateway_surcharge(self::GATEWAY);
        $amount = (int) round(helper::get_rounded_cost($payable->get_amount(), $currency, $surcharge));
        if ($amount <= 0) {
            throw new \moodle_exception('erroramount', 'paygw_mellat');
        }
        return [$payable, $amount];
    }

    /**
     * Starts a payment: records the transaction and asks the bank for a payment token.
     *
     * @param string $component Component
     * @param string $paymentarea Payment area
     * @param int $itemid Item id
     * @param int $userid Paying user
     * @return \stdClass The transaction record, status pending (token received) or failed
     * @throws \moodle_exception When the item cannot be paid with this gateway, or too many payments were started
     */
    public function start(string $component, string $paymentarea, int $itemid, int $userid): \stdClass {
        global $DB;

        // Throws gatewaynotfound when the gateway is not enabled for the item's account.
        $config = helper::get_gateway_configuration($component, $paymentarea, $itemid, self::GATEWAY);
        [$payable, $amount] = self::get_amount($component, $paymentarea, $itemid);

        $now = time();
        $recent = $DB->count_records_select(
            'paygw_mellat_tx',
            'userid = :userid AND timecreated > :since',
            ['userid' => $userid, 'since' => $now - self::RATE_PERIOD]
        );
        if ($recent >= self::RATE_LIMIT) {
            throw new \moodle_exception('errortoomany', 'paygw_mellat');
        }

        $tx = (object) [
            'userid' => $userid,
            'accountid' => $payable->get_account_id(),
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'amount' => $amount,
            'currency' => $payable->get_currency(),
            'status' => self::STATUS_NEW,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $tx->id = $DB->insert_record('paygw_mellat_tx', $tx);
        // Order ids must never repeat for a terminal, also after a reinstall: time-based with the record id.
        $tx->orderid = $now * 100000 + ($tx->id % 100000);
        $DB->set_field('paygw_mellat_tx', 'orderid', $tx->orderid, ['id' => $tx->id]);

        $mobile = '';
        if (!empty($config['sendmobile'])) {
            $mobile = self::normalise_mobile((string) $DB->get_field('user', 'phone2', ['id' => $userid]));
        }
        $callbackurl = (new \moodle_url('/payment/gateway/mellat/callback.php'))->out(false);
        $additionaldata = $component . '/' . $paymentarea . '/' . $itemid;

        try {
            [$rescode, $refid] = $this->get_client($tx->accountid)->pay_request(
                $tx->orderid,
                $amount,
                $callbackurl,
                $mobile,
                $additionaldata,
                $now
            );
        } catch (bank_exception $e) {
            $this->update($tx, ['status' => self::STATUS_FAILED]);
            return $tx;
        }
        if ($rescode !== '0') {
            $this->update($tx, ['status' => self::STATUS_FAILED, 'rescode' => self::clean_code($rescode)]);
            return $tx;
        }
        $this->update($tx, ['status' => self::STATUS_PENDING, 'refid' => $refid, 'rescode' => $rescode]);
        $tx->mobile = $mobile;
        return $tx;
    }

    /**
     * Handles the result the bank posts to the callback page.
     *
     * Values posted by the browser are only used to find the transaction and are checked against it;
     * the result itself is always confirmed with the bank.
     *
     * @param array $data RefId, ResCode, SaleOrderId, SaleReferenceId, CardHolderPan, FinalAmount
     * @return \stdClass|null The transaction, null when the data matches no transaction
     */
    public function handle_callback(array $data): ?\stdClass {
        global $DB;

        $orderid = (int) ($data['SaleOrderId'] ?? 0);
        $refid = (string) ($data['RefId'] ?? '');
        if ($orderid <= 0 || $refid === '') {
            return null;
        }
        $tx = $DB->get_record('paygw_mellat_tx', ['orderid' => $orderid]);
        // The bank requires that RefId and SaleOrderId match the request; otherwise verify must not be called.
        if (!$tx || (string) $tx->refid === '' || !hash_equals((string) $tx->refid, $refid)) {
            return null;
        }

        $lock = $this->get_lock($tx->id);
        try {
            $tx = $DB->get_record('paygw_mellat_tx', ['id' => $tx->id], '*', MUST_EXIST);
            if ($tx->status !== self::STATUS_PENDING) {
                // Already handled (repeated post, reload) or expired.
                return $tx;
            }
            $rescode = self::clean_code((string) ($data['ResCode'] ?? ''));
            $salereferenceid = (int) ($data['SaleReferenceId'] ?? 0);
            $finalamount = (string) ($data['FinalAmount'] ?? '');
            $fields = [
                'rescode' => $rescode,
                'salereferenceid' => $salereferenceid > 0 ? $salereferenceid : null,
                'cardpan' => self::clean_pan((string) ($data['CardHolderPan'] ?? '')),
                'finalamount' => $finalamount !== '' ? (int) $finalamount : null,
            ];
            if ($rescode !== '0' || $salereferenceid <= 0) {
                $fields['status'] = self::STATUS_FAILED;
                $this->update($tx, $fields);
                return $tx;
            }
            // From here on the bank may hold the money. Until the order is delivered the transaction must be
            // reversible, also if this request is interrupted: the scheduled task resolves unknown transactions.
            $fields['status'] = self::STATUS_UNKNOWN;
            $this->update($tx, $fields);

            $client = $this->get_client($tx->accountid);
            $outcome = $this->verify_sale($client, $tx);
            if ($outcome === self::STATUS_VERIFIED) {
                $this->update($tx, ['timeverified' => time()]);
                if ($this->deliver($tx)) {
                    $this->settle($client, $tx);
                } else {
                    $this->reverse($client, $tx);
                }
            } else if ($outcome !== self::STATUS_UNKNOWN) {
                $this->update($tx, ['status' => $outcome]);
            }
            return $tx;
        } finally {
            $lock->release();
        }
    }

    /**
     * Completes or cleans up a transaction after the callback: settles verified sales, reverses uncertain
     * ones and expires abandoned ones. Used by the scheduled task and the transactions page.
     *
     * @param \stdClass $tx Transaction record
     * @param int|null $now Current time, null for now
     * @return \stdClass The updated transaction
     */
    public function process(\stdClass $tx, ?int $now = null): \stdClass {
        global $DB;
        $now = $now ?? time();

        $lock = $this->get_lock($tx->id);
        try {
            $tx = $DB->get_record('paygw_mellat_tx', ['id' => $tx->id], '*', MUST_EXIST);
            switch ($tx->status) {
                case self::STATUS_VERIFIED:
                    $this->settle($this->get_client($tx->accountid), $tx);
                    if ($tx->status === self::STATUS_VERIFIED && $tx->timeverified < $now - self::NOTIFY_UNSETTLED_AFTER) {
                        $this->notify_managers($tx);
                    }
                    break;
                case self::STATUS_UNKNOWN:
                    $this->resolve_unknown($this->get_client($tx->accountid), $tx, $now);
                    break;
                case self::STATUS_NEW:
                case self::STATUS_PENDING:
                    if ($tx->timecreated < $now - self::EXPIRE_AFTER) {
                        $this->update($tx, ['status' => self::STATUS_EXPIRED]);
                    }
                    break;
            }
            return $tx;
        } finally {
            $lock->release();
        }
    }

    /**
     * Verifies a sale, retrying as the bank recommends until it gives a definite answer.
     *
     * @param client $client Bank client
     * @param \stdClass $tx Transaction (rescode is updated)
     * @return string STATUS_VERIFIED, STATUS_REVERSED or STATUS_UNKNOWN
     */
    protected function verify_sale(client $client, \stdClass $tx): string {
        for ($i = 0; $i < self::VERIFY_ATTEMPTS; $i++) {
            try {
                $code = self::clean_code($client->verify((int) $tx->orderid, (int) $tx->salereferenceid));
            } catch (bank_exception $e) {
                continue;
            }
            $this->update($tx, ['rescode' => $code]);
            if ($code === '0' || $code === '43') {
                return self::STATUS_VERIFIED;
            }
            if ($code === '48') {
                return self::STATUS_REVERSED;
            }
        }
        // No definite answer: the scheduled task asks for the state of the sale and reverses it if needed.
        return self::STATUS_UNKNOWN;
    }

    /**
     * Records the payment in Moodle and delivers the order, all or nothing.
     *
     * @param \stdClass $tx Verified transaction (status and paymentid are updated on success)
     * @return bool Whether the order was delivered
     */
    protected function deliver(\stdClass $tx): bool {
        global $DB;

        $transaction = $DB->start_delegated_transaction();
        try {
            $paymentid = helper::save_payment(
                (int) $tx->accountid,
                $tx->component,
                $tx->paymentarea,
                (int) $tx->itemid,
                (int) $tx->userid,
                (float) $tx->amount,
                $tx->currency,
                self::GATEWAY
            );
            if (!helper::deliver_order($tx->component, $tx->paymentarea, (int) $tx->itemid, $paymentid, (int) $tx->userid)) {
                throw new \moodle_exception('errordeliver', 'paygw_mellat');
            }
            $this->update($tx, ['status' => self::STATUS_VERIFIED, 'paymentid' => $paymentid], false);
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            try {
                $transaction->rollback($e);
            } catch (\Throwable $rethrown) {
                // Rollback always rethrows; the failure is handled by reversing the sale.
                debugging(
                    'paygw_mellat: delivery failed for transaction ' . $tx->id . ': ' . $e->getMessage(),
                    DEBUG_DEVELOPER
                );
            }
            // Rolled back in the database: restore the in-memory copy.
            $tx->status = self::STATUS_UNKNOWN;
            $tx->paymentid = null;
            return false;
        }
        $this->trigger_event($tx, self::STATUS_UNKNOWN);
        return true;
    }

    /**
     * Settles a verified sale. Without settlement the bank does not pay the merchant.
     *
     * @param client $client Bank client
     * @param \stdClass $tx Transaction in status verified
     */
    protected function settle(client $client, \stdClass $tx): void {
        try {
            $code = self::clean_code($client->settle((int) $tx->orderid, (int) $tx->salereferenceid));
        } catch (bank_exception $e) {
            // Stays verified; the scheduled task tries again.
            return;
        }
        $fields = ['rescode' => $code];
        if ($code === '0' || $code === '45') {
            $fields['status'] = self::STATUS_COMPLETED;
        }
        $this->update($tx, $fields);
    }

    /**
     * Reverses a verified sale that was not delivered.
     *
     * @param client $client Bank client
     * @param \stdClass $tx Transaction
     */
    protected function reverse(client $client, \stdClass $tx): void {
        try {
            $code = self::clean_code($client->reversal((int) $tx->orderid, (int) $tx->salereferenceid));
        } catch (bank_exception $e) {
            $this->update($tx, ['status' => self::STATUS_UNKNOWN]);
            return;
        }
        $status = ($code === '0' || $code === '48') ? self::STATUS_REVERSED : self::STATUS_UNKNOWN;
        $this->update($tx, ['status' => $status, 'rescode' => $code]);
    }

    /**
     * Resolves a transaction whose result is uncertain: reverses it if the bank holds the money.
     *
     * A sale this site verified is never given up: reversal is retried and managers are told if it keeps
     * failing, because the bank only returns unverified sales by itself.
     *
     * @param client $client Bank client
     * @param \stdClass $tx Transaction in status unknown
     * @param int $now Current time
     */
    protected function resolve_unknown(client $client, \stdClass $tx, int $now): void {
        if (!empty($tx->timeverified)) {
            $this->reverse($client, $tx);
        } else {
            try {
                $code = self::clean_code($client->inquiry((int) $tx->orderid, (int) $tx->salereferenceid));
            } catch (bank_exception $e) {
                $code = null;
            }
            if ($code === '0' || $code === '43') {
                // The bank holds the money for a sale that was not delivered.
                $this->reverse($client, $tx);
            } else if ($code === '48') {
                $this->update($tx, ['status' => self::STATUS_REVERSED, 'rescode' => $code]);
            } else if ($code !== null && $tx->timecreated < $now - self::GIVE_UP_AFTER) {
                // The bank says the sale was never verified; it returns unverified sales by itself.
                $this->update($tx, ['status' => self::STATUS_FAILED, 'rescode' => $code]);
            }
        }
        if ($tx->status === self::STATUS_UNKNOWN && $tx->timecreated < $now - self::NOTIFY_UNKNOWN_AFTER) {
            $this->notify_managers($tx);
        }
    }

    /**
     * Tells the managers of transactions, once, that a transaction needs their attention.
     *
     * @param \stdClass $tx Transaction
     */
    protected function notify_managers(\stdClass $tx): void {
        if (!empty($tx->timenotified)) {
            return;
        }
        $context = \context_system::instance();
        $recipients = get_users_by_capability($context, 'paygw/mellat:managetransactions', 'u.*') + get_admins();
        $url = new \moodle_url('/payment/gateway/mellat/transactions.php', ['status' => $tx->status]);
        foreach ($recipients as $recipient) {
            $a = (object) [
                'id' => $tx->id,
                'orderid' => $tx->orderid,
                'salereferenceid' => $tx->salereferenceid,
                'status' => get_string('status_' . $tx->status, 'paygw_mellat'),
                'url' => $url->out(false),
            ];
            $message = new \core\message\message();
            $message->courseid = SITEID;
            $message->component = 'paygw_mellat';
            $message->name = 'transactionproblem';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $recipient;
            $message->subject = get_string('problem_subject', 'paygw_mellat', $a);
            $message->fullmessage = get_string('problem_body', 'paygw_mellat', $a);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = '';
            $message->smallmessage = $message->subject;
            $message->notification = 1;
            $message->contexturl = $url->out(false);
            $message->contexturlname = get_string('transactions', 'paygw_mellat');
            message_send($message);
        }
        $this->update($tx, ['timenotified' => time()]);
    }

    /**
     * Updates fields of a transaction in the database and in the given record.
     *
     * @param \stdClass $tx Transaction
     * @param array $fields Field => value
     * @param bool $event Whether to log a status change
     */
    protected function update(\stdClass $tx, array $fields, bool $event = true): void {
        global $DB;
        $oldstatus = $tx->status ?? null;
        $fields['timemodified'] = time();
        foreach ($fields as $name => $value) {
            $tx->$name = $value;
        }
        $DB->update_record('paygw_mellat_tx', (object) (['id' => $tx->id] + $fields));
        if ($event && isset($fields['status']) && $fields['status'] !== $oldstatus) {
            $this->trigger_event($tx, (string) $oldstatus);
        }
    }

    /**
     * Logs a status change of a transaction.
     *
     * @param \stdClass $tx Transaction with its new status
     * @param string $oldstatus Previous status
     */
    protected function trigger_event(\stdClass $tx, string $oldstatus): void {
        event\transaction_status_changed::create([
            'context' => \context_system::instance(),
            'objectid' => $tx->id,
            'relateduserid' => $tx->userid,
            'other' => [
                'from' => $oldstatus,
                'to' => $tx->status,
                'rescode' => $tx->rescode ?? null,
            ],
        ])->trigger();
    }

    /**
     * Gets an exclusive lock on a transaction.
     *
     * @param int $txid Transaction id
     * @return \core\lock\lock
     * @throws \moodle_exception When the lock cannot be obtained
     */
    protected function get_lock(int $txid): \core\lock\lock {
        $factory = \core\lock\lock_config::get_lock_factory('paygw_mellat');
        $lock = $factory->get_lock('tx' . $txid, 30);
        if (!$lock) {
            throw new \moodle_exception('errorbusy', 'paygw_mellat');
        }
        return $lock;
    }

    /**
     * Converts a mobile number to the form the bank expects (98XXXXXXXXXX).
     *
     * @param string $phone Phone number as entered by the user
     * @return string Normalised number, or '' if it is not an Iranian mobile number
     */
    public static function normalise_mobile(string $phone): string {
        $phone = strtr($phone, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        $digits = preg_replace('/\D/', '', $phone);
        if (preg_match('/^(?:0098|98|0)?(9\d{9})$/', $digits, $m)) {
            return '98' . $m[1];
        }
        return '';
    }

    /**
     * Keeps only digits and mask characters of a card number reported by the bank.
     *
     * @param string $pan Masked card number
     * @return string|null
     */
    public static function clean_pan(string $pan): ?string {
        $pan = substr(preg_replace('/[^0-9*]/', '', $pan), 0, 30);
        return $pan !== '' ? $pan : null;
    }

    /**
     * Keeps only the digits of a response code, at most 10 of them.
     *
     * @param string $code Response code as received
     * @return string
     */
    public static function clean_code(string $code): string {
        return substr(preg_replace('/\D/', '', $code), 0, 10);
    }

    /**
     * Human-readable text for a bank response code.
     *
     * @param string|null $code Response code
     * @return string
     */
    public static function get_rescode_text(?string $code): string {
        if ($code === null || $code === '') {
            return get_string('rescode_none', 'paygw_mellat');
        }
        $sm = get_string_manager();
        if (preg_match('/^\d+$/', $code) && $sm->string_exists('rescode_' . $code, 'paygw_mellat')) {
            return get_string('rescode_' . $code, 'paygw_mellat');
        }
        return get_string('rescode_other', 'paygw_mellat', s($code));
    }
}
