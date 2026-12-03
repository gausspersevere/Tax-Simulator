<?php

require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../core/Validator.php';
require_once __DIR__ . '/../models/TaxReturnModel.php';
require_once __DIR__ . '/../models/PaymentModel.php';
require_once __DIR__ . '/../models/NoticeModel.php';
require_once __DIR__ . '/../models/PersonaEventModel.php';
require_once __DIR__ . '/../models/TaxpayerProfileModel.php';
require_once __DIR__ . '/../services/TaxRules.php';
require_once __DIR__ . '/../services/PenaltyCalculator.php';
require_once __DIR__ . '/../services/PaymentProcess.php';
require_once __DIR__ . '/../services/EventLogger.php';

// Handles practice payments for the logged-in student's tax returns.
class PaymentController extends BaseController
{
    private TaxReturnModel $returns;
    private PaymentModel $payments;
    private NoticeModel $notices;
    private PenaltyCalculator $penalties;
    private PaymentProcess $process;
    private TaxRules $rules;

    // Creates the models and payment services.
    public function __construct(Auth $auth, Session $session)
    {
        parent::__construct($auth, $session);
        $profiles = new TaxpayerProfileModel();
        $events = new EventLogger(new PersonaEventModel());
        $this->returns = new TaxReturnModel();
        $this->payments = new PaymentModel();
        $this->notices = new NoticeModel();
        $this->rules = new TaxRules();
        $this->penalties = new PenaltyCalculator($this->rules);
        $this->process = new PaymentProcess($this->payments, $this->returns, $this->notices, $profiles, $events, $this->penalties);
    }

    // Shows this student's unpaid returns and payment history.
    public function index(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $unpaid = [];
        foreach ($this->returns->unpaidForProfile((int) $profile['id']) as $return) {
            $return['penalty'] = $this->penalties->calculate((float) $return['amount_payable'], (string) $return['due_date'], (string) $profile['sim_date'], (string) $profile['taxpayer_type'], (float) $profile['annual_gross_income']);
            $unpaid[] = $return;
        }
        $this->render('payment/index', ['title' => 'Practice payments', 'profile' => $profile, 'unpaid' => $unpaid, 'payments' => $this->payments->allForProfile((int) $profile['id'])]);
    }

    // Shows a review page for one owned unpaid return.
    public function create(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $returnId = filter_var($this->query('id'), FILTER_VALIDATE_INT);
        if ($returnId === false || $returnId < 1) { $this->notFound('Tax return not found.'); }
        $return = $this->returns->findOwned((int) $returnId, (int) $profile['id']);
        if ($return === null) { $this->notFound('Tax return not found.'); }
        if ($return['status'] !== 'filed' || (float) $return['amount_payable'] <= 0) { $this->flash('info', 'This return has no unpaid balance.'); $this->redirect('index.php?r=payment/index'); }
        $penalty = $this->penalties->calculate((float) $return['amount_payable'], (string) $return['due_date'], (string) $profile['sim_date'], (string) $profile['taxpayer_type'], (float) $profile['annual_gross_income']);
        $this->render('payment/create', ['title' => 'Review practice payment', 'profile' => $profile, 'return' => $return, 'penalty' => $penalty, 'methods' => $this->paymentMethods(), 'values' => [], 'errors' => [], 'rulesVerifiedOn' => $this->rules->penalties()['verified_on']]);
    }

    // Validates and completes one full practice payment.
    public function store(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $values = ['return_id' => $this->post('return_id'), 'method' => $this->post('method')];
        $validator = new Validator();
        $validator->check($values, ['return_id' => 'required|integer', 'method' => 'required|in:practice_bank,practice_digital,practice_counter']);
        $returnId = filter_var($values['return_id'], FILTER_VALIDATE_INT);
        $return = $returnId === false ? null : $this->returns->findOwned((int) $returnId, (int) $profile['id']);
        if ($return === null) { $this->notFound('Tax return not found.'); }
        if (!$validator->passes()) { $this->renderPaymentForm($profile, $return, $values, $validator->errors()); return; }
        if ($return['status'] !== 'filed' || (float) $return['amount_payable'] <= 0) { $this->flash('warning', 'This return does not have an unpaid balance.'); $this->redirect('index.php?r=payment/index'); }
        $input = [
            'profile_id' => (int) $profile['id'],
            'return_id' => (int) $return['id'],
            'sim_date' => (string) $profile['sim_date'],
            'method' => $values['method'],
            'taxpayer_type' => (string) $profile['taxpayer_type'],
            'gross_sales' => (float) $profile['annual_gross_income'],
        ];
        $result = $this->process->submit($input);
        if (!$result['success']) { $this->flash('warning', $result['message']); $this->redirect('index.php?r=payment/index'); }
        $this->flash('success', $result['message']);
        $this->redirect('index.php?r=payment/show&id=' . $result['payment_id']);
    }

    // Shows a payment only when it belongs to the student's profile.
    public function show(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) { return; }
        $id = filter_var($this->query('id'), FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) { $this->notFound('Payment not found.'); }
        $payment = $this->payments->findOwnedPayment((int) $id, (int) $profile['id']);
        if ($payment === null) { $this->notFound('Payment not found.'); }
        $this->render('payment/show', ['title' => 'Practice payment receipt', 'payment' => $payment, 'verifiedOn' => $this->rules->penalties()['verified_on']]);
    }

    // Returns the current profile or redirects to persona selection.
    private function profileOrRedirect(): ?array
    {
        $profile = $this->currentProfile();
        if ($profile === null) { $this->flash('info', 'Choose a persona first.'); $this->redirect('index.php?r=persona/index'); }
        return $profile;
    }

    // Returns the fictional payment methods shown in the form.
    private function paymentMethods(): array
    {
        return ['practice_bank' => 'Practice bank payment', 'practice_digital' => 'Practice digital payment', 'practice_counter' => 'Practice counter payment'];
    }

    // Re-renders a payment form while keeping the student's choice.
    private function renderPaymentForm(array $profile, array $return, array $values, array $errors): void
    {
        $penalty = $this->penalties->calculate((float) $return['amount_payable'], (string) $return['due_date'], (string) $profile['sim_date'], (string) $profile['taxpayer_type'], (float) $profile['annual_gross_income']);
        $this->render('payment/create', ['title' => 'Review practice payment', 'profile' => $profile, 'return' => $return, 'penalty' => $penalty, 'methods' => $this->paymentMethods(), 'values' => $values, 'errors' => $errors, 'rulesVerifiedOn' => $this->rules->penalties()['verified_on']]);
    }
}
