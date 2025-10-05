<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\Deck;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

final class HomeControler extends AbstractController
{

    const CARDSVALUE = ["ACE","KING","QUEEN","JACK","10","9","8","7","6","5","4","3","2"];
    private const SESSION_KEY_PILE_P1 = 'battle.pile_p1';
    private const SESSION_KEY_PILE_P2 = 'battle.pile_p2';
    private const SESSION_KEY_PILE_DRAW = 'battle.pile_draw';
    private const SESSION_KEY_CARD_P1 = 'battle.card_p1';
    private const SESSION_KEY_CARD_P2 = 'battle.card_p2';
    private const SESSION_KEY_DECK_ID = 'battle.deck_id';
    private const SESSION_KEY_DECK_REMAINING = 'battle.deck_remaining';
    private const SESSION_KEY_RESULT_RECORDED = 'battle.result_recorded';

    #[Route('/home', name: 'app_home')]
    public function index()
    {
        $user = $this->getUser();
        return $this->render('home/index.html.twig',["user" => $user]);
    }

    #[Route('/battle', name: 'app_battle', methods: ['GET', 'POST'])]
    function battle(Request $request, Deck $deck, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();

        $pileP1 = (int) $session->get(self::SESSION_KEY_PILE_P1, 0);
        $pileP2 = (int) $session->get(self::SESSION_KEY_PILE_P2, 0);
        $pileDraw = (int) $session->get(self::SESSION_KEY_PILE_DRAW, 0);
        $cardP1 = $session->get(self::SESSION_KEY_CARD_P1);
        $cardP2 = $session->get(self::SESSION_KEY_CARD_P2);
        $sessionDeckId = $session->get(self::SESSION_KEY_DECK_ID);
        if (is_string($sessionDeckId) && $sessionDeckId !== '') {
            $deck->setDeckId($sessionDeckId);
        }

        $resultRecorded = (bool) $session->get(self::SESSION_KEY_RESULT_RECORDED, false);

        $remaining = $deck->getRemaining();
        if ($remaining === null) {
            $remaining = (int) $session->get(self::SESSION_KEY_DECK_REMAINING, 0);
        }

        if ($request->isMethod('POST')) {
            $action = $request->request->get('action');

            if ($action === 'draw') {
                $drawnCards = $deck->draw(2);

                if (isset($drawnCards[0], $drawnCards[1])) {
                    $cardP1 = $drawnCards[0];
                    $cardP2 = $drawnCards[1];
                    $winner = $this->getRoundWinner($cardP1['value'], $cardP2['value']);

                    if ($winner === 'P1') {
                        $pileP1 += 2 + $pileDraw;
                        $pileDraw = 0;
                    } elseif ($winner === 'P2') {
                        $pileP2 += 2 + $pileDraw;
                        $pileDraw = 0;
                    } else {
                        $pileDraw += 2;
                    }

                    $sessionDeckId = $deck->getDeckId();
                    if ($sessionDeckId !== null) {
                        $session->set(self::SESSION_KEY_DECK_ID, $sessionDeckId);
                    }
                }
            } elseif ($action === 'restart') {
                $pileP1 = 0;
                $pileP2 = 0;
                $pileDraw = 0;
                $cardP1 = null;
                $cardP2 = null;
                $deck->reset();
                $session->remove(self::SESSION_KEY_DECK_ID);
                $session->remove(self::SESSION_KEY_RESULT_RECORDED);
                $sessionDeckId = null;
                $resultRecorded = false;
            }

            $remaining = $deck->getRemaining();
            if ($remaining === null) {
                $remaining = (int) $session->get(self::SESSION_KEY_DECK_REMAINING, 0);
            }

            if ($remaining > 0 && $resultRecorded) {
                $session->remove(self::SESSION_KEY_RESULT_RECORDED);
                $resultRecorded = false;
            }

            $session->set(self::SESSION_KEY_PILE_P1, $pileP1);
            $session->set(self::SESSION_KEY_PILE_P2, $pileP2);
            $session->set(self::SESSION_KEY_CARD_P1, $cardP1);
            $session->set(self::SESSION_KEY_CARD_P2, $cardP2);
            $session->set(self::SESSION_KEY_DECK_REMAINING, $remaining);
            $session->set(self::SESSION_KEY_PILE_DRAW, $pileDraw);
        }
        $result = "";
        if ($remaining === 0) {
            if ($pileP1 > $pileP2) {
                $result = "VICTOIRE";
            } elseif ($pileP1 < $pileP2) {
                $result = "DEFAITE";
            } else {
                $result = "DRAW";
            }

            if (!$resultRecorded && $user instanceof User) {
                $wins = ($user->getWin() ?? 0);
                $losses = ($user->getLoss() ?? 0);
                $draws = ($user->getDraw() ?? 0);

                switch ($result) {
                    case 'VICTOIRE':
                        $user->setWin($wins + 1);
                        break;
                    case 'DEFAITE':
                        $user->setLoss($losses + 1);
                        break;
                    case 'DRAW':
                        $user->setDraw($draws + 1);
                        break;
                }

                $em->flush();
                $session->set(self::SESSION_KEY_RESULT_RECORDED, true);
                $resultRecorded = true;
            }
        }
        
        return $this->render('battle/battle.html.twig', [
            'user' => $user,
            'Deck_ID' => $sessionDeckId,
            'Card_P1' => $cardP1['image'] ?? null,
            'Card_P2' => $cardP2['image'] ?? null,
            'Pile_P1' => $pileP1,
            'Pile_P2' => $pileP2,
            'Pile_Draw' => $pileDraw,
            'remaining' => $remaining,
            'result' => $result
        ]);
    }

    function getRoundWinner(string $card1, string $card2) : string {
        $c1_index = array_search($card1,self::CARDSVALUE);
        $c2_index = array_search($card2,self::CARDSVALUE);
        $winner = "";

        if($c1_index < $c2_index){
            $winner = "P1";
        }else if ( $c1_index > $c2_index ){
            $winner = "P2";
        }else{
            $winner= "draw";
        }

        return $winner;
    }
}
