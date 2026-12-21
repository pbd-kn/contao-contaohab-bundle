<?php

declare(strict_types=1);

namespace PbdKn\ContaoContaohabBundle\Service;

use Symfony\Component\HttpFoundation\Session\SessionInterface;

/** A single element's transcript. Only the newest turn can carry a live approval. */
final class SensorConversation
{
    private array $turns = [];
    private readonly array $settings;

    public function __construct(
        private readonly SessionInterface $session,
        private readonly string $key,
        private readonly string $owner,
        ?array $settings = null,
    ) {
        $this->settings = $settings ?? SensorChatSettings::read(null, null);
        $saved = $session->get($key);
        if ($saved === null) return;

        if (($saved['owner'] ?? null) !== $owner || ($saved['until'] ?? 0) <= time()
            || ($saved['activity'] ?? $saved['until'] - 1800) + 60 * $this->settings['coh_ki_idle_minutes'] <= time()) {
            $this->reset();
            return;
        }
        $this->turns = array_slice($saved['turns'], -$this->settings['coh_ki_turns']);
        $last = array_key_last($this->turns);
        if ($last !== null && isset($this->turns[$last]['created'])) {
            $this->turns[$last]['expires'] = min($this->turns[$last]['expires'],
                $this->turns[$last]['created'] + 60 * $this->settings['coh_ki_approval_minutes']);
        }
    }

    public function reset(): void
    {
        $this->session->remove($this->key);
        $this->turns = [];
    }

    public function current(): ?array
    {
        return $this->turns[array_key_last($this->turns)] ?? null;
    }

    public function history(): array
    {
        return array_slice($this->turns, 0, -1);
    }

    public function append(array $turn): void
    {
        if ($this->turns) {
            $index = array_key_last($this->turns);
            unset($this->turns[$index]['ticket'], $this->turns[$index]['expires'], $this->turns[$index]['proposal']['plan']);
        }
        $this->turns[] = $turn;
        $this->turns = array_slice($this->turns, -$this->settings['coh_ki_turns']);
        $this->save();
    }

    public function update(array $turn): void
    {
        $this->turns[array_key_last($this->turns)] = $turn;
        $this->save();
    }

    private function save(): void
    {
        $this->session->set($this->key, [
            'owner' => $this->owner,
            'activity' => time(),
            'until' => time() + 60 * $this->settings['coh_ki_idle_minutes'],
            'turns' => $this->turns,
        ]);
    }

    /** Do not send unapproved measurement tables, session keys or tickets to the model. */
    public function context(): array
    {
        $context = [];
        foreach ($this->turns as $turn) {
            $context[] = [
                'frage' => $turn['question'],
                'bezugszeit' => $turn['reference'],
                'messplan' => $turn['proposal']['series'],
                'auswahl' => $turn['proposal']['choices'] ?? [],
                'status' => !$turn['proposal']['series'] ? 'Rückfrage' : ($turn['results'] === null ? 'Vorschau' : 'abgerufen'),
                'antwort' => mb_substr($turn['summary'] ?? $turn['proposal']['antwort'], 0, $this->settings['coh_ki_context_length']),
            ];
        }

        return $context;
    }
}
