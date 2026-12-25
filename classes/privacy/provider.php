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

namespace paygw_mellat\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use paygw_mellat\processor;

/**
 * Privacy provider for paygw_mellat.
 *
 * Transactions are stored per user in the system context. Those that became a Moodle payment are also
 * exported and deleted with that payment through core_payment.
 *
 * @package    paygw_mellat
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_payment\privacy\paygw_provider,
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describes the stored and transmitted personal data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('paygw_mellat_tx', [
            'userid' => 'privacy:metadata:paygw_mellat_tx:userid',
            'component' => 'privacy:metadata:paygw_mellat_tx:item',
            'paymentarea' => 'privacy:metadata:paygw_mellat_tx:item',
            'itemid' => 'privacy:metadata:paygw_mellat_tx:item',
            'amount' => 'privacy:metadata:paygw_mellat_tx:amount',
            'currency' => 'privacy:metadata:paygw_mellat_tx:amount',
            'orderid' => 'privacy:metadata:paygw_mellat_tx:orderid',
            'refid' => 'privacy:metadata:paygw_mellat_tx:refid',
            'salereferenceid' => 'privacy:metadata:paygw_mellat_tx:salereferenceid',
            'cardpan' => 'privacy:metadata:paygw_mellat_tx:cardpan',
            'finalamount' => 'privacy:metadata:paygw_mellat_tx:finalamount',
            'rescode' => 'privacy:metadata:paygw_mellat_tx:rescode',
            'status' => 'privacy:metadata:paygw_mellat_tx:status',
            'paymentid' => 'privacy:metadata:paygw_mellat_tx:paymentid',
            'timecreated' => 'privacy:metadata:paygw_mellat_tx:timecreated',
            'timemodified' => 'privacy:metadata:paygw_mellat_tx:timecreated',
            'timeverified' => 'privacy:metadata:paygw_mellat_tx:timecreated',
            'timenotified' => 'privacy:metadata:paygw_mellat_tx:timecreated',
        ], 'privacy:metadata:paygw_mellat_tx');

        $collection->add_external_location_link('bank', [
            'orderid' => 'privacy:metadata:bank:orderid',
            'amount' => 'privacy:metadata:bank:amount',
            'mobile' => 'privacy:metadata:bank:mobile',
            'additionaldata' => 'privacy:metadata:bank:additionaldata',
        ], 'privacy:metadata:bank');

        return $collection;
    }

    /**
     * Contexts with data of a user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                 WHERE ctx.contextlevel = :contextlevel
                   AND EXISTS (SELECT 1 FROM {paygw_mellat_tx} t WHERE t.userid = :userid)";
        $contextlist->add_from_sql($sql, ['contextlevel' => CONTEXT_SYSTEM, 'userid' => $userid]);
        return $contextlist;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        if (!$userlist->get_context() instanceof \context_system) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {paygw_mellat_tx} WHERE userid > 0', []);
    }

    /**
     * Exports the transactions of a user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_system) {
                continue;
            }
            $records = $DB->get_records('paygw_mellat_tx', ['userid' => $contextlist->get_user()->id], 'id');
            if (!$records) {
                continue;
            }
            $data = array_values(array_map([self::class, 'transform_record'], $records));
            writer::with_context($context)->export_data(
                [get_string('gatewayname', 'paygw_mellat'), get_string('transactions', 'paygw_mellat')],
                (object) ['transactions' => $data]
            );
        }
    }

    /**
     * Deletes all transactions in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context instanceof \context_system) {
            self::delete_transactions($DB->get_fieldset_select('paygw_mellat_tx', 'id', 'userid > 0'));
        }
    }

    /**
     * Deletes the transactions of a user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_system) {
                self::delete_transactions($DB->get_fieldset_select('paygw_mellat_tx', 'id', 'userid = :userid', [
                    'userid' => $contextlist->get_user()->id,
                ]));
            }
        }
    }

    /**
     * Deletes the transactions of several users.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        if (!$userlist->get_context() instanceof \context_system || !$userlist->get_userids()) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        self::delete_transactions($DB->get_fieldset_select('paygw_mellat_tx', 'id', "userid $insql", $params));
    }

    /**
     * Exports the bank details of a payment.
     *
     * @param \context $context
     * @param array $subcontext
     * @param \stdClass $payment
     */
    public static function export_payment_data(\context $context, array $subcontext, \stdClass $payment) {
        global $DB;

        $record = $DB->get_record('paygw_mellat_tx', ['paymentid' => $payment->id]);
        if (!$record) {
            return;
        }
        $subcontext[] = get_string('gatewayname', 'paygw_mellat');
        writer::with_context($context)->export_data($subcontext, self::transform_record($record));
    }

    /**
     * Deletes the bank details of payments.
     *
     * @param string $paymentsql SQL selecting payment ids
     * @param array $paymentparams Parameters of $paymentsql
     */
    public static function delete_data_for_payment_sql(string $paymentsql, array $paymentparams) {
        global $DB;
        $ids = $DB->get_fieldset_select('paygw_mellat_tx', 'id', "paymentid IN ({$paymentsql})", $paymentparams);
        self::delete_transactions($ids);
    }

    /**
     * Deletes transactions, or anonymises those the bank still has to settle or reverse.
     *
     * Payments being settled or reversed keep the data the bank needs, without the user and card. Payments
     * the user may still finish at the bank are expired, so they can no longer be delivered to anybody.
     *
     * @param array $ids Transaction ids
     */
    protected static function delete_transactions(array $ids): void {
        global $DB;
        if (!$ids) {
            return;
        }
        $open = [processor::STATUS_NEW, processor::STATUS_PENDING];
        $unfinished = [processor::STATUS_VERIFIED, processor::STATUS_UNKNOWN];
        foreach (array_chunk($ids, 500) as $chunk) {
            [$idsql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'tx');
            [$opensql, $openparams] = $DB->get_in_or_equal($open, SQL_PARAMS_NAMED, 'op');
            [$unfsql, $unfparams] = $DB->get_in_or_equal($unfinished, SQL_PARAMS_NAMED, 'uf');
            $DB->execute(
                "UPDATE {paygw_mellat_tx} SET status = :expired, userid = 0, cardpan = NULL
                  WHERE id $idsql AND status $opensql",
                ['expired' => processor::STATUS_EXPIRED] + $params + $openparams
            );
            $DB->execute(
                "UPDATE {paygw_mellat_tx} SET userid = 0, cardpan = NULL WHERE id $idsql AND status $unfsql",
                $params + $unfparams
            );
            $DB->delete_records_select('paygw_mellat_tx', "id $idsql AND userid <> 0", $params);
        }
    }

    /**
     * Converts a transaction record to exported data.
     *
     * @param \stdClass $record
     * @return \stdClass
     */
    protected static function transform_record(\stdClass $record): \stdClass {
        return (object) [
            'item' => $record->component . '/' . $record->paymentarea . '/' . $record->itemid,
            'amount' => $record->amount,
            'currency' => $record->currency,
            'finalamount' => $record->finalamount,
            'orderid' => $record->orderid,
            'salereferenceid' => $record->salereferenceid,
            'cardpan' => $record->cardpan,
            'status' => get_string('status_' . $record->status, 'paygw_mellat'),
            'timecreated' => transform::datetime($record->timecreated),
        ];
    }
}
