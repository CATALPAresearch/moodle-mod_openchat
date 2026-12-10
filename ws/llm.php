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
 * LLM chat via Moodle's AI subsystem (core_ai).
 *
 * @package    mod_openchat
 * @copyright  2025 Niels Seidel <niels.seidel@fernuni-hagen.de>, CATALPA, FernUniversität Hagen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . "/externallib.php");

use mod_openchat\local\prompt_modules;

/**
 * LLM chat web service.
 */
class mod_openchat_llm extends external_api {

    /** @var int Number of previous messages that are sent along as conversation context. */
    const HISTORY_LENGTH = 10;

    /**
     * Parameters of llm_request.
     *
     * @return external_function_parameters
     */
    public static function llm_request_parameters() {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id'),
            'prompt' => new external_value(PARAM_RAW, 'The new message of the user'),
            'history' => new external_value(PARAM_RAW, 'JSON list of previous messages [{author, message}]', VALUE_DEFAULT, '[]'),
        ]);
    }

    /**
     * Answers a chat message with the AI provider configured in Moodle.
     *
     * core_ai's generate_text action only takes a single prompt, so the prompt template of the
     * activity and the recent conversation are combined into one text.
     *
     * @param int $cmid
     * @param string $prompt
     * @param string $history
     * @return array
     */
    public static function llm_request($cmid, $prompt, $history = '[]') {
        global $DB, $USER;

        $params = self::validate_parameters(self::llm_request_parameters(), [
            'cmid' => $cmid,
            'prompt' => $prompt,
            'history' => $history,
        ]);
        $cm = get_coursemodule_from_id('openchat', $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/openchat:view', $context);
        $openchat = $DB->get_record('openchat', ['id' => $cm->instance], '*', MUST_EXIST);

        $manager = \core\di::get(\core_ai\manager::class);
        if (!$manager->is_action_available(\core_ai\aiactions\generate_text::class)) {
            throw new moodle_exception('ainotavailable', 'mod_openchat');
        }
        if (!\core_ai\manager::get_user_policy_status((int) $USER->id)) {
            throw new moodle_exception('aipolicynotaccepted', 'mod_openchat');
        }

        $action = new \core_ai\aiactions\generate_text(
            contextid: $context->id,
            userid: (int) $USER->id,
            prompttext: self::build_prompt(prompt_modules::system_prompt($openchat), $params['history'], $params['prompt']),
        );
        // The model chosen for the activity, if the provider supports choosing one.
        $provider = self::get_selectable_provider();
        if ($provider && trim((string) $openchat->model) !== '') {
            $provider::set_model_override($openchat->model);
        }
        try {
            $response = $manager->process_action($action);
        } finally {
            if ($provider) {
                $provider::set_model_override(null);
            }
        }
        if (!$response->get_success()) {
            throw new moodle_exception('aierror', 'mod_openchat', '', null, $response->get_errormessage());
        }

        $content = (string) ($response->get_response_data()['generatedcontent'] ?? '');
        $classification = null;
        if (!empty($openchat->guardrail_helpseeking)) {
            $classification = prompt_modules::extract_helpseeking($content);
            if ($classification !== null) {
                \mod_openchat\event\helpseeking_classified::create([
                    'objectid' => $openchat->id,
                    'context' => $context,
                    'other' => ['classification' => $classification],
                ])->trigger();
            }
        }

        return ['content' => $content, 'helpseeking' => (string) $classification];
    }

    /**
     * The provider that answers generate_text first, if it lets the activity choose the model.
     *
     * core_ai actions carry no model; aiprovider_longpage accepts one per request instead.
     *
     * @return \aiprovider_longpage\provider|null
     */
    protected static function get_selectable_provider(): ?\core_ai\provider {
        if (!class_exists(\aiprovider_longpage\provider::class)
                || !method_exists(\aiprovider_longpage\provider::class, 'set_model_override')) {
            return null;
        }
        $action = \core_ai\aiactions\generate_text::class;
        $providers = \core\di::get(\core_ai\manager::class)->get_providers_for_actions([$action], true)[$action] ?? [];
        $provider = reset($providers);
        return $provider instanceof \aiprovider_longpage\provider ? $provider : null;
    }

    /**
     * Parameters of llm_models.
     *
     * @return external_function_parameters
     */
    public static function llm_models_parameters() {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id'),
        ]);
    }

    /**
     * Lists the models the activity can choose from for the LLM chat.
     *
     * @param int $cmid
     * @return array
     */
    public static function llm_models($cmid) {
        $params = self::validate_parameters(self::llm_models_parameters(), ['cmid' => $cmid]);
        $cm = get_coursemodule_from_id('openchat', $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/openchat:edit', $context);

        $action = \core_ai\aiactions\generate_text::class;
        $providers = \core\di::get(\core_ai\manager::class)->get_providers_for_actions([$action], true)[$action] ?? [];
        $first = reset($providers);
        $selectable = self::get_selectable_provider();
        return [
            'provider' => $first ? $first->name : '',
            'defaultmodel' => $first ? (string) ($first->actionconfig[$action]['settings']['model'] ?? '') : '',
            'canselect' => $selectable !== null,
            'models' => $selectable ? $selectable->get_models() : [],
        ];
    }

    /**
     * Return structure of llm_models.
     *
     * @return external_single_structure
     */
    public static function llm_models_returns() {
        return new external_single_structure([
            'provider' => new external_value(PARAM_TEXT, 'Name of the AI provider instance that answers'),
            'defaultmodel' => new external_value(PARAM_TEXT, 'Model configured in that provider instance'),
            'canselect' => new external_value(PARAM_BOOL, 'Whether the activity can choose the model'),
            'models' => new external_multiple_structure(new external_value(PARAM_TEXT, 'Model name')),
        ]);
    }

    /**
     * Combines prompt template, conversation history and the new message into one prompt.
     *
     * @param string $template
     * @param string $historyjson
     * @param string $prompt
     * @return string
     */
    protected static function build_prompt(string $template, string $historyjson, string $prompt): string {
        $history = json_decode($historyjson, true);
        $lines = [];
        if (is_array($history)) {
            foreach (array_slice($history, -self::HISTORY_LENGTH) as $entry) {
                $text = trim((string) ($entry['message'] ?? ''));
                if ($text === '') {
                    continue;
                }
                $speaker = ($entry['author'] ?? '') === 'user' ? 'User' : 'Assistant';
                $lines[] = $speaker . ': ' . $text;
            }
        }

        $parts = [];
        if (trim($template) !== '') {
            $parts[] = trim($template);
        }
        if ($lines) {
            $parts[] = "Previous conversation:\n" . implode("\n", $lines);
            $parts[] = 'User: ' . $prompt;
        } else {
            $parts[] = $prompt;
        }
        return implode("\n\n", $parts);
    }

    /**
     * Return structure of llm_request.
     *
     * @return external_single_structure
     */
    public static function llm_request_returns() {
        return new external_single_structure([
            'content' => new external_value(PARAM_RAW, 'Generated answer'),
            'helpseeking' => new external_value(PARAM_ALPHA,
                'instrumental, executive or other if the help-seeking guardrail classified the message, else empty'),
        ]);
    }
}
