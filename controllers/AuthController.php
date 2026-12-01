<?php

require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../core/Validator.php';
require_once __DIR__ . '/../models/UserModel.php';

// Handles registration, login, and logout.
class AuthController extends BaseController
{
    private UserModel $users;

    public function __construct(Auth $auth, Session $session)
    {
        parent::__construct($auth, $session);
        $this->users = new UserModel();
    }

    public function showLogin(): void
    {
        if ($this->auth->check()) {
            $this->redirect($this->dashboardUrl());
        }

        $this->render('auth/login', [
            'title' => 'Log in',
            'errors' => [],
            'oldUsername' => '',
        ]);
    }

    public function login(): void
    {
        if ($this->auth->check()) {
            $this->redirect($this->dashboardUrl());
        }

        $username = $this->post('username');
        $password = $this->rawPost('password');

        $validator = new Validator();
        $validator->check([
            'username' => $username,
            'password' => $password,
        ], [
            'username' => 'required|max:50',
            'password' => 'required|max:72',
        ]);

        if ($validator->passes()) {
            if (!$this->auth->login($username, $password)) {
                $validator->addError('login', 'Invalid username or password.');
            }
        }

        if (!$validator->passes()) {
            $this->render('auth/login', [
                'title' => 'Log in',
                'errors' => $validator->errors(),
                'oldUsername' => $username,
            ]);
            return;
        }

        $this->flash('success', 'Welcome back, ' . $username . '.');
        $this->redirect($this->dashboardUrl());
    }

    public function showRegister(): void
    {
        if ($this->auth->check()) {
            $this->redirect($this->dashboardUrl());
        }

        $this->render('auth/register', [
            'title' => 'Create account',
            'errors' => [],
            'oldUsername' => '',
        ]);
    }

    public function register(): void
    {
        if ($this->auth->check()) {
            $this->redirect($this->dashboardUrl());
        }

        $username = $this->post('username');
        $password = $this->rawPost('password');
        $passwordConfirm = $this->rawPost('password_confirm');

        $validator = new Validator();
        $validator->check([
            'username' => $username,
            'password' => $password,
            'password_confirm' => $passwordConfirm,
        ], [
            'username' => 'required|min:3|max:50|regex:/^[A-Za-z0-9_]+$/',
            'password' => 'required|min:8|max:72',
            'password_confirm' => 'required|same:password',
        ]);

        if ($validator->passes() && $this->users->findByUsername($username) !== null) {
            $validator->addError('username', 'That username is already taken.');
        }

        if (!$validator->passes()) {
            $this->render('auth/register', [
                'title' => 'Create account',
                'errors' => $validator->errors(),
                'oldUsername' => $username,
            ]);
            return;
        }

        try {
            $this->users->create($username, password_hash($password, PASSWORD_DEFAULT), 'student');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $validator->addError('register', 'Could not create the account. Please try again.');
            $this->render('auth/register', [
                'title' => 'Create account',
                'errors' => $validator->errors(),
                'oldUsername' => $username,
            ]);
            return;
        }

        $this->flash('success', 'Your student account was created. Please log in.');
        $this->redirect('index.php?r=login');
    }

    public function logout(): void
    {
        $this->auth->logout();
        $this->session->start();
        $this->flash('success', 'You have been logged out.');
        $this->redirect('index.php?r=login');
    }
}
