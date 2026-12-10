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

// Core creates $settings and adds it to the admin tree; only fill it here.
if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_heading(
        'mod_openchat/llm_section',
        get_string('llmsettings', 'mod_openchat'),
        get_string('llmsettings_desc', 'mod_openchat',
            (new moodle_url('/admin/settings.php', ['section' => 'aiprovider']))->out())
    ));

    $settings->add(new admin_setting_heading(
        'mod_openchat/promptmodules_section',
        get_string('promptmodulessettings', 'mod_openchat'),
        get_string('promptmodulessettings_desc', 'mod_openchat')
    ));
    $settings->add(new admin_setting_configtextarea(
        'mod_openchat/prompt_helpseeking',
        get_string('prompt_helpseeking', 'mod_openchat'),
        get_string('prompt_helpseeking_desc', 'mod_openchat'),
        \mod_openchat\local\prompt_modules::DEFAULT_HELPSEEKING,
        PARAM_RAW,
        80,
        14
    ));
    $settings->add(new admin_setting_configtextarea(
        'mod_openchat/prompt_socratic',
        get_string('prompt_socratic', 'mod_openchat'),
        get_string('prompt_socratic_desc', 'mod_openchat'),
        \mod_openchat\local\prompt_modules::DEFAULT_SOCRATIC,
        PARAM_RAW,
        80,
        10
    ));

    $settings->add(new admin_setting_heading(
        'mod_openchat/rag_section',
        get_string('ragsettings', 'mod_openchat'),
        get_string('ragsettings_desc', 'mod_openchat')
    ));
    $settings->add(new admin_setting_configcheckbox(
        'mod_openchat/enable_rag',
        get_string('enable_rag', 'mod_openchat'),
        get_string('enable_rag_desc', 'mod_openchat'),
        0
    ));
    $settings->add(new admin_setting_configtext(
        'mod_openchat/rag_webservice_host',
        get_string('rag_webservice_host', 'mod_openchat'),
        get_string('rag_webservice_host_desc', 'mod_openchat'),
        'http://localhost:5000',
        PARAM_URL
    ));
    $settings->add(new admin_setting_configpasswordunmask(
        'mod_openchat/rag_webservice_apikey',
        get_string('rag_webservice_apikey', 'mod_openchat'),
        get_string('rag_webservice_apikey_desc', 'mod_openchat'),
        ''
    ));


    $settings->add(new admin_setting_heading(
        'mod_openchat/agent_section',
        get_string('agentsettings', 'mod_openchat'),
        get_string('agentsettings_desc', 'mod_openchat')
    ));
    $settings->add(new admin_setting_configcheckbox(
        'mod_openchat/enable_agent',
        get_string('enable_agent_chat', 'mod_openchat'),
        get_string('enable_agent_chat_desc', 'mod_openchat'),
        0
    ));
    $settings->add(new admin_setting_configtext(
        'mod_openchat/agent_webservice_host',
        get_string('agent_webservice_host', 'mod_openchat'),
        get_string('agent_webservice_host_desc', 'mod_openchat'),
        'http://localhost:5000',
        PARAM_URL
    ));
    $settings->add(new admin_setting_configpasswordunmask(
        'mod_openchat/agent_webservice_apikey',
        get_string('agent_webservice_apikey', 'mod_openchat'),
        get_string('agent_webservice_apikey_desc', 'mod_openchat'),
        ''
    ));

    $settings->add(new admin_setting_heading(
        'mod_openchat/agentflow_section',
        get_string('agentflowsettings', 'mod_openchat'),
        get_string('agentflowsettings_desc', 'mod_openchat')
    ));
    $settings->add(new admin_setting_configcheckbox(
        'mod_openchat/enable_agentflow',
        get_string('enable_agentflow', 'mod_openchat'),
        get_string('enable_agentflow_desc', 'mod_openchat'),
        0
    ));
    $settings->add(new admin_setting_configtext(
        'mod_openchat/agentflow_host',
        get_string('agentflow_host', 'mod_openchat'),
        get_string('agentflow_host_desc', 'mod_openchat'),
        'http://localhost:8083',
        PARAM_URL
    ));
    $settings->add(new admin_setting_configpasswordunmask(
        'mod_openchat/agentflow_token',
        get_string('agentflow_token', 'mod_openchat'),
        get_string('agentflow_token_desc', 'mod_openchat'),
        ''
    ));
}
