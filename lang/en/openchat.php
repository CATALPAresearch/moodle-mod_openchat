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
$string['privacy:metadata:agentflow'] = 'The agent chat sends the messages to the AgentFlow service, which runs the chosen flow, passes the messages to the LLM servers it manages and keeps them in its run log.';
$string['privacy:metadata:agentflow:subjectid'] = 'A pseudonym of the Moodle user id, not reversible in AgentFlow, used to keep the conversation together.';
$string['privacy:metadata:agentflow:message'] = 'The messages of the user in the agent chat.';
$string['privacy:metadata:agentflow:learnermodel'] = 'Values of the learner model (local_ari) for the course, limited to the keys the flow\'s author chose.';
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

// Prompt modules: help-seeking guardrail (JELAI) and Socratic dialogue.
$string['promptmodules'] = 'Didactic guardrails';
$string['guardrail_helpseeking'] = 'Help-seeking guardrail';
$string['guardrail_helpseeking_help'] = 'Classifies each message as instrumental (the student wants to understand), executive (the student wants the solution) or other, following JELAI. Executive requests get hints instead of solutions, escalating over repeated requests. The classification is logged as an event. Applies to the LLM chat.';
$string['socratic'] = 'Socratic dialogue';
$string['socratic_help'] = 'The chat guides the student with questions, one per turn, and never gives the solution. Applies to the LLM chat.';
$string['promptmodulessettings'] = 'Didactic guardrails';
$string['promptmodulessettings_desc'] = 'Texts that teachers can switch on per activity. They are placed in front of the activity\'s prompt template. Leave a text empty to use the default.';
$string['prompt_helpseeking'] = 'Prompt of the help-seeking guardrail';
$string['prompt_helpseeking_desc'] = 'Must ask the model to start its reply with [[helpseeking:instrumental]], [[helpseeking:executive]] or [[helpseeking:other]]; that line is removed and logged.';
$string['prompt_socratic'] = 'Prompt of the Socratic dialogue';
$string['prompt_socratic_desc'] = '';
$string['event_helpseeking_classified'] = 'Help-seeking classified';

// Agent chat with AgentFlow (services/agentflow).
$string['agentflowsettings'] = 'Agent chat with AgentFlow';
$string['agentflowsettings_desc'] = 'Teachers choose a flow they built in the AgentFlow Studio. AgentFlow manages the connections to the LLM servers; Moodle only authenticates with an API token (AgentFlow Studio: Konto → API-Tokens).';
$string['enable_agentflow'] = 'Enable agent chat with AgentFlow';
$string['enable_agentflow_desc'] = '';
$string['agentflow_host'] = 'AgentFlow address';
$string['agentflow_host_desc'] = 'Base URL of the AgentFlow service, e.g. http://localhost:8083. Requests are subject to Moodle\'s HTTP security settings (blocked hosts, allowed ports).';
$string['agentflow_token'] = 'Site token';
$string['agentflow_token_desc'] = 'API token used when an activity has none of its own. Its account must see the flows the activities use.';
$string['agentflownotconfigured'] = 'The agent chat with AgentFlow is not enabled or its address is missing.';
$string['agentflownoflow'] = 'No AgentFlow flow is chosen for this activity.';
$string['agentflowunreachable'] = 'AgentFlow could not be asked for its flows: {$a}';
$string['agentflowchat'] = 'Agent chat (AgentFlow)';
$string['agentflow_activitytoken'] = 'Your AgentFlow API token';
$string['agentflow_activitytoken_help'] = 'Create one in the AgentFlow Studio under Konto → API-Tokens. The chat then runs your flows with your rights and your model accesses. Leave empty to use the site token.';
$string['agentflow_flow'] = 'Flow';
$string['agentflow_flow_help'] = 'The flows your token\'s account can see. After choosing one, press "Load flow settings" to see what it can be configured with. Saving with a flow switches the activity to the agent chat.';
$string['agentflow_noflow'] = '— none —';
$string['agentflow_load'] = 'Load flow settings';
$string['agentflow_policy'] = 'Didactic policy';
$string['agentflow_policy_help'] = 'A policy from AgentFlow applied to every answer of the flow, e.g. "socratic" (guide with questions, never give the solution).';
$string['agentflow_nopolicy'] = '— the flow\'s own —';
