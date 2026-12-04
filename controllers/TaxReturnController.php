<?php

require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../core/Validator.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../models/TaxReturnModel.php';
require_once __DIR__ . '/../models/TaxpayerProfileModel.php';
require_once __DIR__ . '/../models/PersonaEventModel.php';
require_once __DIR__ . '/../models/NoticeModel.php';
require_once __DIR__ . '/../services/TaxRules.php';
require_once __DIR__ . '/../services/DeadlineCalculator.php';
require_once __DIR__ . '/../services/EmployeeTaxCalculator.php';
require_once __DIR__ . '/../services/EventLogger.php';
require_once __DIR__ . '/../services/TaxReturnProcess.php';
require_once __DIR__ . '/../services/FreelancerTaxCalculator.php';
require_once __DIR__ . '/../services/PercentageTaxCalculator.php';
require_once __DIR__ . '/../services/FreelancerTaxReturnProcess.php';
require_once __DIR__ . '/../services/PenaltyCalculator.php';
require_once __DIR__ . '/../services/NoticeService.php';
require_once __DIR__ . '/../models/PaymentModel.php';
require_once __DIR__ . '/../services/TaxPracticeResetProcess.php';

// Handles employee income tax practice returns.
class TaxReturnController extends BaseController
{
    private TaxReturnModel $returns;
    private TaxRules $rules;
    private EmployeeTaxCalculator $calculator;
    private TaxReturnProcess $process;
    private FreelancerTaxCalculator $freelancerCalculator;
    private PercentageTaxCalculator $percentageCalculator;
    private FreelancerTaxReturnProcess $freelancerProcess;
    private PenaltyCalculator $penalties;
    private TaxPracticeResetProcess $resetProcess;

    // Creates the models and employee filing services.
    public function __construct(Auth $auth, Session $session)
    {
        parent::__construct($auth, $session);
        $this->returns = new TaxReturnModel();
        $this->rules = new TaxRules();
        $this->calculator = new EmployeeTaxCalculator($this->rules);
        $profiles = new TaxpayerProfileModel();
        $events = new EventLogger(new PersonaEventModel());
        $this->penalties = new PenaltyCalculator($this->rules);
        $noticeService = new NoticeService($this->returns, new NoticeModel(), $this->penalties, $events);
        $this->process = new TaxReturnProcess($this->returns, $profiles, $events, $this->calculator, $this->penalties, $noticeService);
        $this->freelancerCalculator = new FreelancerTaxCalculator($this->rules);
        $this->percentageCalculator = new PercentageTaxCalculator($this->rules);
        $this->freelancerProcess = new FreelancerTaxReturnProcess($this->returns, $profiles, $events, $this->freelancerCalculator, $this->percentageCalculator, $this->penalties, $noticeService);
        $this->resetProcess = new TaxPracticeResetProcess($this->returns, new PaymentModel(), new NoticeModel(), new PersonaEventModel(), $profiles, $events);
    }

    // Lists returns and explains the employee path.
    public function index(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $this->render('tax/index', ['title' => 'Income tax practice', 'profile' => $profile, 'returns' => $this->returns->allForProfile((int) $profile['id'])]);
    }

    // Resets tax practice records and date while keeping TIN registration intact.
    public function reset(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $userId = $this->auth->id();
        if ($userId === null) { $this->redirect('index.php?r=login'); }

        try {
            $this->resetProcess->reset(
                (int) $profile['id'],
                $userId,
                (string) $profile['persona_start_sim_date'],
                $profile['default_tax_option']
            );
        } catch (Throwable $exception) {
            $this->flash('warning', 'Tax practice could not be reset. Please try again.');
            $this->redirect('index.php?r=tax/index');
        }

        $this->flash('success', 'Tax practice restarted. Your TIN application, Practice TIN, and TIN timeline remain.');
        $this->redirect('index.php?r=tax/index');
    }

    // Shows the available self-employed filing tools.
    public function freelancer(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $this->requireSelfEmployed($profile);
        $this->requireRegisteredPracticeTin($profile);
        $year = (int) substr((string) $profile['sim_date'], 0, 4);
        $quarter = (int) $this->query('quarter', '1');
        if ($quarter < 1 || $quarter > 3) { $this->notFound('Quarter not found.'); }
        $rows = $this->returns->forYearAndForm((int) $profile['id'], $year, '1701Q');
        $priorTaxable = 0.0;
        $priorGross = 0.0;
        foreach ($rows as $row) {
            if ((int) $row['quarter'] < $quarter) { $priorTaxable = (float) $row['taxable_income']; $priorGross += (float) $row['gross_income']; }
        }
        $values = ['tax_year' => (string) $year, 'quarter' => (string) $quarter, 'form_type' => '1701Q', 'tax_option' => (string) ($profile['tax_option'] ?? 'graduated'), 'gross_income' => (string) round((float) $profile['annual_gross_income'] / 4), 'other_income' => '0', 'prior_taxable_income' => (string) $priorTaxable, 'prior_gross_income' => (string) $priorGross, 'prior_other_income' => '0', 'tax_withheld' => (string) round((float) $profile['annual_tax_withheld'] / 4), 'prior_payments' => '0'];
        $this->renderFreelancerForm($profile, $values, []);
    }

    // Validates freelancer income and shows its calculation.
    public function freelancerPreview(): void
    {
        $this->previewFreelancer(false, false);
    }

    // Validates a percentage tax return and shows its calculation.
    public function percentagePreview(): void
    {
        $this->previewFreelancer(true, false);
    }

    // Shows annual reconciliation form for self-employed income.
    public function freelancerAnnual(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $this->requireSelfEmployed($profile);
        $this->requireRegisteredPracticeTin($profile);
        $year = (int) substr((string) $profile['sim_date'], 0, 4);
        $withheld = (float) $profile['annual_tax_withheld'];
        foreach ($this->returns->forYearAndForm((int) $profile['id'], $year, '1701Q') as $row) { $withheld = max($withheld, (float) $row['tax_withheld']); }
        $values = ['tax_year' => (string) $year, 'quarter' => '0', 'form_type' => '1701-MS', 'tax_option' => (string) ($profile['tax_option'] ?? 'graduated'), 'gross_income' => (string) $profile['annual_gross_income'], 'other_income' => '0', 'prior_taxable_income' => '0', 'prior_gross_income' => '0', 'prior_other_income' => '0', 'tax_withheld' => (string) $withheld, 'prior_payments' => '0'];
        $this->renderFreelancerForm($profile, $values, []);
    }

    // Previews the annual return after applying full-year amounts.
    public function freelancerAnnualPreview(): void
    {
        $this->previewFreelancer(false, true);
    }

    // Files the annual reconciliation return.
    public function freelancerAnnualFile(): void
    {
        $this->fileFreelancer(false, true);
    }

    // Files a reviewed freelancer income return.
    public function freelancerFile(): void
    {
        $this->fileFreelancer(false);
    }

    // Files a reviewed percentage tax return.
    public function percentageFile(): void
    {
        $this->fileFreelancer(true);
    }

    // Shows tax option choice and comparison for the current persona.
    public function option(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $this->requireSelfEmployed($profile);
        $rule = $this->rules->freelancerIncomeTax();
        $gross = (float) $profile['annual_gross_income'];
        $comparison = [];
        foreach (['graduated', 'eight_percent'] as $option) {
            try { $comparison[$option] = $this->freelancerCalculator->computeTax(['gross_income' => $gross, 'tax_option' => $option, 'is_vat_registered' => $profile['is_vat_registered']]); }
            catch (InvalidArgumentException $exception) { $comparison[$option] = null; }
        }
        $year = (int) substr((string) $profile['sim_date'], 0, 4);
        $locked = count($this->returns->forYearAndForm((int) $profile['id'], $year, '1701Q')) > 0 || count($this->returns->forYearAndForm((int) $profile['id'], $year, '2551Q')) > 0;
        $this->render('tax/option', ['title' => 'Choose income tax option', 'profile' => $profile, 'rule' => $rule, 'comparison' => $comparison, 'locked' => $locked]);
    }

    // Saves the self-employed option before the year's first return.
    public function saveOption(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $this->requireSelfEmployed($profile);
        $option = $this->post('tax_option');
        if (!in_array($option, ['graduated', 'eight_percent'], true)) { $this->flash('warning', 'Choose a valid tax option.'); $this->redirect('index.php?r=tax/option'); }
        $year = (int) substr((string) $profile['sim_date'], 0, 4);
        if (count($this->returns->forYearAndForm((int) $profile['id'], $year, '1701Q')) > 0 || count($this->returns->forYearAndForm((int) $profile['id'], $year, '2551Q')) > 0) { $this->flash('warning', 'The tax option is locked after the first return for this year.'); $this->redirect('index.php?r=tax/option'); }
        if ($option === 'eight_percent' && (!empty($profile['is_vat_registered']) || (float) $profile['annual_gross_income'] > 3000000)) { $this->flash('warning', 'This persona is not eligible for the 8% option.'); $this->redirect('index.php?r=tax/option'); }
        if ((string) $profile['sim_date'] > $year . '-05-15') { $this->flash('warning', 'The simulated Q1 tax option deadline has passed.'); $this->redirect('index.php?r=tax/option'); }
        Database::begin();
        try {
            $this->profilesForOptions()->updateTaxOptionOwned((int) $profile['id'], (int) $this->auth->id(), $option);
            (new EventLogger(new PersonaEventModel()))->taxOptionSelected((int) $profile['id'], $option, $year, (string) $profile['sim_date']);
            Database::commit();
        } catch (Throwable $exception) {
            Database::rollback();
            throw $exception;
        }
        $this->flash('success', 'Tax option saved for the simulated tax year.');
        $this->redirect('index.php?r=tax/option');
    }

    // Opens the non-VAT graduated percentage tax form.
    public function percentage(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $this->requireSelfEmployed($profile);
        $this->requireRegisteredPracticeTin($profile);
        if (!empty($profile['is_vat_registered']) || ($profile['tax_option'] ?? '') === 'eight_percent') { $this->flash('warning', 'Percentage tax is available only on the non-VAT graduated path.'); $this->redirect('index.php?r=tax/index'); }
        $quarter = (int) $this->query('quarter', '1');
        if ($quarter < 1 || $quarter > 4) { $this->notFound('Quarter not found.'); }
        $year = (int) substr((string) $profile['sim_date'], 0, 4);
        $values = ['tax_year' => (string) $year, 'quarter' => (string) $quarter, 'form_type' => '2551Q', 'tax_option' => 'graduated', 'gross_income' => (string) round((float) $profile['annual_gross_income'] / 4), 'other_income' => '0', 'prior_taxable_income' => '0', 'prior_gross_income' => '0', 'tax_withheld' => '0', 'prior_payments' => '0'];
        $this->renderFreelancerForm($profile, $values, []);
    }

    // Shows the employee annual return form.
    public function employee(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $this->requireEmployee($profile);
        $this->requireRegisteredPracticeTin($profile);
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
        $this->requireRegisteredPracticeTin($profile);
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
        $this->requireRegisteredPracticeTin($profile);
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

    // Validates and previews a self-employed return.
    private function previewFreelancer(bool $percentage, bool $annual): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $this->requireSelfEmployed($profile);
        $this->requireRegisteredPracticeTin($profile);
        $values = $this->freelancerInputValues($percentage, $annual);
        $values['tax_option'] = (string) ($profile['tax_option'] ?? 'graduated');
        $values['is_vat_registered'] = !empty($profile['is_vat_registered']);
        $this->addQuarterCredits($profile, $values, $percentage, $annual);
        if ($percentage && ($values['tax_option'] === 'eight_percent' || $values['is_vat_registered'])) { $this->renderFreelancerForm($profile, $values, ['quarter' => 'Percentage tax is available only for non-VAT personas using graduated rates.']); return; }
        $validator = new Validator();
        $validator->check($values, ['tax_year' => 'required|integer', 'quarter' => 'required|integer', 'gross_income' => 'required|numeric', 'other_income' => 'required|numeric', 'tax_withheld' => 'required|numeric', 'prior_payments' => 'required|numeric']);
        foreach (['gross_income', 'other_income', 'current_withheld', 'tax_withheld', 'prior_payments'] as $field) {
            if (is_numeric($values[$field]) && (float) $values[$field] < 0) { $validator->addError($field, ucfirst(str_replace('_', ' ', $field)) . ' cannot be negative.'); }
        }
        $quarter = (int) $values['quarter'];
        if (($percentage && ($quarter < 1 || $quarter > 4)) || (!$percentage && !$annual && ($quarter < 1 || $quarter > 3)) || ($annual && $quarter !== 0)) { $validator->addError('quarter', 'Choose a valid filing period.'); }
        if (!$validator->passes()) { $this->renderFreelancerForm($profile, $values, $validator->errors()); return; }
        if (!$percentage && !$annual && $quarter > 1 && $this->returns->findPracticeForm((int) $profile['id'], (int) $values['tax_year'], $quarter - 1, '1701Q') === null) { $this->renderFreelancerForm($profile, $values, ['quarter' => 'File the previous quarterly income return first.']); return; }
        try {
            $result = $percentage ? $this->percentageCalculator->computeTax($values) : $this->freelancerCalculator->computeTax($values);
            if ($percentage) { $result['amount_payable'] = $result['tax_due']; }
        } catch (InvalidArgumentException $exception) { $this->renderFreelancerForm($profile, $values, ['gross_income' => $exception->getMessage()]); return; }
        $this->render('tax/freelancer-preview', ['title' => 'Review self-employed return', 'profile' => $profile, 'values' => $values, 'result' => $result, 'verifiedOn' => $this->rules->freelancerIncomeTax()['verified_on']]);
    }

    // Validates and files a self-employed return with PRG.
    private function fileFreelancer(bool $percentage, bool $annual = false): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $this->requireSelfEmployed($profile);
        $this->requireRegisteredPracticeTin($profile);
        $values = $this->freelancerInputValues($percentage, $annual);
        $values['tax_option'] = (string) ($profile['tax_option'] ?? 'graduated');
        $values['is_vat_registered'] = !empty($profile['is_vat_registered']);
        $this->addQuarterCredits($profile, $values, $percentage, $annual);
        if ($percentage && ($values['tax_option'] === 'eight_percent' || $values['is_vat_registered'])) { $this->flash('warning', 'Percentage tax is available only for non-VAT personas using graduated rates.'); $this->redirect('index.php?r=tax/index'); }
        $validator = new Validator();
        $validator->check($values, ['tax_year' => 'required|integer', 'quarter' => 'required|integer', 'gross_income' => 'required|numeric', 'other_income' => 'required|numeric', 'tax_withheld' => 'required|numeric', 'prior_payments' => 'required|numeric']);
        foreach (['gross_income', 'other_income', 'current_withheld', 'tax_withheld', 'prior_payments'] as $field) { if (is_numeric($values[$field]) && (float) $values[$field] < 0) { $validator->addError($field, 'Amount cannot be negative.'); } }
        if (!$validator->passes()) { $this->renderFreelancerForm($profile, $values, $validator->errors()); return; }
        $quarter = (int) $values['quarter'];
        if (!$percentage && !$annual && $quarter > 1 && $this->returns->findPracticeForm((int) $profile['id'], (int) $values['tax_year'], $quarter - 1, '1701Q') === null) { $this->flash('warning', 'File the previous quarterly income return first.'); $this->redirect('index.php?r=tax/freelancer&quarter=' . $quarter); }
        $due = $annual ? ((int) $values['tax_year'] + 1) . '-04-15' : ($percentage ? $this->rules->deadlines()['percentage_tax']['quarters']['Q' . $quarter] : $this->rules->deadlines()['quarterly']['quarters']['Q' . $quarter]);
        $values['profile_id'] = (int) $profile['id'];
        $values['sim_date'] = (string) $profile['sim_date'];
        $values['due_date'] = $annual ? $due : (($percentage && $quarter === 4 ? (int) $values['tax_year'] + 1 : (int) $values['tax_year']) . '-' . $due);
        $values['taxpayer_type'] = (string) $profile['taxpayer_type'];
        $values['gross_sales'] = (float) $profile['annual_gross_income'];
        try { $result = $this->freelancerProcess->submit($values); }
        catch (InvalidArgumentException $exception) { $this->renderFreelancerForm($profile, $values, ['gross_income' => $exception->getMessage()]); return; }
        if (!$result['success']) { $this->flash('warning', $result['message']); $this->redirect('index.php?r=tax/index'); }
        $this->flash('success', $result['message']);
        $this->redirect('index.php?r=tax/show&id=' . $result['id']);
    }

    // Reads submitted self-employed form values.
    private function freelancerInputValues(bool $percentage, bool $annual = false): array
    {
        $quarter = $this->post('quarter', '1');
        $withheld = $this->post('current_withheld', $this->post('tax_withheld'));
        return ['tax_year' => $this->post('tax_year'), 'quarter' => $annual ? '0' : $quarter, 'form_type' => $annual ? '1701-MS' : ($percentage ? '2551Q' : '1701Q'), 'tax_option' => $this->post('tax_option', 'graduated'), 'gross_income' => $this->post('gross_income'), 'other_income' => $this->post('other_income'), 'prior_taxable_income' => $this->post('prior_taxable_income', '0'), 'prior_gross_income' => $this->post('prior_gross_income', '0'), 'prior_other_income' => $this->post('prior_other_income', '0'), 'current_withheld' => $withheld, 'tax_withheld' => $this->post('tax_withheld', $withheld), 'prior_payments' => $this->post('prior_payments')];
    }

    // Rebuilds cumulative values from this profile's saved prior returns.
    private function addQuarterCredits(array $profile, array &$values, bool $percentage, bool $annual): void
    {
        if ($percentage || $annual) { return; }
        $quarter = (int) $values['quarter'];
        $rows = $this->returns->forYearAndForm((int) $profile['id'], (int) $values['tax_year'], '1701Q');
        $priorTaxable = 0.0;
        $priorGross = 0.0;
        $priorWithheld = 0.0;
        $priorOther = 0.0;
        foreach ($rows as $row) {
            if ((int) $row['quarter'] < $quarter) {
                $priorTaxable = (float) $row['taxable_income'];
                $priorGross += (float) $row['gross_income'];
                $priorWithheld += (float) $row['tax_withheld'];
                if (($profile['tax_option'] ?? '') === 'eight_percent') { $priorOther = max($priorOther, (float) $row['taxable_income'] + (float) $this->rules->freelancerIncomeTax()['eight_percent_reduction'] - $priorGross); }
            }
        }
        $values['prior_taxable_income'] = (string) $priorTaxable;
        $values['prior_gross_income'] = (string) $priorGross;
        $values['prior_other_income'] = (string) max(0, $priorOther);
        $values['tax_withheld'] = (string) ($priorWithheld + (float) $values['current_withheld']);
    }

    // Shows the self-employed form with errors and retained values.
    private function renderFreelancerForm(array $profile, array $values, array $errors): void
    {
        $percentage = $values['form_type'] === '2551Q';
        $this->render('tax/freelancer', ['title' => $percentage ? 'Quarterly percentage tax' : 'Freelancer quarterly income tax', 'profile' => $profile, 'values' => $values, 'errors' => $errors, 'percentage' => $percentage, 'verifiedOn' => $this->rules->freelancerIncomeTax()['verified_on']]);
    }

    // Blocks employee personas from self-employed pages.
    private function requireSelfEmployed(array $profile): void
    {
        if ($profile['taxpayer_type'] === 'employee') { http_response_code(403); $this->render('errors/403', ['title' => 'Forbidden', 'message' => 'Self-employed income tax practice is available only for freelancer or business-owner personas.']); exit; }
    }

    // Sends unregistered personas to the tax page with a TIN registration link.
    private function requireRegisteredPracticeTin(array $profile): void
    {
        if (!empty($profile['practice_tin'])) { return; }
        $this->flash('warning', 'Complete TIN registration and receive a Practice TIN before preparing or filing a tax return.');
        $this->redirect('index.php?r=tax/index');
    }

    // Provides the profile model for an owned option update.
    private function profilesForOptions(): TaxpayerProfileModel
    {
        return new TaxpayerProfileModel();
    }
}
