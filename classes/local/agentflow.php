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

namespace mod_openchat\local;

use core\http_client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;

/**
 * Chat with an AgentFlow flow (services/agentflow).
 *
 * Moodle authenticates at AgentFlow with an API token of the teacher's AgentFlow account (set in
 * the activity) or, without one, the site token. AgentFlow manages the LLM connections; no LLM key
 * passes through Moodle.
 *
 * What a flow accepts is read from its agent card (GET /cards/{id}). openchat fills the input
 * "message" with the chat message, and every input the card binds to the data source
 * "ari_learner_model" with exactly the keys the flow author chose, computed by local_ari when the
 * message is sent. Every other input is a setting the teacher configures in the activity.
 *
 * @package    mod_openchat
 * @copyright  2026 Niels Seidel <niels.seidel@fernuni-hagen.de>, CATALPA, FernUniversität Hagen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class agentflow {

    /** @var string Input that carries the chat message. */
    const INPUT_MESSAGE = 'message';

    /** @var string Data source id under which local_ari's learner model is published to AgentFlow. */
    const SOURCE_LEARNER_MODEL = 'ari_learner_model';

    /** @var string Recipient whose text is shown in the chat. */
    const OUTPUT_CHAT = 'chat';

    /**
     * Whether AgentFlow is enabled and has an address on this site.
     *
     * @return bool
     */
    public static function enabled(): bool {
        return get_config('mod_openchat', 'enable_agentflow')
            && trim((string) get_config('mod_openchat', 'agentflow_host')) !== '';
    }

    /**
     * Client for the activity: its own token, else the site token.
     *
     * @param \stdClass|null $openchat Activity record, null for the site token.
     * @param string|null $token Token to use instead, e.g. one just typed into the form.
     * @return service_client
     */
    public static function client(?\stdClass $openchat = null, ?string $token = null): service_client {
        if (!self::enabled()) {
            throw new \moodle_exception('agentflownotconfigured', 'mod_openchat');
        }
        $token = trim((string) ($token ?? ($openchat->agentflow_token ?? '')));
        if ($token === '') {
            $token = trim((string) get_config('mod_openchat', 'agentflow_token'));
        }
        return new service_client(trim((string) get_config('mod_openchat', 'agentflow_host')), $token);
    }

    /**
     * The cards of all flows the token's account can see.
     *
     * @param \stdClass|null $openchat
     * @param string|null $token
     * @return array[]
     */
    public static function cards(?\stdClass $openchat = null, ?string $token = null): array {
        $cards = self::client($openchat, $token)->get_json('cards');
        return array_values(array_filter($cards, 'is_array'));
    }

    /**
     * The card of one flow.
     *
     * @param \stdClass $openchat
     * @param string $flowid
     * @return array
     */
    public static function card(\stdClass $openchat, string $flowid): array {
        return self::client($openchat)->get_json('cards/' . rawurlencode($flowid));
    }

    /**
     * Inputs of a card the teacher configures: all but those openchat fills itself.
     *
     * @param array $card
     * @return array[]
     */
    public static function setting_inputs(array $card): array {
        $filled = [self::INPUT_MESSAGE];
        foreach ($card['data_sources'] ?? [] as $source) {
            $filled[] = $source['input'] ?? '';
        }
        return array_values(array_filter($card['inputs'] ?? [], fn($input) =>
            !in_array($input['name'] ?? '', $filled, true)));
    }

    /**
     * Inputs of a card filled from the learner model: [input name => keys].
     *
     * @param array $card
     * @return array
     */
    public static function learner_model_inputs(array $card): array {
        $inputs = [];
        foreach ($card['data_sources'] ?? [] as $source) {
            if (($source['source'] ?? '') === self::SOURCE_LEARNER_MODEL && !empty($source['input'])) {
                $inputs[$source['input']] = array_values(array_map('strval', $source['keys'] ?? []));
            }
        }
        return $inputs;
    }

    /**
     * The learner model inputs of the flow chosen in the activity form, read from its card when the
     * activity is saved, so a chat message needs no extra request for them.
     *
     * @param \stdClass $data Form data with agentflow_flow and agentflow_token.
     * @return array [input name => keys]
     */
    public static function learner_model_inputs_of_flow(\stdClass $data): array {
        $flowid = trim((string) ($data->agentflow_flow ?? ''));
        if ($flowid === '' || !self::enabled()) {
            return [];
        }
        try {
            $card = self::client(null, (string) ($data->agentflow_token ?? ''))
                ->get_json('cards/' . rawurlencode($flowid));
        } catch (\moodle_exception $e) {
            debugging('AgentFlow card not readable: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return [];
        }
        return self::learner_model_inputs($card);
    }

    /**
     * Values for the learner model inputs, as text a prompt can use: one key per line.
     *
     * @param \stdClass $openchat
     * @param \stdClass $cm
     * @param int $userid
     * @return array [input name => text]; empty without such inputs or without local_ari.
     */
    public static function learner_model(\stdClass $openchat, \stdClass $cm, int $userid): array {
        $inputs = self::config($openchat)['learner_model'];
        if (!$inputs || !class_exists(\local_ari\learner_model\registry::class)) {
            return [];
        }
        $registry = new \local_ari\learner_model\registry((int) $cm->course, $userid);
        $descriptions = [];
        foreach (\local_ari\learner_model\registry::manifest()['keys'] as $entry) {
            $descriptions[$entry['key']] = $entry;
        }
        $texts = [];
        foreach ($inputs as $input => $keys) {
            $lines = [];
            foreach ($registry->values($keys) as $key => $value) {
                $entry = $descriptions[$key] ?? [];
                if ($value === null) {
                    $text = 'no data';
                } else if (($entry['type'] ?? '') === 'timestamp') {
                    $text = date('Y-m-d H:i', $value);
                } else {
                    $unit = in_array($entry['unit'] ?? '', ['', 'count', 's'], true) ? '' : ' ' . $entry['unit'];
                    $text = $value . $unit;
                }
                $lines[] = $key . ': ' . $text . ' (' . ($entry['description_en'] ?? $key) . ')';
            }
            $texts[$input] = implode("\n", $lines);
        }
        return $texts;
    }

    /**
     * Publishes local_ari's learner model card to AgentFlow as the data source ari_learner_model, so
     * flow authors see its keys, what they mean and how they are computed in the Studio. Called when
     * an activity is saved, when local_ari is upgraded and from local_ari's learner model page.
     * Cheap and idempotent; failures only end up in debugging.
     *
     * @return bool Whether AgentFlow accepted the card.
     *
     * @param string|null $token
     */
    public static function publish_learner_model_manifest(?string $token = null): bool {
        if (!class_exists(\local_ari\learner_model\registry::class) || !self::enabled()) {
            return false;
        }
        $card = self::learner_model_card();
        try {
            self::client(null, $token)->put_json('data-sources/' . self::SOURCE_LEARNER_MODEL, $card);
            set_config('learner_model_card_hash', sha1(json_encode($card)), 'mod_openchat');
            return true;
        } catch (\moodle_exception $e) {
            debugging('Learner model manifest not published: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }

    /**
     * The learner model card as AgentFlow stores it: local_ari's manifest in AgentFlow's shape.
     *
     * @return array
     */
    protected static function learner_model_card(): array {
        $manifest = \local_ari\learner_model\registry::manifest();
        $keys = array_map(fn($k) => [
            'key' => $k['key'],
            'type' => $k['type'],
            'unit' => $k['unit'],
            'group' => $k['group'],
            'description' => $k['description_en'],
            'calculation' => $k['calculation'] ?? null,
            'range' => $k['range'] ?? null,
            'caveats' => ($k['caveats'] ?? '') !== '' ? $k['caveats'] : null,
        ], $manifest['keys']);
        $card = [
            'title' => $manifest['title'] ?? 'Moodle learner model (local_ari)',
            'description' => 'Activity of one person in the course of the chat, computed when the message is sent.',
            'version' => $manifest['version'] ?? null,
            'purpose' => $manifest['purpose'] ?? null,
            'intended_use' => $manifest['intended_use'] ?? null,
            'limitations' => $manifest['limitations'] ?? null,
            'keys' => $keys,
        ];
        return $card;
    }

    /**
     * Publishes the learner model card only when it differs from the one AgentFlow last accepted,
     * so a changed card (new keys, new texts) reaches the Studio without a plugin upgrade.
     * Called with every chat message and on local_ari's learner model page; costs one hash otherwise.
     *
     * @return bool Whether AgentFlow holds the current card.
     */
    public static function publish_learner_model_manifest_if_changed(): bool {
        if (!class_exists(\local_ari\learner_model\registry::class) || !self::enabled()) {
            return false;
        }
        $card = self::learner_model_card();
        if (get_config('mod_openchat', 'learner_model_card_hash') === sha1(json_encode($card))) {
            return true;
        }
        return self::publish_learner_model_manifest();
    }

    /**
     * The activity's configuration: ['inputs' => [name => value], 'policy' => id].
     *
     * @param \stdClass $openchat
     * @return array
     */
    public static function config(\stdClass $openchat): array {
        $config = json_decode((string) ($openchat->agentflow_config ?? ''), true);
        return [
            'inputs' => is_array($config['inputs'] ?? null) ? $config['inputs'] : [],
            'policy' => (string) ($config['policy'] ?? ''),
            'learner_model' => is_array($config['learner_model'] ?? null) ? $config['learner_model'] : [],
        ];
    }

    /**
     * The pseudonym under which a user appears in AgentFlow: stable per site, not reversible there.
     *
     * @param int $userid
     * @return string
     */
    public static function subject_id(int $userid): string {
        return substr(hash('sha256', get_site_identifier() . '|' . $userid), 0, 24);
    }

    /**
     * The request body of a run for one chat message.
     *
     * @param \stdClass $openchat
     * @param \stdClass $cm
     * @param int $userid
     * @param string $message
     * @param array $learnermodel [input name => text] from learner_model().
     * @return array
     */
    public static function run_body(\stdClass $openchat, \stdClass $cm, int $userid, string $message,
            array $learnermodel = []): array {
        $config = self::config($openchat);
        $subject = self::subject_id($userid);
        $trigger = $config['inputs'] + [
            'subject_id' => $subject,
            'session_id' => 'openchat-' . $cm->id . '-' . $subject,
        ];
        $trigger[self::INPUT_MESSAGE] = $message;
        $trigger = $learnermodel + $trigger;
        $body = ['trigger' => $trigger, 'stream' => true];
        if ($config['policy'] !== '') {
            $body['bindings'] = ['policy' => $config['policy']];
        }
        return $body;
    }

    /**
     * Runs the flow and passes its NDJSON answer on, line by line, as it arrives.
     *
     * @param \stdClass $openchat
     * @param array $body
     * @param callable $online Called with each complete line (without the newline).
     */
    public static function stream_run(\stdClass $openchat, array $body, callable $online): void {
        $client = self::client($openchat);
        $flowid = (string) $openchat->agentflow_flow;
        $options = [
            RequestOptions::JSON => $body,
            RequestOptions::STREAM => true,
            RequestOptions::HTTP_ERRORS => false,
            RequestOptions::TIMEOUT => 300,
            RequestOptions::CONNECT_TIMEOUT => 10,
            RequestOptions::HEADERS => array_filter([
                'Accept' => 'application/x-ndjson',
                'Authorization' => $client->token() !== '' ? 'Bearer ' . $client->token() : null,
            ]),
        ];
        $url = rtrim($client->baseurl(), '/') . '/workflows/' . rawurlencode($flowid) . '/run';
        try {
            $response = \core\di::get(http_client::class)->request('POST', $url, $options);
        } catch (GuzzleException $e) {
            throw new \moodle_exception('servicenotreachable', 'mod_openchat', '', null, $e->getMessage());
        }
        $stream = $response->getBody();
        if ($response->getStatusCode() >= 400) {
            $data = json_decode((string) $stream, true);
            $online(json_encode(['art' => 'fehler', 'status' => $response->getStatusCode(),
                'detail' => is_array($data) ? ($data['detail'] ?? '') : '']));
            return;
        }
        $buffer = '';
        while (!$stream->eof()) {
            $buffer .= $stream->read(4096);
            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $pos));
                $buffer = substr($buffer, $pos + 1);
                if ($line !== '') {
                    $online($line);
                }
            }
        }
        if (trim($buffer) !== '') {
            $online(trim($buffer));
        }
    }
}
