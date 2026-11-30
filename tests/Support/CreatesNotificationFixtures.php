<?php

namespace Tests\Support;

use App\Models\User;
use Simplydigital\NotificationManagement\Notifications\DTO\{EmailRecipient, NotificationData, NotificationViewData};

trait CreatesNotificationFixtures
{
    use CreatesCaseFixtures;

    protected function notificationData(): NotificationData
    {
        $user = User::factory()->create();

        return new NotificationData(
            subject: 'Test Notification',
            viewData: new NotificationViewData(
                subject: 'Test Notification',
                greeting: 'Hello',
                intro: 'Test message',
                details: ['Reference' => 'TEST'],
                body: 'Test body',
                actionText: 'Open case',
            ),
            trigger: $this->fixtureCase($user),
            to: [new EmailRecipient(email: 'recipient@example.com', name: 'Recipient')],
            cc: [new EmailRecipient(email: 'copy@example.com', name: 'Copy')],
            bcc: [new EmailRecipient(email: 'blind@example.com', name: 'Blind')],
            createdBy: $user,
        );
    }
}
