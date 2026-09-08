<?php

declare(strict_types=1);

namespace DermaVault\Tests\Unit\Security;

use DermaVault\Security\SecurityFeatures;
use PHPUnit\Framework\TestCase;

final class AdminAccessGateTest extends TestCase
{
    public function testLoginRedirectKeepsStaffGoingToRequestedAdminUrl(): void
    {
        if (! defined('ABSPATH') || ! function_exists('wp_generate_password')) {
            self::markTestSkipped('WordPress bootstrap required.');
        }

        $staffId = wp_insert_user([
            'user_login' => 'dv-test-staff-' . wp_generate_password(6, false),
            'user_pass' => wp_generate_password(20, true),
            'user_email' => 'staff-' . wp_generate_password(6, false) . '@example.invalid',
            'role' => 'administrator',
        ]);
        self::assertIsInt($staffId);
        $staff = get_user_by('id', $staffId);
        self::assertInstanceOf(\WP_User::class, $staff);

        $features = new SecurityFeatures();
        $redirect = $features->redirectNonStaffAfterLogin(
            'https://example.test/wp-admin/',
            '',
            $staff,
        );
        self::assertSame('https://example.test/wp-admin/', $redirect);
        require_once ABSPATH . 'wp-admin/includes/user.php';
        wp_delete_user($staffId);
    }

    public function testLoginRedirectSendsMembersToFrontSite(): void
    {
        if (! defined('ABSPATH') || ! function_exists('wp_generate_password')) {
            self::markTestSkipped('WordPress bootstrap required.');
        }

        $memberId = wp_insert_user([
            'user_login' => 'dv-test-member-' . wp_generate_password(6, false),
            'user_pass' => wp_generate_password(20, true),
            'user_email' => 'member-' . wp_generate_password(6, false) . '@example.invalid',
            'role' => 'subscriber',
        ]);
        self::assertIsInt($memberId);
        update_user_meta($memberId, 'derma_membership_status', 'approved');
        $member = get_user_by('id', $memberId);
        self::assertInstanceOf(\WP_User::class, $member);

        $features = new SecurityFeatures();
        $redirect = $features->redirectNonStaffAfterLogin(
            'https://example.test/wp-admin/',
            '',
            $member,
        );
        self::assertSame(home_url('/'), $redirect);

        update_user_meta($memberId, 'derma_membership_status', 'pending');
        $redirectPending = $features->redirectNonStaffAfterLogin(
            'https://example.test/wp-admin/profile.php',
            '',
            $member,
        );
        self::assertSame(home_url('/pending/'), $redirectPending);

        require_once ABSPATH . 'wp-admin/includes/user.php';
        wp_delete_user($memberId);
    }
}
