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
 * Starts a Bank Mellat payment from the core payment modal.
 *
 * The payment page of the bank must open in the top window, so the browser is sent to pay.php, which
 * prepares the payment on the server and forwards the user to the bank.
 *
 * @module     paygw_mellat/gateways_modal
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Config from 'core/config';

/**
 * Process the payment.
 *
 * @param {string} component Name of the component that the itemId belongs to
 * @param {string} paymentArea The area of the component that the itemId belongs to
 * @param {number} itemId An internal identifier that is used by the component
 * @returns {Promise} Never resolves: the page is left for the bank
 */
export const process = (component, paymentArea, itemId) => {
    const params = new URLSearchParams({
        component: component,
        paymentarea: paymentArea,
        itemid: itemId,
        sesskey: Config.sesskey,
    });
    window.location.href = Config.wwwroot + '/payment/gateway/mellat/pay.php?' + params.toString();
    return new Promise(() => null);
};
