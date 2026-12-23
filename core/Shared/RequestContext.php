<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Holds who is acting and which request is running.
 */

namespace Nox\Core\Shared;

final class RequestContext
{
    private readonly string $requestId;
    private ?int $userId = null;
    private string $userLabel;

    /**
     * To start a context with a random request identifier
     */
    public function __construct(private readonly ?string $ipAddress, bool $isCommandLine)
    {
        $bytes           = random_bytes(16);
        $bytes[6]        = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8]        = chr((ord($bytes[8]) & 0x3F) | 0x80);
        $this->requestId = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
        $this->userLabel = $isCommandLine ? 'command line' : 'anonymous';
    }

    /**
     * To set the signed-in user, once authentication has confirmed the person
     */
    public function SetUser(int $userId, string $userLabel): void
    {
        $this->userId    = $userId;
        $this->userLabel = $userLabel;
    }

    /**
     * To return the signed-in user, or null
     */
    public function GetUserId(): ?int
    {
        return $this->userId;
    }

    /**
     * To return the name written in the audit log
     */
    public function GetUserLabel(): string
    {
        return $this->userLabel;
    }

    /**
     * To return the identifier shown on error pages and stored in the audit log
     */
    public function GetRequestId(): string
    {
        return $this->requestId;
    }

    /**
     * To return the address of the client, or null on the command line
     */
    public function GetIpAddress(): ?string
    {
        return $this->ipAddress;
    }
}
