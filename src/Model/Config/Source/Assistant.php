<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Model\Config\Source;

use Infrangible\AiTraffic\Model\Assistants;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The AI assistants as options, for the filter of the order grid.
 */
class Assistant implements OptionSourceInterface
{
    /**
     * @param Assistants $assistants
     */
    public function __construct(protected Assistants $assistants)
    {
    }

    /**
     * Returns the assistants as options.
     *
     * @return list<array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [];

        foreach ($this->assistants->getNames() as $code => $name) {
            $options[] = ['value' => $code, 'label' => $name];
        }

        return $options;
    }
}
