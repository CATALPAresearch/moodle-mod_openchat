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
 * Server-side client for the external services used by the document chat (rag-webservice)
 * and the agent chat (srl-agent).
 *
 * All requests go through Moodle so that service tokens never reach the browser and the
 * services only see the user id Moodle vouches for. Requests are subject to Moodle's HTTP
 * security settings (blocked hosts and allowed ports), like the core AI providers.
 *
 * @package    mod_openchat
 * @copyright  2026 Niels Seidel <niels.seidel@fernuni-hagen.de>, CATALPA, FernUniversität Hagen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class service_client {

    /**
     * Constructor.
     *
     * @param string $baseurl Base URL of the service.
     * @param string $token Bearer token, empty if the service needs none.
     */
    public function __construct(
        /** @var string Base URL of the service. */
        protected string $baseurl,
        /** @var string Bearer token, empty if the service needs none. */
        protected string $token = '',
    ) {
    }

    /**
     * Base URL of the service.
     *
     * @return string
     */
    public function baseurl(): string {
        return $this->baseurl;
    }

    /**
     * Bearer token, empty if the service needs none.
     *
     * @return string
     */
    public function token(): string {
        return $this->token;
    }

    /**
     * Client for the rag-webservice configured in the plugin settings.
     *
     * @return self
     */
    public static function rag(): self {
        return self::from_config('enable_rag', 'rag_webservice_host', 'rag_webservice_apikey', 'ragnotconfigured');
    }

    /**
     * Client for the srl-agent configured in the plugin settings.
     *
     * @return self
     */
    public static function agent(): self {
        return self::from_config('enable_agent', 'agent_webservice_host', 'agent_webservice_apikey', 'agentnotconfigured');
    }

    /**
     * Builds a client from the plugin settings.
     *
     * @param string $enabledkey
     * @param string $hostkey
     * @param string $tokenkey
     * @param string $errorstring
     * @return self
     */
    protected static function from_config(string $enabledkey, string $hostkey, string $tokenkey, string $errorstring): self {
        $host = trim((string) get_config('mod_openchat', $hostkey));
        if (!get_config('mod_openchat', $enabledkey) || $host === '') {
            throw new \moodle_exception($errorstring, 'mod_openchat');
        }
        return new self($host, trim((string) get_config('mod_openchat', $tokenkey)));
    }

    /**
     * POST a JSON body.
     *
     * @param string $path
     * @param array $body
     * @return array Decoded JSON response.
     */
    public function post_json(string $path, array $body): array {
        return $this->request('POST', $path, [RequestOptions::JSON => $body]);
    }

    /**
     * PUT a JSON body.
     *
     * @param string $path
     * @param array $body
     * @return array Decoded JSON response.
     */
    public function put_json(string $path, array $body): array {
        return $this->request('PUT', $path, [RequestOptions::JSON => $body]);
    }

    /**
     * GET with query parameters.
     *
     * @param string $path
     * @param array $query
     * @return array Decoded JSON response.
     */
    public function get_json(string $path, array $query = []): array {
        return $this->request('GET', $path, [RequestOptions::QUERY => $query]);
    }

    /**
     * POST a multipart form, e.g. a file upload.
     *
     * @param string $path
     * @param array $multipart Guzzle multipart definition.
     * @return array Decoded JSON response.
     */
    public function post_multipart(string $path, array $multipart): array {
        return $this->request('POST', $path, [RequestOptions::MULTIPART => $multipart]);
    }

    /**
     * Sends a request and decodes the JSON response.
     *
     * Responses that are plain text (srl-agent answers some errors with a translated
     * sentence) are returned as ['message' => text].
     *
     * @param string $method
     * @param string $path
     * @param array $options
     * @return array
     */
    protected function request(string $method, string $path, array $options): array {
        $headers = ['Accept' => 'application/json'];
        if ($this->token !== '') {
            $headers['Authorization'] = 'Bearer ' . $this->token;
        }
        $options += [
            'base_uri' => rtrim($this->baseurl, '/') . '/',
            RequestOptions::HEADERS => $headers,
            RequestOptions::HTTP_ERRORS => false,
            RequestOptions::TIMEOUT => 180,
            RequestOptions::CONNECT_TIMEOUT => 10,
        ];

        $client = \core\di::get(http_client::class);
        try {
            $response = $client->request($method, ltrim($path, '/'), $options);
        } catch (GuzzleException $e) {
            throw new \moodle_exception('servicenotreachable', 'mod_openchat', '', null, $e->getMessage());
        }

        $status = $response->getStatusCode();
        $body = (string) $response->getBody();
        $data = json_decode($body, true);
        if (!is_array($data)) {
            $data = ['message' => trim($body)];
        }

        if ($status >= 400) {
            $detail = $data['error'] ?? $data['message'] ?? '';
            throw new \moodle_exception('serviceerror', 'mod_openchat', '', $status, $detail);
        }
        return $data;
    }
}
