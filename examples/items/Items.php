<?php

declare(strict_types=1);

namespace App\Examples\Items;

use App\Http;
use HttpSoft\Message\Response;
use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class Items
{
    public function __construct(private PDO $pdo, private string $basePath)
    {
    }

    /** @param array<string, string> $arguments */
    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $arguments
    ): ResponseInterface {
        $principal = $this->authenticate($request);
        if ($principal === null) {
            return Http::problem(401, 'Authentication required')->withHeader('WWW-Authenticate', 'Bearer');
        }
        $owner = $principal['owner'];
        $method = $request->getMethod();
        $id = isset($arguments['id']) ? filter_var($arguments['id'], FILTER_VALIDATE_INT) : null;
        if ($id === false) {
            return Http::problem(404, 'Not Found');
        }
        if (in_array($method, ['GET', 'HEAD'], true)) {
            return $id === null ? $this->listing($request, $owner) : $this->show($owner, $id);
        }
        if ($principal['scope'] !== 'write') {
            return Http::problem(403, 'Insufficient scope');
        }
        if ($method === 'DELETE' && $id !== null) {
            $query = $this->pdo->prepare('DELETE FROM items WHERE owner = ? AND id = ?');
            $query->execute([$owner, $id]);
            return $query->rowCount() === 1 ? new Response(204) : Http::problem(404, 'Not Found');
        }
        return $this->save($request, $owner, $id);
    }

    /** @return array{owner:string,scope:string}|null */
    private function authenticate(ServerRequestInterface $request): ?array
    {
        if (!preg_match('/\ABearer ([a-f0-9]{64})\z/i', $request->getHeaderLine('Authorization'), $matches)) {
            return null;
        }
        $query = $this->pdo->prepare('SELECT owner, scope FROM api_tokens WHERE digest = ? AND expires > ?');
        $query->execute([hash('sha256', $matches[1]), time()]);
        return $query->fetch() ?: null;
    }

    private function show(string $owner, int $id): ResponseInterface
    {
        $query = $this->pdo->prepare('SELECT id, name FROM items WHERE owner = ? AND id = ?');
        $query->execute([$owner, $id]);
        $item = $query->fetch();
        return $item === false ? Http::problem(404, 'Not Found') : Http::json($item);
    }

    private function listing(ServerRequestInterface $request, string $owner): ResponseInterface
    {
        $params = $request->getQueryParams();
        $page = filter_var($params['page'] ?? 1, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 5000],
        ]);
        $filter = $params['q'] ?? '';
        $sort = $params['sort'] ?? 'asc';
        if ($page === false || !is_string($filter) || strlen($filter) > 120 || !in_array($sort, ['asc', 'desc'], true)) {
            return Http::problem(400, 'Invalid query parameters');
        }
        $direction = $sort === 'desc' ? 'DESC' : 'ASC';
        $query = $this->pdo->prepare(
            "SELECT id, name FROM items WHERE owner = ? AND instr(lower(name), lower(?)) > 0
            ORDER BY id $direction LIMIT 20 OFFSET ?"
        );
        $query->bindValue(1, $owner);
        $query->bindValue(2, $filter);
        $query->bindValue(3, ($page - 1) * 20, PDO::PARAM_INT);
        $query->execute();
        return Http::json(['items' => $query->fetchAll(), 'page' => $page]);
    }

    private function save(ServerRequestInterface $request, string $owner, ?int $id): ResponseInterface
    {
        $type = strtolower(trim(explode(';', $request->getHeaderLine('Content-Type'))[0]));
        if ($type !== 'application/json') {
            return Http::problem(415, 'Expected application/json');
        }
        $body = $request->getBody()->read(16385);
        if (strlen($body) > 16384) {
            return Http::problem(413, 'Request too large');
        }
        try {
            $data = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return Http::problem(400, 'Malformed JSON');
        }
        if (!is_array($data) || array_keys($data) !== ['name'] || !is_string($data['name'])) {
            return Http::problem(422, 'Expected a name field');
        }
        $name = trim($data['name']);
        if ($name === '' || mb_strlen($name) > 120 || str_contains($name, "\0")) {
            return Http::problem(422, 'Name must be 1 to 120 characters');
        }
        if ($id === null) {
            $this->pdo->prepare('INSERT INTO items (owner, name) VALUES (?, ?)')->execute([$owner, $name]);
            $id = (int) $this->pdo->lastInsertId();
            return Http::json(['id' => $id, 'name' => $name], 201)
                ->withHeader('Location', $this->basePath . '/api/v1/items/' . $id);
        }
        $query = $this->pdo->prepare('UPDATE items SET name = ? WHERE owner = ? AND id = ?');
        $query->execute([$name, $owner, $id]);
        return $query->rowCount() === 1 ? Http::json(['id' => $id, 'name' => $name]) : Http::problem(404, 'Not Found');
    }
}
