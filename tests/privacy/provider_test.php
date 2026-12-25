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
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;

/**
 * Tests for the privacy provider.
 *
 * @package    paygw_mellat
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_mellat\privacy\provider
 */
final class provider_test extends provider_testcase {
    /**
     * Inserts a transaction.
     *
     * @param int $userid User
     * @param int|null $paymentid Moodle payment id
     * @param string $status Status
     * @return \stdClass
     */
    protected function create_tx(int $userid, ?int $paymentid = null, string $status = 'completed'): \stdClass {
        global $DB;
        static $counter = 0;
        $counter++;
        $record = (object) [
            'userid' => $userid,
            'accountid' => 1,
            'component' => 'enrol_fee',
            'paymentarea' => 'fee',
            'itemid' => 1,
            'amount' => 250000,
            'currency' => 'IRR',
            'orderid' => 176668000000000 + $counter,
            'refid' => 'REF' . $counter,
            'salereferenceid' => 987654321000 + $counter,
            'cardpan' => '610433******5689',
            'status' => $status,
            'paymentid' => $paymentid,
            'timecreated' => time(),
            'timemodified' => time(),
        ];
        $record->id = $DB->insert_record('paygw_mellat_tx', $record);
        return $record;
    }

    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new collection('paygw_mellat'));
        $items = $collection->get_collection();
        $this->assertCount(2, $items);
        $fields = array_keys($items[0]->get_privacy_fields());
        foreach (['userid', 'amount', 'orderid', 'refid', 'salereferenceid', 'cardpan', 'finalamount', 'status'] as $field) {
            $this->assertContains($field, $fields);
        }
        $this->assertContains('additionaldata', array_keys($items[1]->get_privacy_fields()));
    }

    public function test_contexts_users_and_export(): void {
        $this->resetAfterTest();
        $user1 = $this->getDataGenerator()->create_user();
        $user2 = $this->getDataGenerator()->create_user();
        $this->create_tx((int) $user1->id);
        $this->create_tx((int) $user1->id);

        $system = \context_system::instance();
        $contextids = provider::get_contexts_for_userid((int) $user1->id)->get_contextids();
        $this->assertSame([(int) $system->id], array_map('intval', $contextids));
        $this->assertCount(0, provider::get_contexts_for_userid((int) $user2->id));

        $userlist = new userlist($system, 'paygw_mellat');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$user1->id], $userlist->get_userids());

        provider::export_user_data(new approved_contextlist($user1, 'paygw_mellat', [$system->id]));
        $data = writer::with_context($system)->get_data([get_string('gatewayname', 'paygw_mellat'),
            get_string('transactions', 'paygw_mellat')]);
        $this->assertCount(2, $data->transactions);
        $this->assertSame('610433******5689', $data->transactions[0]->cardpan);
    }

    public function test_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $user1 = $this->getDataGenerator()->create_user();
        $user2 = $this->getDataGenerator()->create_user();
        $user3 = $this->getDataGenerator()->create_user();
        $this->create_tx((int) $user1->id);
        $this->create_tx((int) $user2->id);
        $this->create_tx((int) $user3->id);
        $system = \context_system::instance();

        provider::delete_data_for_user(new approved_contextlist($user1, 'paygw_mellat', [$system->id]));
        $this->assertSame(0, $DB->count_records('paygw_mellat_tx', ['userid' => $user1->id]));
        $this->assertSame(2, $DB->count_records('paygw_mellat_tx'));

        provider::delete_data_for_users(new approved_userlist($system, 'paygw_mellat', [$user2->id]));
        $this->assertSame(1, $DB->count_records('paygw_mellat_tx'));

        provider::delete_data_for_all_users_in_context($system);
        $this->assertSame(0, $DB->count_records('paygw_mellat_tx'));
    }

    public function test_unfinished_payments_are_anonymised(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $verified = $this->create_tx((int) $user->id, 601, 'verified');
        $pending = $this->create_tx((int) $user->id, null, 'pending');
        $this->create_tx((int) $user->id, 602, 'completed');
        $system = \context_system::instance();

        provider::delete_data_for_user(new approved_contextlist($user, 'paygw_mellat', [$system->id]));

        $this->assertSame(2, $DB->count_records('paygw_mellat_tx'));
        $this->assertSame(0, $DB->count_records('paygw_mellat_tx', ['userid' => $user->id]));
        $record = $DB->get_record('paygw_mellat_tx', ['id' => $verified->id]);
        $this->assertSame('verified', $record->status);
        $this->assertNull($record->cardpan);
        $this->assertEquals($verified->salereferenceid, $record->salereferenceid);
        $this->assertSame('expired', $DB->get_field('paygw_mellat_tx', 'status', ['id' => $pending->id]));
        $this->assertCount(0, provider::get_contexts_for_userid((int) $user->id));
    }

    public function test_payment_data(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_payment');
        $account = $generator->create_payment_account(['gateways' => 'mellat']);
        $payment1 = $generator->create_payment(['accountid' => $account->get('id'), 'amount' => 250000, 'userid' => $user->id,
            'gateway' => 'mellat']);
        $payment2 = $generator->create_payment(['accountid' => $account->get('id'), 'amount' => 250000, 'userid' => $user->id,
            'gateway' => 'mellat']);
        $tx1 = $this->create_tx((int) $user->id, $payment1);
        $this->create_tx((int) $user->id, $payment2);
        $context = \context_system::instance();

        provider::export_payment_data($context, ['payment'], (object) ['id' => $payment1]);
        $data = writer::with_context($context)->get_data(['payment', get_string('gatewayname', 'paygw_mellat')]);
        $this->assertEquals($tx1->orderid, $data->orderid);

        provider::delete_data_for_payment_sql('SELECT id FROM {payments} WHERE id = :pid', ['pid' => $payment1]);
        $this->assertFalse($DB->record_exists('paygw_mellat_tx', ['paymentid' => $payment1]));
        $this->assertTrue($DB->record_exists('paygw_mellat_tx', ['paymentid' => $payment2]));
    }
}
