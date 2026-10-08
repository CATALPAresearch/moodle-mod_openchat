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
 * Page to accept Moodle's AI usage policy before using the LLM chat.
 *
 * core_ai only offers the policy as a modal inside its own placements, so the chat links here
 * when the AI subsystem reports that the policy has not been accepted yet.
 *
 * @package    mod_openchat
 * @copyright  2026 Niels Seidel <niels.seidel@fernuni-hagen.de>, CATALPA, FernUniversität Hagen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$cmid = required_param('cmid', PARAM_INT);
$cm = get_coursemodule_from_id('openchat', $cmid, 0, false, MUST_EXIST);
require_login($cm->course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('moodle/ai:acceptpolicy', context_user::instance($USER->id));

$pageurl = new moodle_url('/mod/openchat/ai_policy.php', ['cmid' => $cmid]);
$PAGE->set_url($pageurl);
$PAGE->set_context($context);
$PAGE->set_title(get_string('aipolicypagetitle', 'mod_openchat'));
$PAGE->set_heading(get_string('aipolicypagetitle', 'mod_openchat'));

if (optional_param('accept', 0, PARAM_BOOL) && confirm_sesskey()) {
    \core_ai\manager::user_policy_accepted($USER->id, $context->id);
    redirect($pageurl);
}

echo $OUTPUT->header();

if (\core_ai\manager::get_user_policy_status($USER->id)) {
    echo $OUTPUT->notification(get_string('aipolicyalreadyaccepted', 'mod_openchat'), 'success');
    echo html_writer::div(get_string('aipolicyclosetab', 'mod_openchat'));
} else {
    echo html_writer::tag('h3', get_string('aiusagepolicy', 'core_ai'));
    echo html_writer::div(get_string('userpolicy', 'core_ai'), 'mb-4');
    echo $OUTPUT->single_button(
        new moodle_url($pageurl, ['accept' => 1]),
        get_string('acceptai', 'core_ai'),
        'post',
        ['type' => single_button::BUTTON_PRIMARY]
    );
}

echo $OUTPUT->footer();
