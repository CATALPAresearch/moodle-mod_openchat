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
 * Document chat (RAG) via rag-webservice.
 *
 * @package    mod_openchat
 * @copyright  2026 Niels Seidel <niels.seidel@fernuni-hagen.de>, CATALPA, FernUniversität Hagen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . "/externallib.php");

use mod_openchat\local\rag_index;
use mod_openchat\local\service_client;

/**
 * Document chat web service.
 */
class mod_openchat_rag extends external_api {

    /**
     * Parameters of rag_query.
     *
     * @return external_function_parameters
     */
    public static function rag_query_parameters() {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id'),
            'prompt' => new external_value(PARAM_RAW, 'Question of the user'),
        ]);
    }

    /**
     * Answers a question based on the documents of the activity.
     *
     * @param int $cmid
     * @param string $prompt
     * @return array
     */
    public static function rag_query($cmid, $prompt) {
        global $DB;

        $params = self::validate_parameters(self::rag_query_parameters(), ['cmid' => $cmid, 'prompt' => $prompt]);
        $cm = get_coursemodule_from_id('openchat', $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/openchat:view', $context);
        $openchat = $DB->get_record('openchat', ['id' => $cm->instance], '*', MUST_EXIST);

        $filter = rag_index::filter($context, (int) $cm->instance, (int) $cm->course);
        if ($filter === null) {
            throw new moodle_exception('nodocuments', 'mod_openchat');
        }

        $body = ['prompt' => $params['prompt'], 'filter' => $filter];
        if (!empty($openchat->model)) {
            $body['model'] = $openchat->model;
        }
        $result = service_client::rag()->post_json('llm/query_documents', $body);

        $sources = [];
        foreach ($result['sources'] ?? [] as $source) {
            $sources[] = [
                'name' => (string) ($source['activity_name'] ?? ''),
                'page' => isset($source['page']) ? (int) $source['page'] : 0,
            ];
        }
        return ['response' => (string) ($result['response'] ?? ''), 'sources' => $sources];
    }

    /**
     * Return structure of rag_query.
     *
     * @return external_single_structure
     */
    public static function rag_query_returns() {
        return new external_single_structure([
            'response' => new external_value(PARAM_RAW, 'Answer'),
            'sources' => new external_multiple_structure(
                new external_single_structure([
                    'name' => new external_value(PARAM_TEXT, 'Document name'),
                    'page' => new external_value(PARAM_INT, 'Page number, starting at 1; 0 if unknown'),
                ])
            ),
        ]);
    }

    /**
     * Parameters of rag_models.
     *
     * @return external_function_parameters
     */
    public static function rag_models_parameters() {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id'),
        ]);
    }

    /**
     * Lists the chat models offered by the rag-webservice.
     *
     * @param int $cmid
     * @return array
     */
    public static function rag_models($cmid) {
        $params = self::validate_parameters(self::rag_models_parameters(), ['cmid' => $cmid]);
        $cm = get_coursemodule_from_id('openchat', $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/openchat:edit', $context);

        $result = service_client::rag()->post_json('llm/models/list', []);
        return array_values(array_map('strval', $result['data'] ?? []));
    }

    /**
     * Return structure of rag_models.
     *
     * @return external_multiple_structure
     */
    public static function rag_models_returns() {
        return new external_multiple_structure(new external_value(PARAM_TEXT, 'Model name'));
    }
}
