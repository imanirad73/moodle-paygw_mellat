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

/**
 * Bank client that answers from a script instead of calling the bank.
 *
 * @package    paygw_mellat
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fake_client extends client {
    /** @var array Operation name => list of answers (string or \Throwable), used in order. */
    public array $responses = [];

    /** @var array List of [operation, parameters] of every call. */
    public array $calls = [];

    /**
     * Constructor.
     */
    public function __construct() {
        parent::__construct(1234, 'merchant', 'secret', 'https://bank.invalid/pgw');
    }

    /**
     * Returns the next scripted answer of an operation.
     *
     * @param string $method Operation name
     * @param array $params Parameters
     * @return string
     */
    protected function call(string $method, array $params): string {
        $this->calls[] = [$method, $params];
        if (empty($this->responses[$method])) {
            throw new \coding_exception('Unexpected call to ' . $method);
        }
        $answer = array_shift($this->responses[$method]);
        if ($answer instanceof \Throwable) {
            throw $answer;
        }
        return $answer;
    }

    /**
     * Names of the operations called, in order.
     *
     * @return string[]
     */
    public function get_called_methods(): array {
        return array_column($this->calls, 0);
    }
}
