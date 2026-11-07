<?php

namespace App\Services\Communications;

use App\Mail\CommunicationMessage;
use Illuminate\Support\Facades\Mail;

class DeliveryTransport
{
    public function readiness(): ?string
    {
        if (! config('communications.live_delivery')) {
            return 'live_delivery_disabled';
        }$connection = config('communications.queue_connection');
        if (! in_array(config('queue.connections.'.$connection.'.driver'), ['database', 'redis', 'sqs', 'beanstalkd'], true)) {
            return 'asynchronous_queue_required';
        }$name = config('communications.mailer');
        if (! is_string($name) || ! preg_match('/^[a-z0-9_-]{1,50}$/', $name)) {
            return 'mailer_not_configured';
        }
        $isTest = app()->environment('testing', 'local') && config('communications.allow_test_transport');
        if ((app()->environment('testing') || $isTest) && config('mail.mailers.'.$name.'.transport') !== 'array') {
            return 'test_transport_required';
        }if (! $this->safeMailer($name, $isTest)) {
            return 'transport_not_approved';
        }if (app()->isProduction() && ! str_starts_with(config('app.url'), 'https://')) {
            return 'https_required';
        }

return null;
    }

    private function safeMailer(string $name, bool $testing, array $seen = []): bool
    {
        if (in_array($name, $seen, true)) {
            return false;
        }$driver = config('mail.mailers.'.$name.'.transport');
        if ($driver === 'array') {
            return $testing;
        }if (in_array($driver, ['smtp', 'sendmail', 'ses', 'ses-v2', 'postmark', 'resend', 'mailgun'], true)) {
            return true;
        }if (in_array($driver, ['failover', 'roundrobin'], true)) {
            foreach (config('mail.mailers.'.$name.'.mailers', []) as $child) {
                if (! $this->safeMailer($child, $testing, [...$seen, $name])) {
                    return false;
                }
            }

return (bool) config('mail.mailers.'.$name.'.mailers');
        }

return false;
    }

    public function send(array $snapshot): array
    {
        $result = Mail::mailer(config('communications.mailer'))->send(new CommunicationMessage($snapshot));
        $simulation = app()->environment('testing', 'local') && config('communications.allow_test_transport');
        if (! $result && ! $simulation) {
            throw new SafeDeliveryFailure('configuration');
        }$id = $result?->getMessageId();

        return ['provider_id' => is_string($id) ? mb_substr(preg_replace('/[\x00-\x1F]/', '', $id), 0, 255) : null, 'transport' => config('communications.mailer'), 'simulation' => $simulation];
    }
}
