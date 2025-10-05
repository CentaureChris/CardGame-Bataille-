<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class DeckOfCardsClient
{
    private const SESSION_KEY = 'deck_of_cards.deck_id';

    private readonly string $apiUrl;
    private readonly HttpClientInterface $client;

    private ?string $deckId = null;
    public ?int $remaining = null;

    public function __construct(
        HttpClientInterface $client,
        string $apiUrl,
        private readonly RequestStack $requestStack,
    ) {
        $this->client = $client;
        $this->apiUrl = rtrim($apiUrl, '/');
    }

    public function getNewDeck(): ?string
    {
         try {
            $response = $this->client->request('GET', sprintf('%s/new/shuffle/?deck_count=1', $this->apiUrl));
            $data = $response->toArray(false);
            $this->remaining = $data["remaining"];
        } catch (
            ClientExceptionInterface|
            RedirectionExceptionInterface|
            ServerExceptionInterface|
            TransportExceptionInterface|
            DecodingExceptionInterface $exception
        ) {
            return null;
        }

        $this->remaining = (int) ($data['remaining'] ?? 0);

        return $data['deck_id'] ?? null;
    }

    public function drawCards(int $count = 1): array
    {
        $deckId = $this->ensureDeckId();
        if ($deckId === null) {
            return [];
        }

        try {
            $response = $this->client->request(
                'GET',
                sprintf('%s/%s/draw/?count=%d', $this->apiUrl, $deckId, $count),
            );
            $data = $response->toArray(false);
        } catch (
            ClientExceptionInterface|
            RedirectionExceptionInterface|
            ServerExceptionInterface|
            TransportExceptionInterface|
            DecodingExceptionInterface $exception
        ) {
            return [];
        }

        $this->deckId = $data['deck_id'] ?? $deckId;
        $this->remaining = (int) ($data['remaining'] ?? 0);
        $this->persistDeckId();

        return $data['cards'] ?? [];
    }

    public function getInfo(): ?array
    {
        $deckId = $this->ensureDeckId();
        if ($deckId === null) {
            return null;
        }

        try {
            $response = $this->client->request('GET', sprintf('%s/%s', $this->apiUrl, $deckId));
            $data = $response->toArray(false);
        } catch (
            ClientExceptionInterface|
            RedirectionExceptionInterface|
            ServerExceptionInterface|
            TransportExceptionInterface|
            DecodingExceptionInterface $exception
        ) {
            return null;
        }

        $this->remaining = (int) ($data['remaining'] ?? 0);
        $this->persistDeckId();

        return $data;
    }

    private function ensureDeckId(): ?string
    {
        if ($this->deckId !== null) {
            return $this->deckId;
        }
        
        $sessionDeckId = $this->getSession()?->get(self::SESSION_KEY);
        if (is_string($sessionDeckId) && $sessionDeckId !== '') {
            $this->deckId = $sessionDeckId;

            return $this->deckId;
        }

        $deckId = $this->getNewDeck();
        if ($deckId !== null) {
            $this->deckId = $deckId;
            $this->persistDeckId();
        }

        return $this->deckId;
    }

    private function persistDeckId(): void
    {
        $deckId = $this->deckId;
        if ($deckId === null) {
            return;
        }

        $session = $this->getSession();
        if ($session === null) {
            return;
        }

        $session->set(self::SESSION_KEY, $deckId);
    }

    public function resetDeck(): void
    {
        $this->deckId = null;
        $this->remaining = 0;
        $this->getSession()?->remove(self::SESSION_KEY);
    }

    public function setDeckId(?string $deckId): void
    {
        $this->deckId = $deckId;

        if ($deckId === null) {
            $this->getSession()?->remove(self::SESSION_KEY);

            return;
        }

        $this->persistDeckId();
    }

    public function getCurrentDeckId(): ?string
    {
        if ($this->deckId !== null) {
            return $this->deckId;
        }

        return $this->getSession()?->get(self::SESSION_KEY);
    }

    private function getSession(): ?SessionInterface
    {
        return $this->requestStack->getSession();
    }
}
