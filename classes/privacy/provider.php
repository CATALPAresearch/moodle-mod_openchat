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
 *
 * @package    mod_openchat
 * @copyright  2025 Niels Seidel <niels.seidel@fernuni-hagen.de>, CATALPA, FernUniversität Hagen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 */

namespace mod_openchat\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;

/**
 * Privacy provider implementation for mod_openchat.
 *
 * The plugin has no tables with user data of its own. Chat interactions are recorded as events in the
 * standard log store (exported and deleted by tool_log) and consent is stored as a user preference.
 *
 * @package mod_openchat
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\user_preference_provider {

    /** @var string Name of the user preference holding the informed consent decision. */
    const CONSENT_PREFERENCE = 'mod_openchat_accepted-informed-consent';

    /**
     * Returns metadata about this plugin.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        // The LLM chat sends the prompt through Moodle's AI subsystem, which keeps its own records.
        $collection->add_subsystem_link('core_ai', [], 'privacy:metadata:core_ai');

        $collection->add_external_location_link('rag_webservice', [
            'prompt' => 'privacy:metadata:rag_webservice:prompt',
        ], 'privacy:metadata:rag_webservice');

        $collection->add_external_location_link('srl_agent', [
            'userid' => 'privacy:metadata:srl_agent:userid',
            'message' => 'privacy:metadata:srl_agent:message',
        ], 'privacy:metadata:srl_agent');

        $collection->add_external_location_link('agentflow', [
            'subjectid' => 'privacy:metadata:agentflow:subjectid',
            'message' => 'privacy:metadata:agentflow:message',
            'learnermodel' => 'privacy:metadata:agentflow:learnermodel',
        ], 'privacy:metadata:agentflow');

        $collection->add_database_table(
            'logstore_standard_log',
            [
                'userid' => 'privacy:metadata:logstore_standard_log:userid',
                'eventname' => 'privacy:metadata:logstore_standard_log:eventname',
                'action' => 'privacy:metadata:logstore_standard_log:action',
                'other' => 'privacy:metadata:logstore_standard_log:other',
            ],
            'privacy:metadata:logstore_standard_log'
        );

        $collection->add_user_preference(
            self::CONSENT_PREFERENCE,
            'privacy:metadata:accepted-informed-consent'
        );

        return $collection;
    }

    /**
     * Export the user's informed consent preference.
     *
     * @param int $userid
     */
    public static function export_user_preferences(int $userid) {
        $preference = get_user_preferences(self::CONSENT_PREFERENCE, null, $userid);
        if (null === $preference) {
            return;
        }
        $description = $preference === 'yes'
            ? get_string('accepted-informed-consent', 'mod_openchat')
            : get_string('withdraw-informed-consent', 'mod_openchat');
        writer::export_user_preference('mod_openchat', self::CONSENT_PREFERENCE, $preference, $description);
    }
}
