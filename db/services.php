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

$functions = [

    'mod_openchat_load_settings' => [
        'classname'   => 'mod_openchat_settings',
        'methodname'  => 'loadSettings',
        'classpath'   => 'mod/openchat/ws/settings.php',
        'description' => 'Get plugin settings.',
        'type'        => 'write',
        'ajax'        => true,
        'loginrequired' => true,
    ],
    'mod_openchat_update_settings' => [
        'classname'   => 'mod_openchat_settings',
        'methodname'  => 'updateSettings',
        'classpath'   => 'mod/openchat/ws/settings.php',
        'description' => 'Update plugin settings.',
        'type'        => 'write',
        'ajax'        => true,
        'loginrequired' => true,
    ],

    'mod_openchat_preference' => [
        'classname'   => 'mod_openchat_preference',
        'methodname'  => 'preference',
        'classpath'   => 'mod/openchat/ws/preference.php',
        'description' => 'Get plugin preference.',
        'type'        => 'write',
        'ajax'        => true,
        'loginrequired' => true,
    ],

    'mod_openchat_triggerEvent' => [
        'classname'   => 'mod_openchat_event',
        'methodname'  => 'triggerEvent',
        'classpath'   => 'mod/openchat/ws/event.php',
        'description' => 'Trigger an event',
        'type'        => 'read',
        'ajax'        => 'write',
        'loginrequired' => true,
    ],
    'mod_openchat_document_upload' => [ 
        'classname'   => 'mod_openchat_documents',
        'methodname'  => 'document_upload',
        'classpath'   => 'mod/openchat/ws/documents.php',
        'description' => 'Upload a document to be used for RAG',
        'type'        => 'write',
        'ajax'        => true,
        'uploadfiles'  => 1,
        'capabilities' => 'mod/openchat:upload',
    ],
    'mod_openchat_document_list' => [
        'classname'   => 'mod_openchat_documents',
        'methodname'  => 'list_documents',
        'classpath'   => 'mod/openchat/ws/documents.php',
        'description' => 'List uploaded documents available for RAG',
        'type'        => 'read',
        'ajax'        => true,
        'capabilities' => 'mod/openchat:view',
    ],
    'mod_openchat_document_delete' => [
        'classname'   => 'mod_openchat_documents',
        'methodname'  => 'delete_document',
        'classpath'   => 'mod/openchat/ws/documents.php',
        'description' => 'Delete a document that should notbe available for RAG anymore',
        'type'        => 'write',
        'ajax'        => true,
        'capabilities' => 'mod/openchat:upload',
    ],
    'mod_openchat_llm_request' => [
        'classname'   => 'mod_openchat_llm',
        'methodname'  => 'llm_request',
        'classpath'   => 'mod/openchat/ws/llm.php',
        'description' => 'Answer a chat message with the AI provider configured in Moodle',
        'type'        => 'write',
        'ajax'        => true,
        'capabilities' => 'mod/openchat:view',
    ],
    'mod_openchat_llm_models' => [
        'classname'   => 'mod_openchat_llm',
        'methodname'  => 'llm_models',
        'classpath'   => 'mod/openchat/ws/llm.php',
        'description' => 'List the models the LLM chat of the activity can use',
        'type'        => 'read',
        'ajax'        => true,
        'capabilities' => 'mod/openchat:edit',
    ],
    'mod_openchat_rag_query' => [
        'classname'   => 'mod_openchat_rag',
        'methodname'  => 'rag_query',
        'classpath'   => 'mod/openchat/ws/rag.php',
        'description' => 'Answer a question based on the documents of the activity',
        'type'        => 'read',
        'ajax'        => true,
        'capabilities' => 'mod/openchat:view',
    ],
    'mod_openchat_rag_models' => [
        'classname'   => 'mod_openchat_rag',
        'methodname'  => 'rag_models',
        'classpath'   => 'mod/openchat/ws/rag.php',
        'description' => 'List the chat models of the RAG service',
        'type'        => 'read',
        'ajax'        => true,
        'capabilities' => 'mod/openchat:edit',
    ],
    'mod_openchat_agent_history' => [
        'classname'   => 'mod_openchat_agent',
        'methodname'  => 'agent_history',
        'classpath'   => 'mod/openchat/ws/agent.php',
        'description' => 'Get the conversation of the user with the SRL agent',
        'type'        => 'read',
        'ajax'        => true,
        'capabilities' => 'mod/openchat:view',
    ],
    'mod_openchat_agent_start' => [
        'classname'   => 'mod_openchat_agent',
        'methodname'  => 'agent_start',
        'classpath'   => 'mod/openchat/ws/agent.php',
        'description' => 'Start an interview with the SRL agent',
        'type'        => 'write',
        'ajax'        => true,
        'capabilities' => 'mod/openchat:view',
    ],
    'mod_openchat_agent_reply' => [
        'classname'   => 'mod_openchat_agent',
        'methodname'  => 'agent_reply',
        'classpath'   => 'mod/openchat/ws/agent.php',
        'description' => 'Send an answer to the SRL agent',
        'type'        => 'write',
        'ajax'        => true,
        'capabilities' => 'mod/openchat:view',
    ],
];
