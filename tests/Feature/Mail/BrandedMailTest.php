<?php

use App\Mail\NewsletterCampaignMail;
use App\Mail\NewsletterConfirmationMail;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Notifications\PaymentReminderNotification;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\Messages\MailMessage;

test('the newsletter confirmation uses the Living Stones design in html and text', function () {
    $subscriber = NewsletterSubscriber::factory()->make(['confirmation_token' => 'confirm-token']);
    $mail = new NewsletterConfirmationMail($subscriber);

    $mail->assertSeeInHtml('Confirm your subscription')
        ->assertSeeInHtml('images/logo.png', false)
        ->assertSeeInHtml('email-hero', false)
        ->assertSeeInHtml('Confirm my subscription')
        ->assertSeeInHtml('Living Stones Ministry')
        ->assertSeeInHtml('info@livingstoneministry.co.uk')
        ->assertSeeInHtml('07752597317')
        ->assertDontSeeInHtml('Laravel');

    $mail->assertSeeInText('Confirm your subscription')
        ->assertSeeInText('Confirm your subscription:')
        ->assertSeeInText('Living Stones Ministry')
        ->assertSeeInText('07752597317')
        ->assertDontSeeInText('Laravel');
});

test('a newsletter campaign carries its subject, content, tracking and unsubscribe link', function () {
    $campaign = NewsletterCampaign::factory()->make([
        'subject' => 'A new season at Living Stones',
        'body' => '<p>Hello friends,</p><p>This is a <strong>new term</strong> with <a href="https://example.com/serve">ways to serve</a>.</p>',
    ]);

    $mail = new NewsletterCampaignMail(
        $campaign,
        'https://example.com/unsubscribe',
        'https://example.com/open',
        'https://example.com/click',
    );

    $mail->assertSeeInHtml('A new season at Living Stones')
        ->assertSeeInHtml('email-hero', false)
        ->assertSeeInHtml('email-rich-text', false)
        ->assertSeeInHtml('https://example.com/unsubscribe')
        ->assertSeeInHtml('https://example.com/open')
        ->assertSeeInHtml('Living Stones Ministry')
        ->assertDontSeeInHtml('Laravel');

    $mail->assertSeeInText('A new season at Living Stones')
        ->assertSeeInText('Hello friends,')
        ->assertSeeInText('This is a new term with ways to serve (https://example.com/serve).')
        ->assertSeeInText('Unsubscribe: https://example.com/unsubscribe')
        ->assertSeeInText('Living Stones Ministry')
        ->assertDontSeeInText('Laravel');
});

test('laravel markdown notifications use the branded theme in html and text', function () {
    $message = (new MailMessage)
        ->subject('A notification')
        ->line('This is a short notification.')
        ->action('Open dashboard', 'https://example.com/dashboard')
        ->line('Contact an administrator if you need help.');

    $html = (string) app(Markdown::class)->render('notifications::email', $message->data());
    $text = (string) app(Markdown::class)->renderText('notifications::email', $message->data());

    expect($html)
        ->toContain('Living Stones Ministry')
        ->toContain('email-heading-1')
        ->toContain('Open dashboard')
        ->not->toContain('class="email-bank-transfer"')
        ->not->toContain('Laravel')
        ->not->toContain('All rights reserved');

    expect($text)
        ->toContain('Hello,')
        ->toContain('Open dashboard: https://example.com/dashboard')
        ->toContain('Living Stones Ministry')
        ->not->toContain('Set up a Direct Debit')
        ->not->toContain('# Hello!')
        ->not->toContain('Laravel')
        ->not->toContain('All rights reserved');
});

test('application notifications inherit the branded mail theme', function () {
    $message = (new PaymentReminderNotification('Ada', '12.00', 'GBP'))
        ->toMail(User::factory()->make());

    expect((string) $message->render())
        ->toContain('Living Stones Ministry')
        ->toContain('Hello,')
        ->toContain('A payment of GBP 12.00 for Ada could not be completed.')
        ->not->toContain('Laravel');
});
