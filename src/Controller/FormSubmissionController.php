<?php

namespace App\Controller;

use App\Entity\Form;
use App\Entity\FormSubmission;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;

class FormSubmissionController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private MailerInterface $mailer,
        private LoggerInterface $logger
    ) {}

    #[Route('/form/submit/{id}', name: 'form_submit', methods: ['POST'])]
    public function submit(Form $form, Request $request): Response
    {
        $input = $request->request->all();

        // Honeypot-Spam-Schutz: Einsendung stillschweigend verwerfen
        if (!empty($input['_hp'])) {
            return $this->redirectBack($request);
        }

        // Nur Felder übernehmen, die im Formular definiert sind
        $data = [];
        $errors = [];
        foreach ($form->getFields() as $field) {
            $value = $input[$field->getName()] ?? '';
            $value = \is_string($value) ? trim($value) : '';
            $data[$field->getName()] = $value;

            if ($value === '') {
                if ($field->isRequired()) {
                    $errors[] = $field->getLabel() . ' ist ein Pflichtfeld.';
                }
                continue;
            }

            if ($field->getType() === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[] = $field->getLabel() . ' muss eine gültige E-Mail-Adresse sein.';
            }

            if ($field->getType() === 'select' && !\in_array($value, $field->getOptions() ?? [], true)) {
                $errors[] = $field->getLabel() . ' enthält eine ungültige Auswahl.';
            }
        }

        if ($errors) {
            foreach ($errors as $error) {
                $this->addFlash('form_error', $error);
            }

            return $this->redirectBack($request);
        }

        // Einsendung speichern
        if ($form->isStoreSubmissions()) {
            $submission = new FormSubmission();
            $submission->setForm($form);
            $submission->setData($data);
            $submission->setIpAddress($request->getClientIp());
            $submission->setUserAgent(mb_substr($request->headers->get('User-Agent', ''), 0, 255));

            $this->em->persist($submission);
            $this->em->flush();
        }

        $this->sendNotificationEmail($form, $data, $request->getHost());

        $this->addFlash('form_success', $form->getSuccessMessage() ?: 'Vielen Dank! Ihre Nachricht wurde erfolgreich gesendet.');

        return $this->redirectBack($request);
    }

    /**
     * Zurück zur Seite mit dem Formular. Der Referer kann fehlen oder auf eine fremde Seite zeigen.
     */
    private function redirectBack(Request $request): Response
    {
        $referer = $request->headers->get('referer', '');

        if (str_starts_with($referer, $request->getSchemeAndHttpHost() . '/')) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute('homepage');
    }

    private function sendNotificationEmail(Form $form, array $data, string $host): void
    {
        $body = "Neue Formular-Einsendung: " . $form->getName() . "\n\n";

        foreach ($form->getFields() as $field) {
            $value = $data[$field->getName()];
            if ($field->getType() === 'checkbox') {
                $value = $value !== '' ? 'Ja' : 'Nein';
            }
            $body .= $field->getLabel() . ': ' . ($value !== '' ? $value : '-') . "\n";
        }

        try {
            $this->mailer->send((new Email())
                ->from('noreply@' . $host)
                ->to($form->getRecipient())
                ->subject($form->getSubject())
                ->text($body));
        } catch (\Throwable $e) {
            // Die Einsendung soll auch ohne E-Mail durchgehen
            $this->logger->error('Formular-E-Mail konnte nicht gesendet werden: ' . $e->getMessage(), ['exception' => $e]);
        }
    }
}
