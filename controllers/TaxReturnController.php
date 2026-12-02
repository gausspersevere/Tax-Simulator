<?php

require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../core/Validator.php';
require_once __DIR__ . '/../models/TaxReturnModel.php';
require_once __DIR__ . '/../models/TaxpayerProfileModel.php';
require_once __DIR__ . '/../models/PersonaEventModel.php';
require_once __DIR__ . '/../services/TaxRules.php';
require_once __DIR__ . '/../services/DeadlineCalculator.php';
require_once __DIR__ . '/../services/EmployeeTaxCalculator.php';
require_once __DIR__ . '/../services/EventLogger.php';
require_once __DIR__ . '/../services/TaxReturnProcess.php';

// Handles employee income tax practice returns.
class TaxReturnController extends BaseController
{
    private TaxReturnModel $returns;
    private TaxRules $rules;
    private EmployeeTaxCalculator $calculator;
    private TaxReturnProcess $process;

    // Creates the models and employee filing services.
    public function __construct(Auth $auth, Session $session)
    {
        parent::__construct($auth, $session);
        $this->returns = new TaxReturnModel();
        $this->rules = new TaxRules();
        $this->calculator = new EmployeeTaxCalculator($this->rules);
        $profiles = new TaxpayerProfileModel();
        $this->process = new TaxReturnProcess($this->returns, $profiles, new EventLogger(new PersonaEventModel()), $this->calculator);
    }

    // Lists returns and explains the employee path.
    public function index(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $this->requireEmployee($profile);
        $this->render('tax/index', ['title' => 'Income tax practice', 'profile' => $profile, 'returns' => $this->returns->allForProfile((int) $profile['id'])]);
    }

    // Shows the employee annual return form.
    public function employee(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $this->requireEmployee($profile);
        $year = (int) substr((string) $profile['sim_date'], 0, 4);
        $values = [
            'tax_year' => (string) $year,
            'gross_income' => (string) $profile['annual_gross_income'],
            'thirteenth_month' => (string) $profile['thirteenth_month'],
            'contributions' => (string) $profile['annual_contributions'],
            'tax_withheld' => (string) $profile['annual_tax_withheld'],
        ];
        $this->renderForm($profile, $values, []);
    }

    // Validates the employee inputs and shows a tax breakdown.
    public function preview(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $this->requireEmployee($profile);
        $values = $this->inputValues();
        $validator = new Validator();
        $validator->check($values, [
            'tax_year' => 'required|integer',
            'gross_income' => 'required|numeric',
            'thirteenth_month' => 'required|numeric',
            'contributions' => 'required|numeric',
            'tax_withheld' => 'required|numeric',
        ]);
        foreach (['gross_income', 'thirteenth_month', 'contributions', 'tax_withheld'] as $field) {
            if (is_numeric($values[$field]) && (float) $values[$field] < 0) {
                $validator->addError($field, ucfirst(str_replace('_', ' ', $field)) . ' cannot be negative.');
            }
        }
        if (is_numeric($values['tax_year']) && ((int) $values['tax_year'] < 2000 || (int) $values['tax_year'] > 2100)) {
            $validator->addError('tax_year', 'Tax year must be between 2000 and 2100.');
        }
        if (!$validator->passes() || $this->returns->findForYear((int) $profile['id'], (int) $values['tax_year'], '1700') !== null) {
            $errors = $validator->errors();
            if (count($errors) === 0) { $errors['tax_year'] = 'A Form 1700 return already exists for this tax year.'; }
            $this->renderForm($profile, $values, $errors);
            return;
        }
        try {
            $result = $this->calculator->computeTax($values);
        } catch (InvalidArgumentException $exception) {
            $this->renderForm($profile, $values, ['gross_income' => $exception->getMessage()]);
            return;
        }
        $this->render('tax/preview', ['title' => 'Review employee return', 'profile' => $profile, 'values' => $values, 'result' => $result, 'verifiedOn' => $this->rules->employeeIncomeTax()['verified_on']]);
    }

    // Files a validated annual return and redirects to its owned result page.
    public function file(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $this->requireEmployee($profile);
        $values = $this->inputValues();
        $validator = new Validator();
        $validator->check($values, ['tax_year' => 'required|integer', 'gross_income' => 'required|numeric', 'thirteenth_month' => 'required|numeric', 'contributions' => 'required|numeric', 'tax_withheld' => 'required|numeric']);
        foreach (['gross_income', 'thirteenth_month', 'contributions', 'tax_withheld'] as $field) {
            if (is_numeric($values[$field]) && (float) $values[$field] < 0) { $validator->addError($field, ucfirst(str_replace('_', ' ', $field)) . ' cannot be negative.'); }
        }
        if (is_numeric($values['tax_year']) && ((int) $values['tax_year'] < 2000 || (int) $values['tax_year'] > 2100)) {
            $validator->addError('tax_year', 'Tax year must be between 2000 and 2100.');
        }
        if (!$validator->passes()) { $this->renderForm($profile, $values, $validator->errors()); return; }
        $values['profile_id'] = (int) $profile['id'];
        $values['sim_date'] = (string) $profile['sim_date'];
        try {
            $result = $this->process->submit($values);
        } catch (InvalidArgumentException $exception) {
            $this->renderForm($profile, $values, ['gross_income' => $exception->getMessage()]);
            return;
        }
        if (!$result['success']) { $this->flash('warning', $result['message']); $this->redirect('index.php?r=tax/employee'); return; }
        $this->flash('success', $result['message']);
        $this->redirect('index.php?r=tax/show&id=' . $this->returns->findForYear((int) $profile['id'], (int) $values['tax_year'], '1700')['id']);
    }

    // Shows one return only when it belongs to the signed-in student's profile.
    public function show(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $id = filter_var($this->query('id'), FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) { $this->notFound('Tax return not found.'); }
        $return = $this->returns->findOwned((int) $id, (int) $profile['id']);
        if ($return === null) { $this->notFound('Tax return not found.'); }
        $this->render('tax/show', ['title' => 'Filed practice return', 'return' => $return]);
    }

    // Gets the current profile or returns the student to persona selection.
    private function profileOrRedirect(): ?array
    {
        $profile = $this->currentProfile();
        if ($profile === null) { $this->flash('info', 'Choose a persona first.'); $this->redirect('index.php?r=persona/index'); }
        return $profile;
    }

    // Blocks non-employee personas from employee tax pages.
    private function requireEmployee(array $profile): void
    {
        if ($profile['taxpayer_type'] !== 'employee') {
            http_response_code(403);
            $this->render('errors/403', ['title' => 'Forbidden', 'message' => 'Employee income tax practice is available only for the employee persona.']);
            exit;
        }
    }

    // Reads the amounts submitted by the employee practice form.
    private function inputValues(): array
    {
        return ['tax_year' => $this->post('tax_year'), 'gross_income' => $this->post('gross_income'), 'thirteenth_month' => $this->post('thirteenth_month'), 'contributions' => $this->post('contributions'), 'tax_withheld' => $this->post('tax_withheld')];
    }

    // Shows the input form with typed values and validation errors.
    private function renderForm(array $profile, array $values, array $errors): void
    {
        $this->render('tax/employee', ['title' => 'Employee annual return', 'profile' => $profile, 'values' => $values, 'errors' => $errors, 'verifiedOn' => $this->rules->employeeIncomeTax()['verified_on']]);
    }
}
