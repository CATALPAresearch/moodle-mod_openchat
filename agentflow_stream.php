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
 * Streams the answer of an AgentFlow flow to the chat (application/x-ndjson).
 *
 * Moodle web services answer in one piece, so the streamed chat has its own endpoint. Each line is
 * passed on as AgentFlow sends it: {"art": "feld", "empfaenger", "feld", "wert", "text"} while the
 * flow works, then {"art": "ende", ...} with the full answer, or {"art": "fehler", "detail"}.
 *
 * @package    mod_openchat
 * @copyright  2026 Niels Seidel <niels.seidel@fernuni-hagen.de>, CATALPA, FernUniversität Hagen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('NO_OUTPUT_BUFFERING', true);

require_once(__DIR__ . '/../../config.php');

use mod_openchat\local\agentflow;

$cmid = required_param('cmid', PARAM_INT);
$message = required_param('message', PARAM_RAW);

$cm = get_coursemodule_from_id('openchat', $cmid, 0, false, MUST_EXIST);
require_login($cm->course, false, $cm);
require_sesskey();
$context = context_module::instance($cm->id);
require_capability('mod/openchat:view', $context);
$openchat = $DB->get_record('openchat', ['id' => $cm->instance], '*', MUST_EXIST);

// The chat runs while other requests of the same user go on; keep the session unlocked.
\core\session\manager::write_close();

header('Content-Type: application/x-ndjson; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Accel-Buffering: no');

$send = function (string $line): void {
    echo $line, "\n";
    flush();
};
$fail = function (string $detail) use ($send): void {
    $send(json_encode(['art' => 'fehler', 'detail' => $detail]));
};

if (trim((string) $openchat->agentflow_flow) === '') {
    $fail(get_string('agentflownoflow', 'mod_openchat'));
    exit;
}
// The flow sends the message to an LLM, so the same consent applies as in the LLM chat.
if (!\core_ai\manager::get_user_policy_status((int) $USER->id)) {
    $send(json_encode(['art' => 'fehler', 'errorcode' => 'aipolicynotaccepted',
        'detail' => get_string('aipolicynotaccepted', 'mod_openchat')]));
    exit;
}

try {
    $body = agentflow::run_body($openchat, $cm, (int) $USER->id, $message,
        agentflow::learner_model($openchat, $cm, (int) $USER->id));
    agentflow::stream_run($openchat, $body, $send);
} catch (moodle_exception $e) {
    $fail($e->getMessage());
}
