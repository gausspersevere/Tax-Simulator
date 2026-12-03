<?php

require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../models/NoticeModel.php';
require_once __DIR__ . '/../core/Validator.php';

// Shows notices owned by the logged-in student's profile.
class NoticeController extends BaseController
{
    private NoticeModel $notices;

    // Creates the notice model.
    public function __construct(Auth $auth, Session $session)
    {
        parent::__construct($auth, $session);
        $this->notices = new NoticeModel();
    }

    // Lists this student's notices.
    public function index(): void
    {
        $profile = $this->currentProfile();
        if ($profile === null) { $this->flash('info', 'Choose a persona first.'); $this->redirect('index.php?r=persona/index'); }
        $this->render('notice/index', ['title' => 'Practice notices', 'notices' => $this->notices->allForProfile((int) $profile['id'])]);
    }

    // Shows one notice only when it belongs to this profile.
    public function show(): void
    {
        $profile = $this->currentProfile();
        if ($profile === null) { $this->flash('info', 'Choose a persona first.'); $this->redirect('index.php?r=persona/index'); }
        $id = filter_var($this->query('id'), FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) { $this->notFound('Notice not found.'); }
        $notice = $this->notices->findOwnedNotice((int) $id, (int) $profile['id']);
        if ($notice === null) { $this->notFound('Notice not found.'); }
        $this->render('notice/show', ['title' => 'Practice notice', 'notice' => $notice]);
    }

    // Marks an owned unread notice as read and redirects to its page.
    public function read(): void
    {
        $profile = $this->currentProfile();
        if ($profile === null) { $this->flash('info', 'Choose a persona first.'); $this->redirect('index.php?r=persona/index'); }
        $values = ['id' => $this->post('id')];
        $validator = new Validator();
        $validator->check($values, ['id' => 'required|integer']);
        $id = $validator->passes() ? filter_var($values['id'], FILTER_VALIDATE_INT) : false;
        if ($id === false || $id < 1) { $this->notFound('Notice not found.'); }
        $notice = $this->notices->findOwnedNotice((int) $id, (int) $profile['id']);
        if ($notice === null) { $this->notFound('Notice not found.'); }
        if ($notice['status'] === 'unread') { $this->notices->markReadOwned((int) $id, (int) $profile['id']); }
        $this->flash('success', 'Notice marked as read.');
        $this->redirect('index.php?r=notice/show&id=' . (int) $id);
    }
}
