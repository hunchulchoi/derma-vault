<?php

declare(strict_types=1);

namespace DermaVault\Membership;

final class AdminMemberPage
{
    public function __construct(private readonly RegistrationService $registrationService)
    {
    }

    public function approve(int $userId, string $nonce): void
    {
        $this->authorize($nonce);
        $this->registrationService->approve($userId, get_current_user_id());
    }

    public function reject(int $userId, string $reason, string $nonce): void
    {
        $this->authorize($nonce);
        $this->registrationService->reject($userId, get_current_user_id(), $reason);
    }

    private function authorize(string $nonce): void
    {
        if (! current_user_can('manage_options') || ! wp_verify_nonce($nonce, 'derma-vault-member-action')) {
            wp_die('Unauthorized member action.');
        }
    }
}
