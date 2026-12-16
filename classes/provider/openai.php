<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_coursetitan\provider;

/**
 * OpenAI provider (Chat Completions + strict json_schema response format).
 *
 * @package   local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class openai extends base {
    /** @var string Default endpoint. */
    const ENDPOINT = 'https://api.openai.com/v1/chat/completions';

    /**
     * Machine name.
     *
     * @return string
     */
    public function get_name(): string {
        return 'openai';
    }

    /**
     * Request a generated image from the same provider selected for the draft.
     *
     * @param string $description Image brief.
     * @return string Base64-encoded raster.
     */
    public function generate_image(string $description): string {
        $result = $this->post_json('https://api.openai.com/v1/images/generations',
            ['Authorization: Bearer ' . $this->apikey], [
                'model' => 'gpt-image-1-mini',
                'prompt' => $description,
                'size' => '1536x1024',
                'quality' => 'medium',
                'output_format' => 'jpeg',
                'output_compression' => 80,
            ]);
        return $result['data'][0]['b64_json'] ?? '';
    }

    /**
     * Build the request body (public for unit tests).
     *
     * @param string $system
     * @param array $messages
     * @param string $schemaname
     * @param array $schema
     * @return array
     */
    public function build_request(string $system, array $messages, string $schemaname, array $schema): array {
        $chat = [['role' => 'system', 'content' => $system]];
        foreach ($messages as $m) {
            $chat[] = ['role' => $m['role'], 'content' => $m['content']];
        }
        return [
            'model' => $this->model,
            'messages' => $chat,
            // Works for both classic and reasoning models (max_tokens is rejected by the latter).
            'max_completion_tokens' => $this->maxtokens,
            'response_format' => [
                'type' => 'json_schema',
                'json_schema' => [
                    'name' => $schemaname,
                    'strict' => true,
                    'schema' => $schema,
                ],
            ],
        ];
    }

    /**
     * Send one request.
     *
     * @param string $system
     * @param array $messages
     * @param string $schemaname
     * @param array $schema
     * @return array
     */
    public function generate_json(string $system, array $messages, string $schemaname, array $schema): array {
        $response = $this->post_json(
            self::ENDPOINT,
            ['Authorization: Bearer ' . $this->apikey],
            $this->build_request($system, $messages, $schemaname, $schema)
        );
        return $this->parse_response($response);
    }

    /**
     * Extract JSON + usage from a Chat Completions response (public for unit tests).
     *
     * @param array $response
     * @return array
     * @throws provider_exception
     */
    public function parse_response(array $response): array {
        $choice = $response['choices'][0] ?? null;
        if (!$choice) {
            throw new provider_exception(\get_string('provider_no_choices', 'local_coursetitan'));
        }
        $message = $choice['message'] ?? [];
        if (!empty($message['refusal'])) {
            throw new provider_exception(\get_string('provider_refusal_detail', 'local_coursetitan', $message['refusal']));
        }
        $content = (string) ($message['content'] ?? '');
        if (($choice['finish_reason'] ?? '') === 'length') {
            throw new provider_exception(\get_string('provider_output_truncated', 'local_coursetitan'), 0, $content);
        }
        $usage = $response['usage'] ?? [];
        return [
            'data' => $this->decode_output($content),
            'usage' => [
                'in' => (int) ($usage['prompt_tokens'] ?? 0),
                'out' => (int) ($usage['completion_tokens'] ?? 0),
                'cache' => (int) ($usage['prompt_tokens_details']['cached_tokens'] ?? 0),
            ],
        ];
    }
}
