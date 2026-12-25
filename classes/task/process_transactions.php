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

namespace paygw_mellat\task;

use paygw_mellat\processor;

/**
 * Settles verified payments, reverses uncertain ones and expires abandoned ones.
 *
 * @package    paygw_mellat
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process_transactions extends \core\task\scheduled_task {
    /** @var processor|null Processor to use (tests). */
    protected ?processor $processor = null;

    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('taskprocesstransactions', 'paygw_mellat');
    }

    /**
     * Sets the processor (for tests).
     *
     * @param processor $processor
     */
    public function set_processor(processor $processor): void {
        $this->processor = $processor;
    }

    /**
     * Runs the task.
     */
    public function execute() {
        global $DB;

        $processor = $this->processor ?? new processor();
        $now = time();
        [$insql, $params] = $DB->get_in_or_equal(
            [processor::STATUS_VERIFIED, processor::STATUS_UNKNOWN],
            SQL_PARAMS_NAMED,
            'st'
        );
        $params += [
            'new' => processor::STATUS_NEW,
            'pending' => processor::STATUS_PENDING,
            'expiry' => $now - processor::EXPIRE_AFTER,
        ];
        // Settlement is retried for a limited time; older cases stay listed on the transactions page.
        $params['verified'] = processor::STATUS_VERIFIED;
        $params['stopsettling'] = $now - processor::STOP_SETTLING_AFTER;
        $sql = "(status $insql AND NOT (status = :verified AND timeverified < :stopsettling))
                OR (status IN (:new, :pending) AND timecreated < :expiry)";
        $records = $DB->get_records_select('paygw_mellat_tx', $sql, $params, 'timemodified, id', 'id, status', 0, 500);
        foreach ($records as $record) {
            try {
                $tx = $processor->process($record, $now);
                if ($tx->status !== $record->status) {
                    mtrace("Transaction {$tx->id}: {$record->status} -> {$tx->status}");
                }
            } catch (\moodle_exception $e) {
                mtrace("Transaction {$record->id}: " . $e->getMessage());
            }
        }
    }
}
