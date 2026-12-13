<?php
declare(strict_types=1);
class AssistantHistoryConflict extends RuntimeException
{
}
final class AssistantHistoryStore
{
    public function __construct(private PDO $pdo)
    {
    }
    private function run(string $sql, array $params = []): PDOStatement
    {
        if ($this->pdo instanceof EntityStore)
            return $this->pdo->run($sql, $params);
        $s = $this->pdo->prepare($sql);
        $s->execute($params);
        return $s;
    }
    public function available(): bool
    {
        try {
            $this->run('SELECT id,user_id,state_json,is_archived,revision FROM assistant_conversations LIMIT 0');
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
    private function decode(array $row): array
    {
        $state = json_decode($row['state_json'], true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($state) || !is_array($state['messages'] ?? null) || !is_array($state['preferences'] ?? null))
            throw new RuntimeException('Invalid saved conversation.');
        return ['id' => (string) $row['id'], 'revision' => (int) $row['revision'], 'is_archived' => (bool) $row['is_archived'], 'state' => $state];
    }
    public function current(int $uid): ?array
    {
        $r = $this->run('SELECT * FROM assistant_conversations WHERE user_id=? AND is_archived=0 ORDER BY updated_at DESC,id DESC LIMIT 1', [$uid])->fetch(PDO::FETCH_ASSOC);
        return $r ? $this->decode($r) : null;
    }
    public function find(int $uid, string $id): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $id))
            throw new OutOfBoundsException('Conversation not found.');
        $r = $this->run('SELECT * FROM assistant_conversations WHERE id=? AND user_id=?', [$id, $uid])->fetch(PDO::FETCH_ASSOC);
        if (!$r)
            throw new OutOfBoundsException('Conversation not found.');
        return $this->decode($r);
    }
    public function recent(int $uid, int $page = 0): array
    {
        if ($page < 0 || $page > 10000)
            throw new InvalidArgumentException('Invalid history page.');
        return $this->run('SELECT id,title,is_archived,created_at,updated_at FROM assistant_conversations WHERE user_id=? ORDER BY updated_at DESC,id DESC LIMIT 50 OFFSET ' . ($page * 50), [$uid])->fetchAll(PDO::FETCH_ASSOC);
    }
    private function lockOwner(int $uid): void
    {
        $lock = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' ? '' : ' FOR UPDATE';
        if (!$this->run('SELECT id FROM users WHERE id=? AND active=1' . $lock, [$uid])->fetchColumn())
            throw new OutOfBoundsException('Account unavailable.');
    }
    public function save(int $uid, ?string $id, int $revision, array $state): array
    {
        $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (strlen($json) > 524288)
            throw new RuntimeException('Conversation is too large. Start a new chat.');
        $title = 'Style conversation';
        foreach ($state['messages'] as $message)
            if (($message['role'] ?? '') === 'user') {
                $title = mb_substr(preg_replace('/\s+/u', ' ', (string) $message['text']), 0, 100);
                break;
            }
        $this->pdo->beginTransaction();
        try {
            $this->lockOwner($uid);
            if ($id === null) {
                if ($this->current($uid))
                    throw new AssistantHistoryConflict('Your conversation changed on another device. Refresh chat before retrying.');
                $id = bin2hex(random_bytes(16));
                $this->run('INSERT INTO assistant_conversations(id,user_id,title,state_json,is_archived,revision) VALUES(?,?,?,?,0,1)', [$id, $uid, $title, $json]);
                $revision = 1;
            } else {
                $s = $this->run('UPDATE assistant_conversations SET state_json=?,revision=revision+1,updated_at=CURRENT_TIMESTAMP WHERE id=? AND user_id=? AND revision=? AND is_archived=0', [$json, $id, $uid, $revision]);
                if ($s->rowCount() !== 1)
                    throw new AssistantHistoryConflict('Your conversation changed on another device. Refresh chat before retrying.');
                $revision++;
            }
            $this->pdo->commit();
            return ['id' => $id, 'revision' => $revision];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction())
                $this->pdo->rollBack();
            throw $e;
        }
    }
    public function resume(int $uid, string $id): array
    {
        $this->pdo->beginTransaction();
        try {
            $this->lockOwner($uid);
            $target = $this->find($uid, $id);
            if ($target['is_archived']) {
                $this->run('UPDATE assistant_conversations SET is_archived=1,revision=revision+1 WHERE user_id=? AND is_archived=0', [$uid]);
                $this->run('UPDATE assistant_conversations SET is_archived=0,revision=revision+1,updated_at=CURRENT_TIMESTAMP WHERE id=? AND user_id=?', [$id, $uid]);
                $target = $this->find($uid, $id);
            }
            $this->pdo->commit();
            return $target;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction())
                $this->pdo->rollBack();
            throw $error;
        }
    }
    public function archive(int $uid, string $id, int $revision): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->lockOwner($uid);
            $s = $this->run('UPDATE assistant_conversations SET is_archived=1,revision=revision+1,updated_at=CURRENT_TIMESTAMP WHERE id=? AND user_id=? AND revision=? AND is_archived=0', [$id, $uid, $revision]);
            if ($s->rowCount() !== 1)
                throw new AssistantHistoryConflict('Your conversation changed on another device. Refresh chat before restarting.');
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction())
                $this->pdo->rollBack();
            throw $e;
        }
    }
}
