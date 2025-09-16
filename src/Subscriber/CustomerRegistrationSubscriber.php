<?php declare(strict_types=1);
/*
 * Through plugin configuration if a perticular customer group selected or all customer groups
 * selected for admin approval for the registration confirmation. Then here we set those customers inactive and pending_for_approval.
 * A suitable message will be displayed on the frontend and an email of pending approval will also send to the registered email-id.
 *
 * */
namespace AydCustomerControl\Subscriber;

use Shopware\Core\Checkout\Customer\Event\CustomerRegisterEvent;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class CustomerRegistrationSubscriber implements EventSubscriberInterface
{
    private EntityRepository $customerRepository;
    private RequestStack $requestStack;
    private UrlGeneratorInterface $urlGenerator;
    private SystemConfigService $systemConfig;
    private TranslatorInterface $translator;

    public function __construct(
        EntityRepository $customerRepository,
        RequestStack $requestStack,
        UrlGeneratorInterface $urlGenerator,
        SystemConfigService $systemConfig,
        TranslatorInterface $translator
    )
    {
        $this->customerRepository = $customerRepository;
        $this->requestStack = $requestStack;
        $this->urlGenerator = $urlGenerator;
        $this->systemConfig = $systemConfig;
        $this->translator = $translator;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CustomerRegisterEvent::class => 'onCustomerRegister'
        ];
    }
    public function onCustomerRegister(CustomerRegisterEvent $event): void
    {
        $customer = $event->getCustomer();
        $context = $event->getContext();
        $salesChannelId = $event->getSalesChannelContext()->getSalesChannelId();
        $accountType = $customer->getAccountType();
        $customerGroupId = $customer->getGroupId();

        //Type of customer selected through plugin config for registration approval
        $businessCustomer = $this->systemConfig->get('AydCustomerControl.config.businessCustomer', $salesChannelId);
        $privateCustomer = $this->systemConfig->get('AydCustomerControl.config.privateCustomer', $salesChannelId);

        if(($businessCustomer and $accountType === "business") or ($privateCustomer and $accountType === "private")){

            //Update default customer group  if specific customer group is selected via config to map with this customer.
            $configCustomerGroup = $this->systemConfig->get('AydCustomerControl.config.customerGroup', $salesChannelId);

            if(!empty($configCustomerGroup)){
                $customerGroupId = $configCustomerGroup;
            }

            // Mark as "unapproved" after registration
            $this->customerRepository->update([
                [
                    'id' => $customer->getId(),
                    'active' => false,
                    'customFields' => [
                        'ayd_customer_account_status' => 'pending'
                    ],
                    'groupId' => $customerGroupId
                ]
            ], $context);

            // Force logout after registration (customer inactive) and set custom redirection.
            $session = $this->requestStack->getSession();
            $session->invalidate();
            $message = $this->translator->trans('aydCustomer.registration.pending');
            $session->getFlashBag()->add('danger', $message);

            //Send registration approval email
            $sendEmailCheck = $this->systemConfig->get('AydCustomerControl.config.sendApprovalEmail', $salesChannelId);
            if($sendEmailCheck){
                // TODO: code to send email
            }

            $url = $this->urlGenerator->generate('frontend.account.login.page');
            $response = new RedirectResponse($url);
            $response->send();
            exit;
        }

    }
}