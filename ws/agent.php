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
 * Agent chat via srl-agent (SRL interview agent).
 *
 * @package    mod_openchat
 * @copyright  2026 Niels Seidel <niels.seidel@fernuni-hagen.de>, CATALPA, FernUniversität Hagen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . "/externallib.php");

use mod_openchat\local\service_client;

/**
 * Agent chat web service.
 *
 * srl-agent identifies users by the pair (userid, client) without authentication, so both are set
 * here on the server: the Moodle user id and a client name derived from this site.
 */
class mod_openchat_agent extends external_api {

    /**
     * Parameters shared by all agent functions.
     *
     * @return array
     */
    protected static function cmid_parameter(): array {
        return ['cmid' => new external_value(PARAM_INT, 'Course module id')];
    }

    /**
     * Validates the course module and returns the srl-agent user identification.
     *
     * @param int $cmid
     * @return array ['userid' => string, 'client' => string]
     */
    protected static function setup(int $cmid): array {
        global $USER;
        $cm = get_coursemodule_from_id('openchat', $cmid, 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/openchat:view', $context);
        return ['userid' => (string) $USER->id, 'client' => self::client_name()];
    }

    /**
     * Client name under which this Moodle site's users are stored in srl-agent.
     *
     * @return string
     */
    public static function client_name(): string {
        global $SITE;
        return core_text::substr('moodle-' . $SITE->shortname, 0, 64);
    }

    /**
     * Interview language: srl-agent supports German and English.
     *
     * @return string
     */
    protected static function language(): string {
        return str_starts_with(current_language(), 'de') ? 'de' : 'en';
    }

    /**
     * Parameters of agent_history.
     *
     * @return external_function_parameters
     */
    public static function agent_history_parameters() {
        return new external_function_parameters(self::cmid_parameter());
    }

    /**
     * Returns the current conversation of the user, empty if none was started yet.
     *
     * @param int $cmid
     * @return array
     */
    public static function agent_history($cmid) {
        $params = self::validate_parameters(self::agent_history_parameters(), ['cmid' => $cmid]);
        $user = self::setup($params['cmid']);

        $result = service_client::agent()->get_json('conversation', $user);
        $messages = [];
        foreach ($result['messages'] ?? [] as $message) {
            $messages[] = [
                'author' => ($message['author'] ?? '') === 'user' ? 'user' : 'bot',
                'message' => (string) ($message['message'] ?? ''),
            ];
        }
        return ['messages' => $messages];
    }

    /**
     * Return structure of agent_history.
     *
     * @return external_single_structure
     */
    public static function agent_history_returns() {
        return new external_single_structure([
            'messages' => new external_multiple_structure(
                new external_single_structure([
                    'author' => new external_value(PARAM_ALPHA, 'user or bot'),
                    'message' => new external_value(PARAM_RAW, 'Message text'),
                ])
            ),
        ]);
    }

    /**
     * Parameters of agent_start.
     *
     * @return external_function_parameters
     */
    public static function agent_start_parameters() {
        return new external_function_parameters(self::cmid_parameter());
    }

    /**
     * Starts a new interview.
     *
     * @param int $cmid
     * @return array
     */
    public static function agent_start($cmid) {
        $params = self::validate_parameters(self::agent_start_parameters(), ['cmid' => $cmid]);
        $user = self::setup($params['cmid']);

        $result = service_client::agent()->post_json('startConversation', $user + ['language' => self::language()]);
        return ['message' => (string) ($result['message'] ?? ''), 'complete' => !empty($result['complete'])];
    }

    /**
     * Return structure of agent_start.
     *
     * @return external_single_structure
     */
    public static function agent_start_returns() {
        return self::reply_structure();
    }

    /**
     * Parameters of agent_reply.
     *
     * @return external_function_parameters
     */
    public static function agent_reply_parameters() {
        return new external_function_parameters(self::cmid_parameter() + [
            'message' => new external_value(PARAM_RAW, 'Message of the user'),
        ]);
    }

    /**
     * Sends the user's answer to the agent and returns its reply.
     *
     * @param int $cmid
     * @param string $message
     * @return array
     */
    public static function agent_reply($cmid, $message) {
        $params = self::validate_parameters(self::agent_reply_parameters(), ['cmid' => $cmid, 'message' => $message]);
        $user = self::setup($params['cmid']);

        $result = service_client::agent()->post_json('reply', $user + ['message' => $params['message']]);
        return ['message' => (string) ($result['message'] ?? ''), 'complete' => !empty($result['complete'])];
    }

    /**
     * Return structure of agent_reply.
     *
     * @return external_single_structure
     */
    public static function agent_reply_returns() {
        return self::reply_structure();
    }

    /**
     * Structure of an agent message.
     *
     * @return external_single_structure
     */
    protected static function reply_structure() {
        return new external_single_structure([
            'message' => new external_value(PARAM_RAW, 'Message of the agent'),
            'complete' => new external_value(PARAM_BOOL, 'True once the interview is completed'),
        ]);
    }
}
