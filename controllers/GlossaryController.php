<?php

require_once __DIR__ . '/../core/BaseController.php';

// Shows plain-language explanations for terms used in student practice pages.
class GlossaryController extends BaseController
{
    // Opens the glossary without needing a persona or database records.
    public function index(): void
    {
        $this->render('glossary/index', [
            'title' => 'Glossary',
        ]);
    }
}
