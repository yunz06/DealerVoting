<?php

declare(strict_types=1);

namespace DealerVoting\App\Controllers;

use DealerVoting\App\Core\Auth;
use DealerVoting\App\Core\Controller;
use DealerVoting\App\Core\Database;
use DealerVoting\App\Core\Page;
use DealerVoting\App\Core\Request;
use DealerVoting\App\Core\Response;
use DealerVoting\App\Core\Session;
use DealerVoting\App\Repositories\PollRepository;
use DealerVoting\App\Services\PollService;
use DealerVoting\Config\Config;
use RuntimeException;
use Throwable;

final class PollController extends Controller
{
    public function index(Request $request): Response
    {
        if ($response = $this->requireLogin()) return $response;
        $user = Auth::user();
        $db = Database::connection();
        (new PollService($db))->closeExpired();
        $statusInput = $request->input('status', '');
        $status = is_string($statusInput) ? $statusInput : '';
        $polls = (new PollRepository($db))->listForUser((int)$user['id'], (string)$user['role_code'], $status);
        return new Response(Page::render('polls/index', ['polls' => $polls, 'status' => $status], 'Cuộc biểu quyết · Dealer Voting'));
    }

    public function create(Request $request): Response
    {
        if ($response = $this->requireRole('OWNER', 'MANAGER')) return $response;
        $csrf = $this->csrfToken();
        $errors = [];
        $old = ['title' => '', 'description' => '', 'ends_at' => '', 'options' => ['', '']];
        if ($request->method() === 'POST') {
            if (!$this->verifyCsrfToken($request->input('_csrf_token'))) {
                $errors['_form'] = 'Phiên biểu mẫu hết hạn. Vui lòng thử lại.';
            } else {
                $old = $this->pollInput($request);
                try {
                    $options = $this->optionsFromInput($request->input('options', []));
                    $id = (new PollService(Database::connection()))->create(
                        (int)Auth::user()['id'], $old['title'], $old['description'], $options,
                        $old['ends_at'], (string)Config::get('APP_TIMEZONE', 'Asia/Ho_Chi_Minh')
                    );
                    Session::flash('success', 'Đã tạo bản nháp cuộc biểu quyết. Hãy kiểm tra nội dung trước khi mở.');
                    return $this->redirect('/polls/' . $id);
                } catch (Throwable $error) {
                    $errors['_form'] = $this->safeMessage($error, 'Không thể tạo cuộc biểu quyết.');
                }
            }
        }
        return new Response(Page::render('polls/form', ['csrf' => $csrf, 'errors' => $errors, 'old' => $old, 'mode' => 'create', 'poll' => null], 'Tạo cuộc biểu quyết'));
    }

    public function show(Request $request, array $params): Response
    {
        if ($response = $this->requireLogin()) return $response;
        $pollId = $this->id($params);
        $user = Auth::user();
        $db = Database::connection();
        (new PollService($db))->closeExpired();
        $repository = new PollRepository($db);
        $poll = $repository->find($pollId);
        if ($poll === null) return Response::text('Not Found', 404);
        $vote = $repository->currentVote($pollId, (int)$user['id']);
        $isAdmin = in_array($user['role_code'], ['OWNER', 'MANAGER'], true);
        if (!$isAdmin && $poll['status'] !== 'OPEN' && $vote === null) return Response::text('Not Found', 404);
        return new Response(Page::render('polls/show', [
            'poll' => $poll,
            'options' => $repository->options($pollId),
            'vote' => $vote,
            'csrf' => $this->csrfToken(),
            'canManage' => $isAdmin,
            'canVote' => $user['role_code'] === 'MEMBER' && $poll['status'] === 'OPEN' && strtotime((string)$poll['ends_at'] . ' UTC') > time(),
            'results' => $repository->results($pollId),
        ], $poll['title'] . ' · Dealer Voting'));
    }

    public function edit(Request $request, array $params): Response
    {
        if ($response = $this->requireRole('OWNER', 'MANAGER')) return $response;
        $pollId = $this->id($params);
        $repository = new PollRepository(Database::connection());
        $poll = $repository->find($pollId);
        if ($poll === null) return Response::text('Not Found', 404);
        if (!in_array($poll['status'], ['DRAFT', 'OPEN'], true)) return Response::text('Poll is locked', 409);
        $options = $repository->options($pollId);
        $csrf = $this->csrfToken();
        $errors = [];
        $old = $this->oldFromPoll($poll, $options);
        if ($request->method() === 'POST') {
            if (!$this->verifyCsrfToken($request->input('_csrf_token'))) {
                $errors['_form'] = 'Phiên biểu mẫu hết hạn. Vui lòng thử lại.';
            } else {
                $old = $this->pollInput($request);
                try {
                    $optionInput = $poll['status'] === 'DRAFT' ? $this->optionsFromInput($request->input('options', [])) : [];
                    (new PollService(Database::connection()))->update(
                        (int)Auth::user()['id'], $pollId, $old['title'], $old['description'], $optionInput,
                        $old['ends_at'], (string)Config::get('APP_TIMEZONE', 'Asia/Ho_Chi_Minh')
                    );
                    Session::flash('success', 'Đã lưu thay đổi cuộc biểu quyết.');
                    return $this->redirect('/polls/' . $pollId);
                } catch (Throwable $error) {
                    $errors['_form'] = $this->safeMessage($error, 'Không thể lưu thay đổi.');
                }
            }
        }
        return new Response(Page::render('polls/form', ['csrf' => $csrf, 'errors' => $errors, 'old' => $old, 'mode' => 'edit', 'poll' => $poll], 'Chỉnh sửa cuộc biểu quyết'));
    }

    public function action(Request $request, array $params, string $action): Response
    {
        if ($response = $this->requireRole('OWNER', 'MANAGER')) return $response;
        if (!$this->verifyCsrfToken($request->input('_csrf_token'))) return Response::text('Forbidden', 403);
        $pollId = $this->id($params);
        try {
            $service = new PollService(Database::connection());
            $actorId = (int)Auth::user()['id'];
            if ($action === 'open') {
                $service->open($actorId, $pollId);
            } elseif ($action === 'close') {
                $service->close($actorId, $pollId);
            } elseif ($action === 'cancel') {
                $reason = $request->input('reason', '');
                $service->cancel($actorId, $pollId, is_string($reason) ? $reason : '');
            } else {
                return Response::text('Not Found', 404);
            }
            Session::flash('success', 'Đã cập nhật trạng thái cuộc biểu quyết.');
        } catch (Throwable $error) {
            Session::flash('error', $this->safeMessage($error, 'Không thể thực hiện thao tác.'));
        }
        return $this->redirect('/polls/' . $pollId);
    }

    public function vote(Request $request, array $params): Response
    {
        if ($response = $this->requireRole('MEMBER')) return $response;
        if (!$this->verifyCsrfToken($request->input('_csrf_token'))) return Response::text('Forbidden', 403);
        $pollId = $this->id($params);
        $optionId = filter_var($request->input('option_id'), FILTER_VALIDATE_INT);
        if ($optionId === false || $optionId < 1) {
            Session::flash('error', 'Vui lòng chọn một phương án hợp lệ.');
            return $this->redirect('/polls/' . $pollId);
        }
        try {
            $changed = (new PollService(Database::connection()))->vote((int)Auth::user()['id'], $pollId, (int)$optionId);
            Session::flash('success', $changed ? 'Lựa chọn của bạn đã được ghi nhận.' : 'Bạn đã chọn phương án này trước đó.');
        } catch (Throwable $error) {
            Session::flash('error', $this->safeMessage($error, 'Không thể ghi nhận lựa chọn.'));
        }
        return $this->redirect('/polls/' . $pollId);
    }

    public function results(Request $request, array $params): Response
    {
        if ($response = $this->requireRole('OWNER', 'MANAGER')) return $response;
        $pollId = $this->id($params);
        $repository = new PollRepository(Database::connection());
        $poll = $repository->find($pollId);
        if ($poll === null) return Response::text('Not Found', 404);
        (new PollService(Database::connection()))->closeExpired();
        $poll = $repository->find($pollId) ?? $poll;
        $results = $repository->results($pollId);
        $participants = $repository->participants($pollId);
        return new Response(Page::render('polls/results', ['poll' => $poll, 'results' => $results, 'participants' => $participants], 'Kết quả · ' . $poll['title']));
    }

    public function history(Request $request): Response
    {
        if ($response = $this->requireLogin()) return $response;
        $search = $request->input('q', ''); $status = $request->input('status', '');
        $search = is_string($search) ? trim($search) : ''; $status = is_string($status) ? $status : '';
        return new Response(Page::render('history/index', ['history' => (new PollRepository(Database::connection()))->archivedHistory($search, $status), 'search' => $search, 'status' => $status], 'Lịch sử biểu quyết · Dealer Voting'));
        $user = Auth::user();
        $repository = new PollRepository(Database::connection());
        if (in_array($user['role_code'], ['OWNER', 'MANAGER'], true)) {
            $history = $repository->administrativeHistory();
            $admin = true;
        } else {
            $history = $repository->memberHistory((int)$user['id']);
            $admin = false;
        }
        return new Response(Page::render('history/index', ['history' => $history, 'admin' => $admin], 'Lịch sử · Dealer Voting'));
    }

    public function pollHistory(Request $request, array $params): Response
    {
        if ($response = $this->requireRole('OWNER', 'MANAGER')) return $response;
        $pollId = $this->id($params);
        $repository = new PollRepository(Database::connection());
        $poll = $repository->find($pollId);
        if ($poll === null) return Response::text('Not Found', 404);
        return new Response(Page::render('history/poll', ['poll' => $poll, 'history' => $repository->adminHistory($pollId)], 'Lịch sử thay đổi · ' . $poll['title']));
    }

    private function id(array $params): int
    {
        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT);
        return $id !== false && $id !== null && $id > 0 ? $id : 0;
    }

    private function pollInput(Request $request): array
    {
        $options = $request->input('options', []);
        $clean = [];
        if (is_array($options)) {
            foreach ($options as $option) $clean[] = is_array($option) ? trim((string)($option['label'] ?? '')) : trim((string)$option);
        }
        return [
            'title' => is_string($request->input('title', '')) ? trim($request->input('title', '')) : '',
            'description' => is_string($request->input('description', '')) ? trim($request->input('description', '')) : '',
            'ends_at' => is_string($request->input('ends_at', '')) ? trim($request->input('ends_at', '')) : '',
            'options' => $clean,
        ];
    }

    private function optionsFromInput(mixed $input): array
    {
        $options = [];
        if (!is_array($input)) return $options;
        foreach ($input as $item) {
            if (is_array($item)) {
                $rawLabel = $item['label'] ?? '';
                $label = is_string($rawLabel) ? trim($rawLabel) : '';
            } elseif (is_string($item)) {
                $label = trim($item);
            } else {
                $label = '';
            }
            if ($label !== '') $options[] = ['label' => $label, 'description' => ''];
        }
        return $options;
    }

    private function oldFromPoll(array $poll, array $options): array
    {
        $local = '';
        if (!empty($poll['ends_at'])) {
            $utc = new \DateTimeImmutable((string)$poll['ends_at'], new \DateTimeZone('UTC'));
            $local = $utc->setTimezone(new \DateTimeZone((string)Config::get('APP_TIMEZONE', 'Asia/Ho_Chi_Minh')))->format('Y-m-d\TH:i');
        }
        return ['title' => $poll['title'], 'description' => $poll['description'] ?? '', 'ends_at' => $local, 'options' => array_map(static fn (array $option): string => $option['label'], $options)];
    }

    private function safeMessage(Throwable $error, string $fallback): string
    {
        return $error instanceof RuntimeException ? $error->getMessage() : $fallback;
    }
}
