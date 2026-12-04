<?php

declare(strict_types=1);

namespace App\UI\Admin\Tax;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Market\Api\MarketCurrencyNotAllowedException;
use App\Modules\Market\Api\MarketFacade;
use App\Modules\Market\Api\MarketInactiveException;
use App\Modules\Market\Api\MarketNotFoundException;
use App\Modules\Tax\Api\Dto\TaxProfileOverview;
use App\Modules\Tax\Api\Dto\TaxProfileVersionOverview;
use App\Modules\Tax\Api\Dto\TaxProfileRegistration;
use App\Modules\Tax\Api\TaxRegistrationUsage;
use App\Modules\Tax\Api\TaxProfileRegistrationAssignmentConflictException;
use App\Modules\Tax\Api\TaxFacade;
use App\Modules\Tax\Api\TaxProfileDraftConflictException;
use App\Modules\Tax\Api\TaxPermission;
use App\Modules\Translation\Api\TranslationDomain;
use App\Modules\Translation\Api\TranslatorFactory;
use App\Presentation\TranslatedPresenter;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\CurrencyProvider;
use App\UI\Admin\AdminAccessTrait;
use DateTimeImmutable;
use InvalidArgumentException;
use Nette\Application\BadRequestException;
use Nette\Application\ForbiddenRequestException;
use Nette\Application\UI\Form;
use stdClass;

final class TaxPresenter extends TranslatedPresenter
{
    use AdminAccessTrait;

    /** @var list<TaxProfileOverview> */
    private array $profileOverviews = [];

    private ?string $marketError = null;

    private ?MarketContext $marketContext = null;

    private string $marketCode = 'CZ';

    private string $currencyCode = 'CZK';

    private ?TaxProfileOverview $editProfile = null;

    private ?TaxProfileVersionOverview $editVersion = null;

    /** @var list<TaxProfileRegistration> */
    private array $editRegistrations = [];

    public function __construct(
        private readonly TaxFacade $taxFacade,
        private readonly MarketFacade $marketFacade,
        private readonly CurrencyProvider $currencyProvider,
        private readonly TaxPermission $taxPermission,
        private readonly TranslatorFactory $translatorFactory,
    ) {
        parent::__construct();
    }

    protected function getTranslationDomain(): TranslationDomain
    {
        return TranslationDomain::Admin;
    }

    public function renderDefault(?string $marketCode = null, ?string $currencyCode = null): void
    {
        if (!$this->taxPermission->canView()) {
            throw new ForbiddenRequestException();
        }

        $this->marketCode = $marketCode === null || trim($marketCode) === '' ? 'CZ' : strtoupper(trim($marketCode));
        $this->currencyCode = $currencyCode === null || trim($currencyCode) === '' ? 'CZK' : strtoupper(trim($currencyCode));

        $activeCurrencies = $this->currencyProvider->getActive();
        $currencyOptions = [];
        foreach ($activeCurrencies as $currency) {
            $currencyOptions[$currency->code] = $currency->code;
        }

        if (!isset($currencyOptions[$this->currencyCode])) {
            throw new BadRequestException('Neplatná nebo neaktivní měna.');
        }

        $this->template->marketCode = $this->marketCode;
        $this->template->currencyCode = $this->currencyCode;
        $this->template->currencyOptions = $currencyOptions;
        $this->template->canManage = $this->taxPermission->canManage();

        try {
            $marketContext = $this->resolveMarketContext($this->marketCode, $this->currencyCode);
            $this->marketContext = $marketContext;
            $this->profileOverviews = $this->taxFacade->findProfileOverviews($marketContext);
        } catch (InvalidArgumentException|\UnexpectedValueException|MarketNotFoundException|MarketInactiveException|MarketCurrencyNotAllowedException) {
            $this->marketError = 'tax.market.invalid';
        }

        $this->template->profileOverviews = $this->profileOverviews;
        $this->template->marketError = $this->marketError;
    }

    public function actionEdit(
        string $profileCode,
        int $versionNo,
        ?string $marketCode = null,
        ?string $currencyCode = null,
    ): void {
        if (!$this->taxPermission->canManage()) {
            throw new ForbiddenRequestException();
        }

        $this->marketCode = $marketCode === null || trim($marketCode) === '' ? 'CZ' : strtoupper(trim($marketCode));
        $this->currencyCode = $currencyCode === null || trim($currencyCode) === '' ? 'CZK' : strtoupper(trim($currencyCode));

        try {
            $marketContext = $this->resolveMarketContext($this->marketCode, $this->currencyCode);
            $this->marketContext = $marketContext;
        } catch (InvalidArgumentException|MarketNotFoundException|MarketInactiveException|MarketCurrencyNotAllowedException) {
            throw new BadRequestException('Neplatný obchodní kontext.');
        }

        foreach ($this->taxFacade->findProfileOverviews($marketContext) as $profile) {
            if ($profile->profileCode !== $profileCode) {
                continue;
            }

            foreach ($profile->versions as $version) {
                if ($version->versionNo === $versionNo && $version->status === 'DRAFT') {
                    $this->editProfile = $profile;
                    $this->editVersion = $version;
                    break 2;
                }
            }
        }

        if ($this->editProfile === null || $this->editVersion === null) {
            $this->flashMessage(
                $this->translatorFactory->createTranslator(TranslationDomain::Admin, $this->getAdminLocale())
                    ->translate('tax.form.error.draft_not_found'),
                'warning',
            );
            $this->redirect('default', $this->contextParameters());
        }

        $this->editRegistrations = $this->taxFacade->findProfileRegistrations($marketContext, $profileCode, $versionNo);
    }

    public function renderEdit(): void
    {
        if ($this->editProfile === null || $this->editVersion === null) {
            throw new ForbiddenRequestException();
        }

        $this->template->marketCode = $this->marketCode;
        $this->template->currencyCode = $this->currencyCode;
        $this->template->profile = $this->editProfile;
        $this->template->version = $this->editVersion;
        $this->template->registrations = $this->editRegistrations;
    }

    protected function createComponentCreateProfileForm(): Form
    {
        $marketContext = $this->initializeMarketContextFromRequest();
        if (!$this->taxPermission->canManage()) {
            throw new ForbiddenRequestException();
        }
        $translator = $this->translatorFactory->createTranslator(TranslationDomain::Admin, $this->getAdminLocale());
        $form = new Form();
        $form->setTranslator($translator);
        $form->addText('profileCode', 'tax.form.profile_code')
            ->setHtmlAttribute('class', 'form-control')
            ->setRequired('tax.form.error.required')
            ->setMaxLength(64)
            ->addRule(Form::Pattern, 'tax.form.error.profile_code', '[A-Za-z0-9][A-Za-z0-9_.-]{0,63}');
        $form->addText('scenarioCode', 'tax.form.scenario_code')
            ->setHtmlAttribute('class', 'form-control')
            ->setRequired('tax.form.error.required')
            ->setMaxLength(64)
            ->addRule(Form::Pattern, 'tax.form.error.scenario_code', '[A-Z][A-Z0-9_]{0,63}');
        $form->addText('name', 'tax.form.name')
            ->setHtmlAttribute('class', 'form-control')
            ->setRequired('tax.form.error.required')
            ->setMaxLength(120);
        $form->addText('effectiveFrom', 'tax.form.effective_from')
            ->setHtmlAttribute('class', 'form-control')
            ->setHtmlAttribute('type', 'date')
            ->setRequired('tax.form.error.required')
            ->addRule(Form::Pattern, 'tax.form.error.date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');
        $form->addTextArea('changeReason', 'tax.form.change_reason')
            ->setHtmlAttribute('class', 'form-control')
            ->setHtmlAttribute('rows', 2)
            ->setRequired('tax.form.error.required')
            ->setMaxLength(500);
        $form->addCheckbox('isEnabled', 'tax.form.enabled')->setDefaultValue(true);
        $form->addSubmit('submit', 'tax.form.create_profile')
            ->setHtmlAttribute('class', 'btn btn-primary');

        $form->onSuccess[] = function (Form $form, stdClass $values) use ($translator, $marketContext): void {
            if (!$this->taxPermission->canManage()) {
                throw new ForbiddenRequestException();
            }

            if (
                !is_string($values->profileCode)
                || !is_string($values->scenarioCode)
                || !is_string($values->name)
                || !is_string($values->effectiveFrom)
                || !is_string($values->changeReason)
                || !is_bool($values->isEnabled)
            ) {
                $form->addError($translator->translate('tax.form.error.invalid'));
                return;
            }

            try {
                $this->taxFacade->createDraftProfile(
                    $marketContext,
                    trim($values->profileCode),
                    trim($values->scenarioCode),
                    trim($values->name),
                    $this->parseDate($values->effectiveFrom),
                    trim($values->changeReason),
                    $this->getAuthenticatedAdminId(),
                    $values->isEnabled,
                );
            } catch (TaxProfileDraftConflictException|InvalidArgumentException) {
                $form->addError($translator->translate('tax.form.error.conflict'));
                return;
            }

            $this->flashMessage($translator->translate('tax.form.created'), 'success');
            $this->redirect('default', $this->contextParameters());
        };

        return $form;
    }

    protected function createComponentCreateVersionForm(): Form
    {
        $marketContext = $this->initializeMarketContextFromRequest(loadProfileOverviews: true);
        if (!$this->taxPermission->canManage() || $this->profileOverviews === []) {
            throw new ForbiddenRequestException();
        }
        $translator = $this->translatorFactory->createTranslator(TranslationDomain::Admin, $this->getAdminLocale());
        $profileOptions = [];
        foreach ($this->profileOverviews as $profile) {
            $profileOptions[$profile->profileCode] = $profile->profileCode . ' — ' . $profile->name;
        }

        $form = new Form();
        $form->setTranslator($translator);
        $form->addSelect('profileCode', 'tax.form.profile_code', $profileOptions)
            ->setHtmlAttribute('class', 'form-select')
            ->setRequired('tax.form.error.required');
        $form->addText('effectiveFrom', 'tax.form.effective_from')
            ->setHtmlAttribute('class', 'form-control')
            ->setHtmlAttribute('type', 'date')
            ->setRequired('tax.form.error.required')
            ->addRule(Form::Pattern, 'tax.form.error.date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');
        $form->addTextArea('changeReason', 'tax.form.change_reason')
            ->setHtmlAttribute('class', 'form-control')
            ->setHtmlAttribute('rows', 2)
            ->setRequired('tax.form.error.required')
            ->setMaxLength(500);
        $form->addCheckbox('isEnabled', 'tax.form.enabled')->setDefaultValue(true);
        $form->addSubmit('submit', 'tax.form.create_version')
            ->setHtmlAttribute('class', 'btn btn-primary');

        $form->onSuccess[] = function (Form $form, stdClass $values) use ($translator, $marketContext): void {
            if (!$this->taxPermission->canManage()) {
                throw new ForbiddenRequestException();
            }

            if (
                !is_string($values->profileCode)
                || !is_string($values->effectiveFrom)
                || !is_string($values->changeReason)
                || !is_bool($values->isEnabled)
            ) {
                $form->addError($translator->translate('tax.form.error.invalid'));
                return;
            }

            try {
                $this->taxFacade->createDraftProfileVersion(
                    $marketContext,
                    $values->profileCode,
                    $this->parseDate($values->effectiveFrom),
                    trim($values->changeReason),
                    $this->getAuthenticatedAdminId(),
                    $values->isEnabled,
                );
            } catch (TaxProfileDraftConflictException|InvalidArgumentException) {
                $form->addError($translator->translate('tax.form.error.conflict'));
                return;
            }

            $this->flashMessage($translator->translate('tax.form.version_created'), 'success');
            $this->redirect('default', $this->contextParameters());
        };

        return $form;
    }

    protected function createComponentEditDraftForm(): Form
    {
        $marketContext = $this->marketContext;
        $editProfile = $this->editProfile;
        $editVersion = $this->editVersion;
        if (
            !$this->taxPermission->canManage()
            || $marketContext === null
            || $editProfile === null
            || $editVersion === null
        ) {
            throw new ForbiddenRequestException();
        }
        $translator = $this->translatorFactory->createTranslator(TranslationDomain::Admin, $this->getAdminLocale());
        $form = new Form();
        $form->setTranslator($translator);
        $form->addText('effectiveFrom', 'tax.form.effective_from')
            ->setHtmlAttribute('class', 'form-control')
            ->setHtmlAttribute('type', 'date')
            ->setRequired('tax.form.error.required')
            ->addRule(Form::Pattern, 'tax.form.error.date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');
        $form->addTextArea('changeReason', 'tax.form.change_reason')
            ->setHtmlAttribute('class', 'form-control')
            ->setHtmlAttribute('rows', 3)
            ->setRequired('tax.form.error.required')
            ->setMaxLength(500);
        $form->addCheckbox('isEnabled', 'tax.form.enabled');
        $form->addSubmit('submit', 'tax.form.save')
            ->setHtmlAttribute('class', 'btn btn-primary');
        $form->setDefaults([
            'effectiveFrom' => $editVersion->effectiveFrom?->format('Y-m-d') ?? '',
            'changeReason' => $editVersion->changeReason ?? '',
            'isEnabled' => $editVersion->isEnabled,
        ]);

        $profileCode = $editProfile->profileCode;
        $versionNo = $editVersion->versionNo;
        $form->onSuccess[] = function (Form $form, stdClass $values) use ($translator, $profileCode, $versionNo, $marketContext): void {
            if (!$this->taxPermission->canManage()) {
                throw new ForbiddenRequestException();
            }

            if (!is_string($values->effectiveFrom) || !is_string($values->changeReason) || !is_bool($values->isEnabled)) {
                $form->addError($translator->translate('tax.form.error.invalid'));
                return;
            }

            try {
                $this->taxFacade->updateDraftProfileVersion(
                    $marketContext,
                    $profileCode,
                    $versionNo,
                    $this->parseDate($values->effectiveFrom),
                    trim($values->changeReason),
                    $this->getAuthenticatedAdminId(),
                    $values->isEnabled,
                );
            } catch (TaxProfileDraftConflictException|InvalidArgumentException) {
                $form->addError($translator->translate('tax.form.error.conflict'));
                return;
            }

            $this->flashMessage($translator->translate('tax.form.updated'), 'success');
            $this->redirect('default', $this->contextParameters());
        };

        return $form;
    }

    protected function createComponentAssignRegistrationForm(): Form
    {
        $marketContext = $this->marketContext;
        $editProfile = $this->editProfile;
        $editVersion = $this->editVersion;
        if (!$this->taxPermission->canManage() || $marketContext === null || $editProfile === null || $editVersion === null) {
            throw new ForbiddenRequestException();
        }

        $translator = $this->translatorFactory->createTranslator(TranslationDomain::Admin, $this->getAdminLocale());
        $registrationOptions = [];
        foreach ($this->taxFacade->findRegistrations() as $registration) {
            $registrationOptions[$registration->publicId] = sprintf(
                '%s · %s · %s · %s',
                $registration->schemeCode,
                $registration->issuingCountryCode,
                $registration->verificationStatus->value,
                $registration->publicId,
            );
        }

        $usageOptions = [];
        foreach (TaxRegistrationUsage::cases() as $usage) {
            $usageOptions[$usage->value] = $usage->value;
        }

        $form = new Form();
        $form->setTranslator($translator);
        $form->addSelect('registrationPublicId', 'tax.registration.select', $registrationOptions)
            ->setHtmlAttribute('class', 'form-select')
            ->setPrompt('tax.registration.select_prompt')
            ->setRequired('tax.form.error.required');
        $form->addSelect('usageCode', 'tax.registration.usage', $usageOptions)
            ->setHtmlAttribute('class', 'form-select')
            ->setRequired('tax.form.error.required');
        $form->addSubmit('submit', 'tax.registration.assign')
            ->setHtmlAttribute('class', 'btn btn-primary')
            ->setDisabled($registrationOptions === []);

        $profileCode = $editProfile->profileCode;
        $versionNo = $editVersion->versionNo;
        $form->onSuccess[] = function (Form $form, stdClass $values) use ($translator, $marketContext, $profileCode, $versionNo): void {
            if (!$this->taxPermission->canManage()) {
                throw new ForbiddenRequestException();
            }

            if (!is_string($values->registrationPublicId) || !is_string($values->usageCode)) {
                $form->addError($translator->translate('tax.form.error.invalid'));
                return;
            }

            $usage = TaxRegistrationUsage::tryFrom($values->usageCode);
            if ($usage === null) {
                $form->addError($translator->translate('tax.form.error.invalid'));
                return;
            }

            try {
                $this->taxFacade->assignRegistrationToDraft(
                    $marketContext,
                    $profileCode,
                    $versionNo,
                    $values->registrationPublicId,
                    $usage,
                    $this->getAuthenticatedAdminId(),
                );
            } catch (TaxProfileRegistrationAssignmentConflictException|InvalidArgumentException) {
                $form->addError($translator->translate('tax.registration.assignment_error'));
                return;
            }

            $this->flashMessage($translator->translate('tax.registration.assigned'), 'success');
            $this->redirect('edit', $this->editParameters());
        };

        return $form;
    }

    protected function createComponentUnassignRegistrationForm(): Form
    {
        $marketContext = $this->marketContext;
        $editProfile = $this->editProfile;
        $editVersion = $this->editVersion;
        if (!$this->taxPermission->canManage() || $marketContext === null || $editProfile === null || $editVersion === null) {
            throw new ForbiddenRequestException();
        }

        $translator = $this->translatorFactory->createTranslator(TranslationDomain::Admin, $this->getAdminLocale());
        $assignmentOptions = [];
        foreach ($this->editRegistrations as $registration) {
            $value = $registration->registrationPublicId . '|' . $registration->usage->value;
            $assignmentOptions[$value] = sprintf(
                '%s · %s · %s · %s',
                $registration->schemeCode,
                $registration->issuingCountryCode,
                $registration->usage->value,
                $registration->registrationPublicId,
            );
        }

        $form = new Form();
        $form->setTranslator($translator);
        $form->addSelect('assignment', 'tax.registration.assignment', $assignmentOptions)
            ->setHtmlAttribute('class', 'form-select')
            ->setPrompt('tax.registration.assignment_prompt')
            ->setRequired('tax.form.error.required');
        $form->addSubmit('submit', 'tax.registration.unassign')
            ->setHtmlAttribute('class', 'btn btn-outline-danger')
            ->setDisabled($assignmentOptions === []);

        $profileCode = $editProfile->profileCode;
        $versionNo = $editVersion->versionNo;
        $form->onSuccess[] = function (Form $form, stdClass $values) use ($translator, $marketContext, $profileCode, $versionNo): void {
            if (!$this->taxPermission->canManage()) {
                throw new ForbiddenRequestException();
            }

            if (!is_string($values->assignment)) {
                $form->addError($translator->translate('tax.form.error.invalid'));
                return;
            }

            $parts = explode('|', $values->assignment, 2);
            if (count($parts) !== 2 || ($usage = TaxRegistrationUsage::tryFrom($parts[1])) === null) {
                $form->addError($translator->translate('tax.form.error.invalid'));
                return;
            }

            try {
                $this->taxFacade->unassignRegistrationFromDraft(
                    $marketContext,
                    $profileCode,
                    $versionNo,
                    $parts[0],
                    $usage,
                    $this->getAuthenticatedAdminId(),
                );
            } catch (TaxProfileRegistrationAssignmentConflictException|InvalidArgumentException) {
                $form->addError($translator->translate('tax.registration.assignment_error'));
                return;
            }

            $this->flashMessage($translator->translate('tax.registration.unassigned'), 'success');
            $this->redirect('edit', $this->editParameters());
        };

        return $form;
    }

    /**
     * Formuláře se při POST požadavku vytvářejí ještě před renderDefault().
     * Obchodní kontext proto nesmí záviset pouze na inicializaci v render metodě.
     */
    private function initializeMarketContextFromRequest(bool $loadProfileOverviews = false): MarketContext
    {
        if ($this->marketContext === null) {
            $marketCode = $this->getParameter('marketCode');
            $currencyCode = $this->getParameter('currencyCode');

            $this->marketCode = is_string($marketCode) && trim($marketCode) !== ''
                ? strtoupper(trim($marketCode))
                : 'CZ';
            $this->currencyCode = is_string($currencyCode) && trim($currencyCode) !== ''
                ? strtoupper(trim($currencyCode))
                : 'CZK';

            try {
                $this->marketContext = $this->resolveMarketContext($this->marketCode, $this->currencyCode);
            } catch (InvalidArgumentException|MarketNotFoundException|MarketInactiveException|MarketCurrencyNotAllowedException) {
                throw new BadRequestException('Neplatný obchodní kontext.');
            }
        }

        $marketContext = $this->marketContext;

        if ($loadProfileOverviews && $this->profileOverviews === []) {
            $this->profileOverviews = $this->taxFacade->findProfileOverviews($marketContext);
        }

        return $marketContext;
    }

    private function resolveMarketContext(string $marketCode, string $currencyCode): MarketContext
    {
        $activeCurrencies = $this->currencyProvider->getActive();
        $currency = $this->findCurrency($activeCurrencies, $currencyCode);

        return $this->marketFacade->resolveContext($marketCode, $currency);
    }

    /**
     * @param list<Currency> $currencies
     */
    private function findCurrency(array $currencies, string $currencyCode): Currency
    {
        foreach ($currencies as $currency) {
            if ($currency->code === $currencyCode) {
                return $currency;
            }
        }

        throw new BadRequestException('Měna není aktivní.');
    }

    private function parseDate(string $value): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Datum účinnosti není platné.');
        }

        return $date;
    }

    private function getAuthenticatedAdminId(): int
    {
        if (!$this->getUser()->isLoggedIn()) {
            throw new ForbiddenRequestException();
        }

        $id = $this->getUser()->getId();
        if (is_int($id) && $id > 0) {
            return $id;
        }

        if (is_string($id) && ctype_digit($id) && (int) $id > 0) {
            return (int) $id;
        }

        throw new ForbiddenRequestException();
    }

    /** @return array{profileCode: string, versionNo: int, marketCode: string, currencyCode: string} */
    private function editParameters(): array
    {
        if ($this->editProfile === null || $this->editVersion === null) {
            throw new ForbiddenRequestException();
        }

        return [
            'profileCode' => $this->editProfile->profileCode,
            'versionNo' => $this->editVersion->versionNo,
            ...$this->contextParameters(),
        ];
    }

    /** @return array{marketCode: string, currencyCode: string} */
    private function contextParameters(): array
    {
        return [
            'marketCode' => $this->marketCode,
            'currencyCode' => $this->currencyCode,
        ];
    }
}
