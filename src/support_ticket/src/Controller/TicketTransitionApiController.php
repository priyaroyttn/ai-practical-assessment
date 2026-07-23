<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\support_ticket\Entity\Ticket;
use Drupal\support_ticket\Entity\TicketInterface;
use Drupal\support_ticket\StateMachine\InvalidTicketTransitionException;
use Drupal\support_ticket\StateMachine\TicketStateMachine;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * REST-style endpoint for guarded ticket status transitions.
 *
 * Exposes POST /api/support-ticket/{ticket}/transition, accepting a JSON body
 * of {"to": "<status>"}. All transition rules are delegated to
 * TicketStateMachine so this is the single source of truth shared with the UI
 * form and the presave guard.
 */
final class TicketTransitionApiController extends ControllerBase {

  /**
   * Constructs the controller.
   *
   * @param \Drupal\support_ticket\StateMachine\TicketStateMachine $stateMachine
   *   The ticket status state machine.
   * @param \Drupal\Core\Logger\LoggerChannelInterface $logger
   *   The module logger channel.
   */
  public function __construct(
    private readonly TicketStateMachine $stateMachine,
    private readonly LoggerChannelInterface $logger,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('support_ticket.state_machine'),
      $container->get('logger.channel.support_ticket'),
    );
  }

  /**
   * Transitions a ticket to a new status.
   *
   * @param \Drupal\support_ticket\Entity\TicketInterface $ticket
   *   The ticket, upcast from the route {ticket} parameter.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request carrying the JSON body.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   200 with the updated ticket, or an error envelope (400/422/500).
   */
  public function transition(TicketInterface $ticket, Request $request): JsonResponse {
    if (!$ticket->access('view', $this->currentUser())) {
      return $this->error('Access denied.', 403);
    }

    // 1. Parse the request body defensively.
    $payload = json_decode($request->getContent(), TRUE);
    if (!is_array($payload)) {
      return $this->error('Request body must be a JSON object.', 400);
    }

    // 2. Validate the "to" field is a present, non-empty, known status.
    $to = $payload['to'] ?? NULL;
    if (!is_string($to) || $to === '') {
      return $this->error('Missing or invalid "to" status.', 400);
    }
    if (!array_key_exists($to, Ticket::statusAllowedValues())) {
      return $this->error(sprintf('Unknown status "%s".', $to), 400);
    }

    $from = $ticket->getStatus();

    // 3. Enforce the workflow via the state machine (422 on invalid move).
    try {
      $this->stateMachine->assertTransition($from, $to);
    }
    catch (InvalidTicketTransitionException $e) {
      return $this->error($e->getMessage(), 422);
    }

    // 4. Persist only when the status actually changes.
    if ($from !== $to) {
      $ticket->setStatus($to);
      try {
        $ticket->save();
      }
      catch (\Exception $e) {
        $this->logger->error('API status transition failed for ticket @id (@from -> @to): @message', [
          '@id' => $ticket->id(),
          '@from' => $from,
          '@to' => $to,
          '@message' => $e->getMessage(),
        ]);
        return $this->error('Could not save the ticket.', 500);
      }
    }

    return new JsonResponse(['ticket' => $this->normalize($ticket)], 200);
  }

  /**
   * Builds the JSON representation of a ticket for API responses.
   *
   * @param \Drupal\support_ticket\Entity\TicketInterface $ticket
   *   The ticket to normalise.
   *
   * @return array<string, mixed>
   *   The serialisable ticket data.
   */
  private function normalize(TicketInterface $ticket): array {
    return [
      'id' => (int) $ticket->id(),
      'title' => $ticket->getTitle(),
      'description' => $ticket->getDescription(),
      'priority' => $ticket->getPriority(),
      'status' => $ticket->getStatus(),
      'assignedTo' => $ticket->getAssignedToId(),
      'createdBy' => $ticket->getCreatedById(),
      'createdAt' => gmdate('c', (int) $ticket->get('created')->value),
      'updatedAt' => gmdate('c', $ticket->getChangedTime()),
    ];
  }

  /**
   * Builds a consistent JSON error envelope.
   *
   * @param string $message
   *   The human-readable error message.
   * @param int $status
   *   The HTTP status code.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   The error response.
   */
  private function error(string $message, int $status): JsonResponse {
    return new JsonResponse(['error' => $message], $status);
  }

}
