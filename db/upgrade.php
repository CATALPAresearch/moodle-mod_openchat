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
 * Upgrade code for mod_openchat.
 *
 * @param int $oldversion the version we are upgrading from.
 * @return bool
 */
function xmldb_openchat_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026100800) {
        $table = new xmldb_table('openchat');

        // Fields that were added to install.xml without a matching upgrade step.
        $fields = [
            new xmldb_field('intro', XMLDB_TYPE_TEXT, null, null, null, null, null, 'name'),
            new xmldb_field('introformat', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', 'intro'),
            new xmldb_field('chatmodus', XMLDB_TYPE_TEXT, null, null, null, null, null, 'model'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        // Host and API key are site-wide plugin settings; the per-instance copies were unused
        // but ended up in backups and in the settings web service response.
        foreach (['hostname', 'apikey'] as $name) {
            $field = new xmldb_field($name);
            if ($dbman->field_exists($table, $field)) {
                $dbman->drop_field($table, $field);
            }
        }

        upgrade_mod_savepoint(true, 2026100800, 'openchat');
    }

    if ($oldversion < 2026100801) {
        // The agent toggle was stored under a misspelled name that nothing reads.
        $value = get_config('mod_openchat', 'enable_agengt_chat');
        if ($value !== false) {
            set_config('enable_agent', $value, 'mod_openchat');
            unset_config('enable_agengt_chat', 'mod_openchat');
        }

        upgrade_mod_savepoint(true, 2026100801, 'openchat');
    }

    if ($oldversion < 2026100802) {
        // The LLM chat now uses Moodle's AI providers instead of its own LLM server settings.
        foreach (['enable_llm', 'llm_host', 'llm_apikey'] as $name) {
            unset_config($name, 'mod_openchat');
        }

        upgrade_mod_savepoint(true, 2026100802, 'openchat');
    }

    if ($oldversion < 2026100804) {
        // LLM chats used to name a model of their own Ollama server. They now use the AI provider,
        // which does not know these names, so fall back to the provider's model.
        $DB->set_field_select('openchat', 'model', '', $DB->sql_compare_text('chatmodus') . ' = ?', ['llm-chat']);

        upgrade_mod_savepoint(true, 2026100804, 'openchat');
    }

    if ($oldversion < 2026120900) {
        // Optional prompt modules: help-seeking guardrail (JELAI) and Socratic dialogue.
        $table = new xmldb_table('openchat');
        $fields = [
            new xmldb_field('guardrail_helpseeking', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'prompttemplate'),
            new xmldb_field('socratic', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'guardrail_helpseeking'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        upgrade_mod_savepoint(true, 2026120900, 'openchat');
    }

    if ($oldversion < 2026120901) {
        // Agent chat with AgentFlow flows (services/agentflow).
        $table = new xmldb_table('openchat');
        $fields = [
            new xmldb_field('agentflow_flow', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'socratic'),
            new xmldb_field('agentflow_token', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'agentflow_flow'),
            new xmldb_field('agentflow_config', XMLDB_TYPE_TEXT, null, null, null, null, null, 'agentflow_token'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        upgrade_mod_savepoint(true, 2026120901, 'openchat');
    }

    return true;
}
