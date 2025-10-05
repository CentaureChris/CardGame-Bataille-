<?php

namespace App\Service;

class Deck
{
    public function __construct(private readonly DeckOfCardsClient $deckClient)
    {
    }

    public function getId(): ?string
    {
        return $this->deckClient->getNewDeck();
    }

    public function draw(int $numberOfCards): array
    {
        return $this->deckClient->drawCards($numberOfCards);
    }

    public function getInfo(): ?array
    {
        return $this->deckClient->getInfo();
    }

    public function getRemaining(): int | null
    {
        return $this->deckClient->remaining;
    }

    public function reset(): void
    {
        $this->deckClient->resetDeck();
    }

    public function setDeckId(?string $deckId): void
    {
        $this->deckClient->setDeckId($deckId);
    }

    public function getDeckId(): ?string
    {
        return $this->deckClient->getCurrentDeckId();
    }
}
