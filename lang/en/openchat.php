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
 * Language file
 *
 * @package    mod_openchat
 * @copyright  2025 Niels Seidel <niels.seidel@fernuni-hagen.de>, CATALPA, FernUniversität Hagen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 */

// Naming.
$string['name'] = 'OpenChat';
$string['modulename'] = 'OpenChat';
$string['modulenameplural'] = 'OpenChats';
$string['modulename_help'] = 'OpenChat';
$string['pluginadministration'] = 'OpenChat Administration';
$string['pluginname'] = 'OpenChat';

// Plugin Admin Settings.
$string['llmsettings'] = 'LLM chat';
$string['llmsettings_desc'] = 'The LLM chat uses the AI providers configured under <a href="{$a}">Site administration &gt; General &gt; AI &gt; AI providers</a>. Enable a provider there that supports the action "Generate text".';
$string['ragsettings'] = 'Document chat settings';
$string['ragsettings_desc'] = 'Document chat used Retrieval Agmented Generation as a method to request information from a set of documents instead of the pre-trained LLM. In this scenario the LLM only provides a coherent formulation of the respons text that was retreived from the documents';
$string['enable_rag'] = 'Enable document chat using RAG';
$string['enable_rag_desc'] = 'If enabled LLM are used with Retrieval Augmented Generation (RAG) to enable chat about the contents of the provided documents';
$string['rag_webservice_host'] = 'URL of the RAG webservice';
$string['rag_webservice_host_desc'] = 'Base URL of the rag-webservice, e.g. https://rag.example.org/. Moodle calls it from the server, so a host or port that is blocked under Site administration &gt; General &gt; Security &gt; HTTP security (e.g. localhost or port 5000) must be allowed there.';
$string['rag_webservice_apikey'] = 'RAG API token';
$string['rag_webservice_apikey_desc'] = 'Value of API_TOKEN of the rag-webservice. It is required to add and remove documents.';

$string['agentsettings'] = 'Learning agent settings';
$string['agentsettings_desc'] = '';
$string['enable_agent_chat'] = 'Enable SRL chat agent';
$string['enable_agent_chat_desc'] = 'If enabled, a chat with an specific agents is provided';
$string['agent_webservice_host'] = 'URL of the SRL agent';
$string['agent_webservice_host_desc'] = 'Base URL of the srl-agent backend, e.g. https://srl-agent.example.org/. Moodle calls it from the server, so a host or port that is blocked under Site administration &gt; General &gt; Security &gt; HTTP security must be allowed there.';
$string['agent_webservice_apikey'] = 'Agent API key';
$string['agent_webservice_apikey_desc'] = 'Optional bearer token sent to the SRL agent. srl-agent itself does not check one, so protect it on network level, e.g. by only allowing requests from the Moodle server.';


// Errors.
$string['invcmid'] = 'Invalid cmid';
$string['unknown_error'] = 'unknown error';

$string['confentry'] = 'SomeConfig';
$string['confdescription'] = 'Hier ist die Beschreibung';
$string['confvalue'] = 'SomeValue';


$string['title'] = 'Title';
$string['intro'] = 'Aufgabenbeschreibung';
$string['hostname'] = 'Host URL';
$string['apikey'] = 'API Key';
$string['model'] = 'LLM Model';
$string['prompttemplate'] = 'Prompt Template (not implemented yet)';

$string['privacy:metadata'] = 'The Calendar block only displays existing calendar data.';

// Capabilities.
$string['openchat:addinstance'] = 'Add a new OpenChat instance';
$string['openchat:view'] = 'View OpenChat';
$string['openchat:read'] = 'Read OpenChat content';
$string['openchat:edit'] = 'Edit OpenChat content';
$string['openchat:upload'] = 'Add and remove documents of the document chat';


// Privacy API.
$string['privacy:metadata:core_ai'] = 'Messages of the LLM chat are processed by the AI providers configured in Moodle.';
$string['privacy:metadata:rag_webservice'] = 'Questions in the document chat are sent to the RAG webservice, which answers them based on the documents of the activity.';
$string['privacy:metadata:rag_webservice:prompt'] = 'The question of the user.';
$string['privacy:metadata:srl_agent'] = 'The agent chat sends the conversation to the SRL agent, which stores it to conduct the interview.';
$string['privacy:metadata:srl_agent:userid'] = 'The Moodle user id, used to continue the interview of the user.';
$string['privacy:metadata:srl_agent:message'] = 'The messages of the user in the interview.';
$string['privacy:metadata:logstore_standard_log'] = 'In order to improve the service and to adopt specific needs by the user we are collecting behavioral data.';
$string['privacy:metadata:logstore_standard_log:userid'] = 'To track sequences of chat dialogs and interaction patterns we need to identifiy individual users.';
$string['privacy:metadata:logstore_standard_log:eventname'] = 'The eventname identifies the user activity that was performed by the user.';
$string['privacy:metadata:logstore_standard_log:action'] = 'Similar to the eventname the acton specifies the user activity.';
$string['privacy:metadata:logstore_standard_log:other'] = 'Particular values related to the performed user activity is stored in this field. Examples include the prompts sent to the LLM and the responses received from the LLM.';
$string['privacy:metadata:accepted-informed-consent'] = 'In order to know, whether a user aggreed to the OpenChat Informed consent we store this information as a user specific preference across plugin instances and courses.';

$string['accepted-informed-consent'] = 'User aggreed to the informed consent';
$string['withdraw-informed-consent'] = 'User did not aggree to the informed consent';

// Chat services.
$string['aierror'] = 'The AI provider could not answer the request.';
$string['ainotavailable'] = 'No AI provider for generating text is enabled on this site.';
$string['aipolicynotaccepted'] = 'Please accept the AI usage policy before using the chat.';
$string['aipolicyaccept'] = 'Accept AI usage policy';
$string['aipolicypagetitle'] = 'AI usage policy';
$string['aipolicyalreadyaccepted'] = 'You have accepted the AI usage policy.';
$string['aipolicyclosetab'] = 'You can close this tab and return to the chat.';
$string['ragnotconfigured'] = 'The document chat is not enabled or its service URL is missing.';
$string['agentnotconfigured'] = 'The agent chat is not enabled or its service URL is missing.';
$string['servicenotreachable'] = 'The chat service could not be reached.';
$string['serviceerror'] = 'The chat service returned an error (HTTP {$a}).';
$string['nodocuments'] = 'No documents have been added to this document chat yet.';
$string['onlypdf'] = 'Only PDF documents can be added.';
$string['fileexists'] = 'A document named "{$a}" already exists.';
$string['eventagentrequest'] = 'Agent request';
$string['eventagentresponse'] = 'Agent response';
