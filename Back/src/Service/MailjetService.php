<?php

namespace App\Service;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Mailer\MailerInterface;

class MailjetService
{
    private MailerInterface $mailer;
    private ParameterBagInterface $parameters;

    public function __construct(MailerInterface $mailer, ParameterBagInterface $parameters)
    {
        $this->mailer = $mailer;
        $this->parameters = $parameters;
    }

    public function sendMail($mailData)
    {
        try {
            $email = (new TemplatedEmail())
                ->from($this->parameters->get('app.emailFrom'))
                ->to($mailData['to'])
                ->subject($mailData['subject'])
                ->context($mailData['context'])
                ->htmlTemplate('global/emails/' . $mailData["htmlTemplate"] . '.email.twig');

            // Attach files if provided
            if (
                isset($mailData['attachments']) &&
                $mailData['attachments'] &&
                is_array($mailData['attachments']) &&
                count($mailData['attachments']) > 0
            ) {
                foreach ($mailData['attachments'] as $attachment) {
                    if (isset($attachment['filePath']) && file_exists($attachment['filePath'])) {
                        $email->attachFromPath($attachment['filePath']);
                    } else {
                        continue; // Skip if file path is not set or file does not exist
                    }
                }
            }
            $this->mailer->send($email);
            return ['success' => true];
        } catch (\Exception $e) {
            // Return error message if sending email fails
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function sendMailWithTemplate($mailData)
    {
        try {
            $email = (new TemplatedEmail())
                ->from($this->parameters->get('app.emailFrom'))
                ->to($mailData['to'])
                ->subject($mailData['subject'])
                ->html($mailData['text']);
            if (
                isset($mailData['attachments']) &&
                $mailData['attachments'] &&
                is_array($mailData['attachments']) &&
                count($mailData['attachments']) > 0
            ) {
                foreach ($mailData['attachments'] as $attachment) {
                    if ($attachment && $attachment != null) {
                        $email->attachFromPath($attachment);
                    } else {
                        continue; // Skip if file path is not set or file does not exist
                    }
                }
            }
            $this->mailer->send($email);
            return ['success' => true];
        } catch (\Exception $e) {
            // Return error message if sending email fails
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    public function sendEmailNotification($mailData)
    {
        try {
            $email = (new TemplatedEmail())
                ->from($this->parameters->get('app.emailFrom'))
                ->to($mailData['to'])
                ->subject($mailData['subject'])
                ->html($mailData['text']);
            if (
                isset($mailData['attachments']) &&
                $mailData['attachments'] &&
                is_array($mailData['attachments']) &&
                count($mailData['attachments']) > 0
            ) {
                foreach ($mailData['attachments'] as $attachment) {
                    if ($attachment && $attachment != null) {
                        $email->attachFromPath($attachment);
                    } else {
                        continue; // Skip if file path is not set or file does not exist
                    }
                }
            }
            $this->mailer->send($email);
            return ['success' => true];
        } catch (\Exception $e) {
            // Return error message if sending email fails
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

}
