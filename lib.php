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

/**
 * Something.
 */
function openchat_add_instance($data) {
    global $DB;

    openchat_pack_agentflow($data);
    $data->timecreated = time();
    $data->timemodified = time();

    $id = $DB->insert_record('openchat', $data);
    return $id;
}

/**
 * Something.
 */
function openchat_update_instance($data) {

    global $DB;

    openchat_pack_agentflow($data);
    $data->timemodified = time();
    $data->id = $data->instance;

    return $DB->update_record('openchat', $data);
}

/**
 * Packs the AgentFlow fields of the activity form into agentflow_config (JSON).
 *
 * Values are cast to the type the flow's card declares. Choosing a flow switches the activity to
 * the agent chat with AgentFlow.
 *
 * @param stdClass $data Form data; changed in place.
 */
function openchat_pack_agentflow(stdClass $data): void {
    if (!property_exists($data, 'agentflow_flow')) {
        return; // AgentFlow is not enabled, the form had no such section.
    }
    $types = json_decode((string) ($data->agentflow_inputtypes ?? ''), true) ?: [];
    $inputs = [];
    foreach ($types as $name => $type) {
        $field = 'afinput_' . clean_param($name, PARAM_ALPHANUMEXT);
        if (!property_exists($data, $field)) {
            continue;
        }
        $value = $data->$field;
        $inputs[$name] = match ($type) {
            'int' => (int) $value,
            'float' => (float) $value,
            'bool' => (bool) $value,
            default => (string) $value,
        };
    }
    $data->agentflow_config = json_encode([
        'inputs' => $inputs,
        'policy' => (string) ($data->agentflow_policy ?? ''),
        'learner_model' => \mod_openchat\local\agentflow::learner_model_inputs_of_flow($data),
    ]);
    if (trim((string) $data->agentflow_flow) !== '') {
        $data->chatmodus = 'agentflow-chat';
    }
}

/**
 * Something.
 */
function openchat_delete_instance($id) {

    global $DB;

    if (!$openchat = $DB->get_record('openchat', ['id' => $id])) {
        return false;
    }

    // Remove the documents from the RAG index. Core deletes the files themselves afterwards.
    $cm = get_coursemodule_from_instance('openchat', $id, $openchat->course, false, IGNORE_MISSING);
    if ($cm && get_config('mod_openchat', 'enable_rag')) {
        $context = context_module::instance($cm->id);
        foreach (\mod_openchat\local\rag_index::get_files($context, (int) $id) as $file) {
            try {
                \mod_openchat\local\rag_index::remove((int) $file->get_id(), (int) $openchat->course);
            } catch (moodle_exception $e) {
                debugging('Could not remove document from the RAG index: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
    }

    $DB->delete_records('openchat', ['id' => $id]);
    return true;
}

/**
 * Something.
 */
function openchat_supports($feature) {
    switch ($feature) {
        case FEATURE_GROUPS:
            return false;
        case FEATURE_GROUPINGS:
            return false;
        case FEATURE_MOD_INTRO:
            return false;
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_SHOW_DESCRIPTION:
            return true;
        default:
            return null;
    }
}

/**
 * Adds the activity description to the course page when "Display description on course page" is enabled.
 *
 * @param stdClass $coursemodule
 * @return cached_cm_info|false
 */
function openchat_get_coursemodule_info($coursemodule) {
    global $DB;

    $openchat = $DB->get_record('openchat', ['id' => $coursemodule->instance], 'id, name, intro, introformat');
    if (!$openchat) {
        return false;
    }

    $info = new cached_cm_info();
    $info->name = $openchat->name;
    if ($coursemodule->showdescription) {
        $info->content = format_module_intro('openchat', $openchat, $coursemodule->id, false);
    }
    return $info;
}
