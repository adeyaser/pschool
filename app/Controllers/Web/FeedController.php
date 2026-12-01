<?php

namespace App\Controllers\Web;

use App\Controllers\BaseController;
use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Auth;
use App\Services\FeedService;
use App\Services\SchoolService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class FeedController extends BaseController
{
    public function index(): ResponseInterface|string
    {
        $user      = Auth::require();
        $schoolSvc = new SchoolService();
        $feedSvc   = new FeedService();
        $filter    = [
            'cursor'     => $this->request->getGet('cursor') ?: null,
            'class_id'   => $this->request->getGet('class_id') ?: null,
            'student_id' => $this->request->getGet('student_id') ?: null,
            'school_id'  => $user['role'] === 'owner' ? ($this->request->getGet('school_id') ?: session('owner_branch')) : null,
        ];

        $feed = $feedSvc->list($user, $filter, 3);

        if ($this->request->getGet('partial') === '1') {
            $html = '';
            foreach ($feed['items'] as $post) {
                $html .= view('partials/feed_card', ['post' => $post]);
            }

            return $this->response->setJSON([
                'ok'          => true,
                'html'        => $html,
                'count'       => count($feed['items']),
                'next_cursor' => $feed['next_cursor'],
            ]);
        }

        if ($this->request->isAJAX() || $this->request->getGet('format') === 'json') {
            return $this->response->setJSON($feed);
        }

        $editPost = null;
        $editId   = $this->request->getGet('edit');
        if (is_string($editId) && $editId !== '') {
            try {
                $editPost = $feedSvc->getForEdit($user, $editId);
            } catch (DomainError|AccessDenied $e) {
                session()->setFlashdata('error', $e->getMessage());
            }
        }

        $scopeSchool = $editPost['school_id'] ?? $filter['school_id'];
        $classes     = in_array($user['role'], ['teacher', 'admin', 'owner'], true)
            ? $schoolSvc->listClasses($user, is_string($scopeSchool) ? $scopeSchool : null)
            : [];
        $students    = $schoolSvc->listStudents($user, [
            'school_id' => is_string($scopeSchool) ? $scopeSchool : null,
        ]);

        return $this->page('feed/index', [
            'pageTitle' => $editPost !== null ? 'Edit Aktivitas Anak' : 'Aktivitas Anak',
            'activeNav' => 'feed',
            'feed'      => $feed,
            'editPost'  => $editPost,
            'classes'   => $classes,
            'students'  => $students,
            'branches'  => $user['role'] === 'owner' ? $schoolSvc->listBranches($user) : [],
            'filter'    => $filter,
        ]);
    }

    public function store(): ResponseInterface|RedirectResponse
    {
        $user    = Auth::require();
        $all     = $this->request->getFiles();
        $files   = array_values((array) ($all['media'] ?? []));
        $posters = (array) ($all['posters'] ?? []);

        try {
            $postId = (new FeedService())->create($user, $this->request->getPost(), $files, $posters);
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(201)->setJSON([
                    'ok'       => true,
                    'post_id'  => $postId,
                    'redirect' => site_url('feed'),
                    'message'  => 'Aktivitas berhasil dibagikan.',
                ]);
            }

            return redirect()->to(site_url('feed'))->with('success', 'Aktivitas berhasil dibagikan.');
        } catch (DomainError|AccessDenied $e) {
            if ($this->request->isAJAX()) {
                $code = $e instanceof AccessDenied ? 403 : 422;

                return $this->response->setStatusCode($code)->setJSON(['ok' => false, 'message' => $e->getMessage()]);
            }

            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(string $postId): ResponseInterface|RedirectResponse
    {
        $user    = Auth::require();
        $all     = $this->request->getFiles();
        $files   = array_values((array) ($all['media'] ?? []));
        $posters = (array) ($all['posters'] ?? []);

        try {
            (new FeedService())->update($user, $postId, $this->request->getPost(), $files, $posters);
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'ok'       => true,
                    'post_id'  => $postId,
                    'redirect' => site_url('feed'),
                    'message'  => 'Posting aktivitas berhasil diperbarui.',
                ]);
            }

            return redirect()->to(site_url('feed'))->with('success', 'Posting aktivitas berhasil diperbarui.');
        } catch (DomainError|AccessDenied $e) {
            if ($this->request->isAJAX()) {
                $code = $e instanceof AccessDenied ? 403 : 422;

                return $this->response->setStatusCode($code)->setJSON(['ok' => false, 'message' => $e->getMessage()]);
            }

            return redirect()->to(site_url('feed?edit=' . urlencode($postId)))->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(string $postId): RedirectResponse|string
    {
        try {
            $post = (new FeedService())->getDetail(Auth::require(), $postId, true);
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('feed'))->with('error', $e->getMessage());
        }

        return $this->page('feed/show', [
            'pageTitle' => 'Detail Aktivitas Anak',
            'activeNav' => 'feed',
            'post'      => $post,
        ]);
    }

    public function storeComment(string $postId): RedirectResponse
    {
        try {
            (new FeedService())->addComment(Auth::require(), $postId, (string) $this->request->getPost('body'));

            return redirect()->to(site_url('feed/' . $postId . '#comments'))->with('success', 'Komentar berhasil dikirim.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function deleteComment(string $postId, string $commentId): RedirectResponse
    {
        try {
            (new FeedService())->deleteComment(Auth::require(), $postId, $commentId);

            return redirect()->to(site_url('feed/' . $postId . '#comments'))->with('success', 'Komentar telah dihapus.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function toggleLike(string $postId): ResponseInterface|RedirectResponse
    {
        try {
            $res = (new FeedService())->toggleLike(Auth::require(), $postId);
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'ok'         => true,
                    'liked'      => $res['liked'],
                    'like_count' => $res['like_count'],
                    'csrf'       => csrf_hash(),
                ]);
            }

            return redirect()->back();
        } catch (DomainError|AccessDenied $e) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON([
                    'ok'      => false,
                    'message' => $e->getMessage(),
                    'csrf'    => csrf_hash(),
                ]);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function likes(string $postId): ResponseInterface
    {
        try {
            $likers = (new FeedService())->listLikes(Auth::require(), $postId);

            return $this->response->setJSON([
                'ok'     => true,
                'count'  => count($likers),
                'likers' => $likers,
            ]);
        } catch (DomainError|AccessDenied $e) {
            return $this->response->setStatusCode(403)->setJSON([
                'ok'      => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function toggleCommentLike(string $postId, string $commentId): ResponseInterface|RedirectResponse
    {
        try {
            $res = (new FeedService())->toggleCommentLike(Auth::require(), $postId, $commentId);
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'ok'         => true,
                    'liked'      => $res['liked'],
                    'like_count' => $res['like_count'],
                    'csrf'       => csrf_hash(),
                ]);
            }

            return redirect()->to(site_url('feed/' . $postId . '#comments'));
        } catch (DomainError|AccessDenied $e) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON([
                    'ok'      => false,
                    'message' => $e->getMessage(),
                    'csrf'    => csrf_hash(),
                ]);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function commentLikes(string $postId, string $commentId): ResponseInterface
    {
        try {
            $likers = (new FeedService())->listCommentLikes(Auth::require(), $postId, $commentId);

            return $this->response->setJSON([
                'ok'     => true,
                'count'  => count($likers),
                'likers' => $likers,
            ]);
        } catch (DomainError|AccessDenied $e) {
            return $this->response->setStatusCode(403)->setJSON([
                'ok'      => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function delete(string $postId): RedirectResponse
    {
        try {
            (new FeedService())->delete(Auth::require(), $postId);

            return redirect()->to(site_url('feed'))->with('success', 'Posting telah dihapus.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
