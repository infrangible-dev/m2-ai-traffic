<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Model;

/**
 * The AI assistants whose users come to the shop through a link in an answer. A visit is recognized by the address of
 * the page with the link (referrer) or by the parameter utm_source that some assistants add to their links.
 */
class Assistants
{
    /** The assistants by their code: the name and the hosts of their pages. */
    public const ASSISTANTS = [
        'chatgpt'    => ['name' => 'ChatGPT', 'hosts' => ['chatgpt.com', 'chat.openai.com']],
        'perplexity' => ['name' => 'Perplexity', 'hosts' => ['perplexity.ai']],
        'copilot'    => ['name' => 'Copilot', 'hosts' => ['copilot.microsoft.com', 'copilot.com']],
        'gemini'     => ['name' => 'Gemini', 'hosts' => ['gemini.google.com']],
        'claude'     => ['name' => 'Claude', 'hosts' => ['claude.ai']]
    ];

    /**
     * Returns the names of the assistants by their code.
     *
     * @return array<string, string>
     */
    public function getNames(): array
    {
        return array_map(static fn(array $assistant): string => $assistant[ 'name' ], self::ASSISTANTS);
    }

    /**
     * Checks whether a code belongs to an assistant.
     *
     * @param string $code
     *
     * @return bool
     */
    public function isAssistant(string $code): bool
    {
        return array_key_exists($code, self::ASSISTANTS);
    }

    /**
     * Returns the hosts of all assistants with the code of their assistant, for the script that recognizes visits.
     *
     * A host also stands for its subdomains, e.g. perplexity.ai for www.perplexity.ai.
     *
     * @return array<string, string>
     */
    public function getHosts(): array
    {
        $hosts = [];

        foreach (self::ASSISTANTS as $code => $assistant) {
            foreach ($assistant[ 'hosts' ] as $host) {
                $hosts[ $host ] = $code;
            }
        }

        return $hosts;
    }
}
