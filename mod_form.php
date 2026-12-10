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


defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Module instance settings form.
 */
class mod_openchat_mod_form extends moodleform_mod {
    /**
     * Something.
     */
    public function definition() {
        global $CFG;
        $mform = $this->_form;

        // General settings like title, task description, and prompt template
        $mform->addElement('text', 'name', get_string('title', 'mod_openchat'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $mform->addElement('textarea', 'intro', get_string('intro', 'mod_openchat'), [
            'wrap' => 'virtual',
            'rows' => 5,
            'cols' => 50,
        ]);
        $mform->setType('intro', PARAM_TEXT);

        $mform->addElement('textarea', 'prompttemplate', get_string('prompttemplate', 'mod_openchat'), [
            'wrap' => 'virtual',
            'rows' => 5,
            'cols' => 50,
        ]);
        $mform->setType('prompttemplate', PARAM_TEXT);

        // Optional prompt modules, placed in front of the prompt template (classes/local/prompt_modules.php).
        $mform->addElement('header', 'promptmodules', get_string('promptmodules', 'mod_openchat'));
        $mform->setExpanded('promptmodules');
        foreach (['guardrail_helpseeking', 'socratic'] as $name) {
            $mform->addElement('advcheckbox', $name, get_string($name, 'mod_openchat'));
            $mform->addHelpButton($name, $name, 'mod_openchat');
            $mform->setDefault($name, 0);
        }

        if (\mod_openchat\local\agentflow::enabled()) {
            $this->agentflow_elements();
        }

        // Standard coursemodule elements.
        $this->standard_coursemodule_elements();

        // Action buttons.
        $this->add_action_buttons();
    }

    /**
     * Agent chat with an AgentFlow flow: token, flow, and the flow's settings from its agent card.
     *
     * The settings depend on the chosen flow, so choosing one and pressing "Load flow settings"
     * reloads the form with the fields of that flow's card.
     */
    protected function agentflow_elements() {
        $mform = $this->_form;
        $current = $this->current ?? new stdClass();

        $mform->addElement('header', 'agentflowheader', get_string('agentflowchat', 'mod_openchat'));

        $mform->addElement('passwordunmask', 'agentflow_token', get_string('agentflow_activitytoken', 'mod_openchat'));
        $mform->setType('agentflow_token', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('agentflow_token', 'agentflow_activitytoken', 'mod_openchat');

        $token = optional_param('agentflow_token', $current->agentflow_token ?? '', PARAM_RAW_TRIMMED);
        // Keeps the learner model's keys current in the Studio, where flows choose from them.
        \mod_openchat\local\agentflow::publish_learner_model_manifest($token);
        try {
            $cards = \mod_openchat\local\agentflow::cards(null, $token);
        } catch (moodle_exception $e) {
            $cards = [];
            $mform->addElement('static', 'agentflow_error', '',
                html_writer::div(get_string('agentflowunreachable', 'mod_openchat', $e->getMessage()), 'alert alert-warning'));
        }

        $options = ['' => get_string('agentflow_noflow', 'mod_openchat')];
        $bycardid = [];
        foreach ($cards as $card) {
            $options[$card['id']] = $card['title'] ?? $card['id'];
            $bycardid[$card['id']] = $card;
        }
        $flowgroup = [
            $mform->createElement('select', 'agentflow_flow', '', $options),
            $mform->createElement('submit', 'agentflow_load', get_string('agentflow_load', 'mod_openchat')),
        ];
        $mform->addGroup($flowgroup, 'agentflow_flowgroup', get_string('agentflow_flow', 'mod_openchat'), ' ', false);
        $mform->registerNoSubmitButton('agentflow_load');
        $mform->addHelpButton('agentflow_flowgroup', 'agentflow_flow', 'mod_openchat');

        $flowid = optional_param('agentflow_flow', $current->agentflow_flow ?? '', PARAM_RAW_TRIMMED);
        $card = $bycardid[$flowid] ?? null;
        if ($card === null) {
            return;
        }
        if (!empty($card['description'])) {
            $mform->addElement('static', 'agentflow_description', '', s($card['description']));
        }

        $types = [];
        foreach (\mod_openchat\local\agentflow::setting_inputs($card) as $input) {
            $name = 'afinput_' . clean_param($input['name'], PARAM_ALPHANUMEXT);
            $label = $input['name'] . (!empty($input['meaning']) ? ' — ' . $input['meaning'] : '');
            $type = $input['type'] ?? 'text';
            $types[$input['name']] = $type;
            switch ($type) {
                case 'choice':
                    $values = array_map('strval', $input['values'] ?? []);
                    $mform->addElement('select', $name, $label, array_combine($values, $values));
                    break;
                case 'bool':
                    $mform->addElement('advcheckbox', $name, $label);
                    break;
                case 'int':
                    $mform->addElement('text', $name, $label);
                    $mform->setType($name, PARAM_INT);
                    break;
                case 'float':
                    $mform->addElement('text', $name, $label);
                    $mform->setType($name, PARAM_FLOAT);
                    break;
                default:
                    $mform->addElement('textarea', $name, $label, ['rows' => 4, 'cols' => 60]);
                    $mform->setType($name, PARAM_RAW);
            }
        }
        $mform->addElement('hidden', 'agentflow_inputtypes', json_encode($types));
        $mform->setType('agentflow_inputtypes', PARAM_RAW);

        $policies = ['' => get_string('agentflow_nopolicy', 'mod_openchat')];
        foreach ($card['policies'] ?? [] as $policy) {
            $policies[$policy['id']] = $policy['title'] ?? $policy['id'];
        }
        $mform->addElement('select', 'agentflow_policy', get_string('agentflow_policy', 'mod_openchat'), $policies);
        $mform->addHelpButton('agentflow_policy', 'agentflow_policy', 'mod_openchat');
    }

    /**
     * Unpacks the stored AgentFlow configuration into the form fields.
     *
     * @param array $defaultvalues
     */
    public function data_preprocessing(&$defaultvalues) {
        if (empty($defaultvalues['agentflow_config'])) {
            return;
        }
        $config = json_decode($defaultvalues['agentflow_config'], true) ?: [];
        foreach ($config['inputs'] ?? [] as $name => $value) {
            $defaultvalues['afinput_' . clean_param($name, PARAM_ALPHANUMEXT)] = $value;
        }
        $defaultvalues['agentflow_policy'] = $config['policy'] ?? '';
    }

    /**
     * Something.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        return $errors;
    }
}
