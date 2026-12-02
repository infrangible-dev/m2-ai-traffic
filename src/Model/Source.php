<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiTraffic\Model;

use Magento\Customer\Model\Session;
use Magento\Customer\Model\Session\Storage;
use Magento\Framework\Exception\SessionException;

/**
 * The AI assistant from which the visitor came, kept in the session until the order. The customer session is used
 * because it exists for guests as well and is shared by the storefront and the REST requests of the checkout.
 */
class Source
{
    /** The key in the session. */
    public const SESSION_KEY = 'infrangible_aitraffic_source';

    /**
     * @param Session $session
     * @param Storage $storage the data of the customer session
     */
    public function __construct(protected Session $session, protected Storage $storage)
    {
    }

    /**
     * Returns the code of the assistant of the session.
     *
     * @return string|null null if the visitor did not come from an AI assistant
     */
    public function get(): ?string
    {
        $source = $this->session->getData(self::SESSION_KEY);

        return is_string($source) && $source !== '' ? $source : null;
    }

    /**
     * Remembers the assistant from which the visitor came. A later visit from another assistant replaces it.
     *
     * @param string $assistant the code of the assistant
     *
     * @return void
     * @throws SessionException if the session cannot be started
     */
    public function set(string $assistant): void
    {
        // the session binds its storage to the PHP session when it starts
        $this->session->start();
        $this->storage->setData(self::SESSION_KEY, $assistant);
    }
}
