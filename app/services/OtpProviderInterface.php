<?php
/**
 * Pluggable OTP delivery provider contract.
 *
 * Implement this interface for MSG91, Twilio, Meta WhatsApp Cloud API, etc.
 */

declare(strict_types=1);

interface OtpProviderInterface
{
    /**
     * Send an OTP code to a normalized 10-digit Indian mobile number.
     *
     * @return array{ok:bool, provider:string, error?:string}
     */
    public function send(string $phone, string $code, int $expiryMinutes): array;

    /**
     * Short identifier for logging/settings (e.g. 'mock', 'msg91', 'whatsapp').
     */
    public function name(): string;
}
